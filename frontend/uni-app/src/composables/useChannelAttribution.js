import { resolveChannelCode } from '@/api/channelAttribution.js';

const CHANNEL_CACHE_KEY = 'LSJ_CHANNEL_ATTRIBUTION';
const handledCodes = new Set();

function getCodeFromUrl(rawUrl) {
	if (!rawUrl) return '';
	const matched = String(rawUrl).match(/[?&](?:channel_code|channelCode)=([^&#]+)/);
	return matched ? decodeURIComponent(matched[1]) : '';
}

function getEntryCode(options) {
	const query = options?.query || {};
	if (query.channel_code || query.channelCode) {
		return query.channel_code || query.channelCode;
	}

	// #ifdef APP-PLUS
	const schemeArguments = typeof plus !== 'undefined' ? plus.runtime.arguments : '';
	const schemeCode = getCodeFromUrl(schemeArguments);
	if (schemeCode) return schemeCode;
	// #endif

	if (!query.scene) return '';
	const scene = decodeURIComponent(query.scene);
	const matched = scene.match(/(?:^|[?&])channel_code=([^&]+)/);
	return matched ? decodeURIComponent(matched[1]) : '';
}

/**
 * 处理 H5、App 与小程序的私域渠道入口。
 *
 * 当前阶段只解析、缓存渠道并跳转站内落地页；用户/订单自动归因待服务端
 * 提供写入契约后再接入，避免客户端单方面制造不可核验的归因数据。
 */
export function resolveEntryChannel(options) {
	const code = String(getEntryCode(options) || '').trim();
	if (!code || handledCodes.has(code)) return Promise.resolve(null);

	handledCodes.add(code);
	return resolveChannelCode(code)
		.then((res) => {
			const channelData = res.data;
			uni.setStorageSync(CHANNEL_CACHE_KEY, channelData);

			const landingUrl = channelData?.landing_url;
			if (landingUrl && landingUrl.startsWith('/')) {
				const targetUrl = landingUrl === '/' ? '/pages/index/index' : landingUrl;
				uni.reLaunch({ url: targetUrl });
			}
			return channelData;
		})
		.catch(() => null);
}

export function getCachedChannelAttribution() {
	return uni.getStorageSync(CHANNEL_CACHE_KEY) || null;
}
