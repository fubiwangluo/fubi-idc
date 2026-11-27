<?php
/**
 * 后台 · 新建 / 编辑优惠码。
 *
 * @var array|null $coupon
 */
$isEdit = !empty( $coupon );
$ids = [];
if ( $isEdit ) {
	$raw = json_decode( (string) ( $coupon['product_ids'] ?? '' ), true );
	if ( is_array( $raw ) ) {
		$ids = array_map( 'intval', $raw );
	}
}
$productIds = implode( ',', array_filter( $ids ) );
$selectedCycles = [];
if ( $isEdit ) {
	$rawCycles = json_decode( (string) ( $coupon['cycles'] ?? '' ), true );
	if ( is_array( $rawCycles ) ) {
		$selectedCycles = array_map( 'strval', $rawCycles );
	}
}
$fmtTime = static function ( $value ) : string {
	$ts = $value ? strtotime( (string) $value ) : false;
	return $ts ? date( 'Y-m-d\TH:i', $ts ) : '';
};
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title"><?php echo $isEdit ? '编辑优惠码' : '新建优惠码'; ?></h2>
			<p class="admin-card__desc">优惠码在购物车结算时使用，服务端会再次校验有效期、次数和适用商品。</p>
		</div>
		<a class="btn btn-light btn-sm" href="<?php echo fubi_url( 'admin/coupons' ); ?>">返回列表</a>
	</div>

	<form method="post" action="<?php echo $isEdit ? fubi_url( 'admin/coupons/' . (int) $coupon['id'] . '/edit' ) : fubi_url( 'admin/coupons/create' ); ?>">
		<?php echo admin_csrf_field(); ?>
		<div class="row g-3">
			<div class="col-md-4">
				<label class="form-label" for="code">优惠码</label>
				<input class="form-control" id="code" name="code" value="<?php echo e( $isEdit ? $coupon['code'] : '' ); ?>" placeholder="例如 NEW2026" required>
				<div class="form-text">2-40 位字母、数字、下划线或短横线，不区分大小写。</div>
			</div>
			<div class="col-md-8">
				<label class="form-label" for="name">名称 / 说明</label>
				<input class="form-control" id="name" name="name" value="<?php echo e( $isEdit ? $coupon['name'] : '' ); ?>" placeholder="例如 新用户首单优惠" maxlength="100">
			</div>

			<div class="col-md-3">
				<label class="form-label" for="type">优惠类型</label>
				<select class="form-select" id="type" name="type">
					<option value="fixed"<?php echo $isEdit && 'fixed' === $coupon['type'] ? ' selected' : ''; ?>>固定金额</option>
					<option value="percent"<?php echo $isEdit && 'percent' === $coupon['type'] ? ' selected' : ''; ?>>百分比折扣</option>
				</select>
			</div>
			<div class="col-md-3">
				<label class="form-label" for="value">优惠值</label>
				<input class="form-control" id="value" name="value" type="number" min="0.01" step="0.01" value="<?php echo e( $isEdit ? $coupon['value'] : '10.00' ); ?>" required>
				<div class="form-text">固定金额填元，百分比填 1-100。</div>
			</div>
			<div class="col-md-3">
				<label class="form-label" for="min_amount">最低订单金额</label>
				<input class="form-control" id="min_amount" name="min_amount" type="number" min="0" step="0.01" value="<?php echo e( $isEdit ? $coupon['min_amount'] : '0.00' ); ?>">
			</div>
			<div class="col-md-3">
				<label class="form-label" for="max_discount">百分比最多减</label>
				<input class="form-control" id="max_discount" name="max_discount" type="number" min="0" step="0.01" value="<?php echo e( $isEdit ? $coupon['max_discount'] : '0.00' ); ?>">
				<div class="form-text">仅百分比折扣生效，0 表示不限制。</div>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="renew_mode">续费价格</label>
				<select class="form-select" id="renew_mode" name="renew_mode">
					<option value="original"<?php echo ! $isEdit || 'original' === $coupon['renew_mode'] ? ' selected' : ''; ?>>续费按原价</option>
					<option value="same"<?php echo $isEdit && 'same' === $coupon['renew_mode'] ? ' selected' : ''; ?>>续费与首购同价（折后价）</option>
				</select>
				<div class="form-text">只影响使用该优惠码的新购订单后续续费价格。</div>
			</div>

			<div class="col-md-3">
				<label class="form-label" for="total_limit">总使用次数上限</label>
				<input class="form-control" id="total_limit" name="total_limit" type="number" min="0" value="<?php echo e( $isEdit ? $coupon['total_limit'] : '0' ); ?>">
				<div class="form-text">0 表示不限制。</div>
			</div>
			<div class="col-md-3">
				<label class="form-label" for="per_user_limit">每用户可用次数</label>
				<input class="form-control" id="per_user_limit" name="per_user_limit" type="number" min="0" value="<?php echo e( $isEdit ? $coupon['per_user_limit'] : '1' ); ?>">
			</div>
			<div class="col-md-3">
				<label class="form-label" for="starts_at">开始时间</label>
				<input class="form-control" id="starts_at" name="starts_at" type="datetime-local" value="<?php echo e( $fmtTime( $isEdit ? $coupon['starts_at'] : '' ) ); ?>">
			</div>
			<div class="col-md-3">
				<label class="form-label" for="ends_at">结束时间</label>
				<input class="form-control" id="ends_at" name="ends_at" type="datetime-local" value="<?php echo e( $fmtTime( $isEdit ? $coupon['ends_at'] : '' ) ); ?>">
			</div>

			<div class="col-md-8">
				<label class="form-label" for="product_ids">适用商品 ID</label>
				<input class="form-control" id="product_ids" name="product_ids" value="<?php echo e( $productIds ); ?>" placeholder="留空表示全部商品，多个用逗号分隔">
				<div class="form-text">填写商品 ID 后，订单内所有商品都必须在列表中才能使用。</div>
			</div>
			<div class="col-md-12">
				<label class="form-label">适用计费周期</label>
				<div class="d-flex flex-wrap gap-3">
					<?php foreach ( cycles() as $cycleKey => $cycleMeta ) : ?>
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="cycles[]" value="<?php echo e( $cycleKey ); ?>" id="cycle_<?php echo e( $cycleKey ); ?>" <?php echo in_array( $cycleKey, $selectedCycles, true ) ? 'checked' : ''; ?>>
							<label class="form-check-label" for="cycle_<?php echo e( $cycleKey ); ?>"><?php echo e( $cycleMeta[0] ); ?></label>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="form-text">不勾选表示全部周期；勾选后，订单内所有商品的周期都必须在所选周期内才能使用。</div>
			</div>

			<div class="col-md-4">
				<label class="form-label">状态</label>
				<div class="form-check form-switch" style="padding-top:6px">
					<input class="form-check-input" type="checkbox" role="switch" name="status" value="1" id="status" <?php echo ! $isEdit || (int) $coupon['status'] === 1 ? 'checked' : ''; ?>>
					<label class="form-check-label" for="status">启用该优惠码</label>
				</div>
			</div>
		</div>

		<div class="mt-4 d-flex gap-2">
			<button class="btn btn-primary" type="submit"><?php echo $isEdit ? '保存修改' : '创建优惠码'; ?></button>
			<a class="btn btn-light" href="<?php echo fubi_url( 'admin/coupons' ); ?>">取消</a>
		</div>
	</form>
</div>
