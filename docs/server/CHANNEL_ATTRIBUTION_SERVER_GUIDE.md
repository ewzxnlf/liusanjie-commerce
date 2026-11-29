# 渠道归因插件实机安装与验证指南

本文供测试服务器和正式服务器的运维、后端开发人员使用。插件标识为 `lsj_channel_attribution`。

## 一、重要说明

- 首次操作必须在测试环境执行，不要直接在生产库试装。
- 操作前备份数据库、`backend/.env` 和当前代码版本。
- 已有 CRMEB 数据的服务器不要运行 `./run.sh install`，该命令会清理并重新安装数据。
- `uninstall` 会删除两张插件业务表，只有确认已备份数据后才能执行。
- 插件安装成功后默认处于启用状态，无需再次执行 `enable`。

## 二、环境要求

| 项目 | 要求 |
| --- | --- |
| PHP | 8.2–8.4，推荐 8.4 |
| MySQL | 5.7+，推荐 8.0，InnoDB、utf8mb4 |
| Redis | 6.0+，生产环境建议启用 |
| PHP 扩展 | bcmath、curl、gd、json、mbstring、mysqli、openssl、pdo_mysql、redis、simplexml、zip |
| Web 服务 | Nginx/Apache + PHP-FPM，站点根目录指向 `backend/public` |

在仓库根目录执行：

```bash
php -v
php -m | grep -E 'bcmath|curl|gd|json|mbstring|mysqli|openssl|pdo_mysql|redis|SimpleXML|zip'
cd backend
php -r "require 'vendor/autoload.php'; echo 'autoload ok', PHP_EOL;"
```

如果 `vendor/` 不完整，使用锁文件安装依赖，不要在服务器执行 `composer update`：

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
```

## 三、部署代码

### PR 合并前测试

```bash
git fetch origin
git switch --create test/channel-attribution --track origin/feat/channel-attribution-foundation
```

如果本地已存在同名测试分支，先切换到该分支，再执行快进更新：

```bash
git switch test/channel-attribution
git pull --ff-only
```

### PR 合并后部署

```bash
git fetch origin
git switch develop
git pull --ff-only origin develop
```

确认插件文件存在：

```bash
test -f backend/modules/marketing/channel_attribution/plugin.json
```

## 四、检查配置与备份

确认 `backend/.env` 中的数据库、Redis、表前缀均指向测试环境：

```ini
[DATABASE]
HOSTNAME = 127.0.0.1
HOSTPORT = 3306
DATABASE = crmeb
USERNAME = crmeb
PASSWORD = 请使用实际密码
PREFIX = eb_

[CACHE]
DRIVER = redis
```

备份示例：

```bash
mkdir -p backup/manual
mysqldump --single-transaction --routines --triggers -h 127.0.0.1 -P 3306 -u crmeb -p crmeb > backup/manual/crmeb_before_channel_attribution.sql
cp backend/.env backup/manual/backend.env.before_channel_attribution
git rev-parse HEAD > backup/manual/git_commit_before_channel_attribution.txt
```

备份文件不得提交到 Git 仓库。

## 五、运行预检

```bash
cd backend
bash modules/marketing/channel_attribution/bin/validate.sh --with-database
```

预检内容包括：

- PHP 版本和扩展。
- Composer 自动加载。
- 模块 PHP 语法。
- 插件清单、架构和注册中心检查。
- 事件检查（当前 CRMEB 基线问题默认只警告）。
- 数据库连接和当前插件状态。

需要把事件检查失败视为阻断时：

```bash
STRICT_EVENT_CHECK=1 bash modules/marketing/channel_attribution/bin/validate.sh --with-database
```

## 六、安装插件

推荐由服务器命令行安装：

```bash
cd backend
php modules/marketing/channel_attribution/bin/manage.php status
php modules/marketing/channel_attribution/bin/manage.php install
php modules/marketing/channel_attribution/bin/manage.php status
```

安装成功后的状态应包含：

```json
{
  "key": "lsj_channel_attribution",
  "installed": true,
  "enabled": true
}
```

也可以通过后台接口安装。CRMEB 管理端令牌请求头名称为 `Authori-zation`：

```bash
base_url='https://你的测试域名'
admin_token='请填入临时管理员令牌'
curl -fsS -X POST "$base_url/adminapi/plugin/install" \
  -H "Authori-zation: Bearer $admin_token" \
  -H 'Content-Type: application/x-www-form-urlencoded' \
  --data 'plugin_key=lsj_channel_attribution'
