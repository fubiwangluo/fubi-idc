<?php
/**
 * 用户中心 · 发票管理。
 *
 * @var array  $eligible
 * @var array  $requests
 * @var string $error
 * @var int    $preselect
 */
$typeMap = [ 'normal' => '增值税普通发票', 'special' => '增值税专用发票' ];
$statusMap = [ 'pending' => '待处理', 'issued' => '已开具', 'rejected' => '已驳回', 'cancelled' => '已取消' ];
$statusClass = [ 'pending' => 'warn', 'issued' => 'ok', 'rejected' => 'bad', 'cancelled' => '' ];
$preselect = (int) ( $preselect ?? 0 );
$form = array_merge( [
	'type'            => 'normal',
	'title_type'      => 'personal',
	'title'           => '',
	'tax_no'          => '',
	'company_address' => '',
	'company_phone'   => '',
	'bank_name'       => '',
	'bank_account'    => '',
	'delivery_type'   => 'email',
	'email'           => '',
	'recipient'       => '',
	'recipient_phone' => '',
	'mailing_address' => '',
	'invoice_ids'     => [],
], (array) ( $form ?? [] ) );
$selectedIds = array_map( 'intval', (array) $form['invoice_ids'] );
?>
<?php if ( ! empty( $error ) ) : ?>
	<div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div>
