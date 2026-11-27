<?php
declare(strict_types=1);

namespace app\service;

/**
 * 敏感字段加密（AES-256-GCM）。
 *
 * 密钥沿用旧站 ADMIN_TOKEN 的 SHA-256 派生值，已有密文无需重新加密。
 */
class CryptoService
{
    private function key(): string
    {
        $secret = (string) config('fubi.app_key');
        if ('' === $secret) {
            // 未配置 ADMIN_TOKEN 时使用本地密钥文件，避免使用公开的硬编码密钥。
            $file = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . 'app.key';
            if (is_file($file)) {
                $stored = trim((string) @file_get_contents($file));
                if ('' !== $stored) {
                    $secret = $stored;
                }
            }
            if ('' === $secret) {
                $secret = bin2hex(random_bytes(32));
                @file_put_contents($file, $secret, LOCK_EX);
                @chmod($file, 0600);
            }
        }
        return hash('sha256', $secret, true);
    }

    public function encrypt(string $plain, string $context = ''): string
    {
        if ('' === $plain) {
            return '';
        }
        $iv  = random_bytes(12);
        $tag = '';
        $enc = openssl_encrypt($plain . $context, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
        if (false === $enc) {
            return '';
        }
        return 'enc:' . base64_encode($iv . $tag . $enc);
    }

    public function decrypt(string $value, string $context = ''): string
    {
        if ('' === $value) {
            return '';
        }
        if (0 !== strpos($value, 'enc:')) {
            return $value;
        }
        $raw = base64_decode(substr($value, 4), true);
        if (false === $raw || strlen($raw) < 29) {
            return '';
        }
        $iv  = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $enc = substr($raw, 28);
        $out = openssl_decrypt($enc, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
        if (false === $out) {
            return '';
        }
        if ('' !== $context && substr($out, -strlen($context)) === $context) {
            $out = substr($out, 0, -strlen($context));
        }
        return $out;
    }
}
