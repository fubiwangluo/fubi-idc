# 接口插件（支付 / 短信 / 实名）

后台 **系统设置 → 接口插件** 按支付 / 短信 / 实名三个标签管理接口插件，支持内置插件的安装、卸载、启停，也支持上传第三方 ZIP 插件包。

## 一、数据表

`fa_plugins`（迁移脚本 `docs/sql/20261105_plugins.sql`、`docs/sql/20261106_plugin_upload.sql`）：

| 字段 | 说明 |
| --- | --- |
| `type` | `payment` / `sms` / `realname` |
| `code` | 插件代码，内置或第三方包内声明 |
| `source` | `builtin` 内置，`upload` 第三方上传 |
| `path` | 第三方插件目录，相对 `storage/`，例如 `plugins/sms/my_sms` |
| `manifest` | 第三方插件 `plugin.json` 原文 |
| `config` | 第三方插件配置，JSON，值使用 AES-256-GCM 加密 |
| `status` | `1` 启用，`0` 已安装未启用 |
| `installed_at` | 安装时间 |

`type + code` 唯一。没有记录表示未安装；内置插件卸载只删记录，第三方插件卸载会把代码目录移到 `storage/plugins_backup/`，配置随记录删除。

## 二、内置插件

| 类型 | 代码 | 名称 |
| --- | --- | --- |
| 支付 | `alipay` | 支付宝当面付 |
| 支付 | `epay` | 易支付（聚合通道） |
| 支付 | `epay_wx` | 易支付 · 微信支付 |
| 支付 | `epay_ali` | 易支付 · 支付宝 |
| 支付 | `epay_qq` | 易支付 · QQ 钱包 |
| 支付 | `epay_usdt` | 易支付 · USDT |
| 短信 | `aliyun` | 阿里云短信 |
| 短信 | `chuanglan` | 创蓝云智短信 |
| 短信 | `http` | 自定义 HTTP 短信网关 |
| 短信 | `debug` | 调试短信通道 |
| 实名 | `baidu` | 百度智能云实名 |
| 实名 | `alipay` | 支付宝芝麻信用（扫码认证） |

- 支付插件可以同时启用多个，收银台会显示全部已启用渠道。
- 易支付的微信、支付宝、QQ 钱包、USDT 四个独立通道共用「支付设置 → 易支付」里的商户信息，只独立控制启用状态；`epay` 是旧的聚合通道，启用后会按「可用通道」展示，与独立通道重复的 type 会自动去重。
- 短信、实名同一时间只启用一个；启用新插件会自动停用同类其他插件。
- 余额支付是内置能力，不属于插件，仍在支付设置中单独开关。

## 三、第三方 ZIP 插件包

### 目录结构

ZIP 根目录或单个顶层目录下放置 `plugin.json`：

```
my_sms/
  plugin.json
  MySmsPlugin.php
```

### plugin.json

```json
{
  "type": "sms",
  "code": "my_sms",
  "name": "我的短信通道",
  "version": "1.0.0",
  "description": "通过自定义 HTTP 接口发送验证码",
  "class": "MySmsPlugin",
  "entry": "MySmsPlugin.php",
  "config": [
    {
      "key": "api_url",
      "label": "接口地址",
      "type": "text",
      "required": true,
      "help": "例如 https://sms.example.com/send"
    },
    {
      "key": "api_key",
      "label": "API 密钥",
      "type": "password",
      "required": true
    }
  ]
}
```

字段说明：

| 字段 | 必填 | 说明 |
| --- | --- | --- |
| `type` | 是 | `payment` / `sms` / `realname`，必须与上传页面类别一致 |
| `code` | 是 | 小写字母、数字、下划线，2–40 位，不能与内置插件冲突 |
| `name` | 是 | 插件名称，最多 100 字 |
| `version` | 是 | 1–20 位字母、数字、点、下划线或短横线 |
| `description` | 否 | 最多 255 字 |
| `class` | 是 | 入口类名，可带命名空间 |
| `entry` | 是 | 相对包内 `plugin.json` 所在目录的 `.php` 文件 |
| `config` | 否 | 配置项，最多 20 个；支持 `text` / `password` / `textarea` / `number` / `select` |

