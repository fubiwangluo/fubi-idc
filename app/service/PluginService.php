<?php
declare(strict_types=1);

namespace app\service;

use app\plugin\PaymentPluginInterface;
use app\plugin\RealnamePluginInterface;
use app\plugin\SmsPluginInterface;
use think\facade\Db;
use think\facade\Log;

/**
 * 接口插件注册表与第三方插件管理。
 *
 * 内置插件代码在系统中；第三方插件以 ZIP 包上传，解压到 storage/plugins 下，
 * 数据库记录安装状态、清单和加密后的配置。
 */
class PluginService
{
    private const MAX_ZIP_BYTES = 5 * 1024 * 1024;
    private const MAX_UNZIPPED_BYTES = 20 * 1024 * 1024;
    private const MAX_FILES = 500;

    private const ALLOWED_EXTENSIONS = [
        'php', 'json', 'txt', 'md', 'html', 'css', 'js',
        'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp',
        'woff', 'woff2', 'ttf',
    ];

    /** @var array<string,object|null> */
    private array $instances = [];

    public function __construct(private SettingService $settings, private CryptoService $crypto)
    {
    }

    public function types(): array
    {
        return ['payment' => '支付接口', 'sms' => '短信接口', 'realname' => '实名接口'];
    }

    public function catalog(string $type = ''): array
    {
        $all = [
            'payment' => [
                ['code' => 'alipay', 'name' => '支付宝当面付', 'version' => '1.0', 'description' => '支付宝扫码支付，支持当面付二维码。', 'config_url' => 'admin/settings/payment'],
                ['code' => 'epay', 'name' => '易支付', 'version' => '1.0', 'description' => '易支付聚合网关，支持支付宝、微信等渠道。', 'config_url' => 'admin/settings/payment'],
                ['code' => 'epay_wx', 'name' => '易支付 · 微信支付', 'version' => '1.0', 'description' => '易支付微信通道，共用易支付商户配置。', 'config_url' => 'admin/settings/payment'],
                ['code' => 'epay_ali', 'name' => '易支付 · 支付宝', 'version' => '1.0', 'description' => '易支付支付宝通道，共用易支付商户配置。', 'config_url' => 'admin/settings/payment'],
                ['code' => 'epay_qq', 'name' => '易支付 · QQ 钱包', 'version' => '1.0', 'description' => '易支付 QQ 钱包通道，共用易支付商户配置。', 'config_url' => 'admin/settings/payment'],
                ['code' => 'epay_usdt', 'name' => '易支付 · USDT', 'version' => '1.0', 'description' => '易支付 USDT 通道，共用易支付商户配置。', 'config_url' => 'admin/settings/payment'],
            ],
            'sms' => [
                ['code' => 'aliyun', 'name' => '阿里云短信', 'version' => '1.0', 'description' => '阿里云 SendSms 通道。', 'config_url' => 'admin/settings/sms'],
                ['code' => 'chuanglan', 'name' => '创蓝云智短信', 'version' => '1.0', 'description' => '创蓝云智（253）短信通道。', 'config_url' => 'admin/settings/sms'],
                ['code' => 'http', 'name' => '自定义 HTTP 短信网关', 'version' => '1.0', 'description' => '通过自定义 HTTP 接口发送验证码。', 'config_url' => 'admin/settings/sms'],
                ['code' => 'debug', 'name' => '调试短信通道', 'version' => '1.0', 'description' => '不真实发送，验证码写入本地日志，仅用于测试。', 'config_url' => 'admin/settings/sms'],
            ],
            'realname' => [
                ['code' => 'baidu', 'name' => '百度智能云实名', 'version' => '1.0', 'description' => '百度人脸实名认证 V3/V4/H5。', 'config_url' => 'admin/settings/realname'],
                ['code' => 'alipay', 'name' => '支付宝芝麻信用', 'version' => '1.0', 'description' => '支付宝扫码身份认证（芝麻信用）。', 'config_url' => 'admin/settings/realname'],
            ],
        ];
        foreach ($all as $key => $items) {
            foreach ($items as $i => $item) {
                $all[$key][$i]['source'] = 'builtin';
            }
        }
        if ('' === $type) {
            return $all;
        }
        return $all[$type] ?? [];
    }

