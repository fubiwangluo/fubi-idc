<?php
/**
 * 客户列表(只读)。
 *
 * @var array  $users
 * @var int    $total
 * @var int    $page
 * @var int    $pages
 * @var string $q
 * @var bool   $can_contact
 * @var bool   $can_balance
 */
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">客户管理</h2>
			<p class="admin-card__desc"><?php echo $can_contact ? '你有权查看完整联系方式' : '当前角色只能看到脱敏邮箱'; ?> 共 <?php echo (int) ( $total ?? 0 ); ?> 位客户。</p>
		</div>
	</div>

	<form class="admin-filter mb-3" method="get" action="<?php echo fubi_url( 'admin/customers' ); ?>">
		<input class="form-control" type="search" name="q" value="<?php echo e( $q ); ?>" placeholder="搜索客户名称 / 邮箱 / 手机号">
		<button class="btn btn-primary" type="submit">搜索</button>
		<a class="btn btn-light" href="<?php echo fubi_url( 'admin/customers' ); ?>">重置</a>
	</form>

	<?php if ( empty( $users ) ) : ?>
		<p class="text-muted small mb-0">暂无客户。</p>
	<?php else : ?>
		<div class="table-wrap">
			<table class="table table-hover align-middle">
				<thead><tr><th>ID</th><th>客户名称</th><th>邮箱</th><th>手机号</th><th>余额</th><th>角色</th><th>注册时间</th><?php if ( $can_balance ) : ?><th>余额调整</th><?php endif; ?></tr></thead>
				<tbody>
					<?php foreach ( $users as $u ) : ?>
						<tr>
							<td class="text-muted"><?php echo (int) $u['id']; ?></td>
							<td><a href="<?php echo fubi_url( 'admin/customers/' . (int) $u['id'] ); ?>"><?php echo e( $u['display_name'] ?: '#' . (int) $u['id'] ); ?></a></td>
							<td><?php echo e( $can_contact ? $u['email'] : admin_mask_email( (string) $u['email'] ) ); ?></td>
							<td><?php echo e( $can_contact ? (string) ( $u['phone'] ?? '' ) : admin_mask_phone( (string) ( $u['phone'] ?? '' ) ) ); ?></td>
							<td>¥<?php echo e( number_format( (float) $u['balance'], 2 ) ); ?></td>
							<td><?php echo e( $u['role'] ); ?></td>
							<td class="text-muted"><?php echo e( $u['created_at'] ); ?></td>
							<?php if ( $can_balance ) : ?>
								<td>
									<form class="d-flex flex-wrap gap-1 align-items-center" method="post" action="<?php echo fubi_url( 'admin/customers/' . (int) $u['id'] . '/balance' ); ?>" onsubmit="return confirm('确认调整该客户余额?');">
										<?php echo admin_csrf_field(); ?>
										<input class="form-control form-control-sm" name="amount" type="number" step="0.01" placeholder="+/- 金额" style="max-width:100px" required>
										<input class="form-control form-control-sm" name="reason" type="text" placeholder="原因" maxlength="120" style="max-width:130px" required>
										<button class="btn btn-sm btn-light" type="submit">调整</button>
									</form>
								</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		$pagerBase  = fubi_url( 'admin/customers' );
		$pagerPage  = $page ?? 1;
		$pagerPages = $pages ?? 1;
		$pagerTotal = $total ?? 0;
		$pagerQuery = array_filter( [ 'q' => $q ], static fn( $v ) => '' !== (string) $v );
		include __DIR__ . '/partials/admin-pager.php';
		?>
	<?php endif; ?>
</div>
