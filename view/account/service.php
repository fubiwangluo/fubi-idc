<?php
/**
 * 用户中心 · 服务详情。
 *
 * @var array      $service
 * @var array|null $product
 * @var array      $power
 * @var array      $config
 * @var array      $cycles
 */
$statusMap = array(
	'pending'    => '待开通',
	'active'     => '已开通',
	'suspended'  => '已暂停',
	'terminated' => '已删除',
);
$sid      = (int) $service['id'];
$status   = (string) $service['status'];
$powerOn  = ( $power['status'] ?? '' ) === 'on';
$powerLb  = ( $power['status'] ?? '' ) === 'unknown' ? '状态未知' : ( $powerOn ? '运行中' : '已关机' );
$canPower = 'active' === $status && '' !== (string) $service['upstream_host_id'];
$canRenew = in_array( $status, array( 'active', 'suspended' ), true );
$cycleName = cycle_name( (string) $service['cycle'] );
$specs     = $product ? array_slice( product_spec_map( $product ), 0, 10 ) : array();

$host      = $host_info ?? array();
$osRaw     = (string) ( $host['os'] ?? '' );
$osName    = trim( str_replace( '^', ' ', $osRaw ) );
$areaName  = trim( str_replace( '^', ' ', (string) ( $host['area'] ?? '' ) ) );
$loginName = (string) ( $host['domain'] ?? ( $service['username'] ?: '' ) );
$loginPass = (string) ( $service['password'] ?? '' );
$ipAddr    = (string) ( $host['dedicatedip'] ?? ( $service['ip'] ?: '' ) );
$statusDesc = (string) ( $host['domainstatus_desc'] ?? '' );
$payDesc   = (string) ( $host['cycle_desc'] ?? $cycleName );
$placeholder = array( '系统盘', '数据盘', '带宽', '流入带宽', '快照数量', '备份数量', 'IPv4数量', 'IPv6数量', 'IP数量', '流量', '' );
$hostSpecs = array_filter( array(
	'CPU'      => (string) ( $host['cpu'] ?? '' ),
	'内存'      => (string) ( $host['memory'] ?? '' ),
	'系统盘'    => (string) ( $host['system_disk_size'] ?? '' ),
	'数据盘'    => (string) ( $host['data_disk_size'] ?? '' ),
	'带宽'      => (string) ( $host['bw'] ?? '' ),
	'IP 数量'   => (string) ( $host['ip_num'] ?? '' ),
	'网络类型'  => (string) ( $host['network_type'] ?? '' ),
	'快照数量'  => (string) ( $host['snap_num'] ?? '' ),
	'备份数量'  => (string) ( $host['backup_num'] ?? '' ),
), static function ( $v ) use ( $placeholder ) {
	$v = trim( (string) $v );
	return '' !== $v
		&& ! in_array( $v, $placeholder, true )
		&& 0 !== strpos( $v, '不支持' )
		&& 0 !== strpos( $v, '不限制' );
} );
?>
<div class="sv-page">
	<?php if ( 'suspended' === $status ) : ?>
		<div class="ac-alert ac-alert--warning">
			<i class="bi bi-pause-circle"></i>
			服务已暂停：<?php echo e( $service['suspend_reason'] ?: '到期未续费' ); ?>。完成续费后会自动恢复。
		</div>
	<?php elseif ( 'terminated' === $status ) : ?>
		<div class="ac-alert ac-alert--danger">
			<i class="bi bi-archive"></i>
			服务已终止<?php echo ! empty( $service['terminate_at'] ) ? '（' . e( $service['terminate_at'] ) . '）' : ''; ?>，实例数据无法恢复。
		</div>
	<?php endif; ?>

	<section class="sv-hero">
		<div class="sv-hero__title-row">
			<h1 class="sv-hero__title"><?php echo e( $service['name'] ); ?></h1>
			<div class="sv-hero__state">
				<span class="sv-state">
					<i class="sv-dot sv-dot--<?php echo e( account_badge_class( $status ) ); ?>"></i><?php echo e( $statusMap[ $status ] ?? $status ); ?>
				</span>
				<?php if ( $canPower ) : ?>
					<span class="sv-state" data-power-state>
						<i class="sv-dot sv-dot--power<?php echo $powerOn ? ' is-on' : ''; ?>" data-power-dot></i><span data-power-label><?php echo e( $powerLb ); ?></span>
					</span>
				<?php endif; ?>
				<span class="sv-state sv-state--muted"><?php echo e( $cycleName ); ?></span>
			</div>
		</div>

		<dl class="sv-hero__facts">
			<div>
				<dt>IP 地址</dt>
				<dd><?php echo e( $service['ip'] ?: '未分配' ); ?></dd>
			</div>
			<div>
				<dt>实例名称</dt>
				<dd><?php echo e( $service['username'] ?: '—' ); ?></dd>
			</div>
			<div>
				<dt>到期时间</dt>
				<dd><?php echo e( $service['due_at'] ? date( 'Y-m-d', strtotime( (string) $service['due_at'] ) ) : '—' ); ?></dd>
			</div>
			<div>
				<dt>周期费用</dt>
				<dd>&yen;<?php echo e( money( (float) $service['amount'] ) ); ?> / <?php echo e( $cycleName ); ?></dd>
			</div>
		</dl>
	</section>

	<?php if ( 'installing' === (string) ( $service['reinstall_status'] ?? '' ) ) : ?>
		<div class="ac-alert ac-alert--warning">
			<i class="bi bi-hdd-network"></i>
			系统正在安装<?php echo ! empty( $service['reinstall_os'] ) ? '（' . e( $service['reinstall_os'] ) . '）' : ''; ?>，
			通常 5–15 分钟完成。安装期间实例可能无法访问。
			<button class="btn btn-sm btn-outline-secondary ms-2" type="button" onclick="window.location.reload()">刷新状态</button>
		</div>
	<?php elseif ( 'done' === (string) ( $service['reinstall_status'] ?? '' ) && ! empty( $service['reinstall_at'] ) && strtotime( (string) $service['reinstall_at'] ) > time() - 7 * 86400 ) : ?>
		<div class="ac-card" style="margin-bottom:16px;border-color:#B7E2C0;background:#F4FFF7">
			<div class="ac-card__head">
				<div>
					<h2 class="ac-card__title">系统安装完成</h2>
					<p class="ac-card__desc">建议按下面几步完成初始化，避免上线后才发现问题。</p>
				</div>
			</div>
			<ol class="mb-3" style="padding-left:20px;line-height:2">
				<li>设置监控告警，CPU / 内存 / 网络异常时及时收到通知</li>
				<li>修改默认密码，并确认安全组只开放必要端口</li>
				<li>完成业务部署后，创建一次快照或备份</li>
			</ol>
			<div class="d-flex flex-wrap gap-2">
				<a class="btn btn-sm btn-primary" href="<?php echo fubi_url( 'account/services/' . $sid . '/monitor-settings' ); ?>">设置监控</a>
				<?php if ( $canPower ) : ?><button class="btn btn-sm btn-outline-secondary" type="button" id="sv-password-onboard">修改密码</button><?php endif; ?>
				<a class="btn btn-sm btn-outline-secondary" href="<?php echo fubi_url( 'tutorials' ); ?>" target="_blank" rel="noopener">查看使用教程</a>
			</div>
		</div>
	<?php elseif ( 'active' === $status && empty( $monitor['enabled'] ) ) : ?>
		<div class="ac-alert ac-alert--info">
			<i class="bi bi-activity"></i>
			还没有开启监控告警。开启后可在 CPU、内存、网络异常或实例离线时收到提醒。
			<a class="ms-2" href="<?php echo fubi_url( 'account/services/' . $sid . '/monitor-settings' ); ?>">去设置</a>
		</div>
	<?php endif; ?>

	<?php if ( 'pending' === $status ) : ?>
		<div class="sv-notice">
			服务正在开通中，通常几分钟内完成。上方是下单时选择的配置，开通后这里会显示 IP、登录信息与操作按钮。
		</div>
	<?php endif; ?>

	<?php if ( $canPower ) : ?>
		<section class="sv-toolbar">
			<div class="sv-toolbar__group">
				<span class="sv-toolbar__label">电源</span>
				<form method="post" action="<?php echo fubi_url( 'account/services/' . $sid . '/on' ); ?>">
					<?php echo account_csrf_field(); ?>
					<button type="submit" class="btn btn-sm btn-outline-secondary" data-confirm="确定要开机吗？"><i class="bi bi-power"></i> 开机</button>
				</form>
				<form method="post" action="<?php echo fubi_url( 'account/services/' . $sid . '/off' ); ?>">
					<?php echo account_csrf_field(); ?>
					<button type="submit" class="btn btn-sm btn-outline-secondary" data-confirm="确定要关机吗？"><i class="bi bi-stop-circle"></i> 关机</button>
				</form>
				<form method="post" action="<?php echo fubi_url( 'account/services/' . $sid . '/reboot' ); ?>">
					<?php echo account_csrf_field(); ?>
					<button type="submit" class="btn btn-sm btn-outline-secondary" data-confirm="确定要重启吗？"><i class="bi bi-arrow-repeat"></i> 重启</button>
				</form>
			</div>

			<div class="sv-toolbar__group">
				<span class="sv-toolbar__label">高级</span>
				<form method="post" action="<?php echo fubi_url( 'account/services/' . $sid . '/hard_off' ); ?>">
					<?php echo account_csrf_field(); ?>
					<button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="强制关机可能导致数据丢失，确定继续吗？"><i class="bi bi-exclamation-octagon"></i> 强制关机</button>
				</form>
				<form method="post" action="<?php echo fubi_url( 'account/services/' . $sid . '/hard_reboot' ); ?>">
					<?php echo account_csrf_field(); ?>
					<button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="强制重启可能导致数据丢失，确定继续吗？"><i class="bi bi-lightning-charge"></i> 强制重启</button>
				</form>
				<button type="button" class="btn btn-sm btn-outline-secondary" id="sv-password"><i class="bi bi-key"></i> 重置密码</button>
				<button type="button" class="btn btn-sm btn-outline-warning" id="sv-reinstall"><i class="bi bi-hdd-network"></i> 重装系统</button>
			</div>

			<div class="sv-toolbar__group sv-toolbar__group--end">
				<button type="button" class="btn btn-sm btn-dark" id="sv-vnc"><i class="bi bi-display"></i> VNC 控制台</button>
			</div>
		</section>
	<?php endif; ?>

	<section class="sv-card sv-monitor">
		<header class="sv-card__head">
			<h2 class="sv-card__title">实例监控</h2>
			<div class="sv-monitor__tools">
				<div class="sv-range" id="sv-monitor-range">
					<button type="button" class="sv-range__btn" data-range="1h">1 小时</button>
					<button type="button" class="sv-range__btn is-active" data-range="6h">6 小时</button>
					<button type="button" class="sv-range__btn" data-range="24h">24 小时</button>
					<button type="button" class="sv-range__btn" data-range="7d">7 天</button>
				</div>
				<span class="sv-card__hint" id="sv-monitor-tip">每 20 秒自动刷新</span>
				<a class="sv-mini-btn" href="<?php echo fubi_url( 'account/services/' . $sid . '/monitor-settings' ); ?>">监控设置</a>
				<button type="button" class="sv-mini-btn" id="sv-monitor-refresh">刷新</button>
			</div>
		</header>
		<div class="sv-charts" id="sv-charts">
			<?php foreach ( array(
				'cpu'    => 'CPU 使用率',
				'memory' => '内存',
				'disk'   => '磁盘 I/O',
				'flow'   => '网络流量',
			) as $k => $label ) : ?>
				<div class="sv-chart" data-chart="<?php echo e( $k ); ?>">
					<div class="sv-chart__head">
						<span class="sv-chart__name"><?php echo e( $label ); ?></span>
						<span class="sv-chart__legend" data-legend></span>
					</div>
					<div class="sv-chart__body" data-plot>
						<p class="sv-chart__empty">加载中…</p>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		</section>

	<?php if ( $canPower ) : ?>
		<section class="sv-card" id="sv-storage">
			<header class="sv-card__head">
				<h2 class="sv-card__title">快照与备份</h2>
				<div class="sv-monitor__tools">
					<span class="sv-card__hint" id="sv-storage-tip">按需加载</span>
					<button type="button" class="sv-mini-btn" id="sv-storage-refresh">刷新</button>
				</div>
			</header>

			<div class="row g-3">
				<div class="col-lg-6">
					<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
						<b>快照</b>
						<div class="d-flex gap-1">
							<input class="form-control form-control-sm" id="sv-snap-name" placeholder="快照名称（可选）" style="width:150px">
							<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-snap-create">创建快照</button>
						</div>
					</div>
					<div class="table-responsive">
						<table class="table table-sm align-middle mb-0">
							<thead><tr><th>名称</th><th>创建时间</th><th class="text-end">操作</th></tr></thead>
							<tbody id="sv-snap-body"><tr><td colspan="3" class="text-muted text-center py-3">加载中…</td></tr></tbody>
						</table>
					</div>
					<p class="sv-help mb-0 mt-2" id="sv-snap-note"></p>
				</div>

				<div class="col-lg-6">
					<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
						<b>备份</b>
						<div class="d-flex gap-1">
							<input class="form-control form-control-sm" id="sv-bak-name" placeholder="备份名称（可选）" style="width:150px">
							<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-bak-create">创建备份</button>
						</div>
					</div>
					<div class="table-responsive">
						<table class="table table-sm align-middle mb-0">
							<thead><tr><th>名称</th><th>创建时间</th><th class="text-end">操作</th></tr></thead>
							<tbody id="sv-bak-body"><tr><td colspan="3" class="text-muted text-center py-3">加载中…</td></tr></tbody>
						</table>
					</div>
					<p class="sv-help mb-0 mt-2" id="sv-bak-note"></p>
				</div>
			</div>
		</section>

		<section class="sv-card" id="sv-sg">
			<header class="sv-card__head">
				<h2 class="sv-card__title">安全组</h2>
				<span class="sv-card__hint" id="sv-sg-current">当前：未绑定</span>
			</header>

			<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
				<div class="d-flex gap-1">
					<input class="form-control form-control-sm" id="sv-sg-name" placeholder="新安全组名称" style="width:170px">
					<input class="form-control form-control-sm" id="sv-sg-desc" placeholder="描述（可选）" style="width:180px">
					<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-sg-create">创建安全组</button>
				</div>
				<button class="btn btn-sm btn-light" type="button" id="sv-sg-detach" hidden>解绑当前安全组</button>
			</div>

			<div class="table-responsive">
				<table class="table table-sm align-middle mb-0">
					<thead><tr><th>名称</th><th>描述</th><th>创建时间</th><th class="text-end">操作</th></tr></thead>
					<tbody id="sv-sg-body"><tr><td colspan="4" class="text-muted text-center py-3">加载中…</td></tr></tbody>
				</table>
			</div>
			<p class="sv-help mb-0 mt-2" id="sv-sg-note"></p>

			<div id="sv-sg-rules" class="mt-4" hidden>
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
					<b>规则 <span class="text-muted small" id="sv-sg-rules-title"></span></b>
					<button class="btn btn-sm btn-light" type="button" id="sv-sg-rules-close">收起</button>
				</div>
				<div class="row g-2 align-items-end mb-2">
					<div class="col-md-2">
						<label class="form-label small mb-1">方向</label>
						<select class="form-select form-select-sm" id="sv-rule-direction">
							<option value="in">入站</option>
							<option value="out">出站</option>
						</select>
					</div>
					<div class="col-md-2">
						<label class="form-label small mb-1">协议</label>
						<select class="form-select form-select-sm" id="sv-rule-protocol">
							<option value="tcp">TCP</option>
							<option value="udp">UDP</option>
							<option value="icmp">ICMP</option>
							<option value="all">全部</option>
						</select>
					</div>
					<div class="col-md-2">
						<label class="form-label small mb-1">端口</label>
						<input class="form-control form-control-sm" id="sv-rule-port" placeholder="22 或 80-90">
					</div>
					<div class="col-md-3">
						<label class="form-label small mb-1">来源 IP</label>
						<input class="form-control form-control-sm" id="sv-rule-ip" value="0.0.0.0/0">
					</div>
					<div class="col-md-3">
						<label class="form-label small mb-1">备注</label>
						<div class="d-flex gap-1">
							<input class="form-control form-control-sm" id="sv-rule-desc" placeholder="可选">
							<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-rule-create">添加</button>
						</div>
					</div>
				</div>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0">
						<thead><tr><th>方向</th><th>协议</th><th>端口</th><th>来源</th><th>备注</th><th class="text-end">操作</th></tr></thead>
						<tbody id="sv-rule-body"><tr><td colspan="6" class="text-muted text-center py-3">加载中…</td></tr></tbody>
					</table>
				</div>
			</div>
		</section>

		<section class="sv-card" id="sv-advanced">
			<header class="sv-card__head">
				<h2 class="sv-card__title">高级管理</h2>
				<span class="sv-card__hint" id="sv-adv-tip">配置升级、磁盘、IP、备份数量、VPC 与退订</span>
			</header>

			<div class="d-flex flex-wrap gap-1 mb-3" id="sv-adv-tabs">
				<button type="button" class="sv-mini-btn active" data-adv-tab="upgrade">配置升级</button>
				<button type="button" class="sv-mini-btn" data-adv-tab="disk">磁盘</button>
				<button type="button" class="sv-mini-btn" data-adv-tab="ip">IP 与备份</button>
				<button type="button" class="sv-mini-btn" data-adv-tab="vpc">VPC</button>
				<button type="button" class="sv-mini-btn" data-adv-tab="image">镜像</button>
				<button type="button" class="sv-mini-btn" data-adv-tab="cancel">退订</button>
			</div>

			<div data-adv-panel="upgrade">
				<div class="row g-2 align-items-end">
					<div class="col-6 col-md-2"><label class="form-label small mb-1">CPU（核）</label><input class="form-control form-control-sm" id="sv-adv-cpu" placeholder="如 4"></div>
					<div class="col-6 col-md-2"><label class="form-label small mb-1">内存（G）</label><input class="form-control form-control-sm" id="sv-adv-memory" placeholder="如 8"></div>
					<div class="col-6 col-md-2"><label class="form-label small mb-1">带宽（M）</label><input class="form-control form-control-sm" id="sv-adv-bw" placeholder="如 10"></div>
					<div class="col-6 col-md-2"><label class="form-label small mb-1">流量（G）</label><input class="form-control form-control-sm" id="sv-adv-flow" placeholder="如 1000"></div>
					<div class="col-6 col-md-2"><label class="form-label small mb-1">防御（G）</label><input class="form-control form-control-sm" id="sv-adv-defence" placeholder="如 20"></div>
					<div class="col-12 col-md-2 d-flex gap-1">
						<button class="btn btn-sm btn-outline-secondary flex-fill" type="button" id="sv-adv-upgrade-quote">询价</button>
						<button class="btn btn-sm btn-primary flex-fill" type="button" id="sv-adv-upgrade-order">提交</button>
					</div>
				</div>
				<p class="sv-help mb-0 mt-2" id="sv-adv-upgrade-note">只填需要调整的项目，未填写的保持不变。</p>
			</div>

			<div data-adv-panel="disk" hidden>
				<div class="table-responsive mb-3">
					<table class="table table-sm align-middle mb-0">
						<thead><tr><th>磁盘</th><th>容量</th><th>类型</th><th>状态</th><th class="text-end">操作</th></tr></thead>
						<tbody id="sv-adv-disk-body"><tr><td colspan="5" class="text-muted text-center py-3">加载中…</td></tr></tbody>
					</table>
				</div>
				<div class="row g-2 align-items-end mb-2">
					<div class="col-6 col-md-3"><label class="form-label small mb-1">新增数据盘（G）</label><input class="form-control form-control-sm" id="sv-adv-disk-size" type="number" min="1" placeholder="如 50"></div>
					<div class="col-6 col-md-3"><label class="form-label small mb-1">磁盘类型</label><input class="form-control form-control-sm" id="sv-adv-disk-type" placeholder="如 ssd"></div>
					<div class="col-12 col-md-6 d-flex gap-1">
						<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-adv-disk-price">询价</button>
						<button class="btn btn-sm btn-primary" type="button" id="sv-adv-disk-order">购买磁盘</button>
					</div>
				</div>
				<div class="row g-2 align-items-end">
					<div class="col-6 col-md-3"><label class="form-label small mb-1">扩容磁盘</label><select class="form-select form-select-sm" id="sv-adv-resize-id"><option value="">选择磁盘</option></select></div>
					<div class="col-6 col-md-3"><label class="form-label small mb-1">新容量（G）</label><input class="form-control form-control-sm" id="sv-adv-resize-size" type="number" min="1"></div>
					<div class="col-12 col-md-6 d-flex gap-1">
						<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-adv-resize-price">询价</button>
						<button class="btn btn-sm btn-primary" type="button" id="sv-adv-resize-order">提交扩容</button>
					</div>
				</div>
				<p class="sv-help mb-0 mt-2" id="sv-adv-disk-note"></p>
			</div>

			<div data-adv-panel="ip" hidden>
				<div class="row g-2 align-items-end mb-3">
					<div class="col-6 col-md-2"><label class="form-label small mb-1">附加 IPv4</label><input class="form-control form-control-sm" id="sv-adv-ip-num" type="number" min="0" value="0"></div>
					<div class="col-6 col-md-2"><label class="form-label small mb-1">附加 IPv6</label><input class="form-control form-control-sm" id="sv-adv-ipv6-num" type="number" min="0" value="0"></div>
					<div class="col-12 col-md-4 d-flex gap-1">
						<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-adv-ip-quote">询价</button>
						<button class="btn btn-sm btn-primary" type="button" id="sv-adv-ip-order">提交 IP 变更</button>
					</div>
				</div>
				<div class="row g-2 align-items-end">
					<div class="col-6 col-md-2"><label class="form-label small mb-1">类型</label>
						<select class="form-select form-select-sm" id="sv-adv-bak-type"><option value="backup">备份</option><option value="snap">快照</option></select>
					</div>
					<div class="col-6 col-md-2"><label class="form-label small mb-1">数量</label><input class="form-control form-control-sm" id="sv-adv-bak-num" type="number" min="0" value="0"></div>
					<div class="col-12 col-md-4 d-flex gap-1">
						<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-adv-bak-quote">询价</button>
						<button class="btn btn-sm btn-primary" type="button" id="sv-adv-bak-order">提交数量变更</button>
					</div>
				</div>
				<p class="sv-help mb-0 mt-2" id="sv-adv-ip-note"></p>
			</div>

			<div data-adv-panel="vpc" hidden>
				<div class="table-responsive mb-3">
					<table class="table table-sm align-middle mb-0">
						<thead><tr><th>名称</th><th>网段</th><th>状态</th><th class="text-end">操作</th></tr></thead>
						<tbody id="sv-adv-vpc-body"><tr><td colspan="4" class="text-muted text-center py-3">加载中…</td></tr></tbody>
					</table>
				</div>
				<div class="row g-2 align-items-end">
					<div class="col-6 col-md-3"><label class="form-label small mb-1">VPC 名称</label><input class="form-control form-control-sm" id="sv-adv-vpc-name" placeholder="如 vpc-1"></div>
					<div class="col-6 col-md-3"><label class="form-label small mb-1">网段（可选）</label><input class="form-control form-control-sm" id="sv-adv-vpc-ips" placeholder="10.0.0.0/24"></div>
					<div class="col-12 col-md-6"><button class="btn btn-sm btn-primary" type="button" id="sv-adv-vpc-create">创建 VPC</button></div>
				</div>
				<p class="sv-help mb-0 mt-2" id="sv-adv-vpc-note"></p>
			</div>

			<div data-adv-panel="image" hidden>
				<div class="row g-2 align-items-end">
					<div class="col-12 col-md-5">
						<label class="form-label small mb-1">选择镜像</label>
						<select class="form-select form-select-sm" id="sv-adv-image-id"><option value="">加载中…</option></select>
					</div>
					<div class="col-12 col-md-7 d-flex gap-1">
						<button class="btn btn-sm btn-outline-secondary" type="button" id="sv-adv-image-check">检查价格</button>
						<button class="btn btn-sm btn-primary" type="button" id="sv-adv-image-order">购买镜像</button>
					</div>
				</div>
				<p class="sv-help mb-0 mt-2" id="sv-adv-image-note">仅对收费镜像需要购买，免费镜像下单时直接可用。</p>
			</div>

			<div data-adv-panel="cancel" hidden>
				<div class="row g-2 align-items-end">
					<div class="col-12 col-md-6"><label class="form-label small mb-1">退订原因</label><input class="form-control form-control-sm" id="sv-adv-cancel-reason" placeholder="选填"></div>
					<div class="col-12 col-md-6"><button class="btn btn-sm btn-outline-danger" type="button" id="sv-adv-cancel">申请退订（立即删除实例）</button></div>
				</div>
				<p class="sv-help mb-0 mt-2">退订后实例与数据将不可恢复，请确认已备份。</p>
			</div>
		</section>
	<?php endif; ?>

	<div class="sv-layout">
		<div class="sv-main">
			<section class="sv-card">
				<header class="sv-card__head">
					<h2 class="sv-card__title">登录信息</h2>
				</header>
				<dl class="sv-infogrid">
					<div><dt>实例名称</dt><dd><?php echo e( $loginName ?: '—' ); ?></dd></div>
					<div><dt>IP 地址</dt><dd><?php echo e( $ipAddr ?: '未分配' ); ?></dd></div>
					<div><dt>操作系统</dt><dd><?php echo e( $osName ?: '—' ); ?></dd></div>
					<div><dt>所在区域</dt><dd><?php echo e( $areaName ?: '—' ); ?></dd></div>
					<div>
						<dt>密码</dt>
						<dd>
							<?php if ( '' !== $loginPass ) : ?>
								<code class="sv-pass"><?php echo e( $loginPass ); ?></code>
							<?php else : ?>
								<span class="sv-muted-inline">未记录，可在控制台重置</span>
							<?php endif; ?>
						</dd>
					</div>
					<div><dt>连接方式</dt><dd>SSH / VNC 控制台</dd></div>
				</dl>
			</section>

			<?php if ( ! empty( $chips ) ) : ?>
				<section class="sv-card">
					<header class="sv-card__head">
						<h2 class="sv-card__title">实例配置</h2>
						<span class="sv-card__hint">已购买的实际配置</span>
					</header>
					<div class="sv-specgrid">
						<?php foreach ( $chips as $chip ) : ?>
							<div class="sv-spec">
								<span><?php echo e( $chip['label'] ); ?></span>
								<b><?php echo e( $chip['value'] ); ?></b>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php elseif ( $specs ) : ?>
				<section class="sv-card">
					<header class="sv-card__head">
						<h2 class="sv-card__title">商品规格</h2>
						<span class="sv-card__hint">参考区间，实际配置以下单记录为准</span>
					</header>
					<div class="sv-specgrid">
						<?php foreach ( $specs as $sp ) : ?>
							<div class="sv-spec">
								<span><?php echo e( $sp['label'] ?: '规格' ); ?></span>
								<b><?php echo e( $sp['value'] ); ?></b>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( $config ) : ?>
				<section class="sv-card">
					<header class="sv-card__head">
						<h2 class="sv-card__title">购买配置</h2>
						<span class="sv-card__hint">下单时选择</span>
					</header>
					<dl class="sv-cfg">
						<?php foreach ( $config as $row ) : ?>
							<div><dt><?php echo e( $row['label'] ?: '配置' ); ?></dt><dd><?php echo e( $row['value'] ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
				</section>
			<?php endif; ?>

			<section class="sv-card">
				<header class="sv-card__head">
					<h2 class="sv-card__title">系统信息</h2>
				</header>
				<dl class="sv-infogrid">
					<div><dt>系统状态</dt><dd><?php echo e( $statusDesc ?: ( $statusMap[ $status ] ?? $status ) ); ?></dd></div>
					<div><dt>计费方式</dt><dd><?php echo e( $payDesc ); ?></dd></div>
					<div>
						<dt>自动续费</dt>
						<dd>
							<form method="post" action="<?php echo fubi_url( 'account/services/' . $sid . '/auto-renew' ); ?>" class="d-inline-flex align-items-center gap-2 m-0">
								<?php echo account_csrf_field(); ?>
								<input type="hidden" name="enabled" value="<?php echo (int) ( $service['auto_renew'] ?? 0 ) === 1 ? '0' : '1'; ?>">
								<div class="form-check form-switch m-0">
									<input class="form-check-input" type="checkbox" role="switch" id="autoRenewSwitch" <?php echo (int) ( $service['auto_renew'] ?? 0 ) === 1 ? 'checked' : ''; ?>
										data-auto-renew <?php echo (int) ( $service['auto_renew'] ?? 0 ) === 1 ? 'data-on="1"' : ''; ?>">
								</div>
								<span class="small text-muted"><?php echo (int) ( $service['auto_renew'] ?? 0 ) === 1 ? '已开启' : '未开启'; ?></span>
							</form>
						</dd>
					</div>
					<div><dt>流量计费</dt><dd><?php echo e( (string) ( $host['traffic_bill_type'] ?? '—' ) ); ?></dd></div>
					<div><dt>开通时间</dt><dd><?php echo e( $service['reg_at'] ?: '—' ); ?></dd></div>
					<div><dt>到期时间</dt><dd><?php echo e( $service['due_at'] ?: '—' ); ?></dd></div>
				</dl>
			</section>

			<section class="sv-card">
				<header class="sv-card__head">
					<h2 class="sv-card__title">服务信息</h2>
				</header>
				<dl class="sv-infogrid">
					<div><dt>实例名称</dt><dd><?php echo e( $service['username'] ?: '—' ); ?></dd></div>
					<div><dt>开通时间</dt><dd><?php echo e( $service['reg_at'] ?: '—' ); ?></dd></div>
					<div><dt>到期时间</dt><dd><?php echo e( $service['due_at'] ?: '—' ); ?></dd></div>
					<div><dt>计费周期</dt><dd><?php echo e( $cycleName ); ?></dd></div>
					<div><dt>周期费用</dt><dd>&yen;<?php echo e( money( (float) $service['amount'] ) ); ?></dd></div>
					<div><dt>首付金额</dt><dd>&yen;<?php echo e( money( (float) $service['first_amount'] ) ); ?></dd></div>
				</dl>
			</section>
		</div>

		<aside class="sv-side">
			<?php if ( $canRenew ) : ?>
				<section class="sv-card">
					<h2 class="sv-card__title">续费</h2>
					<form class="sv-renew" method="post" data-pay-renew action="<?php echo fubi_url( 'account/services/' . $sid . '/renew' ); ?>">
						<?php echo account_csrf_field(); ?>
						<select name="cycle" class="form-select form-select-sm" aria-label="续费周期">
							<?php foreach ( $cycles as $ck => $cv ) : ?>
								<?php if ( (int) $service['supplier_id'] > 0 && $service['cycle'] !== $ck ) : continue; endif; ?>
								<option value="<?php echo e( $ck ); ?>"<?php echo $service['cycle'] === $ck ? ' selected' : ''; ?>><?php echo e( $cv[0] ); ?></option>
							<?php endforeach; ?>
						</select>
						<button class="btn btn-sm btn-dark" type="submit">去支付</button>
					</form>
					<p class="sv-help">选择余额或扫码支付，支付成功后自动完成续费。</p>
				</section>
			<?php endif; ?>

			<section class="sv-card">
				<h2 class="sv-card__title">需要帮助</h2>
				<p class="sv-help">无法开机、忘记信息或需要重装系统，可提交工单并附上该实例。</p>
				<a class="btn btn-sm btn-outline-secondary w-100" href="<?php echo fubi_url( 'account/tickets/new?service_id=' . $sid ); ?>">提交工单</a>
			</section>
		</aside>
	</div>
</div>

<div class="sv-modal" id="sv-password-modal" aria-hidden="true">
	<div class="sv-modal__mask" data-pw-close></div>
	<div class="sv-modal__box sv-modal__box--sm" role="dialog" aria-modal="true" aria-label="重置密码">
		<div class="sv-modal__head">
			<b>重置密码</b>
			<span class="sv-modal__tip">留空则自动生成随机密码</span>
			<button type="button" class="sv-modal__close" data-pw-close aria-label="关闭">×</button>
		</div>
		<form class="sv-modal__body" method="post" action="<?php echo fubi_url( 'account/services/' . $sid . '/password' ); ?>">
			<?php echo account_csrf_field(); ?>
			<label class="sv-field">
				<span>新密码</span>
				<input class="form-control" type="text" name="password" autocomplete="new-password" placeholder="至少 8 位，建议含大小写与符号">
			</label>
			<p class="sv-help">重置后请立刻用新密码连接实例；密码会显示在登录信息里。</p>
			<button class="btn btn-dark w-100" type="submit">确认重置</button>
		</form>
	</div>
</div>

<div class="sv-modal" id="sv-reinstall-modal" aria-hidden="true">
	<div class="sv-modal__mask" data-ri-close></div>
	<div class="sv-modal__box sv-modal__box--sm" role="dialog" aria-modal="true" aria-label="重装系统">
		<div class="sv-modal__head">
			<b>重装系统</b>
			<span class="sv-modal__tip">重装会清空系统盘数据</span>
			<button type="button" class="sv-modal__close" data-ri-close aria-label="关闭">×</button>
		</div>
		<form class="sv-modal__body" method="post" action="<?php echo fubi_url( 'account/services/' . $sid . '/reinstall' ); ?>" id="sv-reinstall-form" data-confirm="重装会清空系统盘数据，确定继续吗？">
			<?php echo account_csrf_field(); ?>
			<?php if ( empty( $os_list ) ) : ?>
				<p class="sv-warn">该实例没有可用的系统镜像列表，请联系客服处理。</p>
			<?php else : ?>
				<label class="sv-field">
					<span>系统镜像</span>
					<select name="sub_id" class="form-select" required>
						<?php
						$lastFamily = '';
						foreach ( $os_list as $os ) :
							if ( $os['family'] !== $lastFamily ) :
								if ( '' !== $lastFamily ) : echo '</optgroup>';
								endif;
								$lastFamily = $os['family'];
								echo '<optgroup label="' . e( $lastFamily ?: '系统' ) . '">';
							endif;
							?>
							<option value="<?php echo e( $os['id'] ); ?>"><?php echo e( $os['family'] . ' ' . $os['version'] ); ?></option>
							<?php
						endforeach;
						if ( '' !== $lastFamily ) : echo '</optgroup>';
						endif;
						?>
					</select>
				</label>
				<p class="sv-help">重装通常需要 5–15 分钟，期间实例不可用；系统盘数据会全部清空，请先备份。</p>
				<button class="btn btn-danger w-100" type="submit">开始重装</button>
			<?php endif; ?>
		</form>
	</div>
</div>

<?php if ( 'active' === $status ) : ?>
	<section class="sv-card">
		<header class="sv-card__head">
			<h2 class="sv-card__title">服务过户</h2>
			<span class="sv-card__hint">把该服务转移到另一个已实名的账号，后台审核后生效</span>
		</header>
		<div class="d-flex flex-wrap align-items-center gap-2">
			<a class="btn btn-sm btn-outline-secondary" href="<?php echo fubi_url( 'account/services/' . $sid . '/transfer' ); ?>"><i class="bi bi-arrow-left-right"></i> 申请过户</a>
			<span class="sv-help mb-0">过户后原账号不再拥有该服务，续费、工单和操作权限一并转移。</span>
		</div>
	</section>
<?php endif; ?>

<div class="sv-modal" id="sv-vnc-modal" aria-hidden="true">
	<div class="sv-modal__mask" data-sv-close></div>
	<div class="sv-modal__box" role="dialog" aria-modal="true" aria-label="VNC 控制台">
		<div class="sv-modal__head">
			<b>VNC 控制台</b>
			<span class="sv-modal__tip" id="sv-vnc-tip"></span>
			<button type="button" class="sv-modal__close" data-sv-close aria-label="关闭">×</button>
		</div>
		<div class="sv-modal__body" id="sv-vnc-body">
			<p class="sv-muted">正在获取 VNC 地址…</p>
		</div>
	</div>
</div>

<script>
(function () {
	var btn = document.getElementById('sv-vnc');
	var modal = document.getElementById('sv-vnc-modal');
	var body = document.getElementById('sv-vnc-body');
	var tip = document.getElementById('sv-vnc-tip');
	var api = <?php echo json_encode( fubi_url( 'account/services/' . $sid . '/vnc' ) ); ?>;

	function openModal() { if (modal) { modal.classList.add('is-open'); modal.setAttribute('aria-hidden', 'false'); } }
	function closeModal() {
		if (!modal) { return; }
		modal.classList.remove('is-open');
		modal.setAttribute('aria-hidden', 'true');
		if (body) { body.innerHTML = ''; }
	}
	Array.prototype.forEach.call(document.querySelectorAll('[data-sv-close]'), function (el) {
		el.addEventListener('click', closeModal);
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { closeModal(); }
	});

	if (btn) {
		btn.addEventListener('click', function () {
			btn.disabled = true;
			body.innerHTML = '<p class="sv-muted">正在获取 VNC 地址…</p>';
			tip.textContent = '';
			openModal();
			fetch(api, { credentials: 'same-origin' })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, data: j }; }); })
				.then(function (res) {
					if (!res.ok) { throw new Error(res.data.message || '获取失败'); }
					body.innerHTML = '';
					if (res.data.page || res.data.url) {
						var iframe = document.createElement('iframe');
						iframe.src = res.data.page || res.data.url;
						iframe.className = 'sv-vnc-frame';
						iframe.setAttribute('allow', 'clipboard-read; clipboard-write; fullscreen');
						body.appendChild(iframe);
					} else {
						throw new Error('暂时无法获取 VNC 地址');
					}
				})
				.catch(function (e) {
					body.innerHTML = '<p class="sv-warn">' + e.message + '</p>';
				})
				.then(function () { btn.disabled = false; });
		});
	}

	/* 密码显示 / 隐藏 */
	Array.prototype.forEach.call(document.querySelectorAll('[data-pass-toggle]'), function (btn) {
		btn.addEventListener('click', function () {
			var mask = btn.parentNode.querySelector('[data-pass-mask]');
			if (!mask) { return; }
			var shown = btn.getAttribute('data-shown') === '1';
			mask.textContent = shown ? '••••••••' : btn.getAttribute('data-pass');
			btn.textContent = shown ? '显示' : '隐藏';
			btn.setAttribute('data-shown', shown ? '0' : '1');
		});
	});

	/* 监控图表：自动刷新 + 时间窗滚动 */
	(function () {
		var api = <?php echo json_encode( fubi_url( 'account/services/' . $sid . '/monitor' ) ); ?>;
		var colors = {
			cpu: ['#165DFF'],
			memory: ['#FF7D00', '#00B42A'],
			disk: ['#165DFF', '#722ED1'],
			flow: ['#00B42A', '#F53F3F']
		};
		var nodes = Array.prototype.slice.call(document.querySelectorAll('[data-chart]'));
		var ranges = { '1h': 3600, '6h': 21600, '24h': 86400, '7d': 604800 };
		var current = '6h';
		var lastStamp = {};

		function fmt(v, unit) {
			if (unit === '%') { return v.toFixed(1) + '%'; }
			if (unit === 'GB') { return v.toFixed(1) + 'G'; }
			if (Math.abs(v) >= 1000) { return (v / 1000).toFixed(1) + 'k'; }
			return v.toFixed(2);
		}

		function parseTime(t) {
			var d = new Date(String(t).replace(/-/g, '/'));
			return isNaN(d.getTime()) ? 0 : d.getTime();
		}

		function slice(points, seconds) {
			if (!points.length) { return points; }
			var last = parseTime(points[points.length - 1].t);
			if (!last) { return points; }
			var from = last - seconds * 1000;
			var out = points.filter(function (p) { return parseTime(p.t) >= from; });
			return out.length ? out : points.slice(-2);
		}

		// Catmull-Rom 转三次贝塞尔，避免折线生硬
		function smoothPath(coords) {
			if (!coords.length) { return ''; }
			if (coords.length < 3) {
				return 'M' + coords.map(function (c) { return c[0].toFixed(1) + ' ' + c[1].toFixed(1); }).join('L');
			}
			var d = 'M' + coords[0][0].toFixed(1) + ' ' + coords[0][1].toFixed(1);
			var tension = 0.22;
			for (var i = 0; i < coords.length - 1; i++) {
				var p0 = coords[i - 1] || coords[i];
				var p1 = coords[i];
				var p2 = coords[i + 1];
				var p3 = coords[i + 2] || p2;
				var c1x = p1[0] + (p2[0] - p0[0]) * tension;
				var c1y = p1[1] + (p2[1] - p0[1]) * tension;
				var c2x = p2[0] - (p3[0] - p1[0]) * tension;
				var c2y = p2[1] - (p3[1] - p1[1]) * tension;
				d += 'C' + c1x.toFixed(1) + ' ' + c1y.toFixed(1) + ',' +
					c2x.toFixed(1) + ' ' + c2y.toFixed(1) + ',' +
					p2[0].toFixed(1) + ' ' + p2[1].toFixed(1);
			}
			return d;
		}

		function draw(box, data, animate) {
			var series = data.series || [];
			var unit = data.unit || '';
			var legend = box.querySelector('[data-legend]');
			var plot = box.querySelector('[data-plot]');
			legend.innerHTML = '';
			plot.innerHTML = '';

			var win = series.map(function (s) {
				return { name: s.name, points: slice(s.points || [], ranges[current]) };
			});
			var hasData = win.some(function (s) { return s.points.length > 0; });
			if (!hasData) {
				plot.innerHTML = '<p class="sv-chart__empty">暂无监控数据</p>';
				return;
			}

			var W = plot.clientWidth || 320;
			var H = 120;
			var padL = 34, padR = 6, padT = 8, padB = 18;
			var maxV = 0;
			win.forEach(function (s) {
				s.points.forEach(function (p) { if (p.v > maxV) { maxV = p.v; } });
			});
			if (maxV <= 0) { maxV = 1; }

			var ns = 'http://www.w3.org/2000/svg';
			var svg = document.createElementNS(ns, 'svg');
			svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
			svg.setAttribute('class', 'sv-chart__svg' + (animate ? ' is-slide' : ''));

			for (var g = 0; g <= 3; g++) {
				var y = padT + (H - padT - padB) * (g / 3);
				var line = document.createElementNS(ns, 'line');
				line.setAttribute('x1', padL);
				line.setAttribute('x2', W - padR);
				line.setAttribute('y1', y);
				line.setAttribute('y2', y);
				line.setAttribute('class', 'sv-chart__grid');
				svg.appendChild(line);

				var label = document.createElementNS(ns, 'text');
				label.setAttribute('x', padL - 6);
				label.setAttribute('y', y + 3);
				label.setAttribute('text-anchor', 'end');
				label.setAttribute('class', 'sv-chart__axis');
				label.textContent = fmt(maxV * (1 - g / 3), unit);
				svg.appendChild(label);
			}

			win.forEach(function (s, si) {
				var pts = s.points || [];
				if (!pts.length) { return; }
				var color = (colors[box.getAttribute('data-chart')] || ['#165DFF'])[si % 2] || '#165DFF';
				var stepX = pts.length > 1 ? (W - padL - padR) / (pts.length - 1) : 0;
				var coords = pts.map(function (p, i) {
					var x = padL + stepX * i;
					var y = padT + (H - padT - padB) * (1 - (p.v / maxV));
					return [x, y];
				});

				var path = smoothPath(coords);
				if (win.length === 1) {
					var area = document.createElementNS(ns, 'path');
					area.setAttribute('d', path + 'L' + coords[coords.length - 1][0].toFixed(1) + ' ' + (H - padB) + 'L' + coords[0][0].toFixed(1) + ' ' + (H - padB) + 'Z');
					area.setAttribute('fill', color);
					area.setAttribute('opacity', '0.1');
					svg.appendChild(area);
				}

				var poly = document.createElementNS(ns, 'path');
				poly.setAttribute('d', path);
				poly.setAttribute('fill', 'none');
				poly.setAttribute('stroke', color);
				poly.setAttribute('stroke-width', '1.5');
				poly.setAttribute('stroke-linejoin', 'round');
				svg.appendChild(poly);

				var item = document.createElement('span');
				item.className = 'sv-chart__legend-item';
				item.innerHTML = '<i style="background:' + color + '"></i>' + (s.name || '') + ' ' + fmt(pts[pts.length - 1].v, unit);
				legend.appendChild(item);
			});

			var first = win[0].points[0].t || '';
			var last = win[0].points[win[0].points.length - 1].t || '';
			var t1 = document.createElementNS(ns, 'text');
			t1.setAttribute('x', padL);
			t1.setAttribute('y', H - 5);
			t1.setAttribute('class', 'sv-chart__axis');
			t1.textContent = String(first).slice(5, 16);
			svg.appendChild(t1);

			var t2 = document.createElementNS(ns, 'text');
			t2.setAttribute('x', W - padR);
			t2.setAttribute('y', H - 5);
			t2.setAttribute('text-anchor', 'end');
			t2.setAttribute('class', 'sv-chart__axis');
			t2.textContent = String(last).slice(5, 16);
			svg.appendChild(t2);

			plot.appendChild(svg);
		}

		function load(silent) {
			var tip = document.getElementById('sv-monitor-tip');
			if (tip && !silent) { tip.textContent = '正在加载…'; }
			var moved = false;
			var jobs = nodes.map(function (box) {
				var type = box.getAttribute('data-chart');
				return fetch(api + '?type=' + type, { credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (data) {
						data = data || {};
						var series = data.series || [];
						var newest = '';
						series.forEach(function (s) {
							var pts = s.points || [];
							if (pts.length) {
								var t = pts[pts.length - 1].t || '';
								if (t > newest) { newest = t; }
							}
						});
						var advanced = newest !== '' && lastStamp[type] !== undefined && newest !== lastStamp[type];
						if (advanced) { moved = true; }
						lastStamp[type] = newest;
						draw(box, data, advanced);
					})
					.catch(function () { draw(box, {}); });
			});
			Promise.all(jobs).then(function () {
				if (tip) {
					var t = new Date();
					var hh = ('0' + t.getHours()).slice(-2);
					var mm = ('0' + t.getMinutes()).slice(-2);
					var ss = ('0' + t.getSeconds()).slice(-2);
					tip.textContent = (moved ? '已更新 ' : '更新于 ') + hh + ':' + mm + ':' + ss + ' · 每 20 秒刷新';
				}
			});
		}

		var rangeBox = document.getElementById('sv-monitor-range');
		if (rangeBox) {
			Array.prototype.forEach.call(rangeBox.querySelectorAll('[data-range]'), function (btn) {
				btn.addEventListener('click', function () {
					current = btn.getAttribute('data-range');
					Array.prototype.forEach.call(rangeBox.querySelectorAll('[data-range]'), function (b) {
						b.classList.toggle('is-active', b === btn);
					});
					load(true);
				});
			});
		}

		var refresh = document.getElementById('sv-monitor-refresh');
		if (refresh) { refresh.addEventListener('click', function () { load(false); }); }

		if (nodes.length) {
			load(false);
			setInterval(function () {
				if (document.hidden) { return; }
				load(true);
			}, 20000);
		}

		window.addEventListener('resize', function () {
			clearTimeout(window.__svChartTimer);
			window.__svChartTimer = setTimeout(function () { load(true); }, 400);
		});
	})();

	var pwBtn = document.getElementById('sv-password');
	var pwModal = document.getElementById('sv-password-modal');
	var pwBtnOnboard = document.getElementById('sv-password-onboard');
	if (pwBtnOnboard && pwBtn) {
		pwBtnOnboard.addEventListener('click', function () { pwBtn.click(); });
	}
	if (pwBtn && pwModal) {
		pwBtn.addEventListener('click', function () {
			pwModal.classList.add('is-open');
			pwModal.setAttribute('aria-hidden', 'false');
		});
		Array.prototype.forEach.call(pwModal.querySelectorAll('[data-pw-close]'), function (el) {
			el.addEventListener('click', function () {
				pwModal.classList.remove('is-open');
				pwModal.setAttribute('aria-hidden', 'true');
			});
		});
	}

	var renewSwitch = document.querySelector('[data-auto-renew]');
	if (renewSwitch) {
		renewSwitch.addEventListener('click', function (e) {
			e.preventDefault();
			var turningOn = renewSwitch.getAttribute('data-on') !== '1';
			var msg = turningOn
				? '开启后，服务到期前 3 天会自动用账户余额续费，余额不足时不会扣款。确定开启吗？'
				: '确定关闭到期自动续费吗？关闭后到期不会自动续费。';
			window.FubiUI.confirm(msg, { title: turningOn ? '开启自动续费' : '关闭自动续费' }).then(function (ok) {
				if (ok) { renewSwitch.closest('form').submit(); }
			});
		});
	}

	var riBtn = document.getElementById('sv-reinstall');
	var riModal = document.getElementById('sv-reinstall-modal');
	if (riBtn && riModal) {
		riBtn.addEventListener('click', function () {
			riModal.classList.add('is-open');
			riModal.setAttribute('aria-hidden', 'false');
		});
		Array.prototype.forEach.call(riModal.querySelectorAll('[data-ri-close]'), function (el) {
			el.addEventListener('click', function () {
				riModal.classList.remove('is-open');
				riModal.setAttribute('aria-hidden', 'true');
			});
		});
	}

	var stateEl = document.querySelector('[data-power-state]');
	var labelEl = stateEl ? stateEl.querySelector('[data-power-label]') : null;
	var statusApi = <?php echo json_encode( fubi_url( 'account/services/' . $sid . '/status' ) ); ?>;
	if (stateEl) {
		setInterval(function () {
			fetch(statusApi, { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.status || res.status === 'unknown') { return; }
					var on = res.status === 'on';
					var dot = stateEl.querySelector('[data-power-dot]');
					if (dot) { dot.classList.toggle('is-on', on); }
					if (labelEl) { labelEl.textContent = on ? '运行中' : '已关机'; }
				})
				.catch(function () {});
		}, 15000);
	}
})();
</script>
<script>
(function () {
	var storage = document.getElementById('sv-storage');
	var sgBox = document.getElementById('sv-sg');
	if (!storage || !sgBox) { return; }

	var base = <?php echo json_encode( fubi_url( 'account/services/' . $sid . '/storage' ) ); ?>;
	var csrf = <?php echo json_encode( csrf_token() ); ?>;
	var state = { group: 0, current: 0, groups: [] };

	function esc(v) {
		return String(v === null || v === undefined ? '' : v)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}
	function fmtTime(v) {
		if (!v) { return '—'; }
		var s = String(v);
		if (/^\d+$/.test(s)) {
			var n = parseInt(s, 10);
			var d = new Date(n > 1e12 ? n : n * 1000);
			if (!isNaN(d.getTime())) { return d.toLocaleString(); }
		}
		return s;
	}
	function tip(id, text) {
		var el = document.getElementById(id);
		if (el) { el.textContent = text || ''; }
	}
	function post(action, payload) {
		var body = new URLSearchParams();
		body.set('action', action);
		Object.keys(payload || {}).forEach(function (k) { body.set(k, payload[k]); });
		return fetch(base, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
				'Accept': 'application/json',
				'X-CSRF-Token': csrf,
				'X-Requested-With': 'XMLHttpRequest'
			},
			body: body.toString()
		}).then(function (r) { return r.json(); });
	}
	function load(groupId) {
		var url = base + (groupId ? ('?group_id=' + encodeURIComponent(groupId)) : '');
		return fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || res.ok === false) { throw new Error((res && res.message) || '加载失败'); }
				render(res);
			})
			.catch(function (e) { tip('sv-storage-tip', e.message || '加载失败'); });
	}
	function renderList(bodyId, rows, kind, error, emptyText) {
		var body = document.getElementById(bodyId);
		if (!body) { return; }
		if (error) {
			body.innerHTML = '<tr><td colspan="3" class="text-muted text-center py-3">' + esc(error) + '</td></tr>';
			return;
		}
		rows = rows || [];
		if (!rows.length) {
			body.innerHTML = '<tr><td colspan="3" class="text-muted text-center py-3">' + esc(emptyText) + '</td></tr>';
			return;
		}
		body.innerHTML = rows.map(function (r) {
			var id = r.id || r.snapshot_id || r.backup_id || '';
			var name = r.name || ((kind === 'snapshot' ? '快照' : '备份') + ' #' + id);
			var restore = kind === 'snapshot' ? 'snapshot_restore' : 'backup_restore';
			var remove = kind === 'snapshot' ? 'snapshot_delete' : 'backup_delete';
			var actions = '';
			if (id !== '') {
				actions = '<button class="btn btn-sm btn-light" type="button" data-act="' + restore + '" data-id="' + esc(id) + '">恢复</button> '
					+ '<button class="btn btn-sm btn-outline-danger" type="button" data-act="' + remove + '" data-id="' + esc(id) + '">删除</button>';
			}
			return '<tr><td>' + esc(name) + '</td><td>' + esc(fmtTime(r.create_time)) + '</td><td class="text-end">' + actions + '</td></tr>';
		}).join('');
	}
	function renderGroups(res) {
		state.groups = res.security_groups || [];
		state.current = parseInt(res.current_group || 0, 10) || 0;
		var body = document.getElementById('sv-sg-body');
		var err = res.errors && res.errors.security_groups;
		tip('sv-sg-current', state.current ? ('当前：' + (res.current_name || ('#' + state.current))) : '当前：未绑定');
		var detach = document.getElementById('sv-sg-detach');
		if (detach) { detach.hidden = !state.current; }

		if (!body) { return; }
		if (err) {
			body.innerHTML = '<tr><td colspan="4" class="text-muted text-center py-3">' + esc(err) + '</td></tr>';
			return;
		}
		if (!state.groups.length) {
			body.innerHTML = '<tr><td colspan="4" class="text-muted text-center py-3">暂无安全组</td></tr>';
			return;
		}
		body.innerHTML = state.groups.map(function (g) {
			var id = parseInt(g.id || 0, 10) || 0;
			var isCurrent = id === state.current;
			var actions = (isCurrent
				? '<button class="btn btn-sm btn-light" type="button" data-act="sg_detach" data-id="' + id + '">解绑</button>'
				: '<button class="btn btn-sm btn-light" type="button" data-act="sg_attach" data-id="' + id + '">绑定</button>')
				+ ' <button class="btn btn-sm btn-outline-secondary" type="button" data-act="sg_rules" data-id="' + id + '">规则</button>'
				+ (isCurrent ? '' : ' <button class="btn btn-sm btn-outline-danger" type="button" data-act="sg_delete" data-id="' + id + '">删除</button>');
			return '<tr><td>' + esc(g.name || ('安全组 #' + id)) + (isCurrent ? ' <span class="badge text-bg-success">当前</span>' : '') + '</td>'
				+ '<td class="text-muted small">' + esc(g.description || '—') + '</td>'
				+ '<td class="text-muted small">' + esc(fmtTime(g.create_time)) + '</td>'
				+ '<td class="text-end">' + actions + '</td></tr>';
		}).join('');
	}
	function renderRules(res) {
		var wrap = document.getElementById('sv-sg-rules');
		var body = document.getElementById('sv-rule-body');
		if (!wrap || !body) { return; }
		if (!state.group) { wrap.hidden = true; return; }
		wrap.hidden = false;
		var group = state.groups.filter(function (g) { return parseInt(g.id || 0, 10) === state.group; })[0] || {};
		tip('sv-sg-rules-title', group.name ? ('· ' + group.name) : ('· #' + state.group));
		var err = res.errors && res.errors.rules;
		if (err) {
			body.innerHTML = '<tr><td colspan="6" class="text-muted text-center py-3">' + esc(err) + '</td></tr>';
			return;
		}
		var rows = res.rules || [];
		if (!rows.length) {
			body.innerHTML = '<tr><td colspan="6" class="text-muted text-center py-3">暂无规则</td></tr>';
			return;
		}
		body.innerHTML = rows.map(function (r) {
			var id = parseInt(r.id || 0, 10) || 0;
			var dir = String(r.direction || '').toLowerCase();
			dir = dir === 'out' || dir === 'egress' ? '出站' : '入站';
			return '<tr><td>' + esc(dir) + '</td><td>' + esc(String(r.protocol || '').toUpperCase() || '—') + '</td>'
				+ '<td>' + esc(r.port || '全部') + '</td><td>' + esc(r.ip || '—') + '</td>'
				+ '<td class="text-muted small">' + esc(r.description || '—') + '</td>'
				+ '<td class="text-end"><button class="btn btn-sm btn-outline-danger" type="button" data-act="sg_rule_delete" data-id="' + id + '">删除</button></td></tr>';
		}).join('');
	}
	function render(res) {
		renderList('sv-snap-body', res.snapshots, 'snapshot', res.errors && res.errors.snapshots, '暂无快照');
		renderList('sv-bak-body', res.backups, 'backup', res.errors && res.errors.backups, '暂无备份');
		renderGroups(res);
		if (state.group) { renderRules(res); }
	}
	function run(action, payload, okText) {
		tip('sv-storage-tip', '处理中…');
		post(action, payload).then(function (res) {
			if (!res || !res.ok) { throw new Error((res && res.message) || '操作失败'); }
			tip('sv-storage-tip', res.message || okText || '操作成功');
			return load(state.group);
		}).catch(function (e) { tip('sv-storage-tip', e.message || '操作失败'); });
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-act]') : null;
		if (!btn || (!storage.contains(btn) && !sgBox.contains(btn))) { return; }
		var act = btn.getAttribute('data-act');
		var id = btn.getAttribute('data-id') || '';

		if (act === 'sg_rules') {
			state.group = parseInt(id, 10) || 0;
			load(state.group);
			return;
		}

		var labels = {
			snapshot_restore: '确定用该快照恢复实例吗？当前数据会被覆盖。',
			snapshot_delete: '确定删除该快照吗？',
			backup_restore: '确定用该备份恢复实例吗？当前数据会被覆盖。',
			backup_delete: '确定删除该备份吗？',
			sg_attach: '确定将该安全组绑定到实例吗？',
			sg_detach: '确定解绑当前安全组吗？',
			sg_delete: '确定删除该安全组吗？',
			sg_rule_delete: '确定删除该规则吗？'
		};
		if (labels[act] && !window.confirm(labels[act])) { return; }

		var payload = {};
		if (act.indexOf('snapshot_') === 0) { payload.snapshot_id = id; }
		if (act.indexOf('backup_') === 0) { payload.backup_id = id; }
		if (act === 'sg_rule_delete') {
			payload.group_id = state.group;
			payload.rule_id = id;
		} else if (act.indexOf('sg_') === 0) {
			payload.group_id = id;
		}
		run(act, payload);
	});

	var snapBtn = document.getElementById('sv-snap-create');
	if (snapBtn) {
		snapBtn.addEventListener('click', function () {
			run('snapshot_create', { name: (document.getElementById('sv-snap-name') || {}).value || '' });
		});
	}
	var bakBtn = document.getElementById('sv-bak-create');
	if (bakBtn) {
		bakBtn.addEventListener('click', function () {
			run('backup_create', { name: (document.getElementById('sv-bak-name') || {}).value || '' });
		});
	}
	var sgBtn = document.getElementById('sv-sg-create');
	if (sgBtn) {
		sgBtn.addEventListener('click', function () {
			var name = ((document.getElementById('sv-sg-name') || {}).value || '').trim();
			if (!name) { tip('sv-storage-tip', '请填写安全组名称'); return; }
			run('sg_create', {
				name: name,
				description: (document.getElementById('sv-sg-desc') || {}).value || ''
			});
		});
	}
	var detachBtn = document.getElementById('sv-sg-detach');
	if (detachBtn) {
		detachBtn.addEventListener('click', function () {
			if (!state.current) { return; }
			if (!window.confirm('确定解绑当前安全组吗？')) { return; }
			run('sg_detach', { group_id: state.current });
		});
	}
	var ruleBtn = document.getElementById('sv-rule-create');
	if (ruleBtn) {
		ruleBtn.addEventListener('click', function () {
			if (!state.group) { tip('sv-storage-tip', '请先选择安全组'); return; }
			run('sg_rule_create', {
				group_id: state.group,
				direction: (document.getElementById('sv-rule-direction') || {}).value || 'in',
				protocol: (document.getElementById('sv-rule-protocol') || {}).value || 'tcp',
				port: (document.getElementById('sv-rule-port') || {}).value || '',
				ip: (document.getElementById('sv-rule-ip') || {}).value || '0.0.0.0/0',
				description: (document.getElementById('sv-rule-desc') || {}).value || ''
			});
		});
	}
	var closeRules = document.getElementById('sv-sg-rules-close');
	if (closeRules) {
		closeRules.addEventListener('click', function () {
			state.group = 0;
			var wrap = document.getElementById('sv-sg-rules');
			if (wrap) { wrap.hidden = true; }
		});
	}
	var refresh = document.getElementById('sv-storage-refresh');
	if (refresh) {
		refresh.addEventListener('click', function () { load(state.group); });
	}

	load(0);
})();

