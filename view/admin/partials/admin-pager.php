<?php
/**
 * 后台通用分页。
 *
 * @var string $pagerBase
 * @var int    $pagerPage
 * @var int    $pagerPages
 * @var array  $pagerQuery
 */
$pagerBase  = (string) ( $pagerBase ?? '' );
$pagerPage  = max(1, (int) ( $pagerPage ?? 1 ));
$pagerPages = max(1, (int) ( $pagerPages ?? 1 ));
$pagerQuery = (array) ( $pagerQuery ?? array() );
$pagerUrl   = static function ( int $page ) use ( $pagerBase, $pagerQuery ) : string {
	return $pagerBase . '?' . http_build_query( array_merge( $pagerQuery, array( 'page' => $page ) ) );
};
?>
<?php if ( $pagerPages > 1 ) : ?>
	<nav class="mt-3" aria-label="分页">
		<ul class="pagination pagination-sm mb-0">
			<li class="page-item<?php echo $pagerPage <= 1 ? ' disabled' : ''; ?>">
				<a class="page-link" href="<?php echo e( $pagerUrl( max( 1, $pagerPage - 1 ) ) ); ?>">上一页</a>
			</li>
			<?php for ( $i = max( 1, $pagerPage - 2 ); $i <= min( $pagerPages, $pagerPage + 2 ); $i++ ) : ?>
				<li class="page-item<?php echo $i === $pagerPage ? ' active' : ''; ?>">
					<a class="page-link" href="<?php echo e( $pagerUrl( $i ) ); ?>"><?php echo $i; ?></a>
				</li>
			<?php endfor; ?>
			<li class="page-item<?php echo $pagerPage >= $pagerPages ? ' disabled' : ''; ?>">
				<a class="page-link" href="<?php echo e( $pagerUrl( min( $pagerPages, $pagerPage + 1 ) ) ); ?>">下一页</a>
			</li>
			<li class="page-item disabled"><span class="page-link">共 <?php echo $pagerPages; ?> 页 / <?php echo (int) ( $pagerTotal ?? 0 ); ?> 条</span></li>
		</ul>
	</nav>
<?php endif; ?>
