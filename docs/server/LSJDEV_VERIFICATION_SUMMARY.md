# 服务端实机验证摘要（CRMEB v8 隔离实例）

更新时间：2026-11-30（北京时间）
验证基线：`9cbb8d5621349c4d2f1c3a420203024dbd237dc1`（`feat/channel-attribution-foundation`）
验证环境：独立隔离实例，与同一台机器上的另一套线上站点**物理隔离**（独立目录 / 独立容器网络 / 独立端口 / 独立数据库）

> 本文只记录**结论与方法**，不含服务器地址、账号与口令。需要联调环境请向 A 方索取。

---

## 一、验证结论

| 能力 | 结果 | 依据 |
| --- | --- | --- |
| 安装向导三阶段（建表 / 默认数据 / 插件） | 通过 | 建表 124 张 → 默认数据 46 组 → 插件 22 个，游标走到 `999999` |
| 数据库表数量 | 146 张 | 144 张 CRMEB 原生表 + 2 张渠道归因表 |
| 后台管理端 | 可登录、菜单完整 | 登录接口返回 200 与完整菜单树 |
| 商城 H5 | 可构建、可访问 | `uni build` 产物发布到 `public/` 后，首页渲染出分类与商品列表 |
| 微信小程序 | **可构建，未真机运行** | 产物 8.1 MB；缺 HTTPS 域名与 AppID，微信不允许直连 IP |
| 后台长连接 | 可用 | `ws://<入口>/ws?service=admin` 握手返回 `101 Switching Protocols` |
| 渠道管理接口 | 10 个接口全部 200 | 新增/列表/编辑/启停/删除（渠道与渠道码各 5 个） |
| 渠道归因后台页面 | 可用 | 「营销 → 渠道归因 → 渠道列表/渠道码列表」，列表/搜索/表单/开关/删除全通，**零前端改动** |
| 扫码投放链路 | 闭环 | 二维码 → 中转页识别渠道 → 自动跳商城首页；二维码已解码复核 |
| 下单支付全链路 | 通过 | confirm → computed → create → pay(余额)，303.05 元，余额 500→196.95，状态转 `processing` |
| 渠道码解析 | 通过 | 公开接口返回渠道编码、名称、类型与站内落地页 |
| 定时任务 / 队列 | 正常运行 | timer 每分钟调度、queue 消费进程在跑，日志有执行记录 |
| 与线上站点隔离 | 零污染 | 站点目录 318 个文件 MD5 逐一比对全部一致，Nginx 配置未变 |

---

## 二、部署拓扑（抽象）

七容器编排，全部以实例前缀命名，网络自成一段：

| 角色 | 说明 |
| --- | --- |
| nginx | 唯一公网入口，反代 PHP 与长连接网关 |
| php-fpm | 应用运行时（PHP 8.4） |
| mysql | 8.0，数据目录挂宿主 |
| redis | 缓存 + 队列 |
| timer | 定时任务常驻进程 |
| queue | 队列消费常驻进程 |
| workerman | WebSocket 统一网关 + 内部 Channel |

端口策略：**只有站点入口对公网放行**；数据库、Redis、PHP-FPM 均绑定 `127.0.0.1`；长连接网关另有一个直连端口，未对外放行，统一走 nginx 的 `/ws`。

---

## 三、验证中发现的三个问题

### 1. 控制器属性类型冲突（**已由 `9cbb8d562` 修复**）

现象：插件后台接口返回 500，**响应体为空、`runtime/log` 里一条记录都没有**。

根因：父类 `BaseController` 的 `$services` 是无类型属性，插件子类写成 `protected ChannelServices $services;`。PHP 7.4+ 不允许子类给父类的无类型属性补类型，属于**编译期**致命错误——错误处理器还没挂上就死了，所以日志空白。

这个错只在类被 autoload 时触发，即"真的有人请求那个接口"才炸；装插件、建表、看菜单都不会报。

修复（已合入）：删掉原生类型，补 `@var` PHPDoc 保留 IDE 提示。

> 排查技巧：遇到"500 + 空响应体 + 无日志"，优先怀疑编译期致命错误。用 `php -r 'require "vendor/autoload.php"; class_exists("完整类名");'` 直接加载类即可复现。

### 2. 渠道归因后台页面（**已实现，零前端改动**）

v1.0.0 原本只提供接口：`Installer.php` 里菜单写死 `is_show => 0`、`menu_path => ''`，后台侧边栏看不到入口。

**现已补齐**，没有改任何前端文件——用的是 CRMEB 自带的**通用页面网关**：

- 前端通配路由 `src/router/modules/schema.js`：`/admin/plugin/:pluginKey/:pageKey`
- 容器 `src/components/SchemaPage/index.vue` 按后端下发的 JSON 渲染列表/表单/详情
- 后端网关 `app/adminapi/route/schema.php`：`config / list / form / detail / save / action`
- 插件只需在 `模块目录/schema/*Page.php` 实现 `SchemaPageProvider`，注册中心自动扫描

本次新增两个文件：

```
backend/modules/marketing/channel_attribution/schema/
├── ChannelPage.php   # 渠道列表（pageKey=channel）
└── CodePage.php      # 渠道码列表（pageKey=code）
```

菜单侧踩到一个坑：**`auth_type=2` 的菜单不会进侧边栏**（那是接口权限点），页面菜单必须是 `auth_type=1`。
处理办法是不动原记录，另插两条 `auth_type=1` 的页面菜单指向 `/plugin/channel_attribution/{channel|code}`，
接口鉴权仍由原来的 `auth_type=2` 记录管，两者互不干扰。`Installer.php` 已同步（`pageMenus()`）。