    /**
     * 某一类别的完整列表：内置插件 + 已上传的第三方插件。
     */
    public function items(string $type): array
    {
        $builtin = $this->catalog($type);
        $known = [];
        foreach ($builtin as $item) {
            $known[$item['code']] = true;
        }

        $rows = Db::name('plugins')->where('type', $type)->order('id', 'asc')->select()->toArray();
        $byCode = [];
        foreach ($rows as $row) {
            $byCode[(string) $row['code']] = $row;
        }

        $items = [];
        foreach ($builtin as $item) {
            $row = $byCode[$item['code']] ?? null;
            $item['installed'] = $row;
            $items[] = $item;
        }
        foreach ($rows as $row) {
            $code = (string) $row['code'];
            if (isset($known[$code])) {
                continue;
            }
            $manifest = $this->decodeManifest($row);
            $items[] = [
                'code'        => $code,
                'name'        => (string) $row['name'],
                'version'     => (string) $row['version'],
                'description' => (string) $row['description'],
                'source'      => 'upload',
                'config_url'  => 'admin/plugins/' . $type . '/' . $code . '/config',
                'config'      => $manifest['config'] ?? [],
                'installed'   => $row,
            ];
        }
        return $items;
    }

    public function find(string $type, string $code): ?array
    {
        $row = Db::name('plugins')->where('type', $type)->where('code', $code)->find();
        return $row ?: null;
    }

    public function isEnabled(string $type, string $code): bool
    {
        return 1 === (int) Db::name('plugins')->where('type', $type)->where('code', $code)->value('status');
    }

    /**
     * @return array<int,string>
     */
    public function enabledCodes(string $type): array
    {
        return array_map('strval', Db::name('plugins')->where('type', $type)->where('status', 1)->order('id', 'asc')->column('code'));
    }

    public function firstEnabled(string $type): string
    {
        $codes = $this->enabledCodes($type);
        return $codes[0] ?? '';
    }

    /**
     * 已安装并启用的第三方插件代码。
     *
     * @return array<int,string>
     */
    public function enabledUploaded(string $type): array
    {
        $codes = Db::name('plugins')
            ->where('type', $type)
            ->where('status', 1)
            ->where('source', 'upload')
            ->order('id', 'asc')
            ->column('code');
        return array_map('strval', $codes);
    }

