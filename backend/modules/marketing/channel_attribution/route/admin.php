<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

use modules\marketing\channel_attribution\controller\admin\ChannelCodeController;
use modules\marketing\channel_attribution\controller\admin\ChannelController;
use think\facade\Route;

Route::group('marketing/channel-attribution', function () {
    Route::get('channels', [ChannelController::class, 'index'])->option(['real_name' => '渠道列表']);
    Route::post('channels', [ChannelController::class, 'save'])->option(['real_name' => '新增渠道']);
    Route::put('channels/:id', [ChannelController::class, 'update'])->option(['real_name' => '编辑渠道']);
    Route::put('channels/:id/status', [ChannelController::class, 'status'])->option(['real_name' => '修改渠道状态']);
    Route::delete('channels/:id', [ChannelController::class, 'delete'])->option(['real_name' => '删除渠道']);

    Route::get('codes', [ChannelCodeController::class, 'index'])->option(['real_name' => '渠道码列表']);
    Route::post('codes', [ChannelCodeController::class, 'save'])->option(['real_name' => '新增渠道码']);
    Route::put('codes/:id', [ChannelCodeController::class, 'update'])->option(['real_name' => '编辑渠道码']);
    Route::put('codes/:id/status', [ChannelCodeController::class, 'status'])->option(['real_name' => '修改渠道码状态']);
    Route::delete('codes/:id', [ChannelCodeController::class, 'delete'])->option(['real_name' => '删除渠道码']);
})->middleware([
    \app\http\middleware\AllowOriginMiddleware::class,
    \app\adminapi\middleware\AdminAuthTokenMiddleware::class,
    \app\adminapi\middleware\AdminCheckRoleMiddleware::class,
    \app\adminapi\middleware\AdminLogMiddleware::class,
])->option(['mark' => 'marketing', 'mark_name' => '营销活动']);