```

不要把管理员令牌写入脚本、提交记录或聊天记录；使用完应清除当前终端变量。

## 七、数据库核对

将示例中的 `eb_` 替换为服务器实际表前缀：

```sql
SELECT module_key, module_name, version, status, enabled, install_time
FROM eb_module_install_log
WHERE module_key = 'lsj_channel_attribution';

SHOW TABLES LIKE 'eb_lsj_channel_attribution_%';
```

预期结果：

- 安装日志 `status=1`、`enabled=1`、`version=1.0.0`。
- 存在 `eb_lsj_channel_attribution_channel`。
- 存在 `eb_lsj_channel_attribution_code`。

## 八、接口冒烟测试

### 1. 新增测试渠道

```bash
curl -fsS -X POST "$base_url/adminapi/marketing/channel-attribution/channels" \
  -H "Authori-zation: Bearer $admin_token" \
  -H 'Content-Type: application/json' \
  --data '{"name":"联调测试渠道","code":"smoke_channel","type":"private","remark":"安装验证后删除","sort":0,"status":1}'
```

### 2. 查询渠道并记录渠道 ID

```bash
curl -fsS "$base_url/adminapi/marketing/channel-attribution/channels?keyword=smoke_channel" \
  -H "Authori-zation: Bearer $admin_token"
```

将返回的渠道 ID 写入 `channel_id`：

```bash
channel_id='请填写返回的渠道ID'
curl -fsS -X POST "$base_url/adminapi/marketing/channel-attribution/codes" \
  -H "Authori-zation: Bearer $admin_token" \
  -H 'Content-Type: application/json' \
  --data "{\"channel_id\":$channel_id,\"name\":\"联调测试入口\",\"code\":\"smoke_code_001\",\"landing_url\":\"/pages/index/index\",\"status\":1,\"expire_time\":0}"
```

### 3. 解析公开渠道码

```bash
curl -fsS "$base_url/api/channel-attribution/resolve/smoke_code_001"
```

预期返回包含：

- `code: smoke_code_001`
- `landing_url: /pages/index/index`
- `channel.code: smoke_channel`

### 4. 清理测试数据

先查询渠道码列表并记录渠道码 ID，然后按“先渠道码、后渠道”的顺序删除：

```bash
curl -fsS "$base_url/adminapi/marketing/channel-attribution/codes?keyword=smoke_code_001" \
  -H "Authori-zation: Bearer $admin_token"

code_id='请填写返回的渠道码ID'
curl -fsS -X DELETE "$base_url/adminapi/marketing/channel-attribution/codes/$code_id" \
  -H "Authori-zation: Bearer $admin_token"
curl -fsS -X DELETE "$base_url/adminapi/marketing/channel-attribution/channels/$channel_id" \
  -H "Authori-zation: Bearer $admin_token"
```

## 九、禁用、启用与回滚

禁用不会删除数据：

```bash
php modules/marketing/channel_attribution/bin/manage.php disable
php modules/marketing/channel_attribution/bin/manage.php enable
```

卸载会删除插件表，命令要求显式确认：

```bash
php modules/marketing/channel_attribution/bin/manage.php uninstall --yes
```

卸载后检查：

```sql
SELECT module_key, status, enabled, uninstall_time
FROM eb_module_install_log
WHERE module_key = 'lsj_channel_attribution';

SHOW TABLES LIKE 'eb_lsj_channel_attribution_%';
```

需要恢复时，先回到原代码版本，再导入第四节生成的数据库备份。不要手工删除核心菜单或安装日志。

## 十、故障排查

| 现象 | 检查项 |
| --- | --- |
| `插件不存在` | 当前分支是否包含插件目录；执行 `php think plugin:manifest-check` |
| 数据库连接失败 | `backend/.env` 的主机、端口、账号、密码、数据库名 |
| Redis 连接失败 | Redis 服务、密码、库编号和 PHP redis 扩展 |
| 后台接口 401 | 请求头必须是 `Authori-zation: Bearer <token>` |
| 后台接口 403 | 当前管理员角色是否拥有插件安装或渠道接口权限 |
| 客户端接口 404 | 插件是否 `status=1 AND enabled=1`；清理 `backend/runtime` 缓存 |
| 渠道码解析失败 | 渠道、渠道码是否启用；渠道码是否过期；code 是否完全一致 |
| 无法删除渠道 | 先删除该渠道下的渠道码 |

服务器验证结果应回填到 PR #1，至少包含服务器系统、PHP/MySQL/Redis 版本、安装结果和三类接口冒烟测试结果。
