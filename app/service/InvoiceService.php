<?php
declare(strict_types=1);

namespace app\service;

use app\model\Invoice;
use app\model\Refund;
use app\model\User;
use think\facade\Db;
use think\facade\Log;

/**
 * 发票申请与开具。
 *
 * 客户选择已支付账单申请增值税普通/专用发票；后台审核后登记发票号，
 * 上传 PDF 或填写邮寄信息，客户可在用户中心下载/查看。
 */
class InvoiceService
{
    public function types(): array
    {
        return ['normal' => '增值税普通发票', 'special' => '增值税专用发票'];
    }

    public function statuses(): array
    {
        return [
            'pending'   => '待处理',
            'issued'    => '已开具',
            'rejected'  => '已驳回',
            'cancelled' => '已取消',
        ];
    }

    public function statusLabel(string $status): string
    {
        return $this->statuses()[$status] ?? $status;
    }

    /**
     * 可申请发票的账单：已支付、未被待处理/已开具申请占用、没有退款申请。
     *
     * @return array<int,array>
     */
    public function eligibleInvoices(int $uid): array
    {
        $claimed = Db::name('invoice_request_items')->alias('i')
            ->join('invoice_requests r', 'r.id = i.request_id')
            ->whereIn('r.status', ['pending', 'issued'])
            ->where('r.user_id', $uid)
            ->column('i.invoice_id');
        $refunded = Refund::where('user_id', $uid)
            ->whereIn('status', ['pending', 'approved'])
            ->where('invoice_id', '>', 0)
            ->column('invoice_id');

        $query = Invoice::where('user_id', $uid)->where('status', 'paid');
        $exclude = array_values(array_unique(array_map('intval', array_merge($claimed ?: [], $refunded ?: []))));
        if ($exclude) {
            $query->whereNotIn('id', $exclude);
        }
        return $query->order('id', 'desc')->limit(200)->select()->toArray();
    }

    /**
     * @return array<int,array>
     */
    public function requests(int $uid): array
    {
        $rows = Db::name('invoice_requests')->where('user_id', $uid)->order('id', 'desc')->limit(100)->select()->toArray();
        if (!$rows) {
            return [];
        }
        $ids = array_map(static fn(array $r): int => (int) $r['id'], $rows);
        $items = Db::name('invoice_request_items')->alias('i')
            ->field('i.request_id,i.invoice_id,i.amount,v.number AS invoice_number,v.paid_at')
            ->leftJoin('invoices v', 'v.id = i.invoice_id')
            ->whereIn('i.request_id', $ids)
            ->select()
            ->toArray();
        $grouped = [];
        foreach ($items as $item) {
            $grouped[(int) $item['request_id']][] = $item;
        }
        foreach ($rows as &$row) {
            $row['items'] = $grouped[(int) $row['id']] ?? [];
            $row['status_label'] = $this->statusLabel((string) $row['status']);
        }
        unset($row);
        return $rows;
    }

