# 服务协议与隐私政策

## 公开页面

- 服务协议：`/terms`（别名 `/legal/terms`）
- 隐私政策：`/privacy`（别名 `/legal/privacy`）
- 登录后补同意：`/legal/consent`

页脚和注册页均已链接到独立页面，不再跳转教程中心。

## 后台编辑

后台 → 网站设置 → 法律条款（权限 `settings.legal`）。

- 支持编辑标题、版本号和正文。
- 正文按纯文本保存，支持换行；可使用 `{brand}`、`{company}`、`{site_url}`、`{contact_email}`、`{contact_phone}`、`{date}` 占位符。
- **修改正文或标题时必须同时更新版本号**，否则保存会被拒绝。
- 保存新版本时会写入历史版本表，并记录生效时间和操作员工。

## 用户同意记录

表 `fa_user_agreements` 记录：

- `user_id`
- `type`：`terms` / `privacy`
- `version`
- `accepted_at`
- `ip`
- `user_agent`
- `source`：`register` / `consent`

注册成功后自动记录当前版本；微信自动注册、历史用户等没有当前版本记录的，在访问用户中心或调用客户 API 时会被引导到 `/legal/consent` 补同意。

后台客户详情页新增「协议同意记录」，可查看版本、时间、来源和 IP。

## 数据表

- `fa_legal_documents`：当前生效版本，`type` 唯一。
- `fa_legal_document_versions`：历史版本，`type + version` 唯一。
- `fa_user_agreements`：用户同意记录，`user_id + type + version` 唯一。

迁移脚本：`docs/sql/20261109_legal.sql`。

## 注意

系统内置的是可编辑的通用模板，正式上线前应由运营/法务根据实际主体、服务范围、退款政策、ICP/隐私实践进行审核和修改。
