# 手机号注册 / 登录 / 绑定

## 一、后台配置

登录后台 → 左侧「系统设置」→「登录与认证」→「短信设置」标签（权限 `settings.sms`）。

手机号登录/注册的总开关在「系统设置」→「登录与认证」→「登录与注册」标签中统一管理。

1. **短信通道**
   - 阿里云短信：填 AccessKey ID / Secret、签名、模板 Code，模板参数默认
     `{"code":"{code}"}`（`{code}` 会被替换为 6 位验证码）。
   - 创蓝云智（253）：填账号、密码、接口地址和短信模板。默认走
     `https://smssh1.253.com/msg/send/json`，提交 JSON
     `{account, password, msg, phone, report}`，返回 `code=0` 视为成功；
     老账号若使用文本接口，把地址改为
     `https://smssh1.253.com/msg/HttpBatchSendSM`，系统会按
     `时间,结果码` 解析（结果码 0 成功）。
     模板支持 `{code}` 验证码、`{sign}` 短信签名、`{expires}` 有效分钟数，
     例如：`【{sign}】您的验证码是{code}，{expires}分钟内有效，请勿泄露。`
     创蓝要求短信内容与已报备模板一致，签名必须写在内容里。
   - 自定义 HTTP 网关：填地址与请求方式。POST 时提交 JSON
     `{phone, code, sign, template, expires_in}`；GET 时拼查询串；返回 2xx 视为成功。
   - 调试：验证码只写入 `storage/sms-debug.log`，不真实发送。
2. **开关**
   - 启用短信服务：总开关，关闭后前台不显示手机号入口。
   - 调试模式：勾选后即使选了阿里云也只会写日志。
   - 允许手机号登录 / 允许手机号注册。
3. 保存后可用页面底部「发送测试短信」验证通道。

## 二、前台入口

- `/login` 第三个页签「手机登录」：手机号 + 短信验证码。
- `/register` 第二个页签「手机注册」：手机号 + 验证码 + 可选邮箱 + 密码。
  注册后显示名称自动为「用户 + 手机尾号」；邮箱可留空，但建议填写用于找回密码。
- `/account/security`：绑定 / 解绑手机号（解绑需要当前密码，且必须已绑定邮箱）。

## 三、接口

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| POST | `/api/auth/sms-code` | 发送验证码，body `{phone, purpose}`，purpose = register/login/reset/bind |
| POST | `/api/auth/login-phone` | 手机号登录，body `{phone, code}` |
| POST | `/api/auth/register-phone` | 手机号注册，body `{phone, code, username?, email?, password, password2, agree}` |

## 四、安全与限流

- 验证码 6 位，bcrypt 存储，10 分钟有效，最多尝试 5 次，验证成功即删除。
- 同号码 60 秒一次、每小时 5 条；同 IP 每小时 20 条。
- 手机号登录按 IP 每 10 分钟 10 次。
- 注册/登录接口对「号码是否存在」的响应做了模糊处理（登录、重置场景）。
- 手机号唯一索引 `uq_phone`，NULL 表示未绑定。

## 五、相关数据

- `fa_users.phone` / `fa_users.phone_verified_at`
- `fa_sms_codes`：验证码记录
- `fa_throttles`：服务端限流计数
- 迁移脚本：`docs/sql/20261031_phone_auth.sql`

## 六、注意

- 上线前把「调试模式」关掉，否则验证码只写日志。
- 阿里云短信模板需先在阿里云控制台审核通过，且签名与模板要匹配。
- 短信通道密钥使用 AES-256-GCM 加密后存储（与 SMTP 密码同一套 CryptoService）。
