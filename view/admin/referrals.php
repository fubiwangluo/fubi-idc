<?php
/**
 * 后台 · 推介记录。
 *
 * @var array  $rows
 * @var array  $stats
 * @var string $q
 * @var array  $withdrawals
 */
?>
<?php include __DIR__ . '/partials/marketing-tabs.php'; ?>

<div class="admin-stats">
	<div class="admin-stat">
		<span class="admin-stat__icon"><i class="bi bi-cash-coin"></i></span>
		<div>
			<div class="admin-stat__label">累计佣金</div>
			<div class="admin-stat__value">&yen;<?php echo e( number_format( (float) $stats['total_commission'], 2 ) ); ?></div>
		</div>
	</div>
	<div class="admin-stat admin-stat--orange">
		<span class="admin-stat__icon"><i class="bi bi-graph-up-arrow"></i></span>
		<div>
			<div class="admin-stat__label">本月佣金</div>
			<div class="admin-stat__value">&yen;<?php echo e( number_format( (float) $stats['month_commission'], 2 ) ); ?></div>
		</div>
	</div>
	<div class="admin-stat admin-stat--green">
		<span class="admin-stat__icon"><i class="bi bi-people"></i></span>
		<div>
			<div class="admin-stat__label">邀请用户</div>
			<div class="admin-stat__value"><?php echo (int) $stats['invitee_count']; ?></div>
		</div>
	</div>
	<div class="admin-stat admin-stat--red">
		<span class="admin-stat__icon"><i class="bi bi-receipt-cutoff"></i></span>
		<div>
			<div class="admin-stat__label">推介记录</div>
			<div class="admin-stat__value"><?php echo (int) $stats['record_count']; ?></div>
		</div>
	</div>