<?php endif; ?>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">申请发票</h2>
			<p class="ac-card__desc">选择已支付且未申请退款的账单，提交增值税普通发票或专用发票申请。电子发票开具后可下载 PDF，纸质发票会登记邮寄信息。</p>
		</div>
	</div>

	<?php if ( empty( $eligible ) ) : ?>
		<div class="ac-empty">
			<h3>暂无可开票账单</h3>
			<p>已支付、未申请退款且未提交过发票申请的账单会显示在这里。</p>
		</div>
	<?php else : ?>
		<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/invoice-requests' ); ?>">
			<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">

			<div class="ac-field">
				<label>选择账单</label>
				<div class="ac-table-wrap">
					<table class="ac-table">
						<thead><tr><th style="width:44px"></th><th>账单</th><th>金额</th><th>支付时间</th></tr></thead>
						<tbody>
							<?php foreach ( $eligible as $inv ) : ?>
								<tr>
									<td><input type="checkbox" name="invoice_ids[]" value="<?php echo (int) $inv['id']; ?>" <?php echo ( $preselect === (int) $inv['id'] || in_array( (int) $inv['id'], $selectedIds, true ) ) ? 'checked' : ''; ?>></td>
									<td><div><?php echo e( $inv['number'] ); ?></div><div class="is-sub"><?php echo e( $inv['type'] ); ?></div></td>
									<td>&yen;<?php echo e( money( (float) $inv['total'] ) ); ?></td>
									<td class="is-muted"><?php echo e( $inv['paid_at'] ?: '—' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div class="ac-help">可同时选择多张账单合并开票，金额按账单实付金额合计。</div>
			</div>

			<div class="row g-3">
				<div class="col-md-6">
					<div class="ac-field">
						<label for="ir_type">发票类型</label>
						<select class="ac-select" id="ir_type" name="type">
							<option value="normal"<?php echo 'normal' === $form['type'] ? ' selected' : ''; ?>>增值税普通发票</option>
							<option value="special"<?php echo 'special' === $form['type'] ? ' selected' : ''; ?>>增值税专用发票</option>
						</select>
					</div>
				</div>
				<div class="col-md-6">
					<div class="ac-field">
						<label for="ir_title_type">抬头类型</label>
						<select class="ac-select" id="ir_title_type" name="title_type">
							<option value="personal"<?php echo 'personal' === $form['title_type'] ? ' selected' : ''; ?>>个人</option>
							<option value="company"<?php echo 'company' === $form['title_type'] ? ' selected' : ''; ?>>企业</option>
						</select>
					</div>
				</div>
				<div class="col-md-6">
					<div class="ac-field">
						<label for="ir_title">发票抬头</label>
						<input class="ac-input" id="ir_title" name="title" value="<?php echo e( (string) $form['title'] ); ?>" type="text" maxlength="190" required placeholder="个人姓名或企业全称">
					</div>
				</div>
				<div class="col-md-6">
					<div class="ac-field">
						<label for="ir_tax_no">纳税人识别号</label>
						<input class="ac-input" id="ir_tax_no" name="tax_no" value="<?php echo e( (string) $form['tax_no'] ); ?>" type="text" maxlength="60" placeholder="企业抬头必填">
					</div>
				</div>
			</div>

			<div id="ir_company_fields"<?php echo 'special' === $form['type'] ? '' : ' hidden'; ?>>
				<div class="row g-3">
					<div class="col-md-6">
						<div class="ac-field">
							<label for="ir_company_address">注册地址</label>
							<input class="ac-input" id="ir_company_address" name="company_address" value="<?php echo e( (string) $form['company_address'] ); ?>" type="text" maxlength="255">
						</div>
					</div>
					<div class="col-md-6">
						<div class="ac-field">
							<label for="ir_company_phone">注册电话</label>
							<input class="ac-input" id="ir_company_phone" name="company_phone" value="<?php echo e( (string) $form['company_phone'] ); ?>" type="text" maxlength="40">
						</div>
					</div>
					<div class="col-md-6">
						<div class="ac-field">
							<label for="ir_bank_name">开户行</label>
							<input class="ac-input" id="ir_bank_name" name="bank_name" value="<?php echo e( (string) $form['bank_name'] ); ?>" type="text" maxlength="190">
						</div>
					</div>
					<div class="col-md-6">
						<div class="ac-field">
							<label for="ir_bank_account">银行账号</label>
							<input class="ac-input" id="ir_bank_account" name="bank_account" value="<?php echo e( (string) $form['bank_account'] ); ?>" type="text" maxlength="80">
						</div>
					</div>
				</div>
				<div class="ac-help">增值税专用发票需要填写注册地址、电话、开户行和银行账号。</div>
			</div>

			<div class="row g-3">
				<div class="col-md-6">
					<div class="ac-field">
						<label for="ir_delivery">交付方式</label>
						<select class="ac-select" id="ir_delivery" name="delivery_type">
							<option value="email"<?php echo 'email' === $form['delivery_type'] ? ' selected' : ''; ?>>电子发票（邮箱接收）</option>
							<option value="paper"<?php echo 'paper' === $form['delivery_type'] ? ' selected' : ''; ?>>纸质发票（邮寄）</option>
						</select>
					</div>
				</div>
				<div class="col-md-6" id="ir_email_box">
					<div class="ac-field">
						<label for="ir_email">接收邮箱</label>
						<input class="ac-input" id="ir_email" name="email" value="<?php echo e( (string) $form['email'] ); ?>" type="email" maxlength="190" placeholder="用于接收电子发票">
					</div>
				</div>
			</div>

			<div id="ir_paper_fields"<?php echo 'paper' === $form['delivery_type'] ? '' : ' hidden'; ?>>
				<div class="row g-3">
					<div class="col-md-4">
						<div class="ac-field">
							<label for="ir_recipient">收件人</label>
							<input class="ac-input" id="ir_recipient" name="recipient" value="<?php echo e( (string) $form['recipient'] ); ?>" type="text" maxlength="100">
						</div>
					</div>
					<div class="col-md-4">
						<div class="ac-field">
							<label for="ir_recipient_phone">收件电话</label>
							<input class="ac-input" id="ir_recipient_phone" name="recipient_phone" value="<?php echo e( (string) $form['recipient_phone'] ); ?>" type="text" maxlength="40">
						</div>
					</div>
					<div class="col-md-4">
						<div class="ac-field">
							<label for="ir_mailing_address">邮寄地址</label>
							<input class="ac-input" id="ir_mailing_address" name="mailing_address" value="<?php echo e( (string) $form['mailing_address'] ); ?>" type="text" maxlength="255">
						</div>
					</div>
				</div>
			</div>

			<button class="btn btn-primary" type="submit">提交发票申请</button>
		</form>
	<?php endif; ?>
</div>

<div class="ac-card">
	<div class="ac-card__head">
		<div>
			<h2 class="ac-card__title">发票申请记录</h2>
			<p class="ac-card__desc">这里显示所有发票申请的处理状态、发票号码、邮寄信息和电子发票下载入口。</p>
		</div>
	</div>
	<?php if ( empty( $requests ) ) : ?>
		<div class="ac-empty"><h3>暂无发票申请</h3><p>提交申请后可以在这里查看进度。</p></div>
	<?php else : ?>
		<div class="ac-table-wrap">
			<table class="ac-table">
				<thead><tr><th>申请单</th><th>金额</th><th>类型 / 抬头</th><th>状态</th><th>申请时间</th><th>操作</th></tr></thead>
				<tbody>
					<?php foreach ( $requests as $r ) : ?>
						<tr>
							<td><div><?php echo e( $r['number'] ); ?></div><div class="is-sub"><?php echo count( $r['items'] ); ?> 张账单</div></td>
							<td>&yen;<?php echo e( money( (float) $r['amount'] ) ); ?></td>
							<td><div><?php echo e( $typeMap[ $r['type'] ] ?? $r['type'] ); ?></div><div class="is-sub"><?php echo e( $r['title'] ); ?></div></td>
							<td><span class="ac-badge ac-badge--<?php echo e( $statusClass[ $r['status'] ] ?? '' ); ?>"><?php echo e( $statusMap[ $r['status'] ] ?? $r['status'] ); ?></span></td>
							<td class="is-muted"><?php echo e( $r['created_at'] ); ?></td>
							<td>
								<?php if ( 'issued' === $r['status'] ) : ?>
									<?php if ( ! empty( $r['invoice_no'] ) ) : ?><div class="is-sub">发票号：<?php echo e( $r['invoice_no'] ); ?></div><?php endif; ?>
									<?php if ( ! empty( $r['pdf_path'] ) ) : ?>
										<a class="ac-btn ac-btn--sm" href="<?php echo fubi_url( 'account/invoice-requests/' . (int) $r['id'] . '/pdf' ); ?>">下载发票</a>
									<?php endif; ?>
									<?php if ( ! empty( $r['express_no'] ) ) : ?><div class="is-sub"><?php echo e( $r['express_company'] ); ?>：<?php echo e( $r['express_no'] ); ?></div><?php endif; ?>
								<?php elseif ( 'pending' === $r['status'] ) : ?>
									<form method="post" action="<?php echo fubi_url( 'account/invoice-requests/' . (int) $r['id'] . '/cancel' ); ?>" onsubmit="return confirm('确认取消这笔发票申请吗？');">
										<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
										<button class="ac-btn ac-btn--sm" type="submit">取消申请</button>
									</form>
								<?php elseif ( 'rejected' === $r['status'] ) : ?>
									<div class="is-sub text-danger"><?php echo e( $r['reject_reason'] ); ?></div>
								<?php else : ?>
									<span class="is-muted">—</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<script>
(function () {
	var type = document.getElementById('ir_type');
	var titleType = document.getElementById('ir_title_type');
	var company = document.getElementById('ir_company_fields');
	var delivery = document.getElementById('ir_delivery');
	var emailBox = document.getElementById('ir_email_box');
	var paper = document.getElementById('ir_paper_fields');
	if (!type) return;
	function sync() {
		var special = type.value === 'special';
		var isCompany = titleType.value === 'company';
		if (special) { titleType.value = 'company'; isCompany = true; }
		if (company) company.hidden = !special;
		var paperMode = delivery.value === 'paper';
		if (emailBox) emailBox.hidden = paperMode;
		if (paper) paper.hidden = !paperMode;
	}
	type.addEventListener('change', sync);
	titleType.addEventListener('change', sync);
	delivery.addEventListener('change', sync);
	sync();
})();
</script>
