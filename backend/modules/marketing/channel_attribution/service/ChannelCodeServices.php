<?php
// +----------------------------------------------------------------------
// | liusanjie-commerce 渠道归因模块
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace modules\marketing\channel_attribution\service;

use crmeb\basic\BaseService;
use crmeb\exceptions\AdminException;
use crmeb\exceptions\ApiException;
use modules\marketing\channel_attribution\dao\ChannelCodeDao;
use modules\marketing\channel_attribution\dao\ChannelDao;

class ChannelCodeServices extends BaseService
{
    protected $dao;

    public function __construct(ChannelCodeDao $dao)
    {
        $this->dao = $dao;
    }

    public function getList(array $where): array
    {
        [$page, $limit] = $this->getPageValue();
        $filters = [
            'channel_id' => (int)($where['channel_id'] ?? 0),
            'keyword' => trim((string)($where['keyword'] ?? '')),
            'status' => $where['status'] ?? '',
        ];
        $list = $this->dao->selectList(
            $filters,
            'id,channel_id,name,code,landing_url,status,expire_time,create_time,update_time',
            $page,
            $limit,
            'id desc',
            [],
            true
        )->toArray();
        $count = $this->dao->count($filters, true);
        return compact('list', 'count');
    }

    public function saveCode(int $id, array $data): bool
    {
        $payload = $this->normalize($data);
        if (!app()->make(ChannelDao::class)->be($payload['channel_id'])) {
            throw new AdminException('所属渠道不存在');
        }
        if ($this->dao->getDb()->where('code', $payload['code'])->when($id > 0, function ($query) use ($id) {
            $query->where('id', '<>', $id);
        })->count()) {
            throw new AdminException('渠道码已存在');
        }

        if ($id > 0) {
            if (!$this->dao->be($id)) {
                throw new AdminException('渠道码不存在');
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
            throw new AdminException('渠道码不存在');
        }
        return (bool)$this->dao->update($id, ['status' => $status, 'update_time' => time()]);
    }

    public function deleteCode(int $id): bool
    {
        if (!$this->dao->be($id)) {
            throw new AdminException('渠道码不存在');
        }
        return (bool)$this->dao->delete($id);
    }

    /**
     * 解析公开渠道码。此接口不落访问记录，避免在归因规则确定前产生错误数据。
     */
    public function resolve(string $code): array
    {
        $code = strtolower(trim($code));
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{3,63}$/', $code)) {
            throw new ApiException('渠道码无效');
        }
        $info = $this->dao->getOne(['code' => $code, 'status' => 1]);
        if (!$info || ((int)$info['expire_time'] > 0 && (int)$info['expire_time'] <= time())) {
            throw new ApiException('渠道码不存在或已失效');
        }
        $channel = app()->make(ChannelDao::class)->getOne(['id' => (int)$info['channel_id'], 'status' => 1]);
        if (!$channel) {
            throw new ApiException('渠道已停用');
        }
        return [
            'code' => (string)$info['code'],
            'name' => (string)$info['name'],
            'landing_url' => (string)$info['landing_url'],
            'expire_time' => (int)$info['expire_time'],
            'channel' => [
                'code' => (string)$channel['code'],
                'name' => (string)$channel['name'],
                'type' => (string)$channel['type'],
            ],
        ];
    }

    private function normalize(array $data): array
    {
        $channelId = $this->integerValue($data['channel_id'] ?? 0, '所属渠道', 1, 4294967295);
        $name = trim((string)($data['name'] ?? ''));
        $code = strtolower(trim((string)($data['code'] ?? '')));
        $landingUrl = trim((string)($data['landing_url'] ?? ''));
        $status = $this->integerValue($data['status'] ?? 1, '状态', 0, 1);
        $expireTime = $this->integerValue($data['expire_time'] ?? 0, '过期时间', 0, 4294967295);
        if ($name === '' || mb_strlen($name) > 64) {
            throw new AdminException('渠道码名称不能为空且不能超过64个字符');
        }
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{3,63}$/', $code)) {
            throw new AdminException('渠道码须为4至64位小写字母、数字、下划线或短横线');
        }
        if ($landingUrl !== '' && (
            !str_starts_with($landingUrl, '/')
            || str_starts_with($landingUrl, '//')
            || preg_match('/[\\x00-\\x1F\\x7F\\\\]/', $landingUrl)
        )) {
            throw new AdminException('落地页仅支持以单个斜杠开头的站内路径');
        }
        if (mb_strlen($landingUrl) > 255) {
            throw new AdminException('落地页路径不能超过255个字符');
        }
        return [
            'channel_id' => $channelId,
            'name' => $name,
            'code' => $code,
            'landing_url' => $landingUrl,
            'status' => $status,
            'expire_time' => $expireTime,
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
