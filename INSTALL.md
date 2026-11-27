# 安装部署

伏笔云 Fubi 推荐使用 **宝塔面板** 部署，不需要 Docker 或 Docker Compose。

> `vendor/` 是 Composer 依赖目录，不在 Git 仓库中。安装 PHP/Nginx 不会自动生成它，需要在站点目录执行 `composer install`。

## 一、宝塔面板安装（推荐）

### 1. 安装运行环境

宝塔「软件商店」安装：

- Nginx 1.20+
- PHP 8.2
- MySQL 8.0（MySQL 5.7 也可运行）
- Composer

PHP 8.2 需要扩展：

```text
pdo_mysql  mbstring  openssl  fileinfo  curl  gd  zip
```

缺少扩展时，在宝塔「软件商店 → PHP 8.2 → 安装扩展」中安装。

检查 Composer：

```bash
composer --version
```

如果提示找不到命令，在宝塔「软件商店」安装 Composer，或使用 PHP 设置中的 Composer。

### 2. 新建站点和数据库

宝塔「网站 → 添加站点」：

- 域名：你的域名
- PHP 版本：8.2
- 数据库：新建 MySQL 数据库，字符集 `utf8mb4`

记下数据库名、用户名和密码。

### 3. 上传源码并安装依赖

把源码上传到站点根目录，例如：

```text
/www/wwwroot/你的站点/
├── app/
├── config/
├── public/
├── install/
├── composer.json
├── composer.lock
├── .env.example
└── ...
```

进入站点目录执行：

```bash
cd /www/wwwroot/你的站点
composer install --no-dev --optimize-autoloader
```

执行完成后会生成：

```text
vendor/
```

> 如果服务器无法访问 Packagist，可以在本机执行 `composer install`，再把 `vendor/` 一起上传。

### 4. 设置运行目录和伪静态

站点设置 → **网站目录 → 运行目录**：选择 `/public`

站点设置 → **伪静态**：选择 `thinkphp`，或粘贴：

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

### 5. 导入数据库

宝塔「数据库」中找到刚创建的数据库，点击「导入」，选择：

```text
install/install.sql
```

也可以通过命令行：

```bash
mysql -uroot -p --default-character-set=utf8mb4 数据库名 < install/install.sql
```

> `install/install.sql` 会先删除旧表再重建，只能导入新库或确认可清空的库。

### 6. 配置 `.env`

复制 `.env.example` 为 `.env`，编辑：

```ini
APP_DEBUG = false

APP_KEY = 用 openssl rand -hex 32 生成
ADMIN_TOKEN = 用 openssl rand -hex 32 生成

DB_TYPE = mysql
DB_HOST = 127.0.0.1
DB_NAME = 你的数据库名
DB_USER = 你的数据库用户
DB_PASS = 你的数据库密码
DB_PORT = 3306
DB_CHARSET = utf8mb4
DB_PREFIX = fa_

DEFAULT_LANG = zh-cn
```

生成密钥：

```bash
openssl rand -hex 32
```

### 7. 设置权限

宝塔「文件」中把站点目录所有者设为 `www`，或执行：

```bash
chown -R www:www /www/wwwroot/你的站点
chmod -R 775 storage runtime public/uploads
chmod 600 .env
```

需要可写的目录：

- `storage/`
- `runtime/`
- `public/uploads/`

### 8. 申请 SSL

宝塔站点设置 → SSL → Let's Encrypt，申请后开启强制 HTTPS。

### 9. 登录

- 官网：`https://你的域名/`
- 客户中心：`https://你的域名/login`
- 管理后台：`https://你的域名/admin/login`

默认管理员：

```text
账号：admin
密码：Fubi@Admin2026
```

> 首次登录后立即修改密码。

---

## 二、源码安装（开发者）

源码安装与宝塔安装步骤基本一致，只是使用命令行创建数据库和配置 Nginx：

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
```

创建数据库：

```sql
CREATE DATABASE fubi_idc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

导入：

```bash
mysql -uroot -p --default-character-set=utf8mb4 fubi_idc < install/install.sql
```

Nginx 原生配置：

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

目录权限与 `.env` 配置同上。

---

## 三、定时任务（可选）

宝塔「计划任务」添加 Shell 脚本，或使用 crontab：

```cron
*/5 * * * *  php /www/wwwroot/fubi-idc/bin/service-monitor.php
*/5 * * * *  php /www/wwwroot/fubi-idc/bin/service-lifecycle.php
*/30 * * * * php /www/wwwroot/fubi-idc/bin/invoice-expire.php
15 * * * *   php /www/wwwroot/fubi-idc/bin/auto-renew.php
*/20 * * * * php /www/wwwroot/fubi-idc/bin/supplier-keepalive.php
*/30 * * * * php /www/wwwroot/fubi-idc/bin/referral-settle.php
```

> 未配置上游、支付、邮件/短信前，不要开启自动续费、自动暂停/终止和到期提醒。

---

## 四、常见问题

**页面 404 / 路由不生效**

- 运行目录是否设置为 `/public`。
- 伪静态是否设置为 `thinkphp` 或添加 `try_files` 规则。
- PHP 版本是否为 8.2。

**500 / 空白页**

- 查看 `runtime/log/` 和宝塔 PHP 日志。
- 确认 `.env` 数据库配置正确。
- 确认 `storage/`、`runtime/` 可写。
- 临时把 `APP_DEBUG` 设为 `true` 查看错误，排查后改回 `false`。

**提示 vendor/autoload.php 不存在**

- 没有执行 `composer install`，或执行目录不在站点根目录。
- 进入站点根目录重新执行：

```bash
composer install --no-dev --optimize-autoloader
```

**登录提示安全校验失败**

- 确认站点域名与访问域名一致。
- 检查 `runtime/session/` 是否可写。
- 检查浏览器是否允许 Cookie。

**商品页没有商品**

- 初始化数据不包含商品，需要在后台创建商品分组和商品，或添加上游供应商后同步。

**余额支付不可用**

- 后台「系统设置 → 支付设置」开启余额支付。

---

## 五、上线安全检查

- [ ] 修改 `admin` 默认密码
- [ ] 重新生成 `APP_KEY` / `ADMIN_TOKEN`
- [ ] `APP_DEBUG = false`
- [ ] `.env` 权限 600，且不在 Web 根目录
- [ ] `install/` 目录导入后删除或禁止访问
- [ ] 开启 HTTPS
- [ ] 配置数据库和 `storage/` 定期备份
- [ ] 配置支付、短信、邮件、实名、上游供应商后再开启对应功能
