# 伏笔IDC

> 开源 IDC / 云服务器业务管理系统：商品、订单、账单、服务、工单、实名、发票、上游对接、监控与权限管理。

基于 **ThinkPHP 8.1 + PHP 8.2 + MySQL** 开发，包含官网、客户中心和管理后台三端，适合中小型 IDC、云服务商、服务器代理商二次开发。

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![ThinkPHP](https://img.shields.io/badge/ThinkPHP-8.1-165DFF)
![MySQL](https://img.shields.io/badge/MySQL-5.7%20%2F%208.0-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green)

## 交流

- 作者 QQ：`2682281633`
- 伏笔网络交流群：`1082900520`

## 功能

### 商品与销售
- 两级商品分组：一级地域、二级产品线
- 本地商品与上游同步商品共存
- 商品多周期价格、购买配置项、库存与上下架
- 购物车、下单、优惠码、余额支付
- 代理等级、专属价、数量阶梯价
- 客户 API Key 与 v1 下单/续费/查询接口

### 财务
- 订单、账单、充值、退款、余额流水
- 按日期、状态、支付方式筛选
- CSV 导出与毛利统计
- 增值税发票申请、审核、PDF 下载
- 推介返佣与提现

### 服务
- 新购开通、续费、暂停、恢复、删除
- 到期提醒、自动暂停/终止策略
- 服务过户审核
- 安装完成引导与服务监控
- 上游主机状态、配置、监控图表

### 客户与工单
- 邮箱/手机号注册登录、找回密码
- 实名认证（人工审核、百度、支付宝芝麻信用）
- 工单部门、自动分配、邮件通知
- 站内信、邮件、短信通知

### 上游对接
- 智简魔方云（直连）
- 智简魔方 V10
- 魔方财务系统
- 商品/分组同步、加价规则、自动开通与续费
- 多供应商、多 API 端点

### 运营与安全
- 服务协议、隐私政策、版本化同意记录
- 文章、公告、活动、教程、媒体库
- RBAC 角色权限、数据范围、审计日志
- 接口插件：支付、短信、实名，支持 ZIP 上传安装
- 登录限流、接口限流、CSRF、安全响应头

## 运行效果

| 官网首页 | 产品与购买 |
| --- | --- |
| ![官网首页](docs/screenshots/home.jpg) | ![产品与购买](docs/screenshots/products.jpg) |

| 客户中心 | 我的服务 |
| --- | --- |
| ![客户中心](docs/screenshots/account.jpg) | ![我的服务](docs/screenshots/service.jpg) |

| 管理后台 | 上游供应商配置 |
| --- | --- |
| ![管理后台](docs/screenshots/admin.jpg) | ![上游供应商配置](docs/screenshots/supplier.jpg) |

## 技术栈

- PHP 8.2 / ThinkPHP 8.1
- MySQL 5.7 / 8.0（utf8mb4）
- 原生 PHP 模板 + Bootstrap 5
- 无前端构建步骤，`public/assets` 已包含静态资源
- Composer 管理 PHP 依赖

## 环境要求

- PHP >= 8.2，扩展：`pdo_mysql`、`mbstring`、`openssl`、`fileinfo`、`curl`、`json`、`gd`、`zip`
- MySQL 5.7+ 或 8.0+
- Nginx（推荐）或 Apache
- Composer 2

## 快速开始

```bash
# 1. 安装依赖
composer install --no-dev --optimize-autoloader

# 2. 配置环境
cp .env.example .env
# 编辑 .env：数据库、APP_KEY、ADMIN_TOKEN
# 生成密钥：openssl rand -hex 32

# 3. 创建数据库
mysql -uroot -p -e "CREATE DATABASE fubi_idc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. 导入表结构和初始化数据
mysql -uroot -p --default-character-set=utf8mb4 fubi_idc < install/install.sql

# 5. 目录权限（按 PHP-FPM 用户调整）
chown -R www:www storage runtime public/uploads
chmod -R 775 storage runtime public/uploads
chmod 600 .env
```

Nginx 站点根目录必须指向 `public/`：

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

访问：

- 官网：`/`
- 客户中心：`/login`
- 管理后台：`/admin/login`

默认管理员：

```text
账号：admin
密码：Fubi@Admin2026
```

> 首次登录后请立即修改密码，并重新生成 `.env` 中的 `APP_KEY` / `ADMIN_TOKEN`。

完整部署说明见 [INSTALL.md](INSTALL.md)。

## 目录结构

```text
app/
  controller/       控制器
  service/          业务服务
  model/            ThinkORM 模型
  middleware/       登录、API、CSRF、安全头
  plugin/           插件接口
config/             框架与业务配置
route/              显式路由
view/               原生 PHP 模板
public/             Web 根目录
storage/            工单附件、实名照片、发票、插件
install/            schema.sql / data.sql / install.sql
docs/               功能与运维文档
bin/                定时任务脚本
```

## 上游对接

后台入口：**商品与上游 → 上游供应商**

支持三种类型：

| 类型 | 用途 |
| --- | --- |
| 智简魔方云 | 直连魔方云 API，获取真实配置上限 |
| 智简魔方 V10 | 直连 V10 节点 |
| 魔方财务 | 通过魔方财务系统中转 |

配置时需要填写上游站点根地址、API 账号和 API 密钥。API 密钥不是上游登录密码，需在上游后台的 API 管理中创建。

一个供应商对应一个 API 端点；多个魔方云面板请添加多个供应商。

## 定时任务

按需添加到 crontab：

```cron
*/5 * * * *  php /path/to/fubi-idc/bin/service-monitor.php
*/5 * * * *  php /path/to/fubi-idc/bin/service-lifecycle.php
*/30 * * * * php /path/to/fubi-idc/bin/invoice-expire.php
15 * * * *   php /path/to/fubi-idc/bin/auto-renew.php
*/20 * * * * php /path/to/fubi-idc/bin/supplier-keepalive.php
*/30 * * * * php /path/to/fubi-idc/bin/referral-settle.php
```

> 未配置上游、支付、邮件/短信前，不要开启自动续费、自动暂停/终止和到期提醒。

## 安全说明

- 不要提交 `.env`、数据库备份、客户资料、实名照片、发票 PDF 或真实 API 密钥。
- 生产环境保持 `APP_DEBUG=false`，使用 HTTPS。
- 默认管理员密码仅用于首次安装，部署后必须修改。
- 支付、短信、实名、上游接口均需要在后台单独配置后才会生效。
- 请自行完成业务所在地的 ICP、实名、内容合规、退款与税务要求。

安全问题请按 [SECURITY.md](SECURITY.md) 私下报告，不要公开提交漏洞细节。

## 文档

- [部署说明](INSTALL.md)
- [插件开发](docs/PLUGINS.md)
- [上游对接](docs/UPSTREAM.md)
- [魔方云](docs/MOFANG_CLOUD.md)
- [财务](docs/FINANCE.md)
- [发票](docs/INVOICE.md)
- [服务过户](docs/SERVICE_TRANSFER.md)
- [服务监控](docs/SERVICE_MONITOR.md)
- [RBAC](docs/RBAC.md)
- [优惠码](docs/COUPONS.md)
- [客户 API](docs/RESELLER_API.md)
- [法律条款](docs/LEGAL.md)

## 许可证

本项目原创代码使用 [MIT License](LICENSE)。

第三方组件（ThinkPHP、Bootstrap、Bootstrap Icons、SweetAlert2、qrcodejs、noVNC、PHPMailer 等）按各自许可证分发，详见 [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md)。

## 贡献

欢迎提交 Issue 和 Pull Request，详见 [CONTRIBUTING.md](CONTRIBUTING.md)。

请勿在 Issue、PR、截图或日志中暴露真实客户数据、服务器密码、支付密钥或实名信息。
