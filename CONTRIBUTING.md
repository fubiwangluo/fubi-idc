# 贡献指南

感谢参与伏笔IDC 的开发。

## 提交 Issue

- 先搜索是否已有相同问题。
- 说明版本、PHP/MySQL 版本、复现步骤、期望结果和实际结果。
- 不要粘贴真实客户数据、服务器密码、支付密钥、实名信息或完整 `.env`。
- 日志请先脱敏。

## 提交 Pull Request

1. Fork 仓库并从 `main` 创建分支。
2. 保持改动聚焦，避免在一个 PR 中混入无关格式化。
3. PHP 代码遵循 PSR-12 风格；视图保持现有缩进风格。
4. 新增业务逻辑请放在 `app/service/`，控制器只做输入输出和权限判断。
5. 数据库变更请同时更新 `install/schema.sql`、`install/install.sql`，并新增 `docs/sql/` 迁移脚本。
6. 提交前至少执行：

```bash
find app config route bin -name '*.php' -print0 | xargs -0 -n1 php -l
composer validate --no-check-publish
```

7. 在 PR 中说明改动内容、测试方式和影响范围。

## 安全

- 不要提交 `.env`、`storage/` 下的客户文件、数据库备份或任何真实密钥。
- 发现安全漏洞请按 [SECURITY.md](SECURITY.md) 私下报告，不要公开提交。
- 新增支付、短信、实名、上游接口时，必须处理超时、错误信息脱敏、签名校验和重放风险。

## 许可证

提交代码即表示你同意以 [MIT License](LICENSE) 授权你的贡献。
