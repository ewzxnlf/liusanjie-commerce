<template>
	<view class="lsj-trust-bar">
		<view v-for="item in items" :key="item" class="lsj-trust-bar__item">
			<text class="lsj-trust-bar__check">✓</text>
			<text>{{ $t(item) }}</text>
		</view>
	</view>
</template>

<script setup>
defineOptions({ name: 'LsjTrustBar' });

defineProps({
	items: {
		type: Array,
		default: () => ['正品保障', '精选好物', '售后无忧'],
	},
});
</script>

<style scoped lang="scss">
.lsj-trust-bar {
	display: flex;
	align-items: center;
	justify-content: space-between;
	height: 76rpx;
	padding: 0 28rpx;
	color: #7a4a36;
	font-size: 22rpx;
	background: linear-gradient(90deg, #fff7ed 0%, #fff1e8 100%);
	border-bottom: 1rpx solid rgba(190, 72, 34, 0.08);
}

.lsj-trust-bar__item {
	display: flex;
	align-items: center;
	white-space: nowrap;
}

.lsj-trust-bar__check {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 26rpx;
	height: 26rpx;
	margin-right: 8rpx;
	color: #fff;
	font-size: 18rpx;
	font-weight: 700;
	line-height: 1;
	background: var(--view-theme, #e93323);
	border-radius: 50%;
}
</style>