(function () {
	var box = document.getElementById('sv-advanced');
	if (!box) { return; }
	var base = <?php echo json_encode( fubi_url( 'account/services/' . $sid . '/advanced' ) ); ?>;
	var csrf = <?php echo json_encode( csrf_token() ); ?>;
	var tipEl = document.getElementById('sv-adv-tip');

	function esc(v) {
		return String(v === null || v === undefined ? '' : v)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}
	function tip(text) { if (tipEl) { tipEl.textContent = text; } }
	function val(id) { var el = document.getElementById(id); return el ? String(el.value || '').trim() : ''; }
	function num(id) { var v = parseInt(val(id), 10); return isNaN(v) ? 0 : v; }

	function request(action, data) {
		var body = new URLSearchParams();
		body.set('action', action);
		function add(prefix, value) {
			if (Array.isArray(value)) {
				value.forEach(function (item, i) { add(prefix + '[' + i + ']', item); });
			} else if (value && typeof value === 'object') {
				Object.keys(value).forEach(function (k) { add(prefix + '[' + k + ']', value[k]); });
			} else {
				body.set(prefix, value === null || value === undefined ? '' : value);
			}
		}
		Object.keys(data || {}).forEach(function (k) { add(k, data[k]); });
		return fetch(base, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
				'Accept': 'application/json',
				'X-CSRF-Token': csrf,
				'X-Requested-With': 'XMLHttpRequest'
			},
			body: body.toString()
		}).then(function (r) {
			return r.json().then(function (j) { return { ok: r.ok, data: j }; });
		});
	}
	function done(res, label) {
		var data = res.data || {};
		if (!res.ok || !data.ok) { throw new Error(data.message || '操作失败'); }
		var text = data.message || (label + '成功');
		if (data.price !== null && data.price !== undefined && data.price !== '') {
			text += '，应付金额 ¥' + Number(data.price).toFixed(2);
		}
		if (data.charged) {
			text += '，已扣余额 ¥' + Number(data.charged).toFixed(2);
		}
		tip(text);
		return data;
	}
	function run(action, data, label, reload) {
		tip('处理中…');
		return request(action, data).then(function (res) {
			var out = done(res, label);
			if (reload) { setTimeout(function () { window.location.reload(); }, 1200); }
			return out;
		}).catch(function (e) { tip(e.message || '操作失败'); });
	}

	// Tab 切换
	var tabs = box.querySelectorAll('[data-adv-tab]');
	var panels = box.querySelectorAll('[data-adv-panel]');
	Array.prototype.forEach.call(tabs, function (tab) {
		tab.addEventListener('click', function () {
			var key = tab.getAttribute('data-adv-tab');
			Array.prototype.forEach.call(tabs, function (t) { t.classList.toggle('active', t === tab); });
			Array.prototype.forEach.call(panels, function (p) { p.hidden = p.getAttribute('data-adv-panel') !== key; });
			if (key === 'disk') { loadDisks(); }
			if (key === 'vpc') { loadVpcs(); }
			if (key === 'image') { loadImages(); }
		});
	});

	function renderDisks(rows) {
		var body = document.getElementById('sv-adv-disk-body');
		var sel = document.getElementById('sv-adv-resize-id');
		if (!body) { return; }
		if (sel) {
			sel.innerHTML = '<option value="">选择磁盘</option>';
		}
		if (!rows || !rows.length) {
			body.innerHTML = '<tr><td colspan="5" class="text-muted text-center py-3">暂无磁盘</td></tr>';
			return;
		}
		body.innerHTML = rows.map(function (d) {
			var id = parseInt(d.id || d.disk_id || 0, 10) || 0;
			var size = d.size || d.disk_size || '';
			var type = d.type2 || d.type || d.disk_type || '';
			var status = d.status_desc || d.status_text || d.status || '';
			var mounted = String(d.mounted || d.is_mount || '').toLowerCase();
			var mountBtn = mounted === '1' || mounted === 'true'
				? '<button class="btn btn-sm btn-light" type="button" data-adv-disk="unmount" data-id="' + id + '">卸载</button>'
				: '<button class="btn btn-sm btn-outline-secondary" type="button" data-adv-disk="mount" data-id="' + id + '">挂载</button>';
			if (sel && id > 0) {
				var opt = document.createElement('option');
				opt.value = String(id);
				opt.textContent = (d.name || ('磁盘 #' + id)) + ' · ' + size + 'G';
				sel.appendChild(opt);
			}
			return '<tr><td>' + esc(d.name || ('磁盘 #' + id)) + '</td><td>' + esc(size) + 'G</td>'
				+ '<td>' + esc(type) + '</td><td>' + esc(status) + '</td>'
				+ '<td class="text-end">' + mountBtn + '</td></tr>';
		}).join('');
	}
	function loadDisks() {
		request('disks', {}).then(function (res) {
			if (res.ok && res.data && res.data.ok) { renderDisks(res.data.data || []); }
		}).catch(function () {});
	}
	function renderVpcs(rows) {
		var body = document.getElementById('sv-adv-vpc-body');
		if (!body) { return; }
		if (!rows || !rows.length) {
			body.innerHTML = '<tr><td colspan="4" class="text-muted text-center py-3">暂无 VPC</td></tr>';
			return;
		}
		body.innerHTML = rows.map(function (v) {
			var id = parseInt(v.id || v.vpc_network_id || 0, 10) || 0;
			return '<tr><td>' + esc(v.name || ('VPC #' + id)) + '</td><td>' + esc(v.ips || v.cidr || '—') + '</td>'
				+ '<td>' + esc(v.status_desc || v.status || '') + '</td>'
				+ '<td class="text-end"><button class="btn btn-sm btn-outline-secondary" type="button" data-adv-vpc="change" data-id="' + id + '">切换</button> '
				+ '<button class="btn btn-sm btn-outline-danger" type="button" data-adv-vpc="delete" data-id="' + id + '">删除</button></td></tr>';
		}).join('');
	}
	function loadVpcs() {
		request('vpc_list', {}).then(function (res) {
			if (res.ok && res.data && res.data.ok) { renderVpcs(res.data.data || []); }
		}).catch(function () {});
	}

	// 配置升级
	function upgradePayload() {
		var data = {};
		[['cpu', 'sv-adv-cpu'], ['memory', 'sv-adv-memory'], ['bw', 'sv-adv-bw'], ['flow', 'sv-adv-flow'], ['peak_defence', 'sv-adv-defence']].forEach(function (pair) {
			var v = val(pair[1]);
			if (v !== '') { data[pair[0]] = v; }
		});
		return data;
	}
	var uq = document.getElementById('sv-adv-upgrade-quote');
	if (uq) { uq.addEventListener('click', function () { run('upgrade_quote', upgradePayload(), '询价'); }); }
	var uo = document.getElementById('sv-adv-upgrade-order');
	if (uo) { uo.addEventListener('click', function () {
		if (!window.confirm('确认提交配置升级并扣款吗？')) { return; }
		run('upgrade_order', upgradePayload(), '升级', true);
	}); }

	// 磁盘
	var dp = document.getElementById('sv-adv-disk-price');
	if (dp) { dp.addEventListener('click', function () {
		run('disk_price', { add_disk: [{ size: num('sv-adv-disk-size'), type: val('sv-adv-disk-type') }] }, '磁盘询价');
	}); }
	var dOrder = document.getElementById('sv-adv-disk-order');
	if (dOrder) { dOrder.addEventListener('click', function () {
		if (!window.confirm('确认购买该磁盘并扣款吗？')) { return; }
		run('disk_order', { add_disk: [{ size: num('sv-adv-disk-size'), type: val('sv-adv-disk-type') }] }, '购买磁盘', true);
	}); }
	var rp = document.getElementById('sv-adv-resize-price');
	if (rp) { rp.addEventListener('click', function () {
		run('disk_resize_price', { resize_data_disk: [{ id: num('sv-adv-resize-id'), size: num('sv-adv-resize-size') }] }, '扩容询价');
	}); }
	var ro = document.getElementById('sv-adv-resize-order');
	if (ro) { ro.addEventListener('click', function () {
		if (!window.confirm('确认扩容该磁盘并扣款吗？')) { return; }
		run('disk_resize_order', { resize_data_disk: [{ id: num('sv-adv-resize-id'), size: num('sv-adv-resize-size') }] }, '扩容', true);
	}); }
	box.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-adv-disk]') : null;
		if (!btn) { return; }
		var act = btn.getAttribute('data-adv-disk');
		if (!window.confirm(act === 'mount' ? '确认挂载该磁盘吗？' : '确认卸载该磁盘吗？')) { return; }
		run(act === 'mount' ? 'disk_mount' : 'disk_unmount', { disk_id: parseInt(btn.getAttribute('data-id'), 10) || 0 }, '磁盘操作', true);
	});

	// IP / 备份数量
	var iq = document.getElementById('sv-adv-ip-quote');
	if (iq) { iq.addEventListener('click', function () {
		run('ip_quote', { ip_num: num('sv-adv-ip-num'), ipv6_num: num('sv-adv-ipv6-num') }, 'IP 询价');
	}); }
	var io = document.getElementById('sv-adv-ip-order');
	if (io) { io.addEventListener('click', function () {
		if (!window.confirm('确认提交 IP 数量变更并扣款吗？')) { return; }
		run('ip_order', { ip_num: num('sv-adv-ip-num'), ipv6_num: num('sv-adv-ipv6-num') }, 'IP 变更', true);
	}); }
	var bq = document.getElementById('sv-adv-bak-quote');
	if (bq) { bq.addEventListener('click', function () {
		run('backup_quote', { type: val('sv-adv-bak-type'), num: num('sv-adv-bak-num') }, '数量询价');
	}); }
	var bo = document.getElementById('sv-adv-bak-order');
	if (bo) { bo.addEventListener('click', function () {
		if (!window.confirm('确认提交备份/快照数量变更并扣款吗？')) { return; }
		run('backup_order', { type: val('sv-adv-bak-type'), num: num('sv-adv-bak-num') }, '数量变更', true);
	}); }

	// VPC
	var vc = document.getElementById('sv-adv-vpc-create');
	if (vc) { vc.addEventListener('click', function () {
		var name = val('sv-adv-vpc-name');
		if (!name) { tip('请填写 VPC 名称'); return; }
		run('vpc_create', { name: name, ips: val('sv-adv-vpc-ips') }, '创建 VPC', true);
	}); }
	box.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-adv-vpc]') : null;
		if (!btn) { return; }
		var act = btn.getAttribute('data-adv-vpc');
		var id = parseInt(btn.getAttribute('data-id'), 10) || 0;
		if (act === 'delete') {
			if (!window.confirm('确定删除该 VPC 吗？')) { return; }
			run('vpc_delete', { vpc_network_id: id }, '删除 VPC', true);
			return;
		}
		if (!window.confirm('确定切换到该 VPC 吗？')) { return; }
		run('vpc_change', { vpc_network_id: id }, '切换 VPC', true);
	});

	// 镜像购买
	function loadImages() {
		var sel = document.getElementById('sv-adv-image-id');
		if (!sel) { return; }
		request('image_list', {}).then(function (res) {
			if (!res.ok || !res.data || !res.data.ok) { throw new Error((res.data && res.data.message) || '加载失败'); }
			var rows = res.data.data || [];
			if (!rows.length) { sel.innerHTML = '<option value="">暂无可用镜像</option>'; return; }
			sel.innerHTML = '<option value="">选择镜像</option>' + rows.map(function (img) {
				var id = parseInt(img.id || 0, 10) || 0;
				var name = img.name || img.image_name || ('镜像 #' + id);
				var price = img.price || img.charge_price || '';
				return '<option value="' + id + '">' + esc(name) + (price ? '（¥' + esc(price) + '）' : '') + '</option>';
			}).join('');
		}).catch(function (e) { sel.innerHTML = '<option value="">' + esc(e.message || '加载失败') + '</option>'; });
	}
	var imageCheckBtn = document.getElementById('sv-adv-image-check');
	if (imageCheckBtn) { imageCheckBtn.addEventListener('click', function () {
		run('image_check', { image_id: num('sv-adv-image-id') }, '镜像询价');
	}); }
	var imageOrderBtn = document.getElementById('sv-adv-image-order');
	if (imageOrderBtn) { imageOrderBtn.addEventListener('click', function () {
		if (!num('sv-adv-image-id')) { tip('请选择镜像'); return; }
		if (!window.confirm('确认购买该镜像并扣款吗？')) { return; }
		run('image_order', { image_id: num('sv-adv-image-id') }, '购买镜像', true);
	}); }

	// 退订
	var cancelBtn = document.getElementById('sv-adv-cancel');
	if (cancelBtn) { cancelBtn.addEventListener('click', function () {
		if (!window.confirm('退订会立即删除实例且不可恢复，确定继续吗？')) { return; }
		run('cancel', { reason: val('sv-adv-cancel-reason') }, '退订', true);
	}); }
})();
</script>
