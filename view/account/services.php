<?php
/**
 * 我的服务（卡片列表）。
 *
 * @var array  $services
 * @var string $group
 * @var array  $cycles
 */
$statusMap = array(
	'pending'    => '待开通',
	'active'     => '已开通',
	'suspended'  => '已暂停',
	'terminated' => '已删除',
);
$tabs = array( '' => '全部', 'ecs' => '云服务器', 'physical' => '物理机', 'cdn' => 'CDN', 'kvm' => '挂机宝' );
?>
<div class="ac-tabs">
	<?php foreach ( $tabs as $key => $label ) : ?>
		<a class="ac-tab<?php echo $group === $key ? ' is-active' : ''; ?>" href="<?php echo fubi_url( 'account/services' . ( '' !== $key ? '?group=' . $key : '' ) ); ?>"><?php echo e( $label ); ?></a>
	<?php endforeach; ?>
</div>

<?php if ( empty( $services ) ) : ?>
	<div class="ac-card">
		<div class="ac-empty">
			<h3>还没有服务</h3>
			<p>购买云服务器、物理机、CDN 或挂机宝后，可以在这里查看状态、到期时间和续费。</p>
			<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'product' ); ?>">去订购</a>
		</div>
	</div>
<?php else : ?>
	<div class="ac-svc-grid">
		<?php foreach ( $services as $s ) : ?>
			<?php
			$sid      = (int) $s['id'];
			$status   = (string) $s['status'];
			$canOp    = in_array( $status, array( 'active', 'suspended' ), true );
			$specs    = array_filter( array_map( 'trim', explode( ',', (string) ( $s['specs'] ?? '' ) ) ) );
			?>
			<article class="ac-svc">
				<div class="ac-svc__head">
					<h3 class="ac-svc__title">
						<a href="<?php echo fubi_url( 'account/services/' . $sid ); ?>"><?php echo e( $s['name'] ); ?></a>
					</h3>
					<span class="ac-badge ac-badge--<?php echo e( account_badge_class( $status ) ); ?>"><?php echo e( $statusMap[ $status ] ?? $status ); ?></span>
				</div>

				<dl class="ac-svc__meta">
					<div><dt>周期</dt><dd><?php echo e( cycle_name( (string) $s['cycle'] ) ); ?></dd></div>
					<div><dt>到期</dt><dd><?php echo e( $s['due_at'] ?: '—' ); ?></dd></div>
					<div><dt>金额</dt><dd>&yen;<?php echo e( money( (float) $s['amount'] ) ); ?></dd></div>
					<div><dt>IP</dt><dd><?php echo e( $s['ip'] ?: '—' ); ?></dd></div>
				</dl>

				<?php $chips = (array) ( $s['config_chips'] ?? [] ); ?>
				<?php if ( $chips ) : ?>
					<dl class="ac-svc__cfg">
						<?php foreach ( array_slice( $chips, 0, 6 ) as $chip ) : ?>
							<div>
								<dt><?php echo e( $chip['label'] ); ?></dt>
								<dd><?php echo e( $chip['value'] ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php else : ?>
					<p class="ac-svc__nocfg">暂无配置信息</p>
				<?php endif; ?>

				<?php
				$availableCycles = array();
				foreach ( $cycles as $ck => $cv ) {
					if ( (int) $s['supplier_id'] > 0 && $s['cycle'] !== $ck ) {
						continue;
					}
					$availableCycles[ $ck ] = $cv;
				}
				?>
				<div class="ac-svc__foot">
					<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'account/services/' . $sid ); ?>">管理</a>
					<?php if ( $canOp ) : ?>
						<form class="ac-inline-form" method="post" data-pay-renew action="<?php echo fubi_url( 'account/services/' . $sid . '/renew' ); ?>">
							<?php echo account_csrf_field(); ?>
							<?php if ( count( $availableCycles ) > 1 ) : ?>
								<select class="form-select form-select-sm ac-svc__cycle" name="cycle">
									<?php foreach ( $availableCycles as $ck => $cv ) : ?>
										<option value="<?php echo e( $ck ); ?>"<?php echo $s['cycle'] === $ck ? ' selected' : ''; ?>><?php echo e( $cv[0] ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<input type="hidden" name="cycle" value="<?php echo e( $availableCycles ? (string) array_key_first( $availableCycles ) : (string) $s['cycle'] ); ?>">
							<?php endif; ?>
							<button class="btn btn-sm btn-outline-secondary" type="submit">续费</button>
						</form>
					<?php endif; ?>
					<a class="btn btn-sm btn-outline-secondary" href="<?php echo fubi_url( 'account/tickets/new?service_id=' . $sid ); ?>">工单</a>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
