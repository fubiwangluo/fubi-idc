<?php
/**
 * 实名认证。
 *
 * @var array|null $record
 * @var string     $status
 * @var string     $error
 * @var array      $form
 */
$typeMap = array( 'personal' => '个人实名', 'enterprise' => '企业实名' );
$idMap   = array( 'id_card' => '身份证', 'passport' => '护照' );
$statusLabel = account_realname_status_label( $status );
$statusClass = 'approved' === $status ? 'ok' : ( 'pending' === $status ? 'warn' : ( 'rejected' === $status ? 'bad' : '' ) );
$alipayOn = ! empty( $alipay_on );
$alipayPending = 'pending' === $status && 'alipay' === ( $record['verify_source'] ?? '' );
?>
<?php if ( 'approved' === $status ) : ?>
	<div class="ac-status-card ac-status-card--ok">
		<span class="ac-status-card__icon">
			<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="m8 12.2 2.6 2.6L16.2 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</span>
		<div>
			<h3>已完成实名认证</h3>
			<p>你的账号已通过审核,可以正常购买需要实名认证的产品。</p>
		</div>
	</div>
	<div class="ac-card" style="margin-top:16px">
		<div class="ac-kv">
			<div class="ac-kv__row"><span>认证类型</span><span><?php echo e( $typeMap[ $record['type'] ] ?? $record['type'] ); ?></span></div>
			<div class="ac-kv__row"><span>真实姓名</span><span><?php echo e( $record['real_name'] ); ?></span></div>
			<?php if ( 'enterprise' === $record['type'] ) : ?><div class="ac-kv__row"><span>企业名称</span><span><?php echo e( $record['company_name'] ); ?></span></div><?php endif; ?>
			<div class="ac-kv__row"><span>证件类型</span><span><?php echo e( $idMap[ $record['id_type'] ] ?? $record['id_type'] ); ?></span></div>
			<div class="ac-kv__row"><span>证件号码</span><span><?php echo e( realname_mask_id( (string) $record['id_number'] ) ); ?></span></div>
			<div class="ac-kv__row"><span>手机号</span><span><?php echo e( $record['phone'] ); ?></span></div>
			<div class="ac-kv__row"><span>审核时间</span><span><?php echo e( $record['reviewed_at'] ?: '—' ); ?></span></div>
			<?php if ( ! empty( $record['verify_source'] ) ) : ?>
				<?php
				$sourceMap = array(
					'v4'     => '百度人脸实名认证 V4（权威库）',
					'v3'     => '百度人脸实名认证 V3',
					'v4+v3'  => '百度人脸实名认证 V3 + V4',
					'alipay' => '支付宝芝麻信用扫码认证',
				);
				?>
				<div class="ac-kv__row"><span>核验方式</span><span><?php echo e( $sourceMap[ $record['verify_source'] ] ?? $record['verify_source'] ); ?></span></div>
				<div class="ac-kv__row"><span>核验分数</span><span><?php echo e( number_format( (float) $record['verify_score'], 2 ) ); ?></span></div>
			<?php endif; ?>
		</div>
	</div>