另外 `eb_system_menus.menu_key_unique` 是 MySQL 生成列，INSERT 时不能带上，否则报 `ERROR 3105`。

效果：后台「营销 → 渠道归因 → 渠道列表 / 渠道码列表」，表格、搜索、新增/编辑抽屉、状态开关、删除全部可用。

### 3. 客服长连接 `service=kefu_chat` 未注册（现存）

网关本身正常，但 `app/event.php` 只注册了 `WsAdminServiceRegisterListener`（service key = `admin`）。
`WsGateway::onWebSocketConnect` 发现 service 未注册会直接 `close()`，客户端看到的是**空响应而不是 4xx**，很容易被误判成网络故障。

要联调客服聊天，先装对应插件，`kefu_chat` 会自动注册，网关配置不用改。

### 4. `site_url` 会按「安装请求的 Host」写入（易漏）

安装向导把 `site_url` 写进 `eb_system_config`，取的是当时请求的 Host。
如果从 `127.0.0.1` 发起安装，分享链接、支付回调、图片地址就全指向内网地址，外网用户全废。

```sql
SELECT menu_name, value FROM eb_system_config WHERE menu_name='site_url';
-- 值是带引号的 JSON 字符串，改完必须清 Redis 缓存（sys_config 读缓存）
UPDATE eb_system_config SET value='\"http://<公网地址>:<端口>\"' WHERE menu_name='site_url';
```

### 5. 下单接口的三个命名坑（已实测）

- `confirm` **返回字段叫 `order_key`**，但 `computed/create` 收的参数叫 `key`，客户端要改名
- **`create` 返回的 `order_id` 是订单号字符串**，不是自增主键；`/api/order/cancel` 要的是数字 `id`
- **余额不足时 `status` 仍是 200**，必须判 `data.status === 'PAY_DEFICIENCY'`，只看 `status===200` 会把失败当成功

---

## 四、部署时踩到的坑（与本仓库代码无关，属环境层面）

1. **绑定目录要先对齐属主**：MySQL 数据目录给 `999:999`，应用目录给容器内的 `www-data(33)`。否则表现为 MySQL 无限重启、或 PHP 读不到 `.env` 直接 500。
2. **常驻进程别用 root 跑**：timer / queue / workerman 以 root 运行会把 `runtime/log` 写成 root 属主，随后 www-data 写不进日志，**所有错误静默**。
3. **镜像的 `*_PASSWORD` 环境变量不可信**：某 Redis 镜像把 `requirepass` 写死在配置文件里，环境变量完全不生效。配完必须实测 `AUTH`。
4. **`postbuild:h5` 在容器内会算错路径**：`path.resolve(projectRoot, '../../backend/public')` 在容器里会解析到容器根目录，产物落进临时容器。建议手动从 `dist/build/h5` 拷贝。
5. **nginx 默认首页顺序**：`index index.php index.html` 会让 `/` 落到 PHP，H5 出不来；需要改成 HTML 优先。
6. **单文件 bind mount 不能用 `sed -i`**：`sed -i` 换 inode，容器还挂在旧文件上，改了不生效。用"临时文件 + `cp` 覆盖"，或直接重建容器。

---

## 五、建议的下一步

| 优先级 | 事项 | 说明 |
| --- | --- | --- |
| P0 | 微信支付商户配置 | 5 个支付渠道已启用，但商户配置为空，当前只有余额 / 线下 / 好友代付能走通 |
| P0 | 决定客服是否本期上 | 要上就装插件，`kefu_chat` 自动可用 |
| P1 | ~~渠道归因后台页面~~ | ✅ **已完成**，走 SchemaPage 通用页面网关，零前端改动 |
| P1 | ~~接口契约文档~~ | ✅ **已出 v0.1**（完整版在私有仓），原 7 个待确认项查清 6 个 |
| P1 | ~~扫码投放链路~~ | ✅ **已闭环**（H5 中转页 + 静态二维码）；正式版建议改成动态二维码接口 |
| P1 | 渠道码 → 用户绑定 → 订单归因 | 当前只到"解析"，未写归因关系；**方案已出**（3 张表 DDL + 定时回填），实现待拍板 |
| P2 | 域名 + HTTPS | 微信支付、小程序上线的前置条件 |
| P2 | 每日 `mysqldump` 备份 | ✅ 已完成（保留 7 份，含恢复演练），但备份仍在同机，需异地化 |
| P2 | CI | 部署后自动跑健康检查 |

---

## 六、复现路径

本仓库代码在干净环境下即可部署，步骤与官方一致：

```bash
# 1. 拉取本分支
git clone -b feat/channel-attribution-foundation <repo>
cd liusanjie-commerce

# 2. 按官方 docker-compose 起 7 个服务（注意改端口与库名，避免与已有站点冲突）
docker compose up -d

# 3. 走安装向导（浏览器）
http://<host>:<port>/install/index.php

# 4. 安装渠道归因插件（不在默认安装计划里）
docker exec -w /var/www <php容器> \
  php modules/marketing/channel_attribution/bin/manage.php install

# 5. 验证
curl http://<host>:<port>/api/channel-attribution/resolve/<你的渠道码>
```

注意：`plugin.json` 里 `default_install: false`，所以安装向导**不会**自动装渠道归因插件，必须手动执行第 4 步。
