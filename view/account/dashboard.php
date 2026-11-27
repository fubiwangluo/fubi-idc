<?php
/**
 * 用户中心概览。
 *
 * @var array  $user
 * @var string $balance
 * @var array  $services
 * @var array  $invoices
 * @var array  $tickets
 * @var int    $active_services
 * @var int    $unpaid
 * @var int    $open_tickets
 * @var string $realname_status
 * @var array  $service_counts
 * @var int    $service_total
 * @var float  $unpaid_total
 * @var float  $paid_total
 * @var int    $paid_count
 * @var array  $spend_months
 * @var float  $spend_max
 * @var int    $ticket_total
 * @var int    $ticket_open
 * @var int    $ticket_closed
 */
$statusMap = array( 'active' => '已开通', 'pending' => '待开通', 'suspended' => '已暂停', 'terminated' => '已删除' );
$displayName = $user['display_name'] ? $user['display_name'] : ($user['email'] ?: (string) ($user['phone'] ?? ''));

$sc        = $service_counts ?? array( 'active' => 0, 'pending' => 0, 'suspended' => 0, 'terminated' => 0 );
$svcTotal  = (int) ( $service_total ?? 0 );
$pct       = static function ( int $n ) use ( $svcTotal ) : float {
	return $svcTotal > 0 ? round( $n / $svcTotal * 100, 1 ) : 0.0;
};
$segActive    = $pct( (int) ( $sc['active'] ?? 0 ) );
$segPending   = $segActive + $pct( (int) ( $sc['pending'] ?? 0 ) );
$segSuspended = $segPending + $pct( (int) ( $sc['suspended'] ?? 0 ) );

$ticketTotal  = (int) ( $ticket_total ?? 0 );
$ticketOpen   = (int) ( $ticket_open ?? $open_tickets );
$ticketClosed = (int) ( $ticket_closed ?? 0 );
$ticketOpenPct = $ticketTotal > 0 ? round( $ticketOpen / $ticketTotal * 100 ) : 0;

$spendMonths = $spend_months ?? array();
$spendMax    = (float) ( $spend_max ?? 1 );
$spendSix    = 0.0;
foreach ( $spendMonths as $m ) {
	$spendSix += (float) $m['total'];
}
?>
<div class="ac-welcome">
	<div class="ac-welcome__copy">
		<h2>欢迎回来，<?php echo e( $displayName ); ?></h2>
		<p>这里可以查看账户余额、服务状态、账单和工单。</p>
	</div>
	<div class="ac-welcome__side">
		<span class="ac-welcome__status<?php echo 'approved' === $realname_status ? ' is-ok' : ''; ?>">
			<?php echo 'approved' === $realname_status ? '已实名认证' : '未实名认证'; ?>
		</span>
		<span class="ac-welcome__art" aria-hidden="true">
			<i class="bi bi-cloud-arrow-up"></i>
			<i class="bi bi-server"></i>
		</span>
	</div>
</div>

<?php if ( empty( $user['email'] ) && empty( $user['phone'] ) ) : ?>
	<div class="ac-alert ac-alert--warning">
		<i class="bi bi-shield-exclamation"></i>
		当前账号还没有绑定手机号或邮箱，请至少绑定一项，以便找回账号和接收通知。
		<a class="ac-btn ac-btn--sm ac-btn--ghost" href="<?php echo fubi_url( 'account/security' ); ?>" style="margin-left:8px">去绑定</a>
	</div>
<?php endif; ?>

<?php if ( 'approved' !== $realname_status ) : ?>
	<div class="ac-alert ac-alert--warning">
		<i class="bi bi-exclamation-circle"></i>
		你还没有完成实名认证。根据业务要求，购买国内服务器/物理机前需要先完成实名认证。
		<a class="ac-btn ac-btn--sm ac-btn--ghost" href="<?php echo fubi_url( 'account/realname' ); ?>" style="margin-left:8px">去认证</a>
	</div>
<?php endif; ?>

<div class="ac-stats">
	<div class="ac-stat ac-stat--blue">
		<span class="ac-stat__icon"><i class="bi bi-wallet2"></i></span>
		<div class="ac-stat__body">
			<div class="ac-stat__label">账户余额</div>
			<div class="ac-stat__value">&yen;<?php echo e( $balance ); ?></div>
			<div class="ac-stat__hint">可用于新购与续费</div>
		</div>
	</div>
	<div class="ac-stat ac-stat--green">
		<span class="ac-stat__icon"><i class="bi bi-server"></i></span>
		<div class="ac-stat__body">
			<div class="ac-stat__label">已开通服务</div>
			<div class="ac-stat__value"><?php echo (int) $active_services; ?></div>
			<div class="ac-stat__hint">共 <?php echo $svcTotal; ?> 个服务</div>
		</div>
	</div>
	<div class="ac-stat ac-stat--orange">
		<span class="ac-stat__icon"><i class="bi bi-receipt"></i></span>
		<div class="ac-stat__body">
			<div class="ac-stat__label">待支付账单</div>
			<div class="ac-stat__value"><?php echo (int) $unpaid; ?></div>
			<div class="ac-stat__hint">合计 &yen;<?php echo e( number_format( (float) ( $unpaid_total ?? 0 ), 2 ) ); ?></div>
		</div>
	</div>
	<div class="ac-stat ac-stat--red">
		<span class="ac-stat__icon"><i class="bi bi-headset"></i></span>
		<div class="ac-stat__body">
			<div class="ac-stat__label">处理中工单</div>
			<div class="ac-stat__value"><?php echo (int) $open_tickets; ?></div>
			<div class="ac-stat__hint">共 <?php echo $ticketTotal; ?> 条工单</div>
		</div>
	</div>