<?php elseif ( 'pending' === $status ) : ?>
	<?php if ( $alipayPending ) : ?>
		<div class="ac-status-card ac-status-card--warn">
			<span class="ac-status-card__icon">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M12 7.5V13m0 3.2v.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
			</span>
			<div>
				<h3>支付宝实名认证中</h3>
				<p>请使用手机支付宝扫描下方二维码完成身份认证，认证通过后会自动更新状态。</p>
			</div>
		</div>
		<div class="ac-card" style="margin-top:16px">
			<?php if ( ! empty( $alipay_error ) ) : ?>
				<div class="ac-alert ac-alert--danger">二维码生成失败：<?php echo e( $alipay_error ); ?></div>
			<?php endif; ?>
			<div class="rn-face">
				<div class="rn-face__qr" id="rn_ali_qr"></div>
				<div class="rn-face__side">
					<p class="rn-face__title">打开手机支付宝扫一扫</p>
					<p class="rn-face__desc">请在支付宝中完成芝麻信用身份认证。二维码仅用于本次认证，请勿转发给他人。</p>
					<?php if ( ! empty( $alipay_qr ) ) : ?>
						<div class="rn-face__actions">
							<a class="btn btn-primary btn-sm" href="<?php echo e( $alipay_qr ); ?>" target="_blank" rel="noopener">在本机打开</a>
						</div>
					<?php endif; ?>
					<p class="rn-face__state" id="rn_ali_state">等待扫码完成认证…</p>
					<form method="post" action="<?php echo fubi_url( 'account/realname/alipay-reset' ); ?>" class="mt-2">
						<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">
						<button class="btn btn-outline-secondary btn-sm" type="submit">重新发起认证</button>
					</form>
				</div>
			</div>
			<div class="ac-kv mt-3">
				<div class="ac-kv__row"><span>真实姓名</span><span><?php echo e( $record['real_name'] ); ?></span></div>
				<div class="ac-kv__row"><span>证件号码</span><span><?php echo e( realname_mask_id( (string) $record['id_number'] ) ); ?></span></div>
				<div class="ac-kv__row"><span>提交时间</span><span><?php echo e( $record['created_at'] ); ?></span></div>
			</div>
		</div>
		<?php if ( ! empty( $alipay_qr ) ) : ?>
			<script src="<?php echo asset_v( 'vendor/qrcode/qrcode.min.js' ); ?>"></script>
			<script>
			(function () {
				var qrEl = document.getElementById('rn_ali_qr');
				var stateEl = document.getElementById('rn_ali_state');
				if (qrEl && window.QRCode) {
					new QRCode(qrEl, { text: <?php echo json_encode( $alipay_qr ); ?>, width: 180, height: 180, correctLevel: QRCode.CorrectLevel.M });
				}
				function setState(text) { if (stateEl) stateEl.textContent = text; }
				var timer = setInterval(function () {
					fetch('<?php echo fubi_url( 'account/realname/alipay-status' ); ?>', {
						credentials: 'same-origin',
						headers: { 'Accept': 'application/json' }
					}).then(function (r) { return r.json(); }).then(function (res) {
						if (!res) return;
						if (res.status === 'approved') {
							clearInterval(timer);
							setState('认证已通过，正在刷新…');
							window.location.reload();
						} else if (res.status === 'rejected') {
							clearInterval(timer);
							setState(res.message || '认证未通过，正在刷新…');
							setTimeout(function () { window.location.reload(); }, 1500);
						} else {
							setState(res.message || '等待扫码完成认证…');
						}
					}).catch(function () {});
				}, 3000);
			})();
			</script>
		<?php endif; ?>
	<?php else : ?>
		<div class="ac-status-card ac-status-card--warn">
			<span class="ac-status-card__icon">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M12 7.5V13m0 3.2v.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
			</span>
			<div>
				<h3>实名资料审核中</h3>
				<p>资料已提交,请等待后台人工审核。审核通过后即可正常下单。</p>
			</div>
		</div>
		<div class="ac-card" style="margin-top:16px">
			<div class="ac-kv">
				<div class="ac-kv__row"><span>认证类型</span><span><?php echo e( $typeMap[ $record['type'] ] ?? $record['type'] ); ?></span></div>
				<div class="ac-kv__row"><span>真实姓名</span><span><?php echo e( $record['real_name'] ); ?></span></div>
				<div class="ac-kv__row"><span>证件号码</span><span><?php echo e( realname_mask_id( (string) $record['id_number'] ) ); ?></span></div>
				<div class="ac-kv__row"><span>提交时间</span><span><?php echo e( $record['created_at'] ); ?></span></div>
			</div>
		</div>
	<?php endif; ?>
