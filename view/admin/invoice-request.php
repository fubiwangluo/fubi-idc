<?php
/**
 * 后台 · 发票申请详情。
 *
 * @var array $row
 * @var array $types
 */
$statusMap = [ 'pending' => '待处理', 'issued' => '已开具', 'rejected' => '已驳回', 'cancelled' => '已取消' ];
$statusClass = [ 'pending' => 'warning', 'issued' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary' ];
$deliveryMap = [ 'email' => '电子发票（邮箱）', 'paper' => '纸质发票（邮寄）' ];
?>
<?php include __DIR__ . '/partials/finance-tabs.php'; ?>

<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">发票申请 <?php echo e( $row['number'] ); ?></h2>
			<p class="admin-card__desc">
				客户：<?php echo e( $row['customer_name'] ?: '#' . (int) $row['user_id'] ); ?>
				· <?php echo e( $row['customer_email'] ); ?>
				· 金额 ¥<?php echo e( number_format( (float) $row['amount'], 2 ) ); ?>
			</p>
		</div>
		<div class="d-flex align-items-center gap-2">
			<span class="badge text-bg-<?php echo e( $statusClass[ $row['status'] ] ?? 'secondary' ); ?>"><?php echo e( $statusMap[ $row['status'] ] ?? $row['status'] ); ?></span>
			<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/invoice-requests' ); ?>">返回列表</a>
		</div>
	</div>

	<div class="row g-3">
		<div class="col-lg-6">
			<div class="admin-card h-100 mb-0">
				<div class="admin-card__head"><h3 class="admin-card__title">开票信息</h3></div>
				<div class="admin-kv">
					<div class="admin-kv__row"><span>发票类型</span><span><?php echo e( $types[ $row['type'] ] ?? $row['type'] ); ?></span></div>
					<div class="admin-kv__row"><span>抬头类型</span><span><?php echo 'company' === $row['title_type'] ? '企业' : '个人'; ?></span></div>
					<div class="admin-kv__row"><span>发票抬头</span><span><?php echo e( $row['title'] ); ?></span></div>
					<div class="admin-kv__row"><span>纳税人识别号</span><span><?php echo e( $row['tax_no'] ?: '—' ); ?></span></div>
					<?php if ( 'special' === $row['type'] ) : ?>
						<div class="admin-kv__row"><span>注册地址</span><span><?php echo e( $row['company_address'] ); ?></span></div>
						<div class="admin-kv__row"><span>注册电话</span><span><?php echo e( $row['company_phone'] ); ?></span></div>
						<div class="admin-kv__row"><span>开户行</span><span><?php echo e( $row['bank_name'] ); ?></span></div>
						<div class="admin-kv__row"><span>银行账号</span><span><?php echo e( $row['bank_account'] ); ?></span></div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="col-lg-6">
			<div class="admin-card h-100 mb-0">
				<div class="admin-card__head"><h3 class="admin-card__title">交付信息</h3></div>
				<div class="admin-kv">
					<div class="admin-kv__row"><span>交付方式</span><span><?php echo e( $deliveryMap[ $row['delivery_type'] ] ?? $row['delivery_type'] ); ?></span></div>
					<?php if ( 'email' === $row['delivery_type'] ) : ?>
						<div class="admin-kv__row"><span>接收邮箱</span><span><?php echo e( $row['email'] ); ?></span></div>
					<?php else : ?>
						<div class="admin-kv__row"><span>收件人</span><span><?php echo e( $row['recipient'] ); ?></span></div>
						<div class="admin-kv__row"><span>收件电话</span><span><?php echo e( $row['recipient_phone'] ); ?></span></div>
						<div class="admin-kv__row"><span>邮寄地址</span><span><?php echo e( $row['mailing_address'] ); ?></span></div>
					<?php endif; ?>
					<div class="admin-kv__row"><span>申请时间</span><span><?php echo e( $row['created_at'] ); ?></span></div>
					<?php if ( ! empty( $row['issued_at'] ) ) : ?><div class="admin-kv__row"><span>开具时间</span><span><?php echo e( $row['issued_at'] ); ?></span></div><?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<div class="admin-card">
		<div class="admin-card__head"><h3 class="admin-card__title">关联账单</h3></div>
		<div class="table-wrap">
			<table class="table table-sm align-middle mb-0">
				<thead><tr><th>账单号</th><th>金额</th><th>支付时间</th></tr></thead>
				<tbody>
					<?php foreach ( (array) $row['items'] as $item ) : ?>
						<tr>
							<td><?php echo e( (string) ( $item['invoice_number'] ?? '' ) ); ?></td>
							<td>¥<?php echo e( number_format( (float) $item['amount'], 2 ) ); ?></td>
							<td class="text-muted"><?php echo e( (string) ( $item['paid_at'] ?? '—' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<?php if ( 'pending' === $row['status'] ) : ?>
		<div class="row g-3">
			<div class="col-lg-7">
				<div class="admin-card h-100 mb-0">
					<div class="admin-card__head">
						<div>
							<h3 class="admin-card__title">开具发票</h3>
							<p class="admin-card__desc">电子发票请上传 PDF；纸质发票可填写快递信息，PDF 可选。</p>
						</div>
					</div>
					<form method="post" action="<?php echo fubi_url( 'admin/invoice-requests/' . (int) $row['id'] ); ?>" enctype="multipart/form-data">
						<?php echo admin_csrf_field(); ?>
						<input type="hidden" name="action" value="issue">
						<div class="row g-3">
							<div class="col-md-6">
								<label class="form-label" for="ir_invoice_no">发票号码</label>
								<input class="form-control" id="ir_invoice_no" name="invoice_no" required maxlength="80">
							</div>
							<div class="col-md-6">
								<label class="form-label" for="ir_pdf">发票文件</label>
								<input class="form-control" id="ir_pdf" name="pdf" type="file" accept=".pdf,.jpg,.jpeg,.png">
								<div class="form-text">PDF/JPG/PNG，最大 10MB。</div>
							</div>
							<div class="col-md-6">
								<label class="form-label" for="ir_express_company">快递公司</label>
								<input class="form-control" id="ir_express_company" name="express_company" maxlength="100" placeholder="纸质发票填写">
							</div>
							<div class="col-md-6">
								<label class="form-label" for="ir_express_no">快递单号</label>
								<input class="form-control" id="ir_express_no" name="express_no" maxlength="80" placeholder="纸质发票填写">
							</div>
							<div class="col-12">
								<label class="form-label" for="ir_admin_note">备注</label>
								<input class="form-control" id="ir_admin_note" name="admin_note" maxlength="255" placeholder="仅后台可见">
							</div>
						</div>
						<button class="btn btn-primary mt-3" type="submit">确认开具</button>
					</form>
				</div>
			</div>
			<div class="col-lg-5">
				<div class="admin-card h-100 mb-0">
					<div class="admin-card__head"><h3 class="admin-card__title">驳回申请</h3></div>
					<form method="post" action="<?php echo fubi_url( 'admin/invoice-requests/' . (int) $row['id'] ); ?>">
						<?php echo admin_csrf_field(); ?>
						<input type="hidden" name="action" value="reject">
						<label class="form-label" for="ir_reject_reason">驳回原因</label>
						<textarea class="form-control" id="ir_reject_reason" name="reject_reason" rows="4" required maxlength="255" placeholder="会展示给客户"></textarea>
						<button class="btn btn-outline-danger mt-3" type="submit" onclick="return confirm('确认驳回该发票申请吗？');">驳回</button>
					</form>
				</div>
			</div>
		</div>
	<?php else : ?>
		<div class="admin-card">
			<div class="admin-card__head"><h3 class="admin-card__title">处理结果</h3></div>
			<div class="admin-kv">
				<div class="admin-kv__row"><span>发票号码</span><span><?php echo e( $row['invoice_no'] ?: '—' ); ?></span></div>
				<?php if ( ! empty( $row['pdf_path'] ) ) : ?>
					<div class="admin-kv__row"><span>电子发票</span><span><a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/invoice-requests/' . (int) $row['id'] . '/pdf' ); ?>">下载</a></span></div>
				<?php endif; ?>
				<?php if ( ! empty( $row['express_no'] ) ) : ?>
					<div class="admin-kv__row"><span>邮寄信息</span><span><?php echo e( $row['express_company'] ); ?> · <?php echo e( $row['express_no'] ); ?></span></div>
				<?php endif; ?>
				<?php if ( ! empty( $row['reject_reason'] ) ) : ?>
					<div class="admin-kv__row"><span>驳回原因</span><span class="text-danger"><?php echo e( $row['reject_reason'] ); ?></span></div>
				<?php endif; ?>
				<?php if ( ! empty( $row['admin_note'] ) ) : ?>
					<div class="admin-kv__row"><span>后台备注</span><span><?php echo e( $row['admin_note'] ); ?></span></div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