`select` 的 `options` 支持 `{"value":"显示名"}` 或 `["value1","value2"]`。

### 插件接口

插件类必须提供无参构造函数，并实现对应接口：

- 支付：`app\plugin\PaymentPluginInterface`
- 短信：`app\plugin\SmsPluginInterface`
- 实名：`app\plugin\RealnamePluginInterface`

系统实例化插件后会调用 `configure(array $config)` 注入后台保存的配置。

#### 短信插件

```php
<?php
use app\plugin\SmsPluginInterface;

class MySmsPlugin implements SmsPluginInterface
{
    private array $config = [];

    public function configure(array $config): void
    {
        $this->config = $config;
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['api_url']) && !empty($this->config['api_key']);
    }

    public function send(string $phone, string $code, string $purpose): void
    {
        $ch = curl_init($this->config['api_url']);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_POSTFIELDS     => http_build_query([
                'key'    => $this->config['api_key'],
                'phone'  => $phone,
                'code'   => $code,
            ]),
        ]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (false === $body || $status < 200 || $status >= 300) {
            throw new RuntimeException('短信网关返回异常');
        }
    }
}
```

#### 支付插件

`methods()` 返回支付方式代码 => 显示名；`pay()` 返回 `redirect`、`qr`、`paid` 或 `error`；`notify()` 验签并返回规范化结果。

```php
public function pay(array $trade): array
{
    // $trade: kind, number, amount, subject, method, notify_url, return_url
    return ['type' => 'redirect', 'url' => 'https://pay.example.com/...'];
}

public function notify(array $request): array
{
    // $request: get, post, raw, headers
    return [
        'ok'       => true,
        'number'   => '账单或充值单号',
        'amount'   => 9.90,
        'trade_no' => '上游交易号',
        'response' => 'success',
    ];
}
```

第三方支付回调地址：

- 异步通知：`/pay/notify/plugin/{code}`
- 同步返回：`/pay/return/plugin/{code}`

系统验签成功后按单号入账；重复通知不会重复入账。

#### 实名插件

`verify()` 返回：

```php
[
    'ok'     => true,   // 接口是否正常完成
    'passed' => true,   // 是否核验通过
    'score'  => 0.98,
    'msg'    => '',
    'source' => '',
    'detail' => [],
]
```

接口异常或额度不足时返回 `ok=false`，系统会转人工审核。

## 四、上传与安全限制

- 只有**超级管理员**可以上传第三方插件包；安装、卸载、启停仍受 `plugin.manage` 权限控制。
- ZIP 不超过 5MB，解压后不超过 20MB，文件数不超过 500。
- 拒绝绝对路径、`..` 路径穿越、符号链接和不允许的扩展名；只允许 PHP、JSON、文本、样式、脚本、图片和字体文件。
- 解压目录在 `storage/plugins/{type}/{code}`，不在 Web 根目录下。
- 上传后会加载入口类，校验类可实例化、构造函数无必填参数、并实现对应接口；校验失败会清理临时目录。
- 已启用的插件不能直接覆盖升级，需要先停用；停用后上传同 `code` 的包会替换并重新启用。
- 部署脚本不会删除 `storage/plugins` 和 `storage/plugins_backup`。

## 五、插件配置

第三方插件卡片上的「配置」进入独立配置页。配置项由 `plugin.json` 的 `config` 定义，保存后：

- 值使用 AES-256-GCM 加密后写入 `fa_plugins.config`；
- 密码类型字段留空表示保持原值；
- 配置修改后当前请求的插件实例会失效，下次调用重新读取。

## 六、相关代码

- `app/plugin/`：三个插件接口。
- `app/service/PluginService.php`：目录、ZIP 上传、清单校验、安装/卸载/启停、配置加密、插件实例化。
- `app/controller/Admin.php`：`plugins()`、`pluginUpload()`、`pluginConfig()`、`pluginAction()`。
- `view/admin/plugins.php`、`view/admin/plugin-config.php`：分类管理页和配置页。
- `app/service/PaymentService.php`、`app/service/SmsService.php`、`app/service/RealnameService.php`：运行时调用第三方插件。
- `app/controller/Pay.php`：第三方支付回调。
- `app/service/AdminService.php`：短信设置保存时的插件同步。
