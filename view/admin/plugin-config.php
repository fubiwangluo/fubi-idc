<?php
/**
 * 后台 · 第三方插件配置。
 *
 * @var string $type
 * @var string $code
 * @var array  $plugin
 * @var array  $manifest
 * @var array  $fields
 */
?>
<div class="admin-card">
	<div class="admin-card__head">
		<div>
			<h2 class="admin-card__title">插件配置 · <?php echo e( $plugin['name'] ); ?></h2>
			<p class="admin-card__desc">
				代码 <code><?php echo e( $code ); ?></code> · 版本 <?php echo e( $plugin['version'] ); ?>。
				配置项会加密保存，只有插件运行时读取。
			</p>
		</div>
		<a class="btn btn-sm btn-light" href="<?php echo fubi_url( 'admin/plugins/' . $type ); ?>">返回列表</a>
	</div>

	<?php if ( empty( $fields ) ) : ?>
		<div class="alert alert-light border mb-0">该插件没有需要填写的配置项。</div>
	<?php else : ?>
		<form method="post" action="<?php echo fubi_url( 'admin/plugins/' . $type . '/' . $code . '/config' ); ?>">
			<?php echo admin_csrf_field(); ?>
			<div class="row g-3">
				<?php foreach ( $fields as $field ) : ?>
					<?php
					$key = (string) $field['key'];
					$fieldType = (string) ( $field['type'] ?? 'text' );
					$label = (string) ( $field['label'] ?? $key );
					$required = ! empty( $field['required'] );
					$value = (string) ( $field['value'] ?? '' );
					?>
					<div class="col-md-6">
						<label class="form-label" for="cfg_<?php echo e( $key ); ?>">
							<?php echo e( $label ); ?>
							<?php if ( $required ) : ?><span class="text-danger">*</span><?php endif; ?>
						</label>
						<?php if ( 'textarea' === $fieldType ) : ?>
							<textarea class="form-control" id="cfg_<?php echo e( $key ); ?>" name="config[<?php echo e( $key ); ?>]" rows="3" <?php echo $required ? 'required' : ''; ?>><?php echo e( $value ); ?></textarea>
						<?php elseif ( 'select' === $fieldType ) : ?>
							<select class="form-select" id="cfg_<?php echo e( $key ); ?>" name="config[<?php echo e( $key ); ?>]" <?php echo $required ? 'required' : ''; ?>>
								<?php foreach ( (array) ( $field['options'] ?? [] ) as $optKey => $optLabel ) : ?>
									<?php
									if ( is_int( $optKey ) ) {
										$optKey = (string) $optLabel;
									}
									?>
									<option value="<?php echo e( (string) $optKey ); ?>" <?php echo (string) $optKey === $value ? 'selected' : ''; ?>><?php echo e( (string) $optLabel ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php else : ?>
							<input class="form-control" id="cfg_<?php echo e( $key ); ?>" name="config[<?php echo e( $key ); ?>]"
								   type="<?php echo 'password' === $fieldType ? 'password' : ( 'number' === $fieldType ? 'number' : 'text' ); ?>"
								   value="<?php echo e( $value ); ?>"
								   placeholder="<?php echo 'password' === $fieldType && ! empty( $field['has_value'] ) ? '已设置，留空保持不变' : ''; ?>"
								   <?php echo $required ? 'required' : ''; ?>>
						<?php endif; ?>
						<?php if ( ! empty( $field['help'] ) ) : ?>
							<div class="form-text"><?php echo e( (string) $field['help'] ); ?></div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="mt-4">
				<button class="btn btn-primary" type="submit">保存配置</button>
			</div>
		</form>
	<?php endif; ?>
</div>
