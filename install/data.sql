
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 ALTER TABLE `fa_api_keys` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_api_keys` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_articles` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_articles` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_coupon_usages` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_coupon_usages` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_coupons` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_coupons` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_credits` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_credits` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_departments` DISABLE KEYS */;
INSERT INTO `fa_departments` (`id`, `code`, `name`, `parent_id`, `sort`, `status`, `created_at`) VALUES (1,'presale','售前',0,10,1,'2026-10-20 17:43:03');
INSERT INTO `fa_departments` (`id`, `code`, `name`, `parent_id`, `sort`, `status`, `created_at`) VALUES (2,'tech','技术',0,20,1,'2026-10-20 17:43:03');
INSERT INTO `fa_departments` (`id`, `code`, `name`, `parent_id`, `sort`, `status`, `created_at`) VALUES (3,'finance','财务',0,30,1,'2026-10-20 17:43:03');
INSERT INTO `fa_departments` (`id`, `code`, `name`, `parent_id`, `sort`, `status`, `created_at`) VALUES (4,'risk','风控',0,40,1,'2026-10-20 17:43:03');
INSERT INTO `fa_departments` (`id`, `code`, `name`, `parent_id`, `sort`, `status`, `created_at`) VALUES (5,'ops','运维',0,50,1,'2026-10-20 17:43:03');
/*!40000 ALTER TABLE `fa_departments` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_downloads` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_downloads` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_email_codes` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_email_codes` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_invoice_request_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_invoice_request_items` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_invoice_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_invoice_requests` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_invoices` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_legal_document_versions` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_legal_document_versions` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_legal_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_legal_documents` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_media` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_media` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_nav` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_nav` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_notifications` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_orders` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_permissions` DISABLE KEYS */;
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (1,0,'仪表盘','dashboard.view','menu',10,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (2,0,'工单管理','ticket.view','menu',20,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (3,2,'查看售前工单','ticket.presale.view','action',2001,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (4,2,'查看技术工单','ticket.tech.view','action',2002,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (5,2,'查看财务工单','ticket.billing.view','action',2003,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (6,2,'查看风控工单','ticket.abuse.view','action',2004,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (7,2,'指派工单','ticket.assign','action',2006,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (8,2,'转让工单','ticket.transfer','action',2007,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (9,2,'回复工单','ticket.reply','action',2005,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (10,2,'内部备注','ticket.internal_note','action',2008,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (11,2,'解决/关闭工单','ticket.close','action',2009,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (12,0,'财务中心','finance.view','menu',30,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (13,12,'查看订单','finance.order.view','action',3001,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (14,12,'查看账单','finance.invoice.view','action',3002,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (15,12,'查看服务','finance.service.view','action',3003,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (16,12,'退款审批','finance.refund.approve','action',3008,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (17,12,'余额调整','finance.balance.adjust','action',3009,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (18,0,'产品与供应商','product.view','menu',40,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (20,18,'查看成本价','product.cost.view','action',4006,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (21,18,'查看供应商','supplier.view','action',4010,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (22,18,'查看供应商凭据','supplier.credential.view','action',4016,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (23,0,'客户管理','customer.view','menu',50,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (24,23,'编辑客户','customer.edit','action',5001,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (25,23,'查看完整联系方式','customer.contact.view','action',5002,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (26,0,'员工与权限','staff.view','menu',60,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (29,0,'审计日志','audit.view','menu',70,1,'2026-10-20 17:43:03');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (59,0,'邮箱设置','settings.mail','menu',61,1,'2026-10-20 23:47:21');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (90,0,'实名审核','realname.view','menu',90,1,'2026-10-21 09:16:08');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (91,90,'审核实名资料','realname.review','action',9001,1,'2026-10-21 09:16:08');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (92,0,'充值审核','recharge.view','menu',95,1,'2026-10-21 09:16:08');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (93,92,'确认充值','recharge.confirm','action',9501,1,'2026-10-21 09:16:08');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (110,12,'确认收款','finance.invoice.confirm','action',3004,1,'2026-10-21 10:39:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (111,12,'管理服务','finance.service.manage','action',3007,1,'2026-10-21 10:39:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (202,0,'活动管理','activity.view','menu',45,1,'2026-10-21 21:28:43');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (205,18,'同步上游商品','supplier.sync','action',4015,1,'2026-10-26 10:35:49');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (206,18,'调整商品价格','product.price.manage','action',4005,1,'2026-10-26 10:35:49');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (207,0,'实名认证','settings.realname','menu',64,1,'2026-10-27 09:41:05');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (208,0,'网站设置','settings.site','menu',61,1,'2026-10-28 00:02:35');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (210,0,'支付设置','settings.payment','menu',63,1,'2026-10-28 01:05:40');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (212,0,'文档中心','doc.view','menu',47,1,'2026-10-28 18:08:48');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (214,0,'短信设置','settings.sms','menu',62,1,'2026-10-31 14:50:38');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (215,1,'导出数据','dashboard.export','action',1001,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (216,2,'删除工单','ticket.delete','action',2010,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (217,18,'新增商品','product.create','action',4001,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (218,18,'编辑商品','product.edit','action',4002,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (219,18,'删除商品','product.delete','action',4003,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (220,18,'上架/下架商品','product.publish','action',4004,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (221,18,'管理商品分组','product.group.manage','action',4007,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (222,18,'新增供应商','supplier.create','action',4011,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (223,18,'编辑供应商','supplier.edit','action',4012,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (224,18,'删除供应商','supplier.delete','action',4013,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (225,18,'连接测试','supplier.test','action',4014,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (226,202,'新增活动','activity.create','action',4501,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (227,202,'编辑活动','activity.edit','action',4502,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (228,202,'删除活动','activity.delete','action',4503,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (229,212,'发布资讯/公告','doc.create','action',4701,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (230,212,'编辑资讯/公告','doc.edit','action',4702,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (231,212,'删除资讯/公告','doc.delete','action',4703,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (232,212,'查看媒体库','media.view','action',4707,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (233,212,'上传媒体','media.upload','action',4708,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (234,212,'删除媒体','media.delete','action',4709,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (235,23,'调整客户余额','customer.balance.adjust','action',5003,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (236,26,'新增员工','staff.create','action',6001,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (237,26,'编辑/停用员工','staff.edit','action',6002,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (238,26,'删除员工','staff.delete','action',6003,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (239,26,'查看角色','role.view','action',6004,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (240,26,'编辑角色权限','role.edit','action',6005,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (241,208,'首页设置','settings.home','action',6101,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (242,208,'页脚设置','settings.footer','action',6102,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (243,208,'导航设置','settings.nav','action',6103,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (244,208,'404 页面','settings.notfound','action',6104,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (245,208,'旧版资源清理','settings.legacy','action',6105,1,'2026-10-31 15:47:16');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (246,23,'查看产品密码','service.credential.view','action',5004,1,'2026-10-31 17:22:37');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (247,212,'发布教程','tutorial.create','action',4704,1,'2026-11-02 12:26:54');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (248,212,'编辑教程','tutorial.edit','action',4705,1,'2026-11-02 12:26:54');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (249,212,'删除教程','tutorial.delete','action',4706,1,'2026-11-02 12:26:54');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (250,0,'微信登录','settings.wechat','menu',63,1,'2026-11-02 13:02:50');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (251,12,'取消未支付账单','finance.invoice.cancel','action',3005,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (252,12,'发票申请管理','finance.invoice.manage','action',3006,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (253,18,'查看代理等级与价格','product.reseller.view','action',4008,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (254,18,'管理代理等级与价格','product.reseller.manage','action',4009,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (255,208,'法律条款','settings.legal','action',6106,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (256,0,'支付/短信/实名插件','plugin.view','menu',59,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (257,256,'安装/卸载/启停插件','plugin.manage','action',5901,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (258,0,'服务到期策略','settings.lifecycle','menu',66,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (259,0,'优惠码','coupon.view','menu',89,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (260,259,'新增/编辑/停用优惠码','coupon.manage','action',8901,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (261,0,'推介记录','referral.view','menu',90,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (262,261,'审批提现','referral.withdraw','action',9001,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (263,0,'推介设置','settings.referral','menu',91,1,'2026-11-19 15:18:11');
INSERT INTO `fa_permissions` (`id`, `parent_id`, `name`, `code`, `type`, `sort`, `status`, `created_at`) VALUES (264,0,'登录与注册','settings.auth','menu',60,1,'2026-11-19 15:18:11');
/*!40000 ALTER TABLE `fa_permissions` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_plugins` DISABLE KEYS */;
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (1,'payment','alipay','支付宝当面付','1.0','支付宝扫码支付，支持当面付二维码','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (3,'sms','chuanglan','创蓝云智短信','1.0','短信验证码发送通道','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (4,'realname','baidu','百度智能云实名','1.0','实名认证核验接口','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (9,'realname','alipay','支付宝芝麻信用','1.0','支付宝扫码身份认证（芝麻信用）。','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (10,'payment','epay_wx','易支付 · 微信支付','1.0','易支付微信通道，共用易支付商户配置。','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (11,'payment','epay_ali','易支付 · 支付宝','1.0','易支付支付宝通道，共用易支付商户配置。','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (12,'payment','epay_qq','易支付 · QQ 钱包','1.0','易支付 QQ 钱包通道，共用易支付商户配置。','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (13,'payment','epay_usdt','易支付 · USDT','1.0','易支付 USDT 通道，共用易支付商户配置。','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
INSERT INTO `fa_plugins` (`id`, `type`, `code`, `name`, `version`, `description`, `source`, `path`, `manifest`, `config`, `status`, `installed_at`, `updated_at`) VALUES (14,'payment','epay','易支付','1.0','易支付聚合网关，支持支付宝、微信等渠道。','builtin','',NULL,NULL,0,'2026-11-22 19:28:31','2026-11-22 19:28:31');
/*!40000 ALTER TABLE `fa_plugins` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_product_groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_product_groups` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_product_level_prices` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_product_level_prices` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_product_qty_tiers` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_product_qty_tiers` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_products` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_products` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_realname_verifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_realname_verifications` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_recharges` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_recharges` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_referral_withdrawals` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_referral_withdrawals` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_referrals` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_referrals` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_refunds` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_refunds` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_reseller_levels` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_reseller_levels` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_role_permissions` DISABLE KEYS */;
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,1);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,1);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,1);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,1);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,1);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,1);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,2);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,2);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,2);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,2);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,2);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,2);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,3);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,4);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,4);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,5);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,5);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,7);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,8);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,9);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,9);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,9);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,9);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,9);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,10);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,10);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,10);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,10);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,10);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,11);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,12);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,12);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,12);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,12);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,12);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,13);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,13);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,13);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,14);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,14);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,14);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,15);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,15);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,15);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,15);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,16);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,17);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,18);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,18);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,18);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,21);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,23);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,23);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,23);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,23);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,23);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,23);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,25);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,25);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,25);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,25);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,29);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,29);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (1,208);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,208);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,208);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,208);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,208);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,208);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,208);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (1,210);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,210);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,210);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,210);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,210);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,210);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,210);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,235);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,235);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,235);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,235);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,235);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,235);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (1,241);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,241);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,241);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,241);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,241);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,241);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,241);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (1,242);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,242);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,242);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,242);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,242);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,242);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,242);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (1,243);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,243);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,243);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,243);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,243);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,243);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,243);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (1,244);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,244);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,244);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,244);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,244);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,244);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,244);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (1,245);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (2,245);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (3,245);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (4,245);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (5,245);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (6,245);
INSERT INTO `fa_role_permissions` (`role_id`, `permission_id`) VALUES (7,245);
/*!40000 ALTER TABLE `fa_role_permissions` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_roles` DISABLE KEYS */;
INSERT INTO `fa_roles` (`id`, `code`, `name`, `description`, `data_scope`, `is_super`, `status`, `created_at`) VALUES (1,'super','超级管理员','拥有全部权限','all',1,1,'2026-10-20 17:43:03');
INSERT INTO `fa_roles` (`id`, `code`, `name`, `description`, `data_scope`, `is_super`, `status`, `created_at`) VALUES (2,'finance_manager','财务主管','账单、退款、余额与财务工单','department',0,1,'2026-10-20 17:43:03');
INSERT INTO `fa_roles` (`id`, `code`, `name`, `description`, `data_scope`, `is_super`, `status`, `created_at`) VALUES (3,'finance_staff','财务专员','订单、账单与服务查看','self',0,1,'2026-10-20 17:43:03');
INSERT INTO `fa_roles` (`id`, `code`, `name`, `description`, `data_scope`, `is_super`, `status`, `created_at`) VALUES (4,'tech_manager','技术主管','技术工单指派、转让与关闭','department',0,1,'2026-10-20 17:43:03');
INSERT INTO `fa_roles` (`id`, `code`, `name`, `description`, `data_scope`, `is_super`, `status`, `created_at`) VALUES (5,'tech_staff','技术工程师','处理被指派的技术工单','assigned',0,1,'2026-10-20 17:43:03');
INSERT INTO `fa_roles` (`id`, `code`, `name`, `description`, `data_scope`, `is_super`, `status`, `created_at`) VALUES (6,'presale','售前','售前工单与产品咨询','department',0,1,'2026-10-20 17:43:03');
INSERT INTO `fa_roles` (`id`, `code`, `name`, `description`, `data_scope`, `is_super`, `status`, `created_at`) VALUES (7,'auditor','审计只读','只读查看财务、工单与日志','all',0,1,'2026-10-20 17:43:03');
/*!40000 ALTER TABLE `fa_roles` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_service_monitors` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_service_monitors` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_service_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_service_transfers` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_services` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_services` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_settings` DISABLE KEYS */;
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('brand_name','伏笔IDC');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('brand_slogan','专业云服务器 · 虚拟主机 · 独立服务器');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('company_name','伏笔数据');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('contact_email','support@example.com');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('contact_phone','400-000-0000');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('contact_text','服务时间：9:00 - 22:00');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('copyright','© 2026 伏笔IDC');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('email_login_enabled','1');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('email_register_enabled','1');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('footer_text','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('front_nav_items','[{\"label\":\"首页\",\"url\":\"/\",\"badge\":\"\"},{\"label\":\"产品与服务\",\"url\":\"product\",\"badge\":\"\"},{\"label\":\"最新活动\",\"url\":\"activity\",\"badge\":\"\"}]');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('gongan','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('gongan_url','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('home_html','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('icp','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('invoice_expire_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('invoice_expire_hours','24');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('logo','assets/images/logo.jpg');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('mail_debug','1');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('mail_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('miniapp_name','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('notfound_html','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('notify_email','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('pay_alipay_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('pay_balance_enabled','1');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('pay_epay_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('pay_epay_wx_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('phone_login_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('phone_register_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('qq_group','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('realname_baidu_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('realname_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('referral_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('referral_hold_days','7');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('referral_min_withdraw','50');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('referral_note','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('referral_rate','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('referral_withdraw_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('service_auto_suspend','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('service_auto_terminate','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('service_lifecycle_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('service_remind_days','7');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('service_remind_mail','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('service_remind_sms','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('sms_debug','1');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('sms_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('ticket_notify_admin','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('ticket_notify_department','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('topbar_text','');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('wechat_enabled','0');
INSERT INTO `fa_settings` (`k`, `v`) VALUES ('wechat_name','');
/*!40000 ALTER TABLE `fa_settings` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_slides` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_slides` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_sms_codes` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_sms_codes` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_staff` DISABLE KEYS */;
INSERT INTO `fa_staff` (`id`, `username`, `password_hash`, `display_name`, `email`, `phone`, `department_id`, `status`, `is_super`, `last_login_at`, `last_login_ip`, `created_at`, `updated_at`) VALUES (1,'admin','$2y$10$dfe7oSziqjyv82bFO/TxxumTkUH04TgTaevGRzpsPorSS7TCWHmxO','超级管理员','','',0,1,1,NULL,'','2026-11-22 19:28:31','2026-11-22 19:28:31');
/*!40000 ALTER TABLE `fa_staff` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_staff_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_staff_logs` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_staff_roles` DISABLE KEYS */;
INSERT INTO `fa_staff_roles` (`staff_id`, `role_id`) VALUES (1,1);
/*!40000 ALTER TABLE `fa_staff_roles` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_suppliers` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_throttles` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_throttles` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_ticket_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_ticket_attachments` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_ticket_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_ticket_messages` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_ticket_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_ticket_transfers` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_tickets` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_tutorials` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_tutorials` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_user_agreements` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_user_agreements` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_users` ENABLE KEYS */;

/*!40000 ALTER TABLE `fa_wechat_bindings` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_wechat_bindings` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

