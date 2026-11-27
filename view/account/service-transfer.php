<?php
/**
 * 用户中心 · 服务过户。
 *
 * @var array       $service
 * @var array       $transfers
 * @var array|null  $pending
 * @var string      $error
 */
$statusMap = [ 'pending' => '待审核', 'approved' => '已过户', 'rejected' => '已驳回', 'cancelled' => '已取消' ];
$statusClass = [ 'pending' => 'warn', 'approved' => 'ok', 'rejected' => 'bad', 'cancelled' => '' ];
?>
<?php if ( ! empty( $error ) ) : ?>
	<div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div>
<?php endif; ?>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">服务过户</h2>
			<p class="ac-card__desc">
				服务：<?php echo e( $service['name'] ); ?>（#<?php echo (int) $service['id']; ?>）。
				过户后该服务归接收方所有，原账号不再拥有续费、工单和操作权限。
			</p>
		</div>
		<a class="ac-card__more" href="<?php echo fubi_url( 'account/services/' . (int) $service['id'] ); ?>">返回服务详情</a>
	</div>

	<?php if ( $pending ) : ?>
		<div class="ac-alert ac-alert--info">
			已提交过户申请，等待后台审核。审核通过后服务会自动转移到接收方账号。
		</div>
		<form method="post" action="<?php echo fubi_url( 'account/service-transfers/' . (int) $pending['id'] . '/cancel' ); ?>" onsubmit="return confirm('确认取消该过户申请吗？');">
			<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
			<button class="btn btn-outline-secondary btn-sm" type="submit">取消过户申请</button>
		</form>
	<?php else : ?>
		<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/services/' . (int) $service['id'] . '/transfer' ); ?>">
			<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
			<div class="ac-field">
				<label for="tr_target">接收方账号</label>
				<input class="ac-input" id="tr_target" name="target" type="text" required maxlength="190" placeholder="接收方注册邮箱或手机号">
				<div class="ac-help">接收方必须已完成实名认证，否则无法接收服务。</div>
			</div>
			<div class="ac-field">
				<label for="tr_reason">过户原因</label>
				<textarea class="ac-textarea" id="tr_reason" name="reason" rows="3" maxlength="255" placeholder="选填，例如：公司主体变更、账号迁移"></textarea>
			</div>
			<div class="ac-alert ac-alert--warning">
				过户提交后需要后台审核。审核通过前请勿删除实例或取消续费，以免影响审核。
			</div>
			<button class="btn btn-primary" type="submit" onclick="return confirm('确认提交过户申请吗？审核通过后服务将归属接收方账号。');">提交过户申请</button>
		</form>
	<?php endif; ?>
</div>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">过户记录</h2>
			<p class="ac-card__desc">该服务的历史过户申请。</p>
		</div>
	</div>
	<?php if ( empty( $transfers ) ) : ?>
		<div class="ac-empty"><h3>暂无过户记录</h3><p>提交过户申请后会显示在这里。</p></div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>申请单</th><th>接收方</th><th>状态</th><th>提交时间</th><th>审核说明</th></tr></thead>
				<tbody>
					<?php foreach ( $transfers as $row ) : ?>
						<tr>
							<td><?php echo e( $row['number'] ); ?></td>
							<td>#<?php echo (int) $row['to_user_id']; ?></td>
							<td><span class="ac-badge ac-badge--<?php echo e( $statusClass[ $row['status'] ] ?? '' ); ?>"><?php echo e( $statusMap[ $row['status'] ] ?? $row['status'] ); ?></span></td>
							<td class="is-muted"><?php echo e( $row['created_at'] ); ?></td>
							<td class="is-muted"><?php echo e( $row['admin_note'] ?: '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
