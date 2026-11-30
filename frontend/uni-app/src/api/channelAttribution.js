import request from '@/utils/request.js';

/**
 * 解析私域渠道码。
 *
 * 服务端仅返回启用且未过期的渠道信息与站内落地页，该接口无需登录。
 */
export function resolveChannelCode(code) {
	return request.get(`channel-attribution/resolve/${encodeURIComponent(code)}`, {}, {
		noAuth: true,
	});
}