</div>

<div class="ac-chart-grid">
	<div class="ac-card ac-chart-card">
		<div class="ac-card__head">
			<div>
				<h2 class="ac-card__title">服务状态</h2>
				<p class="ac-card__desc">当前账号下的服务分布</p>
			</div>
		</div>
		<div class="ac-donut-wrap">
			<?php if ( $svcTotal > 0 ) : ?>
				<div class="ac-donut" style="--seg1: <?php echo $segActive; ?>%; --seg2: <?php echo $segPending; ?>%; --seg3: <?php echo $segSuspended; ?>%;">
					<div class="ac-donut__hole">
						<strong><?php echo $svcTotal; ?></strong>
						<span>总服务</span>
					</div>
				</div>
			<?php else : ?>
				<div class="ac-donut ac-donut--empty">
					<div class="ac-donut__hole">
						<strong>0</strong>
						<span>总服务</span>
					</div>
				</div>
			<?php endif; ?>
			<ul class="ac-legend">
				<li><i class="is-active"></i>已开通 <b><?php echo (int) ( $sc['active'] ?? 0 ); ?></b></li>
				<li><i class="is-pending"></i>待开通 <b><?php echo (int) ( $sc['pending'] ?? 0 ); ?></b></li>
				<li><i class="is-suspended"></i>已暂停 <b><?php echo (int) ( $sc['suspended'] ?? 0 ); ?></b></li>
				<li><i class="is-terminated"></i>已删除 <b><?php echo (int) ( $sc['terminated'] ?? 0 ); ?></b></li>
			</ul>
		</div>
	</div>

	<div class="ac-card ac-chart-card">
		<div class="ac-card__head">
			<div>
				<h2 class="ac-card__title">近 6 个月消费</h2>
				<p class="ac-card__desc">已支付账单金额</p>
			</div>
			<span class="ac-chart-total">&yen;<?php echo e( number_format( $spendSix, 2 ) ); ?></span>
		</div>
		<div class="ac-bars">
			<?php foreach ( $spendMonths as $m ) : ?>
				<?php $height = $spendMax > 0 ? max( 4, (int) round( (float) $m['total'] / $spendMax * 100 ) ) : 4; ?>
				<div class="ac-bar">
					<span class="ac-bar__amount">&yen;<?php echo e( number_format( (float) $m['total'], 0 ) ); ?></span>
					<span class="ac-bar__track"><span class="ac-bar__fill" style="height:<?php echo $height; ?>%"></span></span>
					<span class="ac-bar__label"><?php echo e( $m['label'] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="ac-card ac-chart-card">
		<div class="ac-card__head">
			<div>
				<h2 class="ac-card__title">工单处理</h2>
				<p class="ac-card__desc">共 <?php echo $ticketTotal; ?> 条工单</p>
			</div>
		</div>
		<div class="ac-ticket-chart">
			<div class="ac-ticket-chart__nums">
				<div><span class="is-open"><?php echo $ticketOpen; ?></span><small>处理中</small></div>
				<div><span class="is-closed"><?php echo $ticketClosed; ?></span><small>已结束</small></div>
			</div>
			<div class="ac-progress">
				<span class="ac-progress__open" style="width:<?php echo $ticketOpenPct; ?>%"></span>
			</div>
			<div class="ac-ticket-chart__tip">
				<i class="bi bi-info-circle"></i>
				<?php if ( $ticketOpen > 0 ) : ?>
					有 <?php echo $ticketOpen; ?> 条工单正在处理中，请留意回复。
				<?php else : ?>
					当前没有处理中的工单。
				<?php endif; ?>
			</div>
			<a class="ac-btn ac-btn--ghost ac-btn--sm" href="<?php echo fubi_url( 'account/tickets' ); ?>">查看全部工单</a>
		</div>
	</div>
</div>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">快捷操作</h2>
			<p class="ac-card__desc">常用的购买、充值与支持入口</p>
		</div>
	</div>
	<div class="ac-quick-grid">
		<a class="ac-quick" href="<?php echo fubi_url( 'product' ); ?>">
			<span class="ac-quick__icon is-blue"><i class="bi bi-cart3"></i></span>
			<span class="ac-quick__body"><b>订购产品</b><small>云服务器 / 虚拟主机</small></span>
			<i class="bi bi-arrow-right ac-quick__arrow"></i>
		</a>
		<a class="ac-quick" href="<?php echo fubi_url( 'account/recharge' ); ?>">
			<span class="ac-quick__icon is-green"><i class="bi bi-wallet2"></i></span>
			<span class="ac-quick__body"><b>账户充值</b><small>余额支付，快速到账</small></span>
			<i class="bi bi-arrow-right ac-quick__arrow"></i>
		</a>
		<a class="ac-quick" href="<?php echo fubi_url( 'account/tickets/new' ); ?>">
			<span class="ac-quick__icon is-orange"><i class="bi bi-headset"></i></span>
			<span class="ac-quick__body"><b>提交工单</b><small>售前 / 技术 / 财务支持</small></span>
			<i class="bi bi-arrow-right ac-quick__arrow"></i>
		</a>
		<a class="ac-quick" href="<?php echo fubi_url( 'account/realname' ); ?>">
			<span class="ac-quick__icon is-purple"><i class="bi bi-person-vcard"></i></span>
			<span class="ac-quick__body"><b><?php echo 'approved' === $realname_status ? '实名认证' : '完成实名认证'; ?></b><small><?php echo 'approved' === $realname_status ? '已通过认证' : '购买国内服务器前需完成'; ?></small></span>
			<i class="bi bi-arrow-right ac-quick__arrow"></i>
		</a>
	</div>
</div>

<div class="ac-grid-2">
	<div class="ac-card">
		<div class="ac-card__head">
			<h2 class="ac-card__title">最近服务</h2>
			<a class="ac-card__more" href="<?php echo fubi_url( 'account/services' ); ?>">全部服务</a>
		</div>
		<?php if ( empty( $services ) ) : ?>
			<div class="ac-empty">
				<h3>还没有服务</h3>
				<p>选购云服务器或物理机后,服务会出现在这里。</p>
				<a class="ac-btn ac-btn--ghost" href="<?php echo fubi_url( 'product' ); ?>">去订购</a>
			</div>
		<?php else : ?>
			<div class="ac-table-wrap">
				<table class="ac-table">
					<tbody>
						<?php foreach ( $services as $s ) : ?>
							<tr>
								<td>
									<div><?php echo e( $s['name'] ); ?></div>
									<div class="is-sub"><?php echo e( $s['due_at'] ? '到期 ' . $s['due_at'] : '—' ); ?></div>
								</td>
								<td><span class="ac-badge ac-badge--<?php echo e( account_badge_class( $s['status'] ) ); ?>"><?php echo e( $statusMap[ $s['status'] ] ?? $s['status'] ); ?></span></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>

	<div class="ac-card">
		<div class="ac-card__head">
			<h2 class="ac-card__title">最近账单</h2>
			<a class="ac-card__more" href="<?php echo fubi_url( 'account/invoices' ); ?>">全部账单</a>
		</div>
		<?php if ( empty( $invoices ) ) : ?>
			<div class="ac-empty">
				<h3>暂无账单</h3>
				<p>购买或续费后生成的账单会显示在这里。</p>
			</div>
		<?php else : ?>
			<div class="ac-table-wrap">
				<table class="ac-table">
					<tbody>
						<?php foreach ( $invoices as $inv ) : ?>
							<tr>
								<td>
									<div>&yen;<?php echo e( $inv['total'] ); ?></div>
									<div class="is-sub"><?php echo e( $inv['number'] ); ?></div>
								</td>
								<td><span class="ac-badge ac-badge--<?php echo e( account_badge_class( $inv['status'] ) ); ?>"><?php echo e( status_label( $inv['status'] ) ); ?></span></td>
								<td class="is-muted"><?php echo e( $inv['created_at'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>

<div class="ac-card">
	<div class="ac-card__head">
		<h2 class="ac-card__title">最近工单</h2>
		<a class="ac-card__more" href="<?php echo fubi_url( 'account/tickets' ); ?>">全部工单</a>
	</div>
	<?php if ( empty( $tickets ) ) : ?>
		<div class="ac-empty">
			<h3>暂无工单</h3>
			<p>遇到问题时可以提交售前、技术或财务工单。</p>
			<a class="ac-btn ac-btn--ghost" href="<?php echo fubi_url( 'account/tickets/new' ); ?>">提交工单</a>
		</div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>工单</th><th>类型</th><th>状态</th><th>时间</th></tr></thead>
				<tbody>
					<?php foreach ( $tickets as $t ) : ?>
						<tr>
							<td>
								<a href="<?php echo fubi_url( 'account/tickets/' . (int) $t['id'] ); ?>"><?php echo e( $t['subject'] ); ?></a>
								<div class="is-sub"><?php echo e( $t['number'] ); ?></div>
							</td>
							<td><?php echo e( account_ticket_type_label( $t['type'] ) ); ?></td>
							<td><span class="ac-badge ac-badge--<?php echo e( account_badge_class( $t['status'] ) ); ?>"><?php echo e( account_ticket_status_label( $t['status'] ) ); ?></span></td>
							<td class="is-muted"><?php echo e( $t['created_at'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
