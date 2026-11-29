<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块命令行管理工具
// +----------------------------------------------------------------------
declare(strict_types=1);

use app\services\system\module\CreateModuleInstallLogTable;
use app\services\system\module\ModuleInstaller;
use think\App;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This tool is CLI only.\n");
    exit(1);
}

const PLUGIN_KEY = 'lsj_channel_attribution';
const ALLOWED_ACTIONS = ['status', 'install', 'enable', 'disable', 'uninstall'];

$action = strtolower((string)($argv[1] ?? 'status'));
if (!in_array($action, ALLOWED_ACTIONS, true)) {
    fwrite(STDERR, "Usage: php manage.php [status|install|enable|disable|uninstall] [--yes]\n");
    exit(2);
}
if ($action === 'uninstall' && !in_array('--yes', $argv, true)) {
    fwrite(STDERR, "Uninstall drops plugin tables. Re-run with --yes after backing up the database.\n");
    exit(2);
}

$backendPath = dirname(__DIR__, 4);
chdir($backendPath);
require $backendPath . '/vendor/autoload.php';

try {
    $app = new App($backendPath);
    $app->initialize();

    // Older installations may not have this lifecycle table yet.
    app()->make(CreateModuleInstallLogTable::class)->up();
    /** @var ModuleInstaller $manager */
    $manager = app()->make(ModuleInstaller::class);

    if ($action === 'status') {
        $item = null;
        foreach ($manager->getStatusList() as $candidate) {
            if (($candidate['key'] ?? '') === PLUGIN_KEY) {
                $item = $candidate;
                break;
            }
        }
        if ($item === null) {
            throw new RuntimeException('Plugin was not discovered: ' . PLUGIN_KEY);
        }
        $result = $item;
    } else {
        $result = $manager->{$action}(PLUGIN_KEY);
    }

    echo json_encode([
        'ok' => true,
        'action' => $action,
        'plugin_key' => PLUGIN_KEY,
        'result' => $result,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, json_encode([
        'ok' => false,
        'action' => $action,
        'plugin_key' => PLUGIN_KEY,
        'error' => $e->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
