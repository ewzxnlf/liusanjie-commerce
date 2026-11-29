# 渠道归因服务端进度

更新时间：2026-11-29（北京时间）

## 代码位置

- 功能分支：`feat/channel-attribution-foundation`
- 合并目标：`develop`
- Pull Request：[#1 feat: 新增渠道归因服务端基础模块](https://github.com/ewzxnlf/liusanjie-commerce/pull/1)
- 插件目录：`backend/modules/marketing/channel_attribution`
- 插件标识：`lsj_channel_attribution`
- 插件版本：`1.0.0`

## 已完成范围

| 模块 | 完成内容 |
| --- | --- |
| 插件生命周期 | `plugin.json`、注册入口、安装器、安装/卸载、权限菜单 |
| 渠道管理 | 新增、列表、编辑、启停、删除 |
| 渠道码管理 | 新增、列表、编辑、启停、有效期、删除 |
| 客户端接口 | 根据公开渠道码解析渠道信息和站内落地页 |
| 安全校验 | 唯一标识格式、严格整数、状态范围、站内路径限制、外部跳转拦截 |
| 数据隔离 | 仅创建插件自有表，不修改 CRMEB 核心表结构和核心业务代码 |

当前版本只提供渠道基础数据与解析能力，不自动写入用户或订单归因关系。

## 数据表

实际表前缀由 `backend/.env` 中的 `DATABASE.PREFIX` 决定。默认前缀下为：

| 表名 | 用途 |
| --- | --- |
| `eb_lsj_channel_attribution_channel` | 渠道主数据 |
| `eb_lsj_channel_attribution_code` | 渠道码、站内落地页和有效期 |

安装器会同时向 `eb_module_install_log` 写入插件安装及启用状态，并登记后台接口权限。

## 接口清单

后台接口需要管理员令牌：

| 方法 | 路径 | 用途 |
| --- | --- | --- |
| GET | `/adminapi/marketing/channel-attribution/channels` | 渠道列表 |
| POST | `/adminapi/marketing/channel-attribution/channels` | 新增渠道 |
| PUT | `/adminapi/marketing/channel-attribution/channels/:id` | 编辑渠道 |
| PUT | `/adminapi/marketing/channel-attribution/channels/:id/status` | 启停渠道 |
| DELETE | `/adminapi/marketing/channel-attribution/channels/:id` | 删除渠道 |
| GET | `/adminapi/marketing/channel-attribution/codes` | 渠道码列表 |
| POST | `/adminapi/marketing/channel-attribution/codes` | 新增渠道码 |
| PUT | `/adminapi/marketing/channel-attribution/codes/:id` | 编辑渠道码 |
| PUT | `/adminapi/marketing/channel-attribution/codes/:id/status` | 启停渠道码 |
| DELETE | `/adminapi/marketing/channel-attribution/codes/:id` | 删除渠道码 |

客户端公开接口：

| 方法 | 路径 | 用途 |
| --- | --- | --- |
| GET | `/api/channel-attribution/resolve/:code` | 校验并解析启用且未过期的渠道码 |

## 已完成验证

验证环境：PHP 8.4.28、Composer 2.11.3、MariaDB 11.8.9。

| 验证项 | 结果 |
| --- | --- |
| 模块 PHP 文件逐文件语法检查 | 通过 |
| Composer 平台扩展检查 | 通过 |
| `php think plugin:manifest-check` | 通过 |
| `php think arch:check` | 通过，严重问题 0 |
| `php think registry:check` | 通过，error 0 |
| 安装器建表 SQL | MariaDB 实际执行通过 |
| 测试数据写入 | 通过 |
| 卸载回滚 SQL | 通过，两张插件表均已删除 |
| 参数合法/非法用例 | 通过 |
| 管理端、用户端路由加载 | 通过 |

## 已知基线问题

以下问题在未加入本插件的 `develop` 基线中同样存在，不是本次改动引入：

- `php think event:check` 报告 26 个 CRMEB 存量孤儿事件，基线和功能分支数量一致。
- `composer validate` 提示现有 `composer.lock` 与 `composer.json` 不同步。
- `arch:check` 会输出存量无用 `use` 提示，但严重违规为 0。
- `registry:check` 会输出存量兼容声明 warning，但 error 为 0。

## 下一验证门槛

合并前需在可启动 MySQL、Redis、Nginx/PHP-FPM 的测试服务器完成：

1. 插件真实安装及状态检查。
2. 后台渠道、渠道码 CRUD 接口冒烟测试。
3. 客户端解析接口冒烟测试。
4. 禁用、重新启用和卸载回滚测试。
5. 数据库备份恢复演练。

具体命令见 [实机安装与验证指南](./CHANNEL_ATTRIBUTION_SERVER_GUIDE.md)。