</div>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">推介记录</h2>
			<p class="admin-card__desc">被邀请人支付账单后，按设置比例把佣金计入邀请人余额。共 <?php echo (int) $stats['referrer_count']; ?> 位邀请人参与。</p>
		</div>
	</div>

	<form class="admin-filter mb-3" method="get" action="<?php echo fubi_url( 'admin/referrals' ); ?>">
		<input class="form-control" type="search" name="q" value="<?php echo e( $q ); ?>" placeholder="搜索邀请人 / 被邀请人邮箱或名称">
		<button class="btn btn-primary" type="submit">搜索</button>
		<a class="btn btn-light" href="<?php echo fubi_url( 'admin/referrals' ); ?>">重置</a>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">暂无推介记录。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>邀请人</th><th>被邀请人</th><th>账单</th><th>订单金额</th><th>比例</th><th>佣金</th><th>状态</th><th>时间</th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td>
								<div><?php echo e( $row['referrer_name'] ?: ( '#' . (int) $row['referrer_id'] ) ); ?></div>
								<div class="small text-muted"><?php echo e( $row['referrer_email'] ); ?></div>
							</td>
							<td>
								<div><?php echo e( $row['invitee_name'] ?: ( '#' . (int) $row['invitee_id'] ) ); ?></div>
								<div class="small text-muted"><?php echo e( $row['invitee_email'] ); ?></div>
							</td>
							<td class="text-muted"><?php echo e( $row['invoice_number'] ?: $row['description'] ); ?></td>
							<td>&yen;<?php echo e( number_format( (float) $row['amount'], 2 ) ); ?></td>
							<td class="text-muted"><?php echo e( rtrim( rtrim( number_format( (float) $row['rate'], 2 ), '0' ), '.' ) ); ?>%</td>
							<td><span class="badge text-bg-success">+&yen;<?php echo e( number_format( (float) $row['commission'], 2 ) ); ?></span></td>
							<td>
								<?php $rs = array( 'credited' => '已结算', 'pending' => '待结算', 'cancelled' => '已取消', 'reversed' => '已冲回' ); ?>
								<span class="badge text-bg-<?php echo 'credited' === $row['status'] ? 'success' : ( 'pending' === $row['status'] ? 'warning' : 'secondary' ); ?>"><?php echo e( $rs[ $row['status'] ] ?? $row['status'] ); ?></span>
							</td>
							<td class="text-muted"><?php echo e( $row['created_at'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">佣金排行</h2>
			<p class="admin-card__desc">累计佣金最高的邀请人。</p>
		</div>
	</div>
	<?php if ( empty( $stats['top'] ) ) : ?>
		<p class="text-muted small mb-0">暂无数据。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>#</th><th>邀请人</th><th>记录数</th><th>累计佣金</th></tr></thead>
				<tbody>
					<?php foreach ( $stats['top'] as $i => $top ) : ?>
						<tr>
							<td class="text-muted"><?php echo $i + 1; ?></td>
							<td>
								<div><?php echo e( $top['display_name'] ?: ( '#' . (int) $top['referrer_id'] ) ); ?></div>
								<div class="small text-muted"><?php echo e( $top['email'] ); ?></div>
							</td>
							<td><?php echo (int) $top['record_count']; ?></td>
							<td>&yen;<?php echo e( number_format( (float) $top['commission'], 2 ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">提现申请</h2>
			<p class="admin-card__desc">审核通过后请按收款账号线下打款；驳回会自动把金额退回客户余额。</p>
		</div>
	</div>
	<?php if ( empty( $withdrawals ) ) : ?>
		<p class="text-muted small mb-0">暂无提现申请。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>客户</th><th>金额</th><th>方式</th><th>收款账号</th><th>状态</th><th>申请时间</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $withdrawals as $w ) : ?>
						<?php $wm = array( 'pending' => '待审核', 'approved' => '已通过', 'rejected' => '已驳回' ); ?>
						<tr>
							<td>
								<div><?php echo e( $w['display_name'] ?: ( '#' . (int) $w['user_id'] ) ); ?></div>
								<div class="small text-muted"><?php echo e( $w['email'] ); ?></div>
							</td>
							<td>&yen;<?php echo e( number_format( (float) $w['amount'], 2 ) ); ?></td>
							<td><?php echo e( array( 'alipay' => '支付宝', 'wechat' => '微信', 'bank' => '银行卡' )[ $w['method'] ] ?? $w['method'] ); ?></td>
							<td class="text-muted"><?php echo e( $w['account'] ); ?></td>
							<td><span class="badge text-bg-<?php echo 'approved' === $w['status'] ? 'success' : ( 'rejected' === $w['status'] ? 'danger' : 'warning' ); ?>"><?php echo e( $wm[ $w['status'] ] ?? $w['status'] ); ?></span></td>
							<td class="text-muted"><?php echo e( $w['created_at'] ); ?></td>
							<td>
								<?php if ( 'pending' === $w['status'] && admin_can( 'referral.withdraw' ) ) : ?>
									<div class="d-flex flex-wrap gap-1">
										<form method="post" action="<?php echo fubi_url( 'admin/referral-withdrawals/' . (int) $w['id'] . '/review' ); ?>" onsubmit="return confirm('确认已打款并标记通过？');">
											<?php echo admin_csrf_field(); ?>
											<input type="hidden" name="decision" value="approved">
											<input type="hidden" name="note" value="已线下打款">
											<button class="btn btn-sm btn-primary" type="submit">通过</button>
										</form>
										<form method="post" action="<?php echo fubi_url( 'admin/referral-withdrawals/' . (int) $w['id'] . '/review' ); ?>" onsubmit="return confirm('确认驳回并退回余额？');">
											<?php echo admin_csrf_field(); ?>
											<input type="hidden" name="decision" value="rejected">
											<input type="hidden" name="note" value="审核驳回">
											<button class="btn btn-sm btn-light" type="submit">驳回</button>
										</form>
									</div>
								<?php else : ?>
									<span class="text-muted">—</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
