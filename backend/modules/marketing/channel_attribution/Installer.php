<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution;

use crmeb\module\BaseModuleInstaller;

/**
 * 渠道归因模块安装器。
 */
class Installer extends BaseModuleInstaller
{
    public function getKey(): string
    {
        return 'lsj_channel_attribution';
    }

    public function getName(): string
    {
        return '渠道归因';
    }

    public function getType(): string
    {
        return 'marketing';
    }

    protected function getVersion(): string
    {
        return '1.0.0';
    }

    protected function runMigrate(): void
    {
        if (!$this->hasTable('lsj_channel_attribution_channel')) {
            $this->exec("CREATE TABLE IF NOT EXISTS `{$this->table('lsj_channel_attribution_channel')}` (
                `id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '渠道ID',
                `name` varchar(64) NOT NULL DEFAULT '' COMMENT '渠道名称',
                `code` varchar(32) NOT NULL DEFAULT '' COMMENT '渠道标识',
                `type` varchar(32) NOT NULL DEFAULT 'private' COMMENT '渠道类型',
                `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
                `sort` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
                `status` tinyint(1) unsigned NOT NULL DEFAULT '1' COMMENT '状态：0停用，1启用',
                `create_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
                `update_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_code` (`code`),
                KEY `idx_status_sort` (`status`,`sort`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$this->charset} COLLATE={$this->collation} COMMENT='私域渠道表';");
        }

        if (!$this->hasTable('lsj_channel_attribution_code')) {
            $this->exec("CREATE TABLE IF NOT EXISTS `{$this->table('lsj_channel_attribution_code')}` (
                `id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '渠道码ID',
                `channel_id` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
                `name` varchar(64) NOT NULL DEFAULT '' COMMENT '渠道码名称',
                `code` varchar(64) NOT NULL DEFAULT '' COMMENT '公开渠道码',
                `landing_url` varchar(255) NOT NULL DEFAULT '' COMMENT '站内落地页路径',
                `status` tinyint(1) unsigned NOT NULL DEFAULT '1' COMMENT '状态：0停用，1启用',
                `expire_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '过期时间，0永久',
                `create_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '创建时间',
                `update_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '更新时间',
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_code` (`code`),
                KEY `idx_channel_status` (`channel_id`,`status`),
                KEY `idx_expire_time` (`expire_time`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$this->charset} COLLATE={$this->collation} COMMENT='私域渠道码表';");
        }
    }

    protected function rollbackMigrate(): void
    {
        $this->exec("DROP TABLE IF EXISTS `{$this->table('lsj_channel_attribution_code')}`;");
        $this->exec("DROP TABLE IF EXISTS `{$this->table('lsj_channel_attribution_channel')}`;");
    }

    protected function getMenuConfig(): array
    {
        return [
            [
                'key' => 'root',
                'parent_key' => 'core:admin-marketing',
                'menu_name' => '渠道归因',
                'controller' => '',
                'sort' => 0,
                'is_show' => 0,
                'access' => 1,
                'auth_type' => 1,
                'unique_auth' => 'admin-marketing-channel-attribution',
                'menu_path' => '',
            ],
            ...$this->permissionMenus(),
        ];
    }

    /**
     * 服务端接口权限。客户端页面完成前不展示菜单入口。
     */
    private function permissionMenus(): array
    {
        $definitions = [
            ['渠道列表', 'channels', 'GET', 'channel-list'],
            ['新增渠道', 'channels', 'POST', 'channel-create'],
            ['编辑渠道', 'channels/<id>', 'PUT', 'channel-update'],
            ['修改渠道状态', 'channels/<id>/status', 'PUT', 'channel-status'],
            ['删除渠道', 'channels/<id>', 'DELETE', 'channel-delete'],
            ['渠道码列表', 'codes', 'GET', 'code-list'],
            ['新增渠道码', 'codes', 'POST', 'code-create'],
            ['编辑渠道码', 'codes/<id>', 'PUT', 'code-update'],
            ['修改渠道码状态', 'codes/<id>/status', 'PUT', 'code-status'],
            ['删除渠道码', 'codes/<id>', 'DELETE', 'code-delete'],
        ];
        $menus = [];
        foreach ($definitions as [$name, $path, $method, $auth]) {
            $menus[] = [
                'parent_key' => 'module:marketing:channel_attribution:menu:root',
                'menu_name' => $name,
                'controller' => 'ChannelAttribution',
                'action' => $auth,
                'api_url' => 'marketing/channel-attribution/' . $path,
                'methods' => $method,
                'auth_type' => 2,
                'unique_auth' => 'marketing-channel-attribution-' . $auth,
                'is_show' => 0,
                'access' => 1,
            ];
        }
        return $menus;
    }
}
