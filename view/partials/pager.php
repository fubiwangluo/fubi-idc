<?php
/**
 * 简易分页。
 *
 * @var string $pagerBase
 * @var int    $pagerPage
 * @var int    $pagerPages
 * @var array  $pagerQuery
 */
$pagerPage  = max(1, (int) ( $pagerPage ?? 1 ));
$pagerPages = max(1, (int) ( $pagerPages ?? 1 ));
$pagerBase  = (string) ( $pagerBase ?? '' );
$pagerQuery = (array) ( $pagerQuery ?? array() );
$pagerUrl   = static function ( int $page ) use ( $pagerBase, $pagerQuery ) : string {
	return $pagerBase . '?' . http_build_query( array_merge( $pagerQuery, array( 'page' => $page ) ) );
};
?>
<?php if ( $pagerPages > 1 ) : ?>
	<nav class="ac-pager" aria-label="分页">
		<?php if ( $pagerPage > 1 ) : ?>
			<a class="ac-pager__link" href="<?php echo e( $pagerUrl( $pagerPage - 1 ) ); ?>">上一页</a>
		<?php endif; ?>
		<?php for ( $i = max( 1, $pagerPage - 2 ); $i <= min( $pagerPages, $pagerPage + 2 ); $i++ ) : ?>
			<a class="ac-pager__link<?php echo $i === $pagerPage ? ' is-active' : ''; ?>" href="<?php echo e( $pagerUrl( $i ) ); ?>"><?php echo $i; ?></a>
		<?php endfor; ?>
		<?php if ( $pagerPage < $pagerPages ) : ?>
			<a class="ac-pager__link" href="<?php echo e( $pagerUrl( $pagerPage + 1 ) ); ?>">下一页</a>
		<?php endif; ?>
		<span class="ac-pager__info">共 <?php echo $pagerPages; ?> 页</span>
	</nav>
<?php endif; ?>