    /**
     * @param array<string,mixed> $data
     * @return array{ok:bool,error?:string,id?:int,number?:string}
     */
    public function createRequest(int $uid, array $data): array
    {
        $type = (string) ($data['type'] ?? 'normal');
        if (!isset($this->types()[$type])) {
            return ['ok' => false, 'error' => '发票类型不正确。'];
        }
        $titleType = (string) ($data['title_type'] ?? 'personal');
        if (!in_array($titleType, ['personal', 'company'], true)) {
            return ['ok' => false, 'error' => '抬头类型不正确。'];
        }
        $title = trim((string) ($data['title'] ?? ''));
        if (mb_strlen($title) < 2 || mb_strlen($title) > 190) {
            return ['ok' => false, 'error' => '发票抬头需填写 2-190 个字符。'];
        }
        $taxNo = strtoupper(trim((string) ($data['tax_no'] ?? '')));
        if (('company' === $titleType || 'special' === $type) && '' === $taxNo) {
            return ['ok' => false, 'error' => '企业抬头请填写纳税人识别号。'];
        }
        if ('' !== $taxNo && !preg_match('/^[0-9A-Z]{15,20}$/', $taxNo)) {
            return ['ok' => false, 'error' => '纳税人识别号格式不正确。'];
        }
        if ('special' === $type && 'company' !== $titleType) {
            return ['ok' => false, 'error' => '增值税专用发票必须使用企业抬头。'];
        }

        $companyAddress = trim((string) ($data['company_address'] ?? ''));
        $companyPhone   = trim((string) ($data['company_phone'] ?? ''));
        $bankName       = trim((string) ($data['bank_name'] ?? ''));
        $bankAccount    = trim((string) ($data['bank_account'] ?? ''));
        if ('special' === $type) {
            if ('' === $companyAddress || '' === $companyPhone || '' === $bankName || '' === $bankAccount) {
                return ['ok' => false, 'error' => '专用发票请填写注册地址、电话、开户行和银行账号。'];
            }
        }

        $deliveryType = (string) ($data['delivery_type'] ?? 'email');
        if (!in_array($deliveryType, ['email', 'paper'], true)) {
            $deliveryType = 'email';
        }
        $email = trim((string) ($data['email'] ?? ''));
        $recipient = trim((string) ($data['recipient'] ?? ''));
        $recipientPhone = trim((string) ($data['recipient_phone'] ?? ''));
        $mailingAddress = trim((string) ($data['mailing_address'] ?? ''));
        if ('email' === $deliveryType) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['ok' => false, 'error' => '请填写正确的接收发票邮箱。'];
            }
        } else {
            if ('' === $recipient || '' === $recipientPhone || '' === $mailingAddress) {
                return ['ok' => false, 'error' => '纸质发票请填写收件人、电话和邮寄地址。'];
            }
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($data['invoice_ids'] ?? [])))));
        if (!$ids) {
            return ['ok' => false, 'error' => '请选择需要开票的账单。'];
        }
        if (count($ids) > 50) {
            return ['ok' => false, 'error' => '单次最多选择 50 张账单。'];
        }

        $invoices = Invoice::where('user_id', $uid)->whereIn('id', $ids)->where('status', 'paid')->select()->toArray();
        if (count($invoices) !== count($ids)) {
            return ['ok' => false, 'error' => '部分账单不存在、未支付或不属于当前账号。'];
        }
        $claimed = Db::name('invoice_request_items')->alias('i')
            ->join('invoice_requests r', 'r.id = i.request_id')
            ->whereIn('i.invoice_id', $ids)
            ->whereIn('r.status', ['pending', 'issued'])
            ->column('i.invoice_id');
        if ($claimed) {
            return ['ok' => false, 'error' => '部分账单已经提交过发票申请。'];
        }
        $refunded = Refund::whereIn('invoice_id', $ids)->whereIn('status', ['pending', 'approved'])->column('invoice_id');
        if ($refunded) {
            return ['ok' => false, 'error' => '存在退款申请中的账单，无法开票。'];
        }

        $amount = 0.0;
        foreach ($invoices as $invoice) {
            $amount += (float) $invoice['total'];
        }
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return ['ok' => false, 'error' => '开票金额必须大于 0。'];
        }

        $number = 'IR' . date('YmdHis') . random_int(1000, 9999);
        try {
            $id = Db::transaction(function () use ($uid, $type, $titleType, $title, $taxNo, $companyAddress, $companyPhone, $bankName, $bankAccount, $deliveryType, $email, $recipient, $recipientPhone, $mailingAddress, $amount, $number, $invoices) {
                $requestId = Db::name('invoice_requests')->insertGetId([
                    'number'          => $number,
                    'user_id'         => $uid,
                    'type'            => $type,
                    'title_type'      => $titleType,
                    'title'           => $title,
                    'tax_no'          => $taxNo,
                    'company_address' => $companyAddress,
                    'company_phone'   => $companyPhone,
                    'bank_name'       => $bankName,
                    'bank_account'    => $bankAccount,
                    'delivery_type'   => $deliveryType,
                    'email'           => $email,
                    'recipient'       => $recipient,
                    'recipient_phone' => $recipientPhone,
                    'mailing_address' => $mailingAddress,
                    'amount'          => number_format($amount, 2, '.', ''),
                    'status'          => 'pending',
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
                foreach ($invoices as $invoice) {
                    Db::name('invoice_request_items')->insert([
                        'request_id' => (int) $requestId,
                        'invoice_id' => (int) $invoice['id'],
                        'amount'     => number_format((float) $invoice['total'], 2, '.', ''),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                return (int) $requestId;
            });
        } catch (\Throwable $e) {
            Log::error('发票申请创建失败: user=' . $uid . ' ' . $e->getMessage());
            return ['ok' => false, 'error' => '提交失败，请稍后重试。'];
        }

        return ['ok' => true, 'id' => $id, 'number' => $number];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function cancel(int $uid, int $id): array
    {
        $row = Db::name('invoice_requests')->where('id', $id)->where('user_id', $uid)->find();
        if (!$row || 'pending' !== (string) $row['status']) {
            return ['ok' => false, 'error' => '只有待处理的发票申请可以取消。'];
        }
        Db::name('invoice_requests')->where('id', $id)->update([
            'status'     => 'cancelled',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true];
    }

    /**
     * @return array<int,array>
     */
    public function adminList(string $status = ''): array
    {
        $query = Db::name('invoice_requests')->alias('r')
            ->field('r.*, u.display_name AS customer_name, u.email AS customer_email')
            ->leftJoin('users u', 'u.id = r.user_id');
        if (in_array($status, ['pending', 'issued', 'rejected', 'cancelled'], true)) {
            $query->where('r.status', $status);
        }
        return $query->orderRaw("FIELD(r.status,'pending','issued','rejected','cancelled')")
            ->order('r.id', 'desc')
            ->limit(200)
            ->select()
            ->toArray();
    }

    public function adminFind(int $id): ?array
    {
        $row = Db::name('invoice_requests')->alias('r')
            ->field('r.*, u.display_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone')
            ->leftJoin('users u', 'u.id = r.user_id')
            ->where('r.id', $id)
            ->find();
        if (!$row) {
            return null;
        }
        $row['items'] = Db::name('invoice_request_items')->alias('i')
            ->field('i.*, v.number AS invoice_number, v.total AS invoice_total, v.paid_at')
            ->leftJoin('invoices v', 'v.id = i.invoice_id')
            ->where('i.request_id', $id)
            ->select()
            ->toArray();
        $row['status_label'] = $this->statusLabel((string) $row['status']);
        return $row;
    }

    /**
     * @param array<string,mixed> $data
     * @return array{ok:bool,error?:string}
     */
    public function issue(int $id, array $data, $file, int $staffId): array
    {
        $row = Db::name('invoice_requests')->where('id', $id)->find();
        if (!$row || 'pending' !== (string) $row['status']) {
            return ['ok' => false, 'error' => '只有待处理的发票申请可以开具。'];
        }
        $invoiceNo = trim((string) ($data['invoice_no'] ?? ''));
        if ('' === $invoiceNo) {
            return ['ok' => false, 'error' => '请填写发票号码。'];
        }
        $expressCompany = trim((string) ($data['express_company'] ?? ''));
        $expressNo = trim((string) ($data['express_no'] ?? ''));
        $adminNote = mb_substr(trim((string) ($data['admin_note'] ?? '')), 0, 255);
        $pdfPath = (string) ($row['pdf_path'] ?? '');

        if ($file instanceof \think\File && $file->isValid()) {
            $saved = $this->savePdf($file, $id);
            if (!$saved['ok']) {
                return ['ok' => false, 'error' => (string) $saved['error']];
            }
            $pdfPath = (string) $saved['path'];
        }
        if ('email' === (string) $row['delivery_type'] && '' === $pdfPath) {
            return ['ok' => false, 'error' => '电子发票请上传 PDF 文件。'];
        }

        Db::name('invoice_requests')->where('id', $id)->update([
            'status'          => 'issued',
            'invoice_no'      => $invoiceNo,
            'pdf_path'        => $pdfPath,
            'express_company' => $expressCompany,
            'express_no'      => $expressNo,
            'admin_note'      => $adminNote,
            'reject_reason'   => '',
            'reviewed_by'     => $staffId,
            'issued_at'       => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
        $this->notifyResult((int) $row['user_id'], $row, true, $invoiceNo, $expressCompany, $expressNo, $pdfPath);
        return ['ok' => true];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function reject(int $id, string $reason, int $staffId): array
    {
        $row = Db::name('invoice_requests')->where('id', $id)->find();
        if (!$row || 'pending' !== (string) $row['status']) {
            return ['ok' => false, 'error' => '只有待处理的发票申请可以驳回。'];
        }
        $reason = trim($reason);
        if ('' === $reason) {
            return ['ok' => false, 'error' => '请填写驳回原因。'];
        }
        Db::name('invoice_requests')->where('id', $id)->update([
            'status'        => 'rejected',
            'reject_reason' => mb_substr($reason, 0, 255),
            'reviewed_by'   => $staffId,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->notifyResult((int) $row['user_id'], $row, false, '', '', '', '', $reason);
        return ['ok' => true];
    }

    /**
     * @return array{ok:bool,error?:string,path?:string}
     */
    private function savePdf($file, int $requestId): array
    {
        if (!$file instanceof \think\File || !$file->isValid()) {
            return ['ok' => false, 'error' => '请选择发票 PDF 文件。'];
        }
        if ((int) $file->getSize() > 10 * 1024 * 1024) {
            return ['ok' => false, 'error' => '发票文件不能超过 10MB。'];
        }
        $ext = strtolower((string) $file->getOriginalExtension());
        $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        if (!isset($allowed[$ext])) {
            return ['ok' => false, 'error' => '发票文件仅支持 PDF、JPG、PNG。'];
        }
        $dir = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . 'invoices' . DIRECTORY_SEPARATOR . $requestId;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            return ['ok' => false, 'error' => '发票目录创建失败。'];
        }
        $name = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '发票文件保存失败。'];
        }
        if (!is_file($dir . DIRECTORY_SEPARATOR . $name)) {
            return ['ok' => false, 'error' => '发票文件保存失败。'];
        }
        return ['ok' => true, 'path' => 'invoices/' . $requestId . '/' . $name];
    }

    /**
     * @return array{content:string,mime:string,name:string}
     */
    public function pdfFile(int $id): array
    {
        $row = Db::name('invoice_requests')->where('id', $id)->find();
        if (!$row || '' === (string) ($row['pdf_path'] ?? '')) {
            throw new \RuntimeException('发票文件不存在');
        }
        $base = realpath((string) config('fubi.storage.root') . '/invoices');
        $path = realpath((string) config('fubi.storage.root') . '/' . $row['pdf_path']);
        if (!$base || !$path || 0 !== strpos($path, $base) || !is_file($path)) {
            throw new \RuntimeException('发票文件不存在');
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? 'application/octet-stream';
        return [
            'content' => (string) file_get_contents($path),
            'mime'    => $mime,
            'name'    => 'invoice-' . (string) $row['number'] . '.' . $ext,
        ];
    }

    private function notifyResult(int $uid, array $row, bool $ok, string $invoiceNo, string $expressCompany, string $expressNo, string $pdfPath, string $reason = ''): void
    {
        try {
            $notify = app(NotificationService::class);
            $title = $ok ? '发票已开具' : '发票申请已驳回';
            $text = $ok
                ? '你的发票申请 ' . (string) $row['number'] . ' 已开具，发票号码：' . $invoiceNo . '。'
                : '你的发票申请 ' . (string) $row['number'] . ' 被驳回：' . $reason;
            if ($ok && '' !== $expressCompany) {
                $text .= ' 邮寄：' . $expressCompany . ('' !== $expressNo ? '，单号 ' . $expressNo : '') . '。';
            }
            if ($ok && '' !== $pdfPath) {
                $text .= ' 可在用户中心下载电子发票。';
            }
            $link = fubi_url('account/invoice-requests');
            $notify->notifyUser($uid, 'invoice', $title, $text, $link);
            $email = (string) User::where('id', $uid)->value('email');
            if ('' !== $email) {
                $notify->notifyMail($email, $title, $notify->wrap($title, '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p><p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">查看发票申请</a></p>'));
            }
        } catch (\Throwable $e) {
            Log::warning('发票结果通知失败: request=' . (int) $row['id'] . ' ' . $e->getMessage());
        }
    }
}
