<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;
use think\facade\Log;

/**
 * 推介计划：邀请码、邀请关系与佣金结算。
 */
class ReferralService
{
    public function enabled(): bool
    {
        return '1' === (string) setting('referral_enabled', '0');
    }

    public function rate(): float
    {
        $rate = (float) setting('referral_rate', '0');
        return max(0.0, min(100.0, $rate));
    }

    public function note(): string
    {
        return (string) setting('referral_note', '邀请好友注册并消费，即可获得订单金额一定比例的余额奖励。');
    }

    public function holdDays(): int
    {
        return max(0, min(365, (int) setting('referral_hold_days', '7')));
    }

    public function codeForUser(int $uid): string
    {
        if ($uid <= 0) {
            return '';
        }
        $code = (string) Db::name('users')->where('id', $uid)->value('referral_code');
        if ('' !== $code) {
            return $code;
        }
        $code = $this->newCode();
        Db::name('users')->where('id', $uid)->whereNull('referral_code')->update(['referral_code' => $code]);
        Db::name('users')->where('id', $uid)->where('referral_code', '')->update(['referral_code' => $code]);
        return (string) Db::name('users')->where('id', $uid)->value('referral_code');
    }

    public function linkForUser(int $uid): string
    {
        $code = $this->codeForUser($uid);
        return '' === $code ? fubi_url('register') : fubi_url('register?ref=' . rawurlencode($code));
    }

    public function resolveId(string $code): int
    {
        $code = strtoupper(trim($code));
        if ('' === $code || !preg_match('/^[A-Z0-9]{4,16}$/', $code)) {
            return 0;
        }
        return (int) Db::name('users')->where('referral_code', $code)->value('id');
    }

    public function newCode(): string
    {
        for ($i = 0; $i < 20; $i++) {
            $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            if (!Db::name('users')->where('referral_code', $code)->value('id')) {
                return $code;
            }
        }
        return strtoupper(bin2hex(random_bytes(6)));
    }

    public function bind(int $inviteeId, int $referrerId): void
    {
        if ($inviteeId <= 0 || $referrerId <= 0 || $inviteeId === $referrerId) {
            return;
        }
        $invitee = Db::name('users')->where('id', $inviteeId)->field('id,email,phone')->find();
        $referrer = Db::name('users')->where('id', $referrerId)->field('id,email,phone')->find();
        if (!$invitee || !$referrer) {
            return;
        }
        // 同一邮箱或手机号不能互相邀请，降低自邀刷佣金风险。
        $inviteeEmail = strtolower(trim((string) $invitee['email']));
        $referrerEmail = strtolower(trim((string) $referrer['email']));
        if ('' !== $inviteeEmail && $inviteeEmail === $referrerEmail) {
            return;
        }
        $inviteePhone = trim((string) ($invitee['phone'] ?? ''));
        $referrerPhone = trim((string) ($referrer['phone'] ?? ''));
        if ('' !== $inviteePhone && $inviteePhone === $referrerPhone) {
            return;
        }
        Db::name('users')
            ->where('id', $inviteeId)
            ->where('referrer_id', 0)
            ->update(['referrer_id' => $referrerId]);
    }

