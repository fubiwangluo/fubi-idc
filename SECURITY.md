# 安全策略

## 报告漏洞

请不要通过公开 Issue 报告安全漏洞。

请使用 GitHub 仓库的 **Security → Report a vulnerability**（GitHub Security Advisories）私下提交，并尽量包含：

- 影响版本 / 分支
- 复现步骤
- 影响范围（越权、注入、XSS、支付绕过、密钥泄露等）
- 建议修复方式（如有）

## 支持范围

- 当前 `main` 分支
- 最新 Release

旧版本不保证提供安全修复，建议升级到最新代码。

## 部署方责任

- 修改默认管理员密码
- 使用 HTTPS
- 保持 `APP_DEBUG=false`
- 保护 `.env`、数据库、`storage/` 和备份文件
- 按业务所在地要求完成 ICP、实名、内容合规、退款和税务义务
- 不要将真实客户数据、实名照片、发票 PDF 提交到仓库或公开渠道
