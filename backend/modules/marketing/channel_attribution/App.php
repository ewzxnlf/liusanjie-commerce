<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution;

use think\App as ThinkApp;

/**
 * 渠道归因模块注册入口。
 */
class App
{
    public static function register(ThinkApp $app): void
    {
    }

    public static function boot(ThinkApp $app): void
    {
        $eventFile = __DIR__ . '/event.php';
        if (is_file($eventFile)) {
            $event = include $eventFile;
            if (is_array($event)) {
                $app->loadEvent($event);
            }
        }
    }
}