    /**
     * 账单支付成功后结算推介佣金，直接计入邀请人余额。
     */
    public function rewardInvoice(array $inv): void
    {
        if (!$this->enabled()) {
            return;
        }
        $inviteeId = (int) ($inv['user_id'] ?? 0);
        $invoiceId = (int) ($inv['id'] ?? 0);
        $total     = round((float) ($inv['total'] ?? 0), 2);
        if ($inviteeId <= 0 || $invoiceId <= 0 || $total <= 0) {
            return;
        }
        $invitee = Db::name('users')->where('id', $inviteeId)->field('id,referrer_id')->find();
        $referrerId = (int) ($invitee['referrer_id'] ?? 0);
        if ($referrerId <= 0 || $referrerId === $inviteeId) {
            return;
        }
        $rate = $this->rate();
        if ($rate <= 0) {
            return;
        }
        if (Db::name('referrals')->where('invoice_id', $invoiceId)->value('id')) {
            return;
        }
        $commission = round($total * $rate / 100, 2);
        if ($commission <= 0) {
            return;
        }

        $row = [
            'referrer_id' => $referrerId,
            'invitee_id'  => $inviteeId,
            'invoice_id'  => $invoiceId,
            'order_id'    => (int) ($inv['order_id'] ?? 0),
            'amount'      => $total,
            'rate'        => $rate,
            'commission'  => $commission,
            'status'      => 'pending',
            'description' => '账单 ' . (string) ($inv['number'] ?? ('#' . $invoiceId)),
            'created_at'  => date('Y-m-d H:i:s'),
        ];
        try {
            Db::name('referrals')->insert($row);
        } catch (\Throwable $e) {
            // 唯一索引冲突说明已结算过。
            return;
        }

        // 冻结期内的佣金先挂起，由定时任务到期后入账。
        if ($this->holdDays() > 0) {
            return;
        }

        $ok = app(BillingService::class)->addCredit(
            $referrerId,
            $commission,
            'referral',
            '推介佣金：' . $row['description'],
            $invoiceId
        );
        if (!$ok) {
            Db::name('referrals')->where('invoice_id', $invoiceId)->delete();
            Log::warning('推介佣金入账失败: referrer=' . $referrerId . ' invoice=' . $invoiceId);
            return;
        }
        Db::name('referrals')->where('invoice_id', $invoiceId)->update(['status' => 'credited']);
    }

    /**
     * 冻结期结束后把待结算佣金计入邀请人余额。
     */
    public function settlePending(): int
    {
        $days = $this->holdDays();
        if ($days <= 0) {
            return 0;
        }
        $deadline = date('Y-m-d H:i:s', time() - $days * 86400);
        $rows = Db::name('referrals')
            ->where('status', 'pending')
            ->where('created_at', '<=', $deadline)
            ->limit(200)
            ->select()
            ->toArray();
        $count = 0;
        foreach ($rows as $row) {
            $ok = app(BillingService::class)->addCredit(
                (int) $row['referrer_id'],
                (float) $row['commission'],
                'referral',
                '推介佣金：' . (string) $row['description'],
                (int) $row['invoice_id']
            );
            if ($ok) {
                Db::name('referrals')->where('id', (int) $row['id'])->update(['status' => 'credited']);
                $count++;
            } else {
                Log::warning('推介佣金冻结期结算失败: referral=' . (int) $row['id']);
            }
        }
        return $count;
    }

