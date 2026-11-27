<?php
/**
 * 新建工单。
 *
 * @var string $error
 * @var array  $types
 * @var array  $priorities
 * @var string $subject
 * @var string $content
 * @var string $type
 * @var string $priority
 * @var int    $service_id
 * @var array  $departments
 * @var int    $department_id
 */
?>
<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">提交工单</h2>
			<p class="ac-card__desc">请尽量描述清楚问题,技术问题建议附上 IP、错误信息和操作时间。</p>
		</div>
		<a class="ac-card__more" href="<?php echo fubi_url( 'account/tickets' ); ?>">返回工单列表</a>
	</div>

	<?php if ( ! empty( $error ) ) : ?><div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div><?php endif; ?>

	<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/tickets/new' ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">

		<div class="ac-field">
			<label for="tk_service">关联产品（可选）</label>
			<?php if ( empty( $services ) ) : ?>
				<input type="hidden" name="service_id" value="0">
				<div class="ac-help">你还没有已购买的产品；如需咨询购买前问题，可直接提交工单。</div>
			<?php else : ?>
				<select class="ac-select" id="tk_service" name="service_id">
					<option value="0">不关联产品 / 其他咨询</option>
					<?php foreach ( $services as $svc ) : ?>
						<option value="<?php echo (int) $svc['id']; ?>"<?php echo (int) $service_id === (int) $svc['id'] ? ' selected' : ''; ?>>#<?php echo (int) $svc['id']; ?> · <?php echo e( $svc['name'] ); ?>（<?php echo e( $svc['status_label'] ); ?>）</option>
					<?php endforeach; ?>
				</select>
				<div class="ac-help">选择已购买的产品后，客服可以直接查看该实例的配置与状态，处理更快。</div>
			<?php endif; ?>
		</div>

		<div class="ac-field">
			<label for="tk_type">工单类型</label>
			<select class="ac-select" id="tk_type" name="type">
				<?php foreach ( $types as $key => $label ) : ?>
					<option value="<?php echo e( $key ); ?>"<?php echo $type === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<?php if ( ! empty( $departments ) ) : ?>
			<div class="ac-field">
				<label for="tk_department">处理部门</label>
				<select class="ac-select" id="tk_department" name="department_id">
					<option value="0">自动分配（按工单类型）</option>
					<?php foreach ( $departments as $dept ) : ?>
						<option value="<?php echo (int) $dept['id']; ?>"<?php echo (int) ( $department_id ?? 0 ) === (int) $dept['id'] ? ' selected' : ''; ?>><?php echo e( $dept['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<div class="ac-help">选择对应部门后，该部门有工单权限的员工会收到邮件提醒。</div>
			</div>
		<?php endif; ?>

		<div class="ac-field">
			<label for="tk_priority">优先级</label>
			<select class="ac-select" id="tk_priority" name="priority">
				<?php foreach ( $priorities as $key => $label ) : ?>
					<option value="<?php echo e( $key ); ?>"<?php echo $priority === $key ? ' selected' : ''; ?>><?php echo e( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="ac-field">
			<label for="tk_subject">工单主题</label>
			<input class="ac-input" id="tk_subject" name="subject" type="text" maxlength="190" value="<?php echo e( $subject ); ?>" placeholder="一句话描述问题" required>
		</div>

		<div class="ac-field">
			<label for="tk_content">问题描述</label>
			<textarea class="ac-textarea" id="tk_content" name="content" maxlength="10000" placeholder="请详细描述问题现象、发生时间、已经尝试过的操作等" required><?php echo e( $content ); ?></textarea>
		</div>

		<div class="ac-field">
			<label for="tk_files">附件(可选,最多 5 个)</label>
			<input class="ac-file" id="tk_files" name="attachments[]" type="file" multiple accept="image/*,.pdf,.txt,.zip,.doc,.docx,.xls,.xlsx">
			<div class="ac-help">支持图片、PDF、TXT、ZIP、Word、Excel,单个不超过 10MB。</div>
		</div>

		<div class="ac-actions">
			<button class="ac-btn ac-btn--primary" type="submit">提交工单</button>
			<a class="ac-btn" href="<?php echo fubi_url( 'account/tickets' ); ?>">取消</a>
		</div>
	</form>
</div>
