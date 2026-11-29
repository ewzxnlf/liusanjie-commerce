<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution\controller\admin;

use app\adminapi\controller\AuthController;
use modules\marketing\channel_attribution\service\ChannelCodeServices;
use think\facade\App;

class ChannelCodeController extends AuthController
{
    /** @var ChannelCodeServices */
    protected $services;

    public function __construct(App $app, ChannelCodeServices $services)
    {
        parent::__construct($app);
        $this->services = $services;
    }

    public function index()
    {
        $where = $this->request->getMore([
            ['channel_id', 0],
            ['keyword', ''],
            ['status', ''],
        ]);
        return app('json')->success($this->services->getList($where));
    }

    public function save()
    {
        $data = $this->request->postMore($this->fields());
        $this->services->saveCode(0, $data);
        return app('json')->success('新增渠道码成功');
    }

    public function update(int $id)
    {
        $data = $this->request->postMore($this->fields());
        $this->services->saveCode($id, $data);
        return app('json')->success('编辑渠道码成功');
    }

    public function status(int $id)
    {
        [$status] = $this->request->postMore([['status', 0]], true);
        $this->services->setStatus($id, $status);
        return app('json')->success('修改渠道码状态成功');
    }

    public function delete(int $id)
    {
        $this->services->deleteCode($id);
        return app('json')->success('删除渠道码成功');
    }

    private function fields(): array
    {
        return [
            ['channel_id', 0],
            ['name', ''],
            ['code', ''],
            ['landing_url', ''],
            ['status', 1],
            ['expire_time', 0],
        ];
    }
}
