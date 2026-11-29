<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution\service;

use crmeb\basic\BaseService;
use crmeb\exceptions\AdminException;
use modules\marketing\channel_attribution\dao\ChannelCodeDao;
use modules\marketing\channel_attribution\dao\ChannelDao;

class ChannelServices extends BaseService
{
    protected $dao;

    public function __construct(ChannelDao $dao)
    {
        $this->dao = $dao;
    }

    public function getList(array $where): array
    {
        [$page, $limit] = $this->getPageValue();
        $filters = [
            'keyword' => trim((string)($where['keyword'] ?? '')),
            'status' => $where['status'] ?? '',
        ];
        $list = $this->dao->selectList(
            $filters,
            'id,name,code,type,remark,sort,status,create_time,update_time',
            $page,
            $limit,
            'sort desc,id desc',
            [],
            true
        )->toArray();
        $count = $this->dao->count($filters, true);
        return compact('list', 'count');
    }

    public function saveChannel(int $id, array $data): bool
    {
        $payload = $this->normalize($data);
        if ($this->dao->getDb()->where('code', $payload['code'])->when($id > 0, function ($query) use ($id) {
            $query->where('id', '<>', $id);
        })->count()) {
            throw new AdminException('渠道标识已存在');
        }

        if ($id > 0) {
            if (!$this->dao->be($id)) {
                throw new AdminException('渠道不存在');
            }
            $payload['update_time'] = time();
            return (bool)$this->dao->update($id, $payload);
        }

        $payload['create_time'] = time();
        $payload['update_time'] = time();
        return (bool)$this->dao->save($payload);
    }

    public function setStatus(int $id, $status): bool
    {
        $status = $this->integerValue($status, '状态', 0, 1);
        if (!$this->dao->be($id)) {
            throw new AdminException('渠道不存在');
        }
        return (bool)$this->dao->update($id, ['status' => $status, 'update_time' => time()]);
    }

    public function deleteChannel(int $id): bool
    {
        if (!$this->dao->be($id)) {
            throw new AdminException('渠道不存在');
        }
        if (app()->make(ChannelCodeDao::class)->count(['channel_id' => $id], false) > 0) {
            throw new AdminException('请先删除该渠道下的渠道码');
        }
        return (bool)$this->dao->delete($id);
    }

    private function normalize(array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $code = strtolower(trim((string)($data['code'] ?? '')));
        $type = strtolower(trim((string)($data['type'] ?? 'private')));
        $status = $this->integerValue($data['status'] ?? 1, '状态', 0, 1);
        $sort = $this->integerValue($data['sort'] ?? 0, '排序值', 0, 999999);
        if ($name === '' || mb_strlen($name) > 64) {
            throw new AdminException('渠道名称不能为空且不能超过64个字符');
        }
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,31}$/', $code)) {
            throw new AdminException('渠道标识须为2至32位小写字母、数字、下划线或短横线');
        }
        if (!preg_match('/^[a-z][a-z0-9_-]{1,31}$/', $type)) {
            throw new AdminException('渠道类型格式错误');
        }
        return [
            'name' => $name,
            'code' => $code,
            'type' => $type,
            'remark' => mb_substr(trim((string)($data['remark'] ?? '')), 0, 255),
            'sort' => $sort,
            'status' => $status,
        ];
    }

    private function integerValue($value, string $label, int $minimum, int $maximum): int
    {
        if (!is_int($value) && (!is_string($value) || !ctype_digit($value))) {
            throw new AdminException($label . '必须为整数');
        }
        $digits = ltrim((string)$value, '0');
        $digits = $digits === '' ? '0' : $digits;
        $maximumText = (string)$maximum;
        if (strlen($digits) > strlen($maximumText)
            || (strlen($digits) === strlen($maximumText) && strcmp($digits, $maximumText) > 0)
            || (int)$value < $minimum) {
            throw new AdminException($label . '超出允许范围');
        }
        return (int)$value;
    }
}