    public function isUploaded(string $type, string $code): bool
    {
        $row = $this->find($type, $code);
        return $row && 'upload' === (string) ($row['source'] ?? 'builtin');
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function install(string $type, string $code): array
    {
        $definition = $this->definition($type, $code);
        if (!$definition) {
            return ['ok' => false, 'error' => '内置插件不存在；第三方插件请通过 ZIP 上传安装。'];
        }
        if ($this->find($type, $code)) {
            return ['ok' => false, 'error' => '插件已安装。'];
        }
        Db::name('plugins')->insert([
            'type'         => $type,
            'code'         => $code,
            'name'         => $definition['name'],
            'version'      => '1.0',
            'description'  => $definition['description'],
            'source'       => 'builtin',
            'path'         => '',
            'manifest'     => null,
            'config'       => null,
            'status'       => 1,
            'installed_at' => date('Y-m-d H:i:s'),
        ]);
        $this->syncSetting($type, $code, true);
        return ['ok' => true];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function uninstall(string $type, string $code): array
    {
        $row = $this->find($type, $code);
        if (!$row) {
            return ['ok' => false, 'error' => '插件未安装。'];
        }
        if ('upload' === (string) ($row['source'] ?? 'builtin')) {
            $this->retireDir((string) ($row['path'] ?? ''));
        }
        Db::name('plugins')->where('id', (int) $row['id'])->delete();
        $this->syncSetting($type, $code, false);
        return ['ok' => true];
    }

    /**
     * 启用插件（已安装时只确保状态为启用，并同步互斥设置）。
     *
     * @return array{ok:bool,error?:string}
     */
    public function activate(string $type, string $code): array
    {
        $row = $this->find($type, $code);
        if (!$row) {
            return $this->install($type, $code);
        }
        if (1 !== (int) $row['status']) {
            Db::name('plugins')->where('id', (int) $row['id'])->update([
                'status'     => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        $this->syncSetting($type, $code, true);
        return ['ok' => true];
    }

    /**
     * @return array{ok:bool,error?:string,status?:int}
     */
    public function toggle(string $type, string $code): array
    {
        $row = $this->find($type, $code);
        if (!$row) {
            return ['ok' => false, 'error' => '插件未安装。'];
        }
        $status = (int) $row['status'] === 1 ? 0 : 1;
        if (1 === $status && 'upload' === (string) ($row['source'] ?? 'builtin')) {
            $plugin = $this->make($type, $code);
            if (!$plugin) {
                return ['ok' => false, 'error' => '插件文件或入口类无效，无法启用。'];
            }
        }
        Db::name('plugins')->where('id', (int) $row['id'])->update([
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->syncSetting($type, $code, 1 === $status);
        return ['ok' => true, 'status' => $status];
    }

    /**
     * 上传并安装第三方 ZIP 插件。
     *
     * @param mixed $file think\File
     * @return array{ok:bool,error?:string,code?:string,upgraded?:bool}
     */
    public function upload(string $type, $file): array
    {
        if (!isset($this->types()[$type])) {
            return ['ok' => false, 'error' => '插件类别不正确。'];
        }
        if (!$file instanceof \think\File) {
            return ['ok' => false, 'error' => '请选择 ZIP 插件包。'];
        }
        if (!$file->isValid()) {
            return ['ok' => false, 'error' => '文件上传失败，请重试。'];
        }
        if ('zip' !== strtolower($file->getOriginalExtension())) {
            return ['ok' => false, 'error' => '插件包必须是 .zip 文件。'];
        }
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_ZIP_BYTES) {
            return ['ok' => false, 'error' => '插件包大小需在 5MB 以内。'];
        }

        $zip = new \ZipArchive();
        if (true !== $zip->open($file->getPathname())) {
            return ['ok' => false, 'error' => '无法打开 ZIP 插件包。'];
        }

        try {
            $entries = $this->zipEntries($zip);
            if (isset($entries['error'])) {
                return ['ok' => false, 'error' => $entries['error']];
            }
            $manifestInfo = $this->readManifest($zip, $entries['files']);
            if (isset($manifestInfo['error'])) {
                return ['ok' => false, 'error' => $manifestInfo['error']];
            }
            $manifest = $manifestInfo['manifest'];
            $base = $manifestInfo['base'];

            if ($manifest['type'] !== $type) {
                return ['ok' => false, 'error' => '插件清单中的 type 与当前类别不一致。'];
            }
            $code = strtolower((string) $manifest['code']);
            if ($this->definition($type, $code)) {
                return ['ok' => false, 'error' => '插件代码与内置插件冲突，请更换 code。'];
            }

            $existing = $this->find($type, $code);
            if ($existing && 'upload' !== (string) ($existing['source'] ?? 'builtin')) {
                return ['ok' => false, 'error' => '插件代码已被内置插件占用。'];
            }
            if ($existing && 1 === (int) $existing['status']) {
                return ['ok' => false, 'error' => '该插件正在启用中，请先停用后再上传升级包。'];
            }

            $tmpDir = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . 'plugin_upload_' . bin2hex(random_bytes(8));
            if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0775, true)) {
                return ['ok' => false, 'error' => '无法创建临时目录。'];
            }

            try {
                $this->extractEntries($zip, $entries['files'], $base, $tmpDir);
                $check = $this->validateClass($type, $tmpDir, $manifest);
                if (!$check['ok']) {
                    return ['ok' => false, 'error' => (string) $check['error']];
                }

                $finalDir = $this->pluginDir($type, $code);
                $parent = dirname($finalDir);
                if (!is_dir($parent) && !@mkdir($parent, 0775, true)) {
                    return ['ok' => false, 'error' => '无法创建插件目录。'];
                }
                $backupDir = '';
                if (is_dir($finalDir)) {
                    $backupDir = $this->backupDir($type, $code);
                    if (!@rename($finalDir, $backupDir)) {
                        return ['ok' => false, 'error' => '无法备份旧插件目录。'];
                    }
                }
                if (!@rename($tmpDir, $finalDir)) {
                    if ('' !== $backupDir) {
                        @rename($backupDir, $finalDir);
                    }
                    return ['ok' => false, 'error' => '无法写入插件目录。'];
                }

                $data = [
                    'name'         => (string) $manifest['name'],
                    'version'      => (string) $manifest['version'],
                    'description'  => (string) $manifest['description'],
                    'source'       => 'upload',
                    'path'         => 'plugins/' . $type . '/' . $code,
                    'manifest'     => json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'status'       => 1,
                    'installed_at' => date('Y-m-d H:i:s'),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ];
                try {
                    if ($existing) {
                        Db::name('plugins')->where('id', (int) $existing['id'])->update($data);
                    } else {
                        $data['type'] = $type;
                        $data['code'] = $code;
                        $data['config'] = '{}';
                        Db::name('plugins')->insert($data);
                    }
                } catch (\Throwable $e) {
                    $this->removeDir($finalDir);
                    if ('' !== $backupDir && is_dir($backupDir)) {
                        @rename($backupDir, $finalDir);
                    }
                    Log::error('plugin install db error: ' . $type . '/' . $code . ' ' . $e->getMessage());
                    return ['ok' => false, 'error' => '插件写入数据库失败。'];
                }
                $this->syncSetting($type, $code, true);

                if ('' !== $backupDir && is_dir($backupDir)) {
                    $this->removeDir($backupDir);
                }
                return ['ok' => true, 'code' => $code, 'upgraded' => (bool) $existing];
            } finally {
                if (is_dir($tmpDir)) {
                    $this->removeDir($tmpDir);
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function saveConfig(string $type, string $code, array $input): array
    {
        $row = $this->find($type, $code);
        if (!$row || 'upload' !== (string) ($row['source'] ?? 'builtin')) {
            return ['ok' => false, 'error' => '只有第三方插件支持在此配置。'];
        }
        $manifest = $this->decodeManifest($row);
        $fields = is_array($manifest['config'] ?? null) ? $manifest['config'] : [];
        if (empty($fields)) {
            return ['ok' => true];
        }

        $current = $this->config($type, $code);
        $values = [];
        foreach ($fields as $field) {
            $key = (string) ($field['key'] ?? '');
            if ('' === $key) {
                continue;
            }
            $value = trim((string) ($input[$key] ?? ''));
            if ('password' === (string) ($field['type'] ?? 'text') && '' === $value && isset($current[$key])) {
                $value = $current[$key];
            }
            if (!empty($field['required']) && '' === $value) {
                return ['ok' => false, 'error' => '请填写「' . (string) ($field['label'] ?? $key) . '」。'];
            }
            if (mb_strlen($value) > 5000) {
                return ['ok' => false, 'error' => '配置项「' . (string) ($field['label'] ?? $key) . '」过长。'];
            }
            $values[$key] = $value;
        }

        $stored = [];
        foreach ($values as $key => $value) {
            $stored[$key] = $this->crypto->encrypt($value, $this->configContext($type, $code));
        }
        Db::name('plugins')->where('id', (int) $row['id'])->update([
            'config'     => json_encode($stored, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        unset($this->instances[$type . ':' . $code]);
        return ['ok' => true];
    }

    /**
     * @return array<string,string>
     */
    public function config(string $type, string $code): array
    {
        $row = $this->find($type, $code);
        if (!$row || '' === (string) ($row['config'] ?? '')) {
            return [];
        }
        $data = json_decode((string) $row['config'], true);
        if (!is_array($data)) {
            return [];
        }
        $out = [];
        foreach ($data as $key => $value) {
            $out[(string) $key] = $this->crypto->decrypt((string) $value, $this->configContext($type, $code));
        }
        return $out;
    }

    /**
     * 插件清单（第三方插件）。
     */
    public function manifest(string $type, string $code): ?array
    {
        $row = $this->find($type, $code);
        if (!$row || 'upload' !== (string) ($row['source'] ?? 'builtin')) {
            return null;
        }
        return $this->decodeManifest($row);
    }

    /**
     * 实例化第三方插件；内置插件返回 null，由各服务内置实现处理。
     */
    public function make(string $type, string $code): ?object
    {
        $key = $type . ':' . $code;
        if (array_key_exists($key, $this->instances)) {
            return $this->instances[$key];
        }
        $row = $this->find($type, $code);
        if (!$row || 'upload' !== (string) ($row['source'] ?? 'builtin')) {
            return $this->instances[$key] = null;
        }
        $manifest = $this->decodeManifest($row);
        $entry = (string) ($manifest['entry'] ?? '');
        $class = ltrim((string) ($manifest['class'] ?? ''), '\\');
        if ('' === $entry || '' === $class) {
            return $this->instances[$key] = null;
        }
        $file = $this->pluginDir($type, $code) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $entry);
        if (!is_file($file)) {
            return $this->instances[$key] = null;
        }
        try {
            require_once $file;
            if (!class_exists($class)) {
                return $this->instances[$key] = null;
            }
            $object = new $class();
            $interface = $this->interfaceFor($type);
            if (!$object instanceof $interface) {
                return $this->instances[$key] = null;
            }
            $object->configure($this->config($type, $code));
            return $this->instances[$key] = $object;
        } catch (\Throwable $e) {
            Log::error('plugin load failed: ' . $type . '/' . $code . ' ' . $e->getMessage());
            return $this->instances[$key] = null;
        }
    }

    private function definition(string $type, string $code): ?array
    {
        foreach ($this->catalog($type) as $item) {
            if ($item['code'] === $code) {
                return $item;
            }
        }
        return null;
    }

    private function interfaceFor(string $type): string
    {
        return match ($type) {
            'payment'  => PaymentPluginInterface::class,
            'sms'      => SmsPluginInterface::class,
            'realname' => RealnamePluginInterface::class,
            default    => \stdClass::class,
        };
    }

    private function configContext(string $type, string $code): string
    {
        return 'plugin:' . $type . ':' . $code;
    }

    private function decodeManifest(array $row): array
    {
        $raw = (string) ($row['manifest'] ?? '');
        if ('' === $raw) {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    private function pluginsRoot(): string
    {
        return rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . 'plugins';
    }

    private function pluginDir(string $type, string $code): string
    {
        return $this->pluginsRoot() . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $code;
    }

    private function backupDir(string $type, string $code): string
    {
        $root = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . 'plugins_backup';
        $dir = $root . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $code . '-' . date('YmdHis');
        if (!is_dir(dirname($dir))) {
            @mkdir(dirname($dir), 0775, true);
        }
        return $dir;
    }

    /**
     * @return array{files?:array<string,int>,error?:string}
     */
    private function zipEntries(\ZipArchive $zip): array
    {
        $files = [];
        $total = 0;
        $count = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $rawName = $zip->getNameIndex($i);
            if (false === $rawName) {
                return ['error' => '读取压缩包目录失败。'];
            }
            $name = $this->normalizeZipPath($rawName);
            if (null === $name) {
                return ['error' => '压缩包包含非法路径：' . $rawName];
            }
            if ('' === $name || '/' === substr($name, -1)) {
                continue;
            }
            if (str_starts_with($name, '__MACOSX/') || basename($name) === '.DS_Store') {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                return ['error' => '压缩包包含不允许的文件类型：' . $name];
            }
            $stat = $zip->statIndex($i);
            $size = (int) ($stat['size'] ?? 0);
            $total += $size;
            $count++;
            if ($total > self::MAX_UNZIPPED_BYTES) {
                return ['error' => '解压后总大小超过 20MB 限制。'];
            }
            if ($count > self::MAX_FILES) {
                return ['error' => '插件包文件数量超过 500 个限制。'];
            }
            $files[$name] = $i;
        }
        if (empty($files)) {
            return ['error' => '插件包为空。'];
        }
        return ['files' => $files];
    }

    private function normalizeZipPath(string $path): ?string
    {
        $path = str_replace('\\', '/', $path);
        if (str_contains($path, "\0")) {
            return null;
        }
        $path = preg_replace('#^\./+#', '', $path) ?? '';
        if ('' === $path) {
            return null;
        }
        if (str_starts_with($path, '/') || preg_match('#^[A-Za-z]:#', $path)) {
            return null;
        }
        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if ('..' === $segment) {
                return null;
            }
        }
        return ltrim($path, '/');
    }

    /**
     * @param array<string,int> $files
     * @return array{manifest?:array,base?:string,entry?:string,entry_abs?:string,error?:string}
     */
    private function readManifest(\ZipArchive $zip, array $files): array
    {
        $candidates = [];
        foreach ($files as $name => $index) {
            if ('plugin.json' === basename($name)) {
                $candidates[] = ['name' => $name, 'index' => $index, 'depth' => substr_count($name, '/')];
            }
        }
        if (empty($candidates)) {
            return ['error' => '插件包根目录缺少 plugin.json 清单文件。'];
        }
        usort($candidates, static fn(array $a, array $b): int => $a['depth'] <=> $b['depth']);
        if (count($candidates) > 1 && $candidates[0]['depth'] === $candidates[1]['depth']) {
            return ['error' => '插件包中存在多个 plugin.json，请只保留一个。'];
        }
        $manifestPath = $candidates[0]['name'];
        $raw = $zip->getFromIndex($candidates[0]['index']);
        if (false === $raw) {
            return ['error' => '读取 plugin.json 失败。'];
        }
        $manifest = json_decode($raw, true);
        if (!is_array($manifest)) {
            return ['error' => 'plugin.json 不是合法的 JSON。'];
        }
        $check = $this->validateManifest($manifest);
        if (isset($check['error'])) {
            return $check;
        }
        $base = dirname($manifestPath);
        $base = '.' === $base ? '' : trim($base, '/');
        $entryRel = (string) $check['entry'];
        $entryAbs = '' === $base ? $entryRel : $base . '/' . $entryRel;
        if (!isset($files[$entryAbs])) {
            return ['error' => '插件入口文件不存在：' . $entryRel];
        }
        $manifest['code'] = strtolower((string) $manifest['code']);
        return [
            'manifest'  => $manifest,
            'base'      => $base,
            'entry'     => $entryRel,
            'entry_abs' => $entryAbs,
        ];
    }

    /**
     * @return array{entry?:string,error?:string}
     */
    private function validateManifest(array $manifest): array
    {
        $type = (string) ($manifest['type'] ?? '');
        if (!isset($this->types()[$type])) {
            return ['error' => 'plugin.json 的 type 必须是 payment、sms 或 realname。'];
        }
        $code = strtolower((string) ($manifest['code'] ?? ''));
        if (!preg_match('/^[a-z0-9_]{2,40}$/', $code)) {
            return ['error' => 'plugin.json 的 code 只能包含小写字母、数字和下划线，长度 2-40。'];
        }
        $name = trim((string) ($manifest['name'] ?? ''));
        if ('' === $name || mb_strlen($name) > 100) {
            return ['error' => 'plugin.json 的 name 不能为空且不超过 100 字。'];
        }
        $version = trim((string) ($manifest['version'] ?? ''));
        if (!preg_match('/^[0-9A-Za-z._-]{1,20}$/', $version)) {
            return ['error' => 'plugin.json 的 version 格式不正确。'];
        }
        $description = trim((string) ($manifest['description'] ?? ''));
        if (mb_strlen($description) > 255) {
            return ['error' => 'plugin.json 的 description 不超过 255 字。'];
        }
        $class = trim((string) ($manifest['class'] ?? ''));
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_\\\\]*$/', $class)) {
            return ['error' => 'plugin.json 的 class 必须是合法的 PHP 类名（可带命名空间）。'];
        }
        $entry = $this->normalizeZipPath((string) ($manifest['entry'] ?? ''));
        if (null === $entry || '' === $entry || '/' === substr($entry, -1) || 'php' !== strtolower(pathinfo($entry, PATHINFO_EXTENSION))) {
            return ['error' => 'plugin.json 的 entry 必须是包内的 .php 文件。'];
        }
        $fields = $manifest['config'] ?? [];
        if (null !== $fields && !is_array($fields)) {
            return ['error' => 'plugin.json 的 config 必须是数组。'];
        }
        $fields = is_array($fields) ? $fields : [];
        if (count($fields) > 20) {
            return ['error' => '插件配置项不能超过 20 个。'];
        }
        foreach ($fields as $field) {
            if (!is_array($field)) {
                return ['error' => '插件配置项格式不正确。'];
            }
            $key = (string) ($field['key'] ?? '');
            if (!preg_match('/^[a-z0-9_]{1,40}$/', $key)) {
                return ['error' => '配置项 key 只能包含小写字母、数字和下划线。'];
            }
            $fieldType = (string) ($field['type'] ?? 'text');
            if (!in_array($fieldType, ['text', 'password', 'textarea', 'number', 'select'], true)) {
                return ['error' => '配置项 ' . $key . ' 的 type 不支持。'];
            }
            if ('select' === $fieldType && !is_array($field['options'] ?? null)) {
                return ['error' => '配置项 ' . $key . ' 缺少 options。'];
            }
        }
        $manifest['config'] = $fields;
        return ['entry' => $entry];
    }

    /**
     * @param array<string,int> $files
     */
    private function extractEntries(\ZipArchive $zip, array $files, string $base, string $target): void
    {
        foreach ($files as $name => $index) {
            if ('' !== $base) {
                if (!str_starts_with($name, $base . '/')) {
                    continue;
                }
                $relative = substr($name, strlen($base) + 1);
            } else {
                $relative = $name;
            }
            if ('' === $relative || '/' === substr($relative, -1)) {
                continue;
            }
            $relative = $this->normalizeZipPath($relative);
            if (null === $relative) {
                throw new \RuntimeException('非法文件路径');
            }
            $content = $zip->getFromIndex($index);
            if (false === $content) {
                throw new \RuntimeException('读取插件文件失败：' . $relative);
            }
            $dest = $target . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $dir = dirname($dest);
            if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                throw new \RuntimeException('创建插件目录失败');
            }
            if (false === @file_put_contents($dest, $content)) {
                throw new \RuntimeException('写入插件文件失败：' . $relative);
            }
        }
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    private function validateClass(string $type, string $dir, array $manifest): array
    {
        $file = $dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $manifest['entry']);
        if (!is_file($file)) {
            return ['ok' => false, 'error' => '插件入口文件不存在。'];
        }
        $class = ltrim((string) $manifest['class'], '\\');
        try {
            require_once $file;
            if (!class_exists($class)) {
                return ['ok' => false, 'error' => '插件入口文件中未找到类 ' . $class . '。'];
            }
            $ref = new \ReflectionClass($class);
            if (!$ref->isInstantiable()) {
                return ['ok' => false, 'error' => '插件类必须可实例化。'];
            }
            $ctor = $ref->getConstructor();
            if ($ctor && $ctor->getNumberOfRequiredParameters() > 0) {
                return ['ok' => false, 'error' => '插件类构造函数不能有必填参数。'];
            }
            $object = $ref->newInstance();
            $interface = $this->interfaceFor($type);
            if (!$object instanceof $interface) {
                return ['ok' => false, 'error' => '插件类未实现 ' . $interface . ' 接口。'];
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '加载插件类失败：' . $e->getMessage()];
        }
        return ['ok' => true];
    }

    private function retireDir(string $relativePath): void
    {
        $relativePath = trim(str_replace('\\', '/', $relativePath), '/');
        if ('' === $relativePath || !str_starts_with($relativePath, 'plugins/')) {
            return;
        }
        $dir = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (!is_dir($dir)) {
            return;
        }
        $parts = explode('/', $relativePath);
        $code = array_pop($parts);
        $type = array_pop($parts) ?: 'misc';
        $backup = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . 'plugins_backup'
            . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $code . '-' . date('YmdHis');
        if (!is_dir(dirname($backup))) {
            @mkdir(dirname($backup), 0775, true);
        }
        if (!@rename($dir, $backup)) {
            $this->removeDir($dir);
        }
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if (false === $items) {
            return;
        }
        foreach ($items as $item) {
            if ('.' === $item || '..' === $item) {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function syncSetting(string $type, string $code, bool $enabled): void
    {
        if ('payment' === $type) {
            $this->settings->set('pay_' . $code . '_enabled', $enabled ? '1' : '0');
            return;
        }
        if ('sms' === $type) {
            if ($enabled) {
                Db::name('plugins')->where('type', 'sms')->where('code', '<>', $code)->update(['status' => 0]);
                $this->settings->set('sms_provider', $code);
                $this->settings->set('sms_enabled', '1');
            } elseif ($this->settings->get('sms_provider', '') === $code) {
                $next = $this->firstEnabled('sms');
                $this->settings->set('sms_provider', '' !== $next ? $next : $code);
                if ('' === $next) {
                    $this->settings->set('sms_enabled', '0');
                }
            }
            return;
        }
        if ('realname' === $type) {
            if ($enabled) {
                Db::name('plugins')->where('type', 'realname')->where('code', '<>', $code)->update(['status' => 0]);
                $this->settings->set('realname_provider', $code);
                $this->settings->set('realname_enabled', '1');
            } elseif ($this->settings->get('realname_provider', '') === $code) {
                $next = $this->firstEnabled('realname');
                $this->settings->set('realname_provider', '' !== $next ? $next : $code);
                if ('' === $next) {
                    $this->settings->set('realname_enabled', '0');
                }
            }
        }
    }
}
