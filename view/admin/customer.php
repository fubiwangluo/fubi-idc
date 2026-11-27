<?php
/**
 * 后台 · 客户详情。
 *
 * @var array $user
 * @var array|null $referrer
 * @var array $services
 * @var array $orders
 * @var array $invoices
 * @var array $tickets
 * @var array $credits
 * @var int   $invitee_count
 * @var float $commission
 * @var array $reseller_levels
 */
$name = $user['display_name'] ?: ( $user['email'] ?: ( '#' . (int) $user['id'] ) );
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title"><?php echo e( $name ); ?></h2>
			<p class="admin-card__desc">
				<?php echo e( $user['email'] ?: '未绑定邮箱' ); ?>
				<?php if ( ! empty( $user['phone'] ) ) : ?> · <?php echo e( $user['phone'] ); ?><?php endif; ?>
				· 注册于 <?php echo e( $user['created_at'] ); ?>
				<?php if ( $referrer ) : ?> · 邀请人：<?php echo e( $referrer['display_name'] ?: $referrer['email'] ); ?><?php endif; ?>
			</p>
		</div>
		<div class="d-flex flex-wrap align-items-center gap-2">
			<form class="d-flex align-items-center gap-2" method="post" action="<?php echo fubi_url( 'admin/customers/' . (int) $user['id'] . '/level' ); ?>">
				<?php echo admin_csrf_field(); ?>
				<label class="text-muted small mb-0" for="customer_level">代理等级</label>
				<select class="form-select form-select-sm" id="customer_level" name="reseller_level_id" style="width:150px">
					<option value="0">普通客户</option>
					<?php foreach ( ( $reseller_levels ?? [] ) as $level ) : ?>
						<option value="<?php echo (int) $level['id']; ?>"<?php echo (int) $user['reseller_level_id'] === (int) $level['id'] ? ' selected' : ''; ?>><?php echo e( $level['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="btn btn-sm btn-primary" type="submit">保存</button>
			</form>
			<a class="btn btn-light btn-sm" href="<?php echo fubi_url( 'admin/customers' ); ?>">返回客户列表</a>
		</div>
	</div>
</div>

<div class="admin-stats">
	<div class="admin-stat admin-stat--green"><span class="admin-stat__icon"><i class="bi bi-wallet2"></i></span><div><div class="admin-stat__label">账户余额</div><div class="admin-stat__value">¥<?php echo e( number_format( (float) $user['balance'], 2 ) ); ?></div></div></div>
	<div class="admin-stat"><span class="admin-stat__icon"><i class="bi bi-server"></i></span><div><div class="admin-stat__label">服务数</div><div class="admin-stat__value"><?php echo count( $services ); ?></div></div></div>
	<div class="admin-stat admin-stat--orange"><span class="admin-stat__icon"><i class="bi bi-receipt"></i></span><div><div class="admin-stat__label">账单数</div><div class="admin-stat__value"><?php echo count( $invoices ); ?></div></div></div>
	<div class="admin-stat admin-stat--red"><span class="admin-stat__icon"><i class="bi bi-people"></i></span><div><div class="admin-stat__label">邀请人数</div><div class="admin-stat__value"><?php echo (int) $invitee_count; ?></div></div></div>
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">服务</h2></div>
	<?php if ( empty( $services ) ) : ?><p class="text-muted small mb-0">暂无服务。</p><?php else : ?>
		<div class="table-wrap"><table class="table table-hover align-middle">
			<thead><tr><th>ID</th><th>名称</th><th>状态</th><th>到期时间</th><th>金额</th></tr></thead>
			<tbody><?php foreach ( $services as $s ) : ?>
				<tr>
					<td class="text-muted">#<?php echo (int) $s['id']; ?></td>
					<td><?php echo e( $s['name'] ); ?></td>
					<td><span class="badge text-bg-<?php echo e( admin_status_class( $s['status'] ) ); ?>"><?php echo e( status_label( $s['status'] ) ); ?></span></td>
					<td class="text-muted"><?php echo e( $s['due_at'] ?: '—' ); ?></td>
					<td>¥<?php echo e( number_format( (float) $s['amount'], 2 ) ); ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">最近账单</h2></div>
	<?php if ( empty( $invoices ) ) : ?><p class="text-muted small mb-0">暂无账单。</p><?php else : ?>
		<div class="table-wrap"><table class="table table-hover align-middle">
			<thead><tr><th>账单号</th><th>金额</th><th>状态</th><th>支付方式</th><th>创建时间</th></tr></thead>
			<tbody><?php foreach ( $invoices as $i ) : ?>
				<tr>
					<td><a href="<?php echo fubi_url( 'admin/invoices/' . (int) $i['id'] ); ?>"><?php echo e( $i['number'] ); ?></a></td>
					<td>¥<?php echo e( number_format( (float) $i['total'], 2 ) ); ?></td>
					<td><span class="badge text-bg-<?php echo e( admin_status_class( $i['status'] ) ); ?>"><?php echo e( status_label( $i['status'] ) ); ?></span></td>
					<td><?php echo e( $i['gateway'] ?: '—' ); ?></td>
					<td class="text-muted"><?php echo e( $i['created_at'] ); ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">最近订单</h2></div>
	<?php if ( empty( $orders ) ) : ?><p class="text-muted small mb-0">暂无订单。</p><?php else : ?>
		<div class="table-wrap"><table class="table table-hover align-middle">
			<thead><tr><th>订单号</th><th>金额</th><th>状态</th><th>创建时间</th></tr></thead>
			<tbody><?php foreach ( $orders as $o ) : ?>
				<tr>
					<td><a href="<?php echo fubi_url( 'admin/orders/' . (int) $o['id'] ); ?>"><?php echo e( $o['number'] ); ?></a></td>
					<td>¥<?php echo e( number_format( (float) $o['amount'], 2 ) ); ?></td>
					<td><span class="badge text-bg-<?php echo e( admin_status_class( $o['status'] ) ); ?>"><?php echo e( status_label( $o['status'] ) ); ?></span></td>
					<td class="text-muted"><?php echo e( $o['created_at'] ); ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head"><h2 class="admin-card__title">最近工单</h2></div>
	<?php if ( empty( $tickets ) ) : ?><p class="text-muted small mb-0">暂无工单。</p><?php else : ?>
		<div class="table-wrap"><table class="table table-hover align-middle">
			<thead><tr><th>工单号</th><th>主题</th><th>状态</th><th>创建时间</th></tr></thead>
			<tbody><?php foreach ( $tickets as $t ) : ?>
				<tr>
					<td class="text-muted"><?php echo e( $t['number'] ); ?></td>
					<td><?php echo e( $t['subject'] ); ?></td>
					<td><span class="badge text-bg-<?php echo e( admin_status_class( $t['status'] ) ); ?>"><?php echo e( status_label( $t['status'] ) ); ?></span></td>
					<td class="text-muted"><?php echo e( $t['created_at'] ); ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
</div>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">协议同意记录</h2>
			<p class="admin-card__desc">记录用户同意的条款版本、时间、来源和 IP，便于合规审计。</p>
		</div>
	</div>
	<?php $agreementRows = $agreements ?? []; ?>
	<?php if ( empty( $agreementRows ) ) : ?>
		<p class="text-muted small mb-0">暂无同意记录。</p>
	<?php else : ?>
		<div class="table-wrap"><table class="table table-sm align-middle mb-0">
			<thead><tr><th>条款</th><th>版本</th><th>同意时间</th><th>来源</th><th>IP</th></tr></thead>
			<tbody><?php foreach ( $agreementRows as $a ) : ?>
				<tr>
					<td><?php echo 'terms' === $a['type'] ? '服务协议' : '隐私政策'; ?></td>
					<td><code><?php echo e( (string) $a['version'] ); ?></code></td>
					<td class="text-muted"><?php echo e( (string) $a['accepted_at'] ); ?></td>
					<td class="text-muted"><?php echo e( (string) $a['source'] ); ?></td>
					<td class="text-muted"><?php echo e( (string) $a['ip'] ); ?></td>
				</tr>
			<?php endforeach; ?></tbody>
		</table></div>
	<?php endif; ?>
</div>
