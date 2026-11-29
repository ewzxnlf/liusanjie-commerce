<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution\controller\admin;

use app\adminapi\controller\AuthController;
use modules\marketing\channel_attribution\service\ChannelServices;
use think\facade\App;

class ChannelController extends AuthController
{
    /** @var ChannelServices */
    protected $services;

    public function __construct(App $app, ChannelServices $services)
    {
        parent::__construct($app);
        $this->services = $services;
    }

    public function index()
    {
        $where = $this->request->getMore([
            ['keyword', ''],
            ['status', ''],
        ]);
        return app('json')->success($this->services->getList($where));
    }

    public function save()
    {
        $data = $this->request->postMore($this->fields());
        $this->services->saveChannel(0, $data);
        return app('json')->success('新增渠道成功');
    }

    public function update(int $id)
    {
        $data = $this->request->postMore($this->fields());
        $this->services->saveChannel($id, $data);
        return app('json')->success('编辑渠道成功');
    }

    public function status(int $id)
    {
        [$status] = $this->request->postMore([['status', 0]], true);
        $this->services->setStatus($id, $status);
        return app('json')->success('修改渠道状态成功');
    }

    public function delete(int $id)
    {
        $this->services->deleteChannel($id);
        return app('json')->success('删除渠道成功');
    }

    private function fields(): array
    {
        return [
            ['name', ''],
            ['code', ''],
            ['type', 'private'],
            ['remark', ''],
            ['sort', 0],
            ['status', 1],
        ];
    }
}