<?php else : ?>
	<?php if ( 'rejected' === $status ) : ?>
		<div class="ac-status-card ac-status-card--bad">
			<span class="ac-status-card__icon">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="m9 9 6 6m0-6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
			</span>
			<div>
				<h3>实名资料被驳回</h3>
				<p>驳回原因:<?php echo e( $record['reject_reason'] ?: '资料不完整或信息不一致' ); ?>。请修改后重新提交。</p>
			</div>
		</div>
		<div style="height:16px"></div>
	<?php endif; ?>

	<div class="ac-card">
		<div class="ac-card__head">
			<div>
				<h2 class="ac-card__title">提交实名资料</h2>
				<p class="ac-card__desc">购买国内服务器、物理机等产品前需要完成实名认证。</p>
			</div>
		</div>

		<?php if ( ! empty( $error ) ) : ?><div class="ac-alert ac-alert--danger"><?php echo e( $error ); ?></div><?php endif; ?>

		<form class="ac-form" method="post" action="<?php echo fubi_url( 'account/realname' ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="_csrf" value="<?php echo e( csrf_token() ); ?>">

			<div class="ac-field">
				<label for="rn_type">认证类型</label>
				<select class="ac-select" id="rn_type" name="type">
					<option value="personal"<?php echo 'personal' === $form['type'] ? ' selected' : ''; ?>>个人实名</option>
					<?php if ( ! $alipayOn ) : ?>
						<option value="enterprise"<?php echo 'enterprise' === $form['type'] ? ' selected' : ''; ?>>企业实名</option>
					<?php endif; ?>
				</select>
			</div>

			<div class="ac-field">
				<label for="rn_name">真实姓名</label>
				<input class="ac-input" id="rn_name" name="real_name" type="text" maxlength="50" value="<?php echo e( $form['real_name'] ); ?>" placeholder="与证件一致" required>
			</div>

			<div class="ac-field" id="rn_company_field"<?php echo 'enterprise' === $form['type'] ? '' : ' hidden'; ?>>
				<label for="rn_company">企业名称</label>
				<input class="ac-input" id="rn_company" name="company_name" type="text" maxlength="190" value="<?php echo e( $form['company_name'] ); ?>" placeholder="营业执照上的企业名称">
			</div>

			<div class="ac-field">
				<label for="rn_id_type">证件类型</label>
				<select class="ac-select" id="rn_id_type" name="id_type">
					<option value="id_card"<?php echo 'id_card' === $form['id_type'] ? ' selected' : ''; ?>>身份证</option>
					<?php if ( ! $alipayOn ) : ?>
						<option value="passport"<?php echo 'passport' === $form['id_type'] ? ' selected' : ''; ?>>护照</option>
					<?php endif; ?>
				</select>
			</div>

			<div class="ac-field">
				<label for="rn_id_number">证件号码</label>
				<input class="ac-input" id="rn_id_number" name="id_number" type="text" maxlength="30" value="" placeholder="<?php echo 'rejected' === $status ? '请重新输入证件号码' : '请输入证件号码'; ?>" required>
				<div class="ac-help">证件号码会加密存储,审核页面仅对授权员工可见。</div>
			</div>

			<div class="ac-field">
				<label for="rn_phone">手机号</label>
				<input class="ac-input" id="rn_phone" name="phone" type="text" maxlength="20" value="<?php echo e( $form['phone'] ); ?>" placeholder="用于审核联系" required>
			</div>

			<?php if ( $alipayOn ) : ?>
				<div class="ac-alert ac-alert--info">
					提交后将生成支付宝扫码认证。请确认姓名与身份证号一致，无需上传人脸照片；扫码通过后自动完成实名。
				</div>
				<button class="btn btn-primary" type="submit">提交并发起支付宝认证</button>
			<?php elseif ( 'h5' === ( $verify_mode ?? '' ) ) : ?>
				<div class="ac-field">
					<label>意愿核身</label>
					<div class="rn-face" id="rn_h5_box">
						<div class="rn-face__qr" id="rn_h5_qr"></div>
						<div class="rn-face__side">
							<p class="rn-face__title">用手机扫码完成核身</p>
							<p class="rn-face__desc">手机打开后按提示完成活体检测；方案开启意愿核验时会再提示朗读一句确认语。姓名与证件号由系统带入，手机上无需再填。</p>
							<div class="rn-face__actions">
								<button type="button" class="btn btn-primary btn-sm" id="rn_h5_start">生成核身二维码</button>
								<a class="btn btn-outline-secondary btn-sm" id="rn_h5_link" href="#" target="_blank" rel="noopener" hidden>在本机打开</a>
							</div>
							<p class="rn-face__state" id="rn_h5_state">填好上方姓名与证件号后，点击生成二维码。</p>
						</div>
					</div>
					<div class="ac-help">核身通过后自动完成认证，无需再提交。</div>
				</div>
			<?php else : ?>
				<div class="ac-field">
					<label>人脸照片</label>
					<input type="hidden" name="face_token" id="rn_face_token" value="">
					<div class="rn-face" id="rn_face_box">
						<div class="rn-face__qr" id="rn_face_qr"></div>
						<div class="rn-face__side">
							<p class="rn-face__title">用手机扫码拍摄</p>
							<p class="rn-face__desc">手机摄像头拍摄更清晰，核验通过率更高。二维码 15 分钟内有效。</p>
							<div class="rn-face__actions">
								<button type="button" class="btn btn-outline-secondary btn-sm" id="rn_face_refresh">刷新二维码</button>
								<label class="btn btn-outline-secondary btn-sm mb-0" for="rn_face_file">上传照片</label>
							</div>
							<input class="rn-face__file" id="rn_face_file" name="face_photo" type="file" accept="image/*">
							<p class="rn-face__state" id="rn_face_state">等待手机上传…</p>
						</div>
					</div>
					<div class="rn-face__done" id="rn_face_done" hidden>
						<img id="rn_face_img" alt="已上传的人脸照片">
						<div>
							<p class="rn-face__title">照片已就绪</p>
							<p class="rn-face__desc">可以继续填写并提交。</p>
							<button type="button" class="btn btn-outline-secondary btn-sm" id="rn_face_again">重新拍摄</button>
						</div>
					</div>
					<div class="ac-help">正对镜头、光线充足、不要戴帽子口罩墨镜，不要翻拍照片或屏幕。</div>
				</div>

				<?php if ( ! empty( $baidu_on ) ) : ?>
					<div class="ac-alert ac-alert--info">系统会核验姓名、证件号与人脸是否一致,通过即完成认证。</div>
				<?php endif; ?>

				<button class="btn btn-primary" type="submit">提交实名资料</button>
			<?php endif; ?>
		</form>
	</div>

	<script src="<?php echo asset_v( 'vendor/qrcode/qrcode.min.js' ); ?>"></script>
	<script>
	(function () {
		var type = document.getElementById('rn_type');
		var field = document.getElementById('rn_company_field');
		var input = document.getElementById('rn_company');
		if (!type || !field || !input) return;
		function sync() {
			var enterprise = type.value === 'enterprise';
			field.hidden = !enterprise;
			field.style.display = enterprise ? '' : 'none';
			input.required = enterprise;
			if (!enterprise) input.value = '';
		}
		type.addEventListener('change', sync);
		sync();
	})();

	(function () {
		var box = document.getElementById('rn_face_box');
		var done = document.getElementById('rn_face_done');
		var qrEl = document.getElementById('rn_face_qr');
		var stateEl = document.getElementById('rn_face_state');
		var tokenEl = document.getElementById('rn_face_token');
		var imgEl = document.getElementById('rn_face_img');
		var fileEl = document.getElementById('rn_face_file');
		var form = tokenEl ? tokenEl.form : null;
		if (!box || !form) return;

		var timer = null;
		var token = '';

		function stop() {
			if (timer) { clearInterval(timer); timer = null; }
		}

		function setState(text) {
			if (stateEl) stateEl.textContent = text;
		}

		function showDone(preview) {
			stop();
			box.hidden = true;
			done.hidden = false;
			if (preview) imgEl.src = preview;
		}

		function reset() {
			stop();
			tokenEl.value = '';
			fileEl.value = '';
			imgEl.removeAttribute('src');
			done.hidden = true;
			box.hidden = false;
			request();
		}

		function poll() {
			fetch('<?php echo fubi_url( 'account/realname/face-token' ); ?>/' + token, {
				credentials: 'same-origin',
				headers: { 'Accept': 'application/json' }
			}).then(function (r) { return r.json(); }).then(function (res) {
				if (res.status === 'done') {
					showDone(res.preview);
				} else if (res.status === 'expired') {
					setState('二维码已过期，请刷新。');
					stop();
				}
			}).catch(function () {});
		}

		function request() {
			qrEl.innerHTML = '';
			setState('正在生成二维码…');
			fetch('<?php echo fubi_url( 'account/realname/face-token' ); ?>', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Accept': 'application/json' }
			}).then(function (r) { return r.json(); }).then(function (res) {
				if (!res || !res.token) { setState('二维码生成失败，请刷新页面。'); return; }
				token = res.token;
				if (window.QRCode) {
					new QRCode(qrEl, { text: res.url, width: 148, height: 148, correctLevel: QRCode.CorrectLevel.M });
				}
				setState('等待手机上传…');
				stop();
				timer = setInterval(poll, 2000);
			}).catch(function () { setState('二维码生成失败，请刷新页面。'); });
		}

		fileEl.addEventListener('change', function () {
			if (!fileEl.files || !fileEl.files.length) return;
			tokenEl.value = '';
			stop();
			var url = URL.createObjectURL(fileEl.files[0]);
			box.hidden = true;
			done.hidden = false;
			imgEl.src = url;
		});

		document.getElementById('rn_face_refresh').addEventListener('click', reset);
		document.getElementById('rn_face_again').addEventListener('click', reset);

		form.addEventListener('submit', function (e) {
			if (!tokenEl.value && !(fileEl.files && fileEl.files.length)) {
				e.preventDefault();
				window.FubiUI ? FubiUI.alert('请先用手机扫码拍摄人脸照片，或上传一张照片。', 'warning')
					: alert('请先扫码拍摄或上传人脸照片。');
			}
		});

		request();
	})();

	(function () {
		var startBtn = document.getElementById('rn_h5_start');
		if (!startBtn) return;
		var qrEl = document.getElementById('rn_h5_qr');
		var stateEl = document.getElementById('rn_h5_state');
		var linkEl = document.getElementById('rn_h5_link');
		var form = document.querySelector('.ac-form');
		var token = '';
		var timer = null;

		function setState(text) { if (stateEl) stateEl.textContent = text; }
		function stop() { if (timer) { clearInterval(timer); timer = null; } }

		function poll() {
			fetch('<?php echo fubi_url( 'account/realname/h5-status' ); ?>/' + token, {
				credentials: 'same-origin',
				headers: { 'Accept': 'application/json' }
			}).then(function (r) { return r.json(); }).then(function (res) {
				if (res.state === 'passed' || res.state === 'done') {
					stop();
					setState('核身通过，正在刷新…');
					window.location.href = '<?php echo fubi_url( 'account/realname' ); ?>';
				} else if (res.state === 'failed') {
					stop();
					startBtn.disabled = false;
					setState(res.msg || '核身未通过，请重新发起。');
				} else if (res.state === 'expired') {
					stop();
					startBtn.disabled = false;
					setState(res.msg || '核身流程已过期，请重新生成。');
				} else {
					setState(res.msg || '等待手机完成核身…');
				}
			}).catch(function () {});
		}

		startBtn.addEventListener('click', function () {
			if (!form) return;
			stop();
			startBtn.disabled = true;
			setState('正在创建核身流程…');
			fetch('<?php echo fubi_url( 'account/realname/h5-start' ); ?>', {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Accept': 'application/json' },
				body: new FormData(form)
			}).then(function (r) { return r.json(); }).then(function (res) {
				if (!res || !res.ok) {
					startBtn.disabled = false;
					setState((res && res.error) || '发起失败，请检查姓名与证件号。');
					return;
				}
				token = res.token;
				qrEl.innerHTML = '';
				if (window.QRCode) {
					new QRCode(qrEl, { text: res.url, width: 148, height: 148, correctLevel: QRCode.CorrectLevel.M });
				}
				if (linkEl) { linkEl.href = res.url; linkEl.hidden = false; }
				setState('等待手机完成核身…');
				timer = setInterval(poll, 2000);
			}).catch(function () {
				startBtn.disabled = false;
				setState('发起失败，请刷新页面重试。');
			});
		});
	})();
	</script>
<?php endif; ?>
