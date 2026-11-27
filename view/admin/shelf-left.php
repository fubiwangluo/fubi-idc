<?php
/**
 * 批量上架商品 · 左栏：待上架。
 *
 * @var array|null $catalog
 * @var array      $local_groups
 */
$catalog = $catalog ?: null;
$groups  = $catalog ? array_merge( $catalog['groups'] ?? array(), $catalog['ungrouped'] ?? array() ) : array();
?>
<?php if ( ! $catalog ) : ?>
	<div class="admin-card text-center py-5">
		<p class="text-muted mb-0">还没有拉取目录，点上方「拉取 / 刷新目录」。</p>
	</div>
<?php elseif ( ! $groups ) : ?>
	<div class="admin-card text-center py-5">
		<p class="text-muted mb-0">上游没有返回商品。</p>
	</div>
<?php else : ?>
	<div class="shelf-col__head">
		<h3 class="shelf-col__title">待上架 <span class="text-muted small"><?php echo count( $groups ); ?> 个分组</span></h3>
		<div class="shelf-col__tools">
			<button class="btn btn-sm btn-link text-decoration-none p-0" type="button" data-expand-all="left">全部展开</button>
			<button class="btn btn-sm btn-link text-decoration-none p-0" type="button" data-collapse-all="left">全部收起</button>
			<label class="shelf-col__all">
				<input class="form-check-input" type="checkbox" id="checkAll"> 全选
			</label>
		</div>
	</div>

	<div class="shelf-filters">
		<?php
		// 一级分组（fid）=> 二级分组列表，未抓取到归属的放到「其他分组」。
		$filterParents = array();
		foreach ( $groups as $g ) {
			$fid   = (int) ( $g['parent_fid'] ?? 0 );
			$pkey  = $fid > 0 ? 'f' . $fid : 'other';
			$pname = trim( (string) ( $g['parent_name'] ?? '' ) );
			if ( '' === $pname ) {
				$pname = '其他分组';
			}
			if ( ! isset( $filterParents[ $pkey ] ) ) {
				$filterParents[ $pkey ] = array( 'name' => $pname, 'groups' => array() );
			}
			$filterParents[ $pkey ]['groups'][] = $g;
		}
		// 一级分组按 fid 排序，「其他分组」放最后。
		uksort( $filterParents, static function ( $a, $b ) {
			if ( 'other' === $a ) { return 1; }
			if ( 'other' === $b ) { return -1; }
			return (int) substr( $a, 1 ) <=> (int) substr( $b, 1 );
		} );
		?>
		<div class="shelf-filter-row">
			<span class="shelf-filter-label">一级分组</span>
			<button class="btn btn-sm btn-primary" type="button" data-shelf-parent="all">全部</button>
			<?php foreach ( $filterParents as $pkey => $parent ) : ?>
				<button class="btn btn-sm btn-light" type="button" data-shelf-parent="<?php echo e( $pkey ); ?>">
					<?php echo e( $parent['name'] ); ?><span class="badge text-bg-light ms-1"><?php echo count( $parent['groups'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
		<div class="shelf-filter-row shelf-filter-row--sub" data-shelf-child-row hidden>
			<span class="shelf-filter-label">二级分组</span>
			<?php foreach ( $filterParents as $pkey => $parent ) : ?>
				<div class="shelf-child-group" data-child-group="<?php echo e( $pkey ); ?>" hidden>
					<button class="btn btn-sm btn-primary" type="button" data-shelf-child="all" data-parent-key="<?php echo e( $pkey ); ?>">全部</button>
					<?php foreach ( $parent['groups'] as $g ) : ?>
						<?php
						$label = (string) $g['name'];
						if ( false !== strpos( $label, ' / ' ) ) {
							$label = substr( $label, strrpos( $label, ' / ' ) + 3 );
						}
						?>
						<button class="btn btn-sm btn-light" type="button"
							data-shelf-child="<?php echo e( (string) $g['upstream_group_id'] ); ?>"
							data-parent-key="<?php echo e( $pkey ); ?>"
							title="<?php echo e( (string) $g['name'] ); ?>">
							<?php echo e( $label ); ?><span class="badge text-bg-light ms-1"><?php echo count( $g['products'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		$hasVisibility = false;
		foreach ( $groups as $g ) {
			foreach ( $g['products'] as $gp ) {
				if ( null !== ( $gp['upstream_visible'] ?? null ) ) {
					$hasVisibility = true;
					break 2;
				}
			}
		}
		?>
		<?php if ( $hasVisibility ) : ?>
			<div class="shelf-filter-row">
				<span class="shelf-filter-label">状态</span>
				<button class="btn btn-sm btn-primary" type="button" data-shelf-filter-vis="all">全部</button>
				<button class="btn btn-sm btn-light" type="button" data-shelf-filter-vis="1">上游已上架</button>
				<button class="btn btn-sm btn-light" type="button" data-shelf-filter-vis="0">上游隐藏/下架</button>
			</div>
		<?php endif; ?>
		<?php
		$unnamedCount = 0;
		foreach ( $groups as $g ) {
			if ( preg_match( '/^分组\s*\d+$/u', trim( (string) $g['name'] ) ) ) {
				$unnamedCount++;
			}
		}
		?>
		<?php if ( $unnamedCount > 0 ) : ?>
			<div class="shelf-unnamed-hint">
				<i class="bi bi-info-circle me-1"></i>
				有 <?php echo $unnamedCount; ?> 个分组未在上游购物车页面展示（隐藏/下架）或页面抓取失败，
				名称暂时显示为「分组 N」。可在下方「编辑分组名称」里一次性填写，保存后会用于后续拉取与上架。
			</div>
		<?php endif; ?>

		<?php $catalogSupplierId = (int) ( $catalog['supplier'] ?? 0 ); ?>
		<details class="shelf-name-editor">
			<summary>编辑分组名称（<?php echo count( $groups ); ?> 个分组）</summary>
			<form method="post" action="<?php echo fubi_url( 'admin/shelf/group-names' ); ?>" class="shelf-name-form">
				<?php echo admin_csrf_field(); ?>
				<input type="hidden" name="supplier_id" value="<?php echo $catalogSupplierId; ?>">
				<div class="shelf-name-grid">
					<?php foreach ( $groups as $g ) : ?>
						<?php $ngid = (string) $g['upstream_group_id']; ?>
						<label class="shelf-name-item">
							<span>#<?php echo e( $ngid ); ?></span>
							<input class="form-control form-control-sm" name="group_names[<?php echo e( $ngid ); ?>]" value="<?php echo e( (string) $g['name'] ); ?>">
						</label>
					<?php endforeach; ?>
				</div>
				<button class="btn btn-sm btn-primary mt-2" type="submit">保存分组名称</button>
			</form>
		</details>
	</div>

	<?php foreach ( $groups as $g ) : ?>
		<?php $gid = (string) $g['upstream_group_id']; ?>
		<?php $cardParent = (int) ( $g['parent_fid'] ?? 0 ) > 0 ? 'f' . (int) $g['parent_fid'] : 'other'; ?>
		<div class="admin-card shelf-group" data-collapse="up:<?php echo e( $gid ); ?>" data-shelf-card="<?php echo e( $gid ); ?>" data-shelf-parent-key="<?php echo e( $cardParent ); ?>">
			<div class="shelf-group__bar">
				<button class="shelf-group__toggle" type="button" data-collapse-toggle>
					<i class="bi bi-chevron-right shelf-group__caret"></i>
					<input class="form-check-input shelf-group__check" type="checkbox" data-group-check="<?php echo e( $gid ); ?>" onclick="event.stopPropagation()">
					<span class="shelf-group__name"><?php echo e( $g['name'] ); ?></span>
					<span class="shelf-group__count"><?php echo count( $g['products'] ); ?> 个商品</span>
					<span class="shelf-group__picked" data-group-picked="<?php echo e( $gid ); ?>"></span>
				</button>
				<?php if ( '' !== $gid ) : ?>
					<div class="shelf-group__assign shelf-group__local-name">
						<span class="small text-muted">本地名</span>
						<input class="form-control form-control-sm" form="shelfForm" name="group_names[<?php echo e( $gid ); ?>]" value="<?php echo e( (string) $g['name'] ); ?>" title="上架时使用的本地分组名称">
					</div>
					<div class="shelf-group__assign">
						<span class="small text-muted">归到</span>
						<?php
						$groupChildren = array();
						$groupTops     = array();
						foreach ( $local_groups as $lg ) {
							if ( (int) $lg['parent_id'] > 0 ) {
								$groupChildren[ (int) $lg['parent_id'] ][] = $lg;
							} else {
								$groupTops[] = $lg;
							}
						}
						?>
						<select class="form-select form-select-sm" form="shelfForm" name="group_ids[<?php echo e( $gid ); ?>]">
							<option value="0">＋ 新建分组（<?php echo e( $g['name'] ); ?>）</option>
							<?php foreach ( $groupTops as $lg ) : ?>
								<?php $lgid = (int) $lg['id']; ?>
								<?php if ( ! empty( $groupChildren[ $lgid ] ) ) : ?>
									<optgroup label="<?php echo e( $lg['local_name'] ?: $lg['name'] ); ?>（请选择二级分组）">
										<?php foreach ( $groupChildren[ $lgid ] as $child ) : ?>
											<option value="<?php echo (int) $child['id']; ?>">　└ <?php echo e( $child['local_name'] ?: $child['name'] ); ?></option>
										<?php endforeach; ?>
									</optgroup>
								<?php else : ?>
									<option value="<?php echo $lgid; ?>"><?php echo e( $lg['local_name'] ?: $lg['name'] ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endif; ?>
			</div>

			<div class="shelf-group__body table-wrap">
				<table class="table table-sm align-middle mb-0 shelf-table">
					<thead>
						<tr>
							<th style="width:32px"></th>
							<th>商品</th>
							<th style="width:90px">周期</th>
							<th style="width:100px">上游成本</th>
							<th style="width:80px">库存</th>
							<th style="width:110px">上架售价</th>
							<th style="width:76px">状态</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $g['products'] as $p ) : ?>
							<?php
							$upVisible = $p['upstream_visible'] ?? null;
							$visAttr   = null === $upVisible ? '' : ( $upVisible ? '1' : '0' );
							?>
							<tr class="<?php echo $p['on_shelf'] ? 'is-shelf' : ''; ?>" data-shelf-vis="<?php echo e( $visAttr ); ?>">
								<td>
									<input class="form-check-input shelf-check" form="shelfForm" type="checkbox" name="ids[]"
										value="<?php echo e( $p['upstream_id'] ); ?>"
										data-group="<?php echo e( $gid ); ?>"
										data-name="<?php echo e( $p['name'] ); ?>"
										data-cost="<?php echo ! empty( $can_cost ) ? e( (string) $p['cost_local'] ) : ''; ?>">
								</td>
								<td>
									<div class="fw-semibold">
										<?php echo e( $p['name'] ); ?>
										<?php if ( false === $upVisible ) : ?><span class="badge text-bg-warning ms-1">上游隐藏</span><?php endif; ?>
										<?php if ( $p['on_shelf'] ) : ?><span class="badge text-bg-success ms-1">本站已上架</span><?php endif; ?>
									</div>
									<div class="text-muted small">上游 #<?php echo e( $p['upstream_id'] ); ?></div>
								</td>
								<td class="small text-muted"><?php echo e( $p['cycle_label'] ?: $p['cycle'] ); ?></td>
								<td class="small"><?php echo ! empty( $can_cost ) ? '¥' . e( number_format( (float) $p['cost_local'], 2 ) ) : '—'; ?></td>
								<td class="small text-muted"><?php echo (int) $p['stock'] < 0 ? '不限' : (int) $p['stock']; ?></td>
								<td class="shelf-price"><?php echo ! empty( $can_cost ) ? '¥' . e( number_format( (float) $p['cost_local'], 2 ) ) : '—'; ?></td>
								<td>
									<?php if ( $p['on_shelf'] ) : ?>
										<span class="badge text-bg-success">已上架</span>
									<?php else : ?>
										<span class="badge text-bg-light">未上架</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endforeach; ?>
<?php endif; ?>
