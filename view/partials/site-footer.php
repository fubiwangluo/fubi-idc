<?php
/**
 * 新版前台页脚。
 */
$brand        = $brand ?? setting( 'brand_name', (string) config( 'fubi.site.name' ) );
$slogan       = $slogan ?? setting( 'brand_slogan', (string) config( 'fubi.site.slogan' ) );
$logo         = $logo ?? setting( 'logo' );
$contact_text = $contact_text ?? setting( 'contact_text' );
$contact_phone= $contact_phone ?? setting( 'contact_phone' );
$contact_email= $contact_email ?? setting( 'contact_email' );
$qq_group     = $qq_group ?? setting( 'qq_group' );
$wechat_qr    = $wechat_qr ?? setting( 'wechat_qr' );
$miniapp_qr   = $miniapp_qr ?? setting( 'miniapp_qr' );
$wechat_name  = $wechat_name ?? setting( 'wechat_name', '公众号' );
$miniapp_name = $miniapp_name ?? setting( 'miniapp_name', '小程序' );
$icp          = $icp ?? setting( 'icp' );
$gongan       = $gongan ?? setting( 'gongan' );
$gongan_url   = $gongan_url ?? setting( 'gongan_url' );
$copyright    = trim( (string) ( $copyright ?? setting( 'copyright' ) ) );
if ( '' === $copyright ) { $copyright = '© ' . date( 'Y' ) . ' ' . $brand . ' 版权所有'; }
$qrUrl = static function ( string $path ) : string {
	return preg_match( '#^https?://#i', $path ) ? $path : link_url( $path );
};
?>
<footer class="site-footer py-4">
	<div class="container-fluid site-footer__inner">
		<div class="row g-3 align-items-center">
			<div class="col-lg-7 d-flex flex-wrap align-items-center gap-3">
				<figure class="mb-0 text-center">
					<?php if ( '' !== trim( (string) $wechat_qr ) ) : ?>
						<img src="<?php echo e( $qrUrl( $wechat_qr ) ); ?>" alt="<?php echo e( $wechat_name ); ?>" class="rounded-2 border" style="width:72px;height:72px;object-fit:contain;padding:4px;background:#fff">
					<?php else : ?>
						<div class="qr-ph"><i class="bi bi-qr-code"></i></div>
					<?php endif; ?>
					<figcaption class="mt-1"><?php echo e( $wechat_name ); ?></figcaption>
				</figure>
				<figure class="mb-0 text-center">
					<?php if ( '' !== trim( (string) $miniapp_qr ) ) : ?>
						<img src="<?php echo e( $qrUrl( $miniapp_qr ) ); ?>" alt="<?php echo e( $miniapp_name ); ?>" class="rounded-2 border" style="width:72px;height:72px;object-fit:contain;padding:4px;background:#fff">
					<?php else : ?>
						<div class="qr-ph"><i class="bi bi-qr-code"></i></div>
					<?php endif; ?>
					<figcaption class="mt-1"><?php echo e( $miniapp_name ); ?></figcaption>
				</figure>
				<div>
					<?php foreach ( preg_split( '/\r\n|\r|\n/', (string) $contact_text ) as $line ) : ?>
						<?php $line = trim( (string) $line ); ?>
						<?php if ( '' !== $line ) : ?><div><?php echo e( $line ); ?></div><?php endif; ?>
					<?php endforeach; ?>
					<?php if ( '' !== trim( (string) $contact_phone ) ) : ?><div>热线：<?php echo e( $contact_phone ); ?></div><?php endif; ?>
					<?php if ( '' !== trim( (string) $contact_email ) ) : ?><div>邮箱：<?php echo e( $contact_email ); ?></div><?php endif; ?>
				</div>
			</div>
			<div class="col-lg-5 text-lg-end">
				<div class="mb-1"><?php echo e( $copyright ); ?></div>
				<div class="d-flex flex-wrap gap-3 justify-content-lg-end">
					<a href="<?php echo fubi_url( 'terms' ); ?>">服务协议</a>
					<a href="<?php echo fubi_url( 'privacy' ); ?>">隐私政策</a>
					<?php if ( '' !== trim( (string) $icp ) ) : ?><a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener"><?php echo e( $icp ); ?></a><?php endif; ?>
					<?php if ( '' !== trim( (string) $gongan ) ) : ?>
						<?php if ( '' !== trim( (string) $gongan_url ) ) : ?><a href="<?php echo e( $gongan_url ); ?>" target="_blank" rel="noopener"><?php echo e( $gongan ); ?></a><?php else : ?><span><?php echo e( $gongan ); ?></span><?php endif; ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</footer>
