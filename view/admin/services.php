<?php
/**
 * 后台 · 全部服务（全部客户）。
 *
 * @var array  $rows
 * @var int    $total
 * @var int    $page
 * @var int    $pages
 * @var string $q
 * @var string $status
 * @var array  $counts
 * @var bool   $can_manage
 */
$pagerQuery = array_filter( [ 'q' => $q, 'status' => $status ], static fn( $v ) => '' !== (string) $v );
$pageUrl = static fn( int $p ) : string => fubi_url( 'admin/services' ) . '?' . http_build_query( array_merge( $pagerQuery, [ 'page' => $p ] ) );
$statusUrl = static fn( string $s ) : string => fubi_url( 'admin/services' ) . '?' . http_build_query( array_filter( [ 'q' => $q, 'status' => $s ], static fn( $v ) => '' !== (string) $v ) );
$tabs = [
	''           => [ 'label' => '全部', 'count' => (int) ( $counts['all'] ?? 0 ) ],
	'pending'    => [ 'label' => '待开通', 'count' => (int) ( $counts['pending'] ?? 0 ) ],
	'active'     => [ 'label' => '已开通', 'count' => (int) ( $counts['active'] ?? 0 ) ],
	'suspended'  => [ 'label' => '已暂停', 'count' => (int) ( $counts['suspended'] ?? 0 ) ],
	'terminated' => [ 'label' => '已删除', 'count' => (int) ( $counts['terminated'] ?? 0 ) ],
];
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">全部服务</h2>
			<p class="admin-card__desc">查看全部客户已购买的产品，可按客户、服务、IP 搜索并按状态筛选。</p>
		</div>
		<span class="badge text-bg-light">共 <?php echo (int) $total; ?> 条</span>
	</div>

	<div class="d-flex flex-wrap gap-2 mb-3">
		<?php foreach ( $tabs as $key => $tab ) : ?>
			<a class="btn btn-sm <?php echo $status === $key ? 'btn-primary' : 'btn-light'; ?>"
			   href="<?php echo e( $statusUrl( $key ) ); ?>">
				<?php echo e( $tab['label'] ); ?>
				<span class="badge text-bg-<?php echo $status === $key ? 'light text-dark' : 'secondary'; ?> ms-1"><?php echo (int) $tab['count']; ?></span>
			</a>
		<?php endforeach; ?>
	</div>

	<form class="row g-2 align-items-end mb-3" method="get" action="<?php echo fubi_url( 'admin/services' ); ?>">
		<div class="col-md-5">
			<label class="form-label mb-1" for="svc_q">搜索</label>
			<input class="form-control form-control-sm" id="svc_q" name="q" type="text"
				   value="<?php echo e( $q ); ?>" placeholder="服务 ID、名称、客户、邮箱、手机、IP、上游 ID">
		</div>
		<div class="col-md-3">
			<label class="form-label mb-1" for="svc_status">状态</label>
			<select class="form-select form-select-sm" id="svc_status" name="status">
				<option value="">全部状态</option>
				<?php foreach ( [ 'pending' => '待开通', 'active' => '已开通', 'suspended' => '已暂停', 'terminated' => '已删除' ] as $key => $label ) : ?>
					<option value="<?php echo e( $key ); ?>" <?php echo $status === $key ? 'selected' : ''; ?>><?php echo e( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-4 d-flex gap-2">
			<button class="btn btn-sm btn-primary" type="submit">筛选</button>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/services' ); ?>">重置</a>
		</div>
	</form>

	<?php if ( empty( $rows ) ) : ?>
		<p class="text-muted small mb-0">没有符合条件的服务。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead>
					<tr>
						<th>服务</th>
						<th>客户</th>
						<th>周期 / 金额</th>
						<th>状态</th>
						<th>到期时间</th>
						<th>创建时间</th>
						<th>操作</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $s ) : ?>
						<tr>
							<td>
								<div class="fw-semibold"><?php echo e( $s['name'] ); ?></div>
								<div class="text-muted small">
									#<?php echo (int) $s['id']; ?>
									<?php if ( ! empty( $s['ip'] ) ) : ?> · <?php echo e( $s['ip'] ); ?><?php endif; ?>
									<?php if ( ! empty( $s['upstream_id'] ) ) : ?> · 上游 <?php echo e( $s['upstream_id'] ); ?><?php endif; ?>
								</div>
							</td>
							<td>
								<a href="<?php echo fubi_url( 'admin/customers/' . (int) $s['user_id'] ); ?>">
									<?php echo e( $s['customer_name'] ?: '#' . (int) $s['user_id'] ); ?>
								</a>
								<div class="text-muted small"><?php echo e( $s['customer_email'] ?: '' ); ?></div>
							</td>
							<td>
								<div><?php echo e( cycle_name( (string) $s['cycle'] ) ); ?></div>
								<div class="text-muted small">¥<?php echo e( number_format( (float) $s['amount'], 2 ) ); ?></div>
							</td>
							<td>
								<span class="badge text-bg-<?php echo e( admin_status_class( (string) $s['status'] ) ); ?>">
									<?php echo e( status_label( (string) $s['status'] ) ); ?>
								</span>
								<?php if ( (int) $s['auto_renew'] === 1 ) : ?>
									<div class="text-muted small">自动续费</div>
								<?php endif; ?>
							</td>
							<td class="text-muted">
								<?php
								$due = (string) ( $s['due_at'] ?? '' );
								$expired = '' !== $due && strtotime( $due ) < time();
								?>
								<span class="<?php echo $expired && 'active' === $s['status'] ? 'text-danger' : ''; ?>">
									<?php echo e( $due ?: '—' ); ?>
								</span>
							</td>
							<td class="text-muted"><?php echo e( $s['created_at'] ?: '—' ); ?></td>
							<td>
								<div class="d-flex flex-wrap gap-1">
									<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/customers/' . (int) $s['user_id'] ); ?>">客户</a>
									<?php if ( $can_manage ) : ?>
										<?php if ( 'pending' === $s['status'] ) : ?>
											<form method="post" action="<?php echo fubi_url( 'admin/services/' . (int) $s['id'] . '/activate' ); ?>">
												<?php echo admin_csrf_field(); ?>
												<input type="hidden" name="back" value="admin/services">
												<button class="btn btn-sm btn-primary" type="submit">手动开通</button>
											</form>
										<?php elseif ( 'active' === $s['status'] ) : ?>
											<form method="post" action="<?php echo fubi_url( 'admin/services/' . (int) $s['id'] . '/suspend' ); ?>" onsubmit="return confirm('确认暂停该服务吗？');">
												<?php echo admin_csrf_field(); ?>
												<input type="hidden" name="back" value="admin/services">
												<button class="btn btn-sm btn-light" type="submit">暂停</button>
											</form>
										<?php elseif ( 'suspended' === $s['status'] ) : ?>
											<form method="post" action="<?php echo fubi_url( 'admin/services/' . (int) $s['id'] . '/unsuspend' ); ?>">
												<?php echo admin_csrf_field(); ?>
												<input type="hidden" name="back" value="admin/services">
												<button class="btn btn-sm btn-outline-primary" type="submit">恢复</button>
											</form>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $pages > 1 ) : ?>
			<nav aria-label="服务分页">
				<ul class="pagination pagination-sm mb-0">
					<li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
						<a class="page-link" href="<?php echo e( $pageUrl( max( 1, $page - 1 ) ) ); ?>">上一页</a>
					</li>
					<?php for ( $i = max( 1, $page - 2 ); $i <= min( $pages, $page + 2 ); $i++ ) : ?>
						<li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
							<a class="page-link" href="<?php echo e( $pageUrl( $i ) ); ?>"><?php echo $i; ?></a>
						</li>
					<?php endfor; ?>
					<li class="page-item <?php echo $page >= $pages ? 'disabled' : ''; ?>">
						<a class="page-link" href="<?php echo e( $pageUrl( min( $pages, $page + 1 ) ) ); ?>">下一页</a>
					</li>
					<li class="page-item disabled"><span class="page-link">共 <?php echo (int) $pages; ?> 页</span></li>
				</ul>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