    /**
     * 账单退款后撤销/扣回对应佣金。
     */
    public function reverseForInvoice(int $invoiceId): void
    {
        if ($invoiceId <= 0) {
            return;
        }
        Db::transaction(function () use ($invoiceId) {
            $row = Db::name('referrals')->where('invoice_id', $invoiceId)->lock(true)->find();
            if (!$row || in_array((string) $row['status'], ['cancelled', 'reversed'], true)) {
                return;
            }
            if ('pending' === (string) $row['status']) {
                Db::name('referrals')->where('id', (int) $row['id'])->update(['status' => 'cancelled']);
                return;
            }
            if ('credited' !== (string) $row['status']) {
                return;
            }
            $commission = (float) $row['commission'];
            if ($commission <= 0) {
                return;
            }
            Db::name('users')->where('id', (int) $row['referrer_id'])->update([
                'balance' => Db::raw('balance - ' . number_format($commission, 2, '.', '')),
            ]);
            Db::name('credits')->insert([
                'user_id'     => (int) $row['referrer_id'],
                'amount'      => number_format($commission, 2, '.', ''),
                'direction'   => 'out',
                'type'        => 'referral_refund',
                'description' => '账单退款扣回推介佣金：' . (string) $row['description'],
                'rel_id'      => $invoiceId,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            Db::name('referrals')->where('id', (int) $row['id'])->update(['status' => 'reversed']);
        });
    }

    public function withdrawEnabled(): bool
    {
        return '1' === (string) setting('referral_withdraw_enabled', '0');
    }

    public function minWithdraw(): float
    {
        return max(1.0, (float) setting('referral_min_withdraw', '10'));
    }

    public function withdrawable(int $uid): float
    {
        if (!$this->withdrawEnabled()) {
            return 0.0;
        }
        $credited = (float) Db::name('referrals')->where('referrer_id', $uid)->where('status', 'credited')->sum('commission');
        $used = (float) Db::name('referral_withdrawals')->where('user_id', $uid)->whereIn('status', ['pending', 'approved'])->sum('amount');
        $balance = (float) Db::name('users')->where('id', $uid)->value('balance');
        return max(0.0, min($credited - $used, $balance));
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function requestWithdrawal(int $uid, float $amount, string $method, string $account): array
    {
        if (!$this->withdrawEnabled()) {
            return ['ok' => false, 'error' => '提现功能暂未开启。'];
        }
        $amount = round($amount, 2);
        if ($amount < $this->minWithdraw()) {
            return ['ok' => false, 'error' => '单次提现金额不能低于 ¥' . number_format($this->minWithdraw(), 2) . '。'];
        }
        $method = trim($method);
        if (!in_array($method, ['alipay', 'wechat', 'bank'], true)) {
            return ['ok' => false, 'error' => '请选择提现方式。'];
        }
        $account = trim($account);
        if ('' === $account || mb_strlen($account) > 190) {
            return ['ok' => false, 'error' => '请填写收款账号。'];
        }
        if ($amount > $this->withdrawable($uid)) {
            return ['ok' => false, 'error' => '可提现金额不足。'];
        }

        return Db::transaction(function () use ($uid, $amount, $method, $account) {
            $user = Db::name('users')->where('id', $uid)->lock(true)->find();
            if (!$user || (float) $user['balance'] < $amount) {
                return ['ok' => false, 'error' => '账户余额不足。'];
            }
            Db::name('users')->where('id', $uid)->update([
                'balance' => Db::raw('balance - ' . number_format($amount, 2, '.', '')),
            ]);
            Db::name('credits')->insert([
                'user_id'     => $uid,
                'amount'      => number_format($amount, 2, '.', ''),
                'direction'   => 'out',
                'type'        => 'referral_withdraw',
                'description' => '推介佣金提现',
                'rel_id'      => 0,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            Db::name('referral_withdrawals')->insert([
                'user_id'    => $uid,
                'amount'     => number_format($amount, 2, '.', ''),
                'method'     => $method,
                'account'    => $account,
                'status'     => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            return ['ok' => true];
        });
    }

    public function withdrawalHistory(int $uid): array
    {
        return Db::name('referral_withdrawals')->where('user_id', $uid)->order('id', 'desc')->limit(50)->select()->toArray();
    }

    public function adminWithdrawals(string $status = ''): array
    {
        $query = Db::name('referral_withdrawals')->alias('w')
            ->field('w.*, u.display_name, u.email')
            ->leftJoin('users u', 'u.id = w.user_id');
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('w.status', $status);
        }
        return $query->order('w.id', 'desc')->limit(200)->select()->toArray();
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function reviewWithdrawal(int $id, string $decision, string $note, int $adminId): array
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return ['ok' => false, 'error' => '审批结果不正确。'];
        }
        $row = Db::name('referral_withdrawals')->where('id', $id)->where('status', 'pending')->find();
        if (!$row) {
            return ['ok' => false, 'error' => '提现申请不存在或已处理。'];
        }
        if ('rejected' === $decision) {
            $ok = app(BillingService::class)->addCredit((int) $row['user_id'], (float) $row['amount'], 'referral_refund', '提现驳回退回', $id);
            if (!$ok) {
                return ['ok' => false, 'error' => '退回余额失败。'];
            }
        }
        Db::name('referral_withdrawals')->where('id', $id)->where('status', 'pending')->update([
            'status'      => $decision,
            'note'        => mb_substr($note, 0, 255),
            'admin_id'    => $adminId,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true];
    }

    public function userStats(int $uid, int $recordPage = 1, int $perPage = 20): array
    {
        $invitees = Db::name('users')
            ->where('referrer_id', $uid)
            ->field('id,display_name,email,phone,created_at')
            ->order('id', 'desc')
            ->limit(100)
            ->select()
            ->toArray();
        foreach ($invitees as &$row) {
            $row['contact'] = $this->maskContact((string) $row['email'], (string) ($row['phone'] ?? ''));
            unset($row['email'], $row['phone']);
        }
        unset($row);

        $recordPage = max(1, $recordPage);
        $recordTotal = (int) Db::name('referrals')->where('referrer_id', $uid)->count();
        $recordPages = max(1, (int) ceil($recordTotal / $perPage));
        $recordPage  = min($recordPage, $recordPages);
        $records = Db::name('referrals')
            ->where('referrer_id', $uid)
            ->order('id', 'desc')
            ->page($recordPage, $perPage)
            ->select()
            ->toArray();

        $monthStart = date('Y-m-01 00:00:00');
        return [
            'invitees'         => $invitees,
            'invitee_count'    => Db::name('users')->where('referrer_id', $uid)->count(),
            'records'          => $records,
            'total_commission' => (float) Db::name('referrals')->where('referrer_id', $uid)->where('status', 'credited')->sum('commission'),
            'pending_commission' => (float) Db::name('referrals')->where('referrer_id', $uid)->where('status', 'pending')->sum('commission'),
            'month_commission' => (float) Db::name('referrals')->where('referrer_id', $uid)->where('status', 'credited')->where('created_at', '>=', $monthStart)->sum('commission'),
            'record_count'     => $recordTotal,
            'record_page'      => $recordPage,
            'record_pages'     => $recordPages,
        ];
    }

    public function adminList(string $q = ''): array
    {
        $query = Db::name('referrals')->alias('r')
            ->field('r.*, ur.display_name AS referrer_name, ur.email AS referrer_email, ui.display_name AS invitee_name, ui.email AS invitee_email, i.number AS invoice_number')
            ->leftJoin('users ur', 'ur.id = r.referrer_id')
            ->leftJoin('users ui', 'ui.id = r.invitee_id')
            ->leftJoin('invoices i', 'i.id = r.invoice_id');
        if ('' !== trim($q)) {
            $like = '%' . trim($q) . '%';
            $query->where(function ($query) use ($like) {
                $query->where('ur.display_name', 'like', $like)
                    ->whereOr('ur.email', 'like', $like)
                    ->whereOr('ui.display_name', 'like', $like)
                    ->whereOr('ui.email', 'like', $like);
            });
        }
        return $query->order('r.id', 'desc')->limit(200)->select()->toArray();
    }

    public function adminStats(): array
    {
        $monthStart = date('Y-m-01 00:00:00');
        $top = Db::name('referrals')->alias('r')
            ->field('r.referrer_id, COUNT(*) AS record_count, SUM(r.commission) AS commission, u.display_name, u.email')
            ->leftJoin('users u', 'u.id = r.referrer_id')
            ->group('r.referrer_id')
            ->order('commission', 'desc')
            ->limit(10)
            ->select()
            ->toArray();

        $referrerRow = Db::name('referrals')->fieldRaw('COUNT(DISTINCT referrer_id) AS c')->find();

        return [
            'record_count'     => Db::name('referrals')->count(),
            'invitee_count'    => Db::name('users')->where('referrer_id', '>', 0)->count(),
            'referrer_count'   => (int) ($referrerRow['c'] ?? 0),
            'total_commission' => (float) Db::name('referrals')->sum('commission'),
            'month_commission' => (float) Db::name('referrals')->where('created_at', '>=', $monthStart)->sum('commission'),
            'top'              => $top,
        ];
    }

    private function maskContact(string $email, string $phone): string
    {
        $email = trim($email);
        $phone = trim($phone);
        if ('' !== $email) {
            $parts = explode('@', $email, 2);
            $name  = (string) $parts[0];
            $host  = $parts[1] ?? '';
            $keep  = min(2, strlen($name));
            return substr($name, 0, $keep) . str_repeat('*', max(0, strlen($name) - $keep)) . ('' !== $host ? '@' . $host : '');
        }
        if ('' !== $phone && strlen($phone) >= 7) {
            return substr($phone, 0, 3) . '****' . substr($phone, -4);
        }
        return '—';
    }
}
