<?php
/**
 * 订购产品。
 *
 * @var array  $products
 * @var string $group
 * @var array  $cats
 * @var string $realname_status
 */
$tabs = array(
	''         => '全部',
	'ecs'      => '云服务器',
	'physical' => '物理机',
	'other'    => '其他',
);
?>
<?php if ( 'approved' !== $realname_status ) : ?>
	<div class="ac-alert ac-alert--warning">
		下单前需要先完成实名认证。
		<a class="ac-btn ac-btn--sm ac-btn--ghost" href="<?php echo fubi_url( 'account/realname' ); ?>" style="margin-left:8px">去认证</a>
	</div>
<?php endif; ?>

<div class="ac-tabs">
	<?php foreach ( $tabs as $key => $label ) : ?>
		<a class="ac-tab<?php echo $group === $key ? ' is-active' : ''; ?>" href="<?php echo fubi_url( 'account/products' . ( '' !== $key ? '?group=' . $key : '' ) ); ?>"><?php echo e( $label ); ?></a>
	<?php endforeach; ?>
</div>

<?php if ( empty( $products ) ) : ?>
	<div class="ac-card">
		<div class="ac-empty">
			<h3>暂无产品</h3>
			<p>当前分类下还没有上架产品。</p>
		</div>
	</div>
<?php else : ?>
	<div class="ac-prod-grid">
		<?php foreach ( $products as $p ) : ?>
			<?php
			$specs     = array_filter( array_map( 'trim', explode( ',', (string) $p['specs'] ) ) );
			$priceView = product_cycle_price( $p );
			$quote     = $priceView['quote'];
			?>
			<article class="ac-prod">
				<div class="ac-prod__head">
					<h3 class="ac-prod__name">
						<?php if ( $p['flag'] ) : ?><span style="color:#165DFF">[<?php echo e( $p['flag'] ); ?>]</span> <?php endif; ?><?php echo e( $p['name'] ); ?>
					</h3>
					<?php if ( $p['badge'] ) : ?><span class="ac-badge ac-badge--info"><?php echo e( $p['badge'] ); ?></span><?php endif; ?>
				</div>
				<?php $note = product_note( $p ); ?>
				<?php if ( '' !== $note ) : ?><p class="ac-prod__desc"><?php echo e( $note ); ?></p><?php endif; ?>
				<div class="ac-prod__specs">
					<?php foreach ( array_slice( $specs, 0, 4 ) as $spec ) : ?>
						<span><?php echo e( $spec ); ?></span>
					<?php endforeach; ?>
				</div>
				<div class="ac-prod__foot">
					<div>
						<?php if ( $quote ) : ?>
							<span class="ac-prod__price">面议</span>
						<?php else : ?>
							<span class="ac-prod__price">&yen;<?php echo e( money( $priceView['total'] ) ); ?><small><?php echo e( $priceView['unit'] ); ?></small></span>
							<?php if ( $priceView['months'] > 1 ) : ?>
								<div class="ac-prod__pricenote">折合 &yen;<?php echo e( money( $priceView['monthly'] ) ); ?>/月</div>
							<?php endif; ?>
						<?php endif; ?>
					</div>
					<a class="ac-btn ac-btn--primary" href="<?php echo fubi_url( 'product' ); ?>">查看并购买</a>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
