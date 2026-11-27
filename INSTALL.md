# 部署说明

本文说明如何从源码部署伏笔IDC。适用于 Linux + Nginx + PHP-FPM + MySQL 的常规环境。

## 1. 环境要求

- PHP 8.2+，扩展：`pdo_mysql`、`mbstring`、`openssl`、`fileinfo`、`curl`、`json`、`gd`、`zip`
- MySQL 5.7+ 或 8.0+（utf8mb4）
- Nginx 1.20+（推荐）或 Apache
- Composer 2

检查 PHP：

```bash
php -v
php -m | grep -E 'pdo_mysql|mbstring|openssl|fileinfo|curl|gd|zip'
```

## 2. 获取代码并安装依赖

```bash
git clone <你的仓库地址> fubi-idc
cd fubi-idc
composer install --no-dev --optimize-autoloader
```

如果服务器无法访问 Packagist，可先在本机执行 `composer install`，再把 `vendor/` 一起上传。

## 3. 创建数据库

```bash
mysql -uroot -p -e "CREATE DATABASE fubi_idc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

建议创建独立数据库账号：

```sql
CREATE USER 'fubi_idc'@'127.0.0.1' IDENTIFIED BY '替换为强密码';
GRANT ALL PRIVILEGES ON fubi_idc.* TO 'fubi_idc'@'127.0.0.1';
FLUSH PRIVILEGES;
```

## 4. 导入表结构和初始化数据

```bash
mysql -uroot -p --default-character-set=utf8mb4 fubi_idc < install/install.sql
```

> `install/install.sql` 会先 `DROP TABLE` 再重建，请勿在已有生产数据的库上执行。
> 只需要表结构时使用 `install/schema.sql`；只需要初始化数据时使用 `install/data.sql`。

初始化内容包括：

- 50 张表
- 超级管理员、7 个角色、91 个权限、5 个工单部门
- 9 个内置插件注册记录（全部停用）
- 站点基础设置
- 不包含商品、客户、订单、供应商或任何密钥

## 5. 配置 `.env`

```bash
cp .env.example .env
chmod 600 .env
```

编辑 `.env`：

```ini
APP_DEBUG = false

APP_KEY = 用 openssl rand -hex 32 生成
ADMIN_TOKEN = 用 openssl rand -hex 32 生成

DB_HOST = 127.0.0.1
DB_NAME = fubi_idc
DB_USER = fubi_idc
DB_PASS = 替换为强密码
DB_PORT = 3306
DB_CHARSET = utf8mb4
DB_PREFIX = fa_
```

生成密钥：

```bash
openssl rand -hex 32
```

> `APP_KEY` 用于 SMTP 密码、证件号等敏感字段的 AES-256-GCM 加密。
> 上线后不要随意更换；更换会导致已有密文无法解密。

## 6. Nginx 配置

站点根目录必须指向 `public/`，不能指向项目根目录。

```nginx
server {
    listen 80;
    server_name idc.example.com;

    root /www/wwwroot/fubi-idc/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php$is_args$args;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ~* \.(env|sql|log|key)$ {
        deny all;
    }
}
```

重载：

```bash
nginx -t && systemctl reload nginx
systemctl restart php8.2-fpm
```

## 7. 目录权限

按实际 PHP-FPM 用户调整（常见为 `www`、`www-data` 或 `nginx`）：

```bash
chown -R www:www /www/wwwroot/fubi-idc
find /www/wwwroot/fubi-idc -type d -exec chmod 755 {} \;
find /www/wwwroot/fubi-idc -type f -exec chmod 644 {} \;
chmod -R 775 storage runtime public/uploads
chmod 600 .env
```

需要可写的目录：

- `storage/`：工单附件、实名照片、发票 PDF、插件、日志
- `runtime/`：框架缓存、日志、Session
- `public/uploads/`：活动封面、资讯封面、教程封面等

## 8. 登录

- 客户：`https://你的域名/login`
- 管理员：`https://你的域名/admin/login`

默认管理员：

```text
账号：admin
密码：Fubi@Admin2026
```

> 首次登录后立即修改密码。正式环境不要保留默认密码。

## 9. 定时任务

按需添加：

```cron
*/5 * * * *  php /www/wwwroot/fubi-idc/bin/service-monitor.php >> /www/wwwroot/fubi-idc/storage/service-monitor.log 2>&1
*/5 * * * *  php /www/wwwroot/fubi-idc/bin/service-lifecycle.php >> /www/wwwroot/fubi-idc/storage/service-lifecycle.log 2>&1
*/30 * * * * php /www/wwwroot/fubi-idc/bin/invoice-expire.php >> /www/wwwroot/fubi-idc/storage/invoice-expire.log 2>&1
15 * * * *   php /www/wwwroot/fubi-idc/bin/auto-renew.php >> /www/wwwroot/fubi-idc/storage/auto-renew.log 2>&1
*/20 * * * * php /www/wwwroot/fubi-idc/bin/supplier-keepalive.php >> /www/wwwroot/fubi-idc/storage/supplier-keepalive.log 2>&1
*/30 * * * * php /www/wwwroot/fubi-idc/bin/referral-settle.php >> /www/wwwroot/fubi-idc/storage/referral-settle.log 2>&1
```

> 只有配置并验证了上游、支付、邮件/短信后再开启自动续费、暂停/终止和到期提醒。

## 10. 备份

至少备份数据库和 `storage/`：

```bash
mysqldump --default-character-set=utf8mb4 -u fubi_idc -p fubi_idc | gzip > fubi_idc_$(date +%F).sql.gz
tar -czf fubi_storage_$(date +%F).tar.gz storage public/uploads
```

## 11. 常见问题

**页面 404 / 路由不生效**
- Nginx `root` 是否指向 `public/`。
- 是否配置 `try_files $uri $uri/ /index.php$is_args$args;`。
- PHP-FPM 是否使用 8.2。

**500 / 空白页**
- 查看 `runtime/log/` 与 PHP-FPM 日志。
- 确认 `.env` 数据库配置正确、`storage/` 与 `runtime/` 可写。
- 临时把 `APP_DEBUG` 设为 `true` 查看错误，排查后立即改回 `false`。

**登录提示安全校验失败**
- 确认浏览器允许 Cookie，站点域名与访问域名一致。
- 检查 `runtime/session/` 是否可写。

**商品页没有商品**
- 初始化数据不包含商品，需要在后台创建分组和商品，或添加上游供应商后同步。

**余额支付不可用**
- 后台「系统设置 → 支付设置」确认“余额支付”已开启。

## 12. 上线安全检查

- [ ] 修改 `admin` 默认密码
- [ ] 重新生成 `APP_KEY` / `ADMIN_TOKEN`
- [ ] `APP_DEBUG = false`
- [ ] `.env` 权限 600，且不在 Web 根目录
- [ ] `install/` 目录导入后可删除或禁止访问
- [ ] 配置 HTTPS
- [ ] 配置数据库与 `storage/` 定期备份
- [ ] 按需关闭客户注册、短信/邮件调试日志
- [ ] 配置支付、短信、邮件、实名、上游供应商后再开启对应功能
