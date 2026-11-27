<?php
/**
 * 实名审核详情。
 *
 * @var array $row
 */
$statusMap = array( 'pending' => '待审核', 'approved' => '已通过', 'rejected' => '已驳回' );
$typeMap   = array( 'personal' => '个人', 'enterprise' => '企业' );
$idMap     = array( 'id_card' => '身份证', 'passport' => '护照' );
?>
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
	<div>
		<a class="text-muted small" href="<?php echo fubi_url( 'admin/realname' ); ?>"><i class="bi bi-arrow-left"></i> 返回实名审核</a>
		<h2 class="h5 mt-2 mb-1"><?php echo e( $row['real_name'] ); ?></h2>
		<div class="text-muted small"><?php echo e( $row['display_name'] ?: ( $row['email'] ?: '#' . (int) $row['user_id'] ) ); ?> · <?php echo e( $row['email'] ); ?></div>
	</div>
	<span class="badge text-bg-<?php echo e( admin_status_class( $row['status'] ) ); ?>"><?php echo e( $statusMap[ $row['status'] ] ?? $row['status'] ); ?></span>
</div>

<div class="row g-3">
	<div class="col-lg-7">
		<div class="admin-card">
			<div class="admin-card__head"><h3 class="admin-card__title">实名资料</h3></div>
			<div class="admin-kv">
				<div class="admin-kv__row"><span>认证类型</span><span><?php echo e( $typeMap[ $row['type'] ] ?? $row['type'] ); ?></span></div>
				<div class="admin-kv__row"><span>真实姓名</span><span><?php echo e( $row['real_name'] ); ?></span></div>
				<?php if ( $row['company_name'] ) : ?><div class="admin-kv__row"><span>企业名称</span><span><?php echo e( $row['company_name'] ); ?></span></div><?php endif; ?>
				<div class="admin-kv__row"><span>证件类型</span><span><?php echo e( $idMap[ $row['id_type'] ] ?? $row['id_type'] ); ?></span></div>
				<div class="admin-kv__row"><span>证件号码</span><span style="font-family:ui-monospace,monospace"><?php echo e( $row['id_number_plain'] ); ?></span></div>
				<div class="admin-kv__row"><span>手机号</span><span><?php echo e( $row['phone'] ); ?></span></div>
				<div class="admin-kv__row"><span>提交时间</span><span><?php echo e( $row['created_at'] ); ?></span></div>
				<?php if ( ! empty( $row['verify_source'] ) ) : ?>
					<?php
					$sourceMap = array(
						'v4'     => '人脸实名认证 V4（意愿核身·权威库）',
						'v3'     => '人脸实名认证 V3',
						'v4+v3'  => '人脸实名认证 V3 + V4（意愿核身·权威库）',
						'alipay' => '支付宝芝麻信用扫码认证',
					);
					$detailRows = array();
					if ( ! empty( $row['verify_detail'] ) ) {
						$decoded = json_decode( (string) $row['verify_detail'], true );
						if ( is_array( $decoded ) ) {
							$detailRows = $decoded;
						}
					}
					?>
					<div class="admin-kv__row"><span>核验方式</span><span><?php echo e( $sourceMap[ $row['verify_source'] ] ?? $row['verify_source'] ); ?></span></div>
					<?php if ( 'alipay' === $row['verify_source'] && ! empty( $detailRows['certify_id'] ) ) : ?>
						<div class="admin-kv__row"><span>支付宝认证流水号</span><span style="font-family:ui-monospace,monospace"><?php echo e( (string) $detailRows['certify_id'] ); ?></span></div>
					<?php endif; ?>
					<?php if ( $detailRows && 'alipay' !== $row['verify_source'] ) : ?>
						<?php foreach ( $detailRows as $k => $d ) : ?>
							<div class="admin-kv__row">
								<span><?php echo 'v4' === $k ? 'V4 权威库' : 'V3 人证'; ?></span>
								<span>
									<?php echo empty( $d['ok'] ) ? '接口不可用' : ( ! empty( $d['passed'] ) ? '通过' : '未通过' ); ?>
									<?php if ( ! empty( $d['ok'] ) && (float) $d['score'] > 0 ) : ?>
										· 相似度 <?php echo e( number_format( (float) $d['score'], 2 ) ); ?>
									<?php endif; ?>
									<?php if ( ! empty( $d['msg'] ) ) : ?>
										<span class="text-muted"><?php echo e( (string) $d['msg'] ); ?></span>
									<?php endif; ?>
								</span>
							</div>
						<?php endforeach; ?>
					<?php elseif ( (float) $row['verify_score'] > 0 ) : ?>
						<div class="admin-kv__row"><span>核验分数</span><span><?php echo e( number_format( (float) $row['verify_score'], 2 ) ); ?></span></div>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( $row['reviewed_at'] ) : ?><div class="admin-kv__row"><span>审核时间</span><span><?php echo e( $row['reviewed_at'] ); ?></span></div><?php endif; ?>
				<?php if ( $row['reject_reason'] ) : ?><div class="admin-kv__row"><span><?php echo 'pending' === $row['status'] ? '核验说明' : '驳回原因'; ?></span><span><?php echo e( $row['reject_reason'] ); ?></span></div><?php endif; ?>
			</div>
		</div>

		<?php if ( admin_can( 'realname.review' ) ) : ?>
			<div class="admin-card mb-0">
				<div class="admin-card__head"><h3 class="admin-card__title">审核操作</h3></div>
				<form method="post" action="<?php echo fubi_url( 'admin/realname/' . (int) $row['id'] ); ?>">
					<?php echo admin_csrf_field(); ?>
					<div class="mb-3">
						<label class="form-label" for="rn_status">审核结果</label>
						<select class="form-select" id="rn_status" name="status">
							<option value="approved">通过</option>
							<option value="rejected"<?php echo 'rejected' === $row['status'] ? ' selected' : ''; ?>>驳回</option>
						</select>
					</div>
					<div class="mb-3">
						<label class="form-label" for="rn_reason">驳回原因(驳回时必填)</label>
						<input class="form-control" id="rn_reason" name="reason" type="text" maxlength="255" value="<?php echo e( $row['reject_reason'] ); ?>">
					</div>
					<button class="btn btn-primary" type="submit">保存审核结果</button>
				</form>
			</div>
		<?php endif; ?>
	</div>

	<div class="col-lg-5">
		<div class="admin-card">
			<div class="admin-card__head"><h3 class="admin-card__title">照片资料</h3></div>
			<div class="mb-3">
				<div class="form-label">人脸照片</div>
				<?php if ( $row['face_image'] ) : ?>
					<a href="<?php echo fubi_url( 'admin/realname/' . (int) $row['id'] . '/file/face' ); ?>" target="_blank" rel="noopener">
						<img src="<?php echo fubi_url( 'admin/realname/' . (int) $row['id'] . '/file/face' ); ?>" alt="人脸照片" style="width:100%;border:1px solid #E5E6EB;border-radius:8px">
					</a>
				<?php else : ?>
					<p class="text-muted small mb-0">未上传</p>
				<?php endif; ?>
			</div>
			<?php if ( $row['id_front'] || $row['id_back'] ) : ?>
				<div class="mb-3">
					<div class="form-label">证件正面</div>
					<?php if ( $row['id_front'] ) : ?>
						<a href="<?php echo fubi_url( 'admin/realname/' . (int) $row['id'] . '/file/front' ); ?>" target="_blank" rel="noopener">
							<img src="<?php echo fubi_url( 'admin/realname/' . (int) $row['id'] . '/file/front' ); ?>" alt="证件正面" style="width:100%;border:1px solid #E5E6EB;border-radius:8px">
						</a>
					<?php else : ?>
						<p class="text-muted small mb-0">未上传</p>
					<?php endif; ?>
				</div>
				<div>
					<div class="form-label">证件反面</div>
					<?php if ( $row['id_back'] ) : ?>
						<a href="<?php echo fubi_url( 'admin/realname/' . (int) $row['id'] . '/file/back' ); ?>" target="_blank" rel="noopener">
							<img src="<?php echo fubi_url( 'admin/realname/' . (int) $row['id'] . '/file/back' ); ?>" alt="证件反面" style="width:100%;border:1px solid #E5E6EB;border-radius:8px">
						</a>
					<?php else : ?>
						<p class="text-muted small mb-0">未上传</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
