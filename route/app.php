<?php

use app\middleware\AdminAuth;
use app\middleware\AdminToken;
use app\middleware\ApiAuth;
use app\middleware\CustomerAuth;
use app\middleware\CustomerApiAuth;
use think\facade\Route;

// ---------------------------------------------------------------------------
// 公开页面
// ---------------------------------------------------------------------------
Route::get('/', 'Home/index');
Route::get('404-preview', 'Home/notFound');
Route::get('sitemap.xml', 'Home/sitemap');
Route::get('robots.txt', 'Home/robots');
Route::get('product', 'Product/index');
Route::get('activity', 'Activity/index');
Route::get('activity/:id', 'Activity/show')->pattern(['id' => '\d+']);
Route::get('docs', 'Docs/index');
Route::get('tutorials', 'Tutorials/index');
Route::get('tutorials/:id/file', 'Tutorials/download')->pattern(['id' => '\d+']);
Route::get('tutorials/:id', 'Tutorials/show')->pattern(['id' => '\d+']);
Route::get('news/:id', 'Docs/article')->pattern(['id' => '\d+']);
Route::get('downloads', 'Docs/downloads');
Route::get('downloads/:id/file', 'Docs/download')->pattern(['id' => '\d+']);
Route::get('cart', 'Cart/index');
Route::get('terms', 'Legal/terms');
Route::get('privacy', 'Legal/privacy');
Route::get('legal/terms', 'Legal/terms');
Route::get('legal/privacy', 'Legal/privacy');
Route::rule('legal/consent', 'Legal/consent', 'GET|POST');

// ---------------------------------------------------------------------------
// 登录 / 注册 / 找回密码
// ---------------------------------------------------------------------------
Route::rule('login', 'Auth/login', 'GET|POST');
Route::rule('register', 'Auth/register', 'GET|POST');
Route::rule('forgot-password', 'Auth/forgotPassword', 'GET|POST');
Route::get('auth/wechat', 'Auth/wechat');
Route::get('auth/wechat/status', 'Auth/wechatStatus');
Route::get('auth/wechat/callback', 'Auth/wechatCallback');
Route::get('logout', 'Auth/logout');

// ---------------------------------------------------------------------------
// 客户中心
// ---------------------------------------------------------------------------
Route::get('account', 'Account/dashboard')->middleware(CustomerAuth::class);
Route::get('account/referral', 'Account/referral')->middleware(CustomerAuth::class);
Route::post('account/referral/withdraw', 'Account/referralWithdraw')->middleware(CustomerAuth::class);
Route::get('account/notifications', 'Account/notifications')->middleware(CustomerAuth::class);
Route::post('account/notifications/read-all', 'Account/notificationsReadAll')->middleware(CustomerAuth::class);
Route::post('account/notifications/:id/read', 'Account/notificationRead')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/products', 'Account/products')->middleware(CustomerAuth::class);
Route::get('account/services', 'Account/services')->middleware(CustomerAuth::class);
Route::post('account/services/:id/renew', 'Account/serviceRenew')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::rule('account/services/:id/transfer', 'Account/serviceTransfer', 'GET|POST')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::rule('account/services/:id/monitor-settings', 'Account/serviceMonitorSettings', 'GET|POST')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/service-transfers/:id/cancel', 'Account/serviceTransferCancel')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/services/:id', 'Account/serviceView')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/services/:id/:action', 'Account/servicePower')->middleware(CustomerAuth::class)->pattern(['id' => '\d+', 'action' => 'on|off|reboot|hard_off|hard_reboot']);
Route::post('account/services/:id/reinstall', 'Account/serviceReinstall')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/services/:id/password', 'Account/servicePassword')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/services/:id/auto-renew', 'Account/serviceAutoRenew')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/services/:id/vnc', 'Account/serviceVnc')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/services/:id/vnc-page', 'Account/serviceVncPage')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/services/:id/status', 'Account/serviceStatus')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/services/:id/monitor', 'Account/serviceMonitor')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/services/:id/storage', 'Account/serviceStorage')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/services/:id/storage', 'Account/serviceStorageAction')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/services/:id/advanced', 'Account/serviceAdvanced')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/orders', 'Account/orders')->middleware(CustomerAuth::class);
Route::get('account/invoices', 'Account/invoices')->middleware(CustomerAuth::class);
Route::rule('account/invoice-requests', 'Account/invoiceRequests', 'GET|POST')->middleware(CustomerAuth::class);
Route::post('account/invoice-requests/:id/cancel', 'Account/invoiceRequestCancel')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/invoice-requests/:id/pdf', 'Account/invoiceRequestPdf')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/invoices/:id/pay-info', 'Account/invoicePayInfo')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/invoices/:id/pay', 'Account/invoicePay')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/invoices/:id/cancel', 'Account/invoiceCancel')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/invoices/:id/qr', 'Account/invoiceQr')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/invoices/:id/qr-status', 'Account/invoiceQrStatus')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
// 第三方支付回调（公开）
Route::post('pay/notify/epay', 'Pay/notifyEpay');
Route::post('pay/notify/alipay', 'Pay/notifyAlipay');
Route::rule('pay/notify/plugin/:code', 'Pay/notifyPlugin', 'GET|POST')->pattern(['code' => '[a-z0-9_]{2,40}']);
Route::get('pay/return/epay', 'Pay/returnEpay');
Route::get('pay/return/plugin/:code', 'Pay/returnPlugin')->pattern(['code' => '[a-z0-9_]{2,40}']);
Route::rule('account/recharge', 'Account/recharge', 'GET|POST')->middleware(CustomerAuth::class);
Route::get('account/recharges/:id/qr', 'Account/rechargeQr')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/recharges/:id/qr-status', 'Account/rechargeQrStatus')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/transactions', 'Account/transactions')->middleware(CustomerAuth::class);
Route::get('account/refunds', 'Account/refunds')->middleware(CustomerAuth::class);
Route::post('account/refunds/request', 'Account/refundRequest')->middleware(CustomerAuth::class);
Route::get('account/tickets', 'Account/tickets')->middleware(CustomerAuth::class);
Route::rule('account/tickets/new', 'Account/ticketNew', 'GET|POST')->middleware(CustomerAuth::class);
Route::get('account/tickets/:id', 'Account/ticketView')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/tickets/:id/reply', 'Account/ticketReply')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::post('account/tickets/:id/close', 'Account/ticketClose')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::get('account/tickets/:id/attachment/:attachmentId', 'Account/ticketAttachment')->middleware(CustomerAuth::class)->pattern(['id' => '\d+', 'attachmentId' => '\d+']);
Route::rule('account/profile', 'Account/profile', 'GET|POST')->middleware(CustomerAuth::class);
Route::rule('account/api', 'Account/apiKeys', 'GET|POST')->middleware(CustomerAuth::class);
Route::post('account/api/:id/revoke', 'Account/apiKeyRevoke')->middleware(CustomerAuth::class)->pattern(['id' => '\d+']);
Route::rule('account/security', 'Account/security', 'GET|POST')->middleware(CustomerAuth::class);
Route::rule('account/realname', 'Account/realname', 'GET|POST')->middleware(CustomerAuth::class);
Route::post('account/realname/face-token', 'Account/faceToken')->middleware(CustomerAuth::class);
Route::get('account/realname/face-token/:token', 'Account/faceTokenStatus')->middleware(CustomerAuth::class)->pattern(['token' => '[a-f0-9]{32}']);
Route::get('account/realname/face-preview/:token', 'Account/facePreview')->middleware(CustomerAuth::class)->pattern(['token' => '[a-f0-9]{32}']);
Route::post('account/realname/h5-start', 'Account/realnameH5Start')->middleware(CustomerAuth::class);
Route::get('account/realname/h5-status/:token', 'Account/realnameH5Status')->middleware(CustomerAuth::class)->pattern(['token' => '[A-Za-z0-9]{8,64}']);
Route::get('account/realname/alipay-status', 'Account/realnameAlipayStatus')->middleware(CustomerAuth::class);
Route::post('account/realname/alipay-reset', 'Account/realnameAlipayReset')->middleware(CustomerAuth::class);
// 手机扫码拍摄页：公开访问，凭一次性 token 授权
Route::rule('realname/face/:token', 'Account/faceCapture', 'GET|POST')->pattern(['token' => '[a-f0-9]{32}']);
// 意愿核身 H5 结束落地页：公开访问
Route::get('realname/h5/done', 'Account/realnameH5Done');
Route::get('account/help', 'Account/help')->middleware(CustomerAuth::class);

// ---------------------------------------------------------------------------
// 后台
// ---------------------------------------------------------------------------
Route::rule('admin/login', 'Admin/login', 'GET|POST');
Route::get('admin/logout', 'Admin/logout');

Route::get('admin', 'Admin/dashboard')->middleware(AdminAuth::class);
Route::get('admin/dashboard', 'Admin/dashboard')->middleware(AdminAuth::class);
Route::get('admin/content', 'Admin/contentHub')->middleware(AdminAuth::class);
Route::get('admin/marketing', 'Admin/marketingHub')->middleware(AdminAuth::class);
Route::get('admin/permissions', 'Admin/permissionsHub')->middleware(AdminAuth::class);
Route::rule('admin/profile', 'Admin/profile', 'GET|POST')->middleware(AdminAuth::class);
Route::get('admin/tickets', 'Admin/tickets')->middleware(AdminAuth::class);
Route::get('admin/tickets/:id', 'Admin/ticketView')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/tickets/:id/attachment/:attachmentId', 'Admin/ticketAttachment')->middleware(AdminAuth::class)->pattern(['id' => '\d+', 'attachmentId' => '\d+']);
Route::post('admin/tickets/:id/:action', 'Admin/ticketAction')->middleware(AdminAuth::class)->pattern(['id' => '\d+', 'action' => 'reply|transfer|status']);
Route::get('admin/finance', 'Admin/finance')->middleware(AdminAuth::class);
Route::get('admin/finance/orders', 'Admin/financeOrders')->middleware(AdminAuth::class);
Route::get('admin/finance/invoices', 'Admin/financeInvoices')->middleware(AdminAuth::class);
Route::get('admin/finance/services', 'Admin/financeServices')->middleware(AdminAuth::class);
Route::get('admin/finance/export/:type', 'Admin/financeExport')->middleware(AdminAuth::class)->pattern(['type' => 'orders|invoices|services|recharges|refunds']);
Route::post('admin/invoices/:id/confirm', 'Admin/invoiceConfirm')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/invoices/:id/cancel', 'Admin/invoiceCancel')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/invoices/:id', 'Admin/invoiceView')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/invoice-requests', 'Admin/invoiceRequests')->middleware(AdminAuth::class);
Route::rule('admin/invoice-requests/:id', 'Admin/invoiceRequestView', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/invoice-requests/:id/pdf', 'Admin/invoiceRequestPdf')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/orders/:id', 'Admin/orderView')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/services', 'Admin/services')->middleware(AdminAuth::class);
Route::post('admin/services/:id/:action', 'Admin/serviceAction')->middleware(AdminAuth::class)->pattern(['id' => '\d+', 'action' => 'provision|activate|suspend|unsuspend|terminate']);
Route::get('admin/service-transfers', 'Admin/serviceTransfers')->middleware(AdminAuth::class);
Route::get('admin/service-monitors', 'Admin/serviceMonitors')->middleware(AdminAuth::class);
Route::post('admin/service-transfers/:id/review', 'Admin/serviceTransferReview')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/refunds', 'Admin/refunds')->middleware(AdminAuth::class);
Route::post('admin/refunds/:id/review', 'Admin/refundReview')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/customers', 'Admin/customers')->middleware(AdminAuth::class);
Route::get('admin/customers/:id', 'Admin/customerView')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/customers/:id/balance', 'Admin/customerBalance')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/customers/:id/level', 'Admin/customerLevel')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::rule('admin/staff', 'Admin/staff', 'GET|POST')->middleware(AdminAuth::class);
Route::post('admin/staff/:id/toggle', 'Admin/staffToggle')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/roles', 'Admin/roles')->middleware(AdminAuth::class);
Route::rule('admin/roles/:id', 'Admin/roleEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/products', 'Admin/products')->middleware(AdminAuth::class);
Route::get('admin/shelf', 'Admin/shelf')->middleware(AdminAuth::class);
Route::post('admin/shelf/scrape', 'Admin/shelfScrape')->middleware(AdminAuth::class);
Route::post('admin/shelf/group-names', 'Admin/shelfGroupNames')->middleware(AdminAuth::class);
Route::post('admin/shelf/pull', 'Admin/shelfPull')->middleware(AdminAuth::class);
Route::post('admin/shelf/publish', 'Admin/shelfPublish')->middleware(AdminAuth::class);
Route::get('admin/shelf/state', 'Admin/shelfState')->middleware(AdminAuth::class);
Route::post('admin/shelf/group/save', 'Admin/shelfGroupSave')->middleware(AdminAuth::class);
Route::post('admin/shelf/group/delete', 'Admin/shelfGroupDelete')->middleware(AdminAuth::class);
Route::rule('admin/products/create', 'Admin/productCreate', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/products/:id/edit', 'Admin/productEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/products/:id/refresh', 'Admin/productRefresh')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/products/batch', 'Admin/productBatch')->middleware(AdminAuth::class);
Route::post('admin/products/:id/delete', 'Admin/productDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/products/:id', 'Admin/productUpdate')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);

Route::get('admin/suppliers', 'Admin/suppliers')->middleware(AdminAuth::class);
Route::rule('admin/suppliers/create', 'Admin/supplierCreate', 'GET|POST')->middleware(AdminAuth::class);
Route::post('admin/suppliers/:id/test', 'Admin/supplierTest')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/suppliers/:id/sync', 'Admin/supplierSync')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/suppliers/:id/toggle', 'Admin/supplierToggle')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/suppliers/:id/recalc', 'Admin/supplierRecalc')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::rule('admin/suppliers/:id/edit', 'Admin/supplierEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/suppliers/:id', 'Admin/supplierView')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/product-groups', 'Admin/productGroups')->middleware(AdminAuth::class);
Route::get('admin/reseller-levels', 'Admin/resellerLevels')->middleware(AdminAuth::class);
Route::post('admin/reseller-levels/save', 'Admin/resellerLevelSave')->middleware(AdminAuth::class);
Route::post('admin/reseller-levels/:id/delete', 'Admin/resellerLevelDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/reseller-prices', 'Admin/resellerPrices')->middleware(AdminAuth::class);
Route::post('admin/reseller-prices/save', 'Admin/resellerPricesSave')->middleware(AdminAuth::class);
Route::post('admin/reseller-prices/tier', 'Admin/resellerTierSave')->middleware(AdminAuth::class);
Route::post('admin/reseller-prices/tier/:id/delete', 'Admin/resellerTierDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/groups/create', 'Admin/groupCreate')->middleware(AdminAuth::class);
Route::post('admin/groups/:id/delete', 'Admin/groupDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/groups/:id', 'Admin/groupUpdate')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/settings/site-hub', 'Admin/siteSettingsHub')->middleware(AdminAuth::class);
Route::rule('admin/settings/legal', 'Admin/legalSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/site', 'Admin/siteSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/footer', 'Admin/footerSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/notfound', 'Admin/notfoundSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/nav', 'Admin/navSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/home', 'Admin/homeSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/home-classic', 'Admin/homeClassicSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/legacy', 'Admin/legacyCleanup', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/payment', 'Admin/paymentSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::get('admin/plugins', 'Admin/plugins')->middleware(AdminAuth::class);
Route::get('admin/plugins/:type', 'Admin/plugins')->middleware(AdminAuth::class)->pattern(['type' => 'payment|sms|realname']);
Route::post('admin/plugins/upload', 'Admin/pluginUpload')->middleware(AdminAuth::class);
Route::rule('admin/plugins/:type/:code/config', 'Admin/pluginConfig', 'GET|POST')->middleware(AdminAuth::class)->pattern(['type' => 'payment|sms|realname', 'code' => '[a-z0-9_]{2,40}']);
Route::post('admin/plugins/:type/:code/:action', 'Admin/pluginAction')->middleware(AdminAuth::class)->pattern(['type' => 'payment|sms|realname', 'code' => '[a-z0-9_]{2,40}', 'action' => 'install|uninstall|enable|disable']);
Route::get('admin/activities', 'Admin/activities')->middleware(AdminAuth::class);
Route::rule('admin/activities/create', 'Admin/activityCreate', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/activities/:id/edit', 'Admin/activityEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/activities/:id/delete', 'Admin/activityDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);

Route::get('admin/docs/news', 'Admin/docsNews')->middleware(AdminAuth::class);
Route::rule('admin/docs/news/create', 'Admin/docNewsCreate', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/docs/news/:id/edit', 'Admin/docNewsEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/docs/news/:id/delete', 'Admin/docNewsDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);

Route::get('admin/docs/announcement', 'Admin/docsAnnouncements')->middleware(AdminAuth::class);
Route::rule('admin/docs/announcement/create', 'Admin/docAnnouncementCreate', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/docs/announcement/:id/edit', 'Admin/docAnnouncementEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/docs/announcement/:id/delete', 'Admin/docAnnouncementDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);

Route::get('admin/docs/downloads', 'Admin/docsDownloads')->middleware(AdminAuth::class);
Route::rule('admin/docs/downloads/create', 'Admin/docDownloadCreate', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/docs/downloads/:id/edit', 'Admin/docDownloadEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/docs/downloads/:id/delete', 'Admin/docDownloadDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);

Route::get('admin/tutorials', 'Admin/tutorials')->middleware(AdminAuth::class);
Route::rule('admin/tutorials/create', 'Admin/tutorialCreate', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/tutorials/:id/edit', 'Admin/tutorialEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/tutorials/:id/delete', 'Admin/tutorialDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);

Route::get('admin/media', 'Admin/media')->middleware(AdminAuth::class);
Route::post('admin/media/upload', 'Admin/mediaUpload')->middleware(AdminAuth::class);
Route::post('admin/media/:id/delete', 'Admin/mediaDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/audit', 'Admin/audit')->middleware(AdminAuth::class);
Route::get('admin/coupons', 'Admin/coupons')->middleware(AdminAuth::class);
Route::rule('admin/coupons/create', 'Admin/couponCreate', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/coupons/:id/edit', 'Admin/couponEdit', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/coupons/:id/toggle', 'Admin/couponToggle')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::post('admin/coupons/:id/delete', 'Admin/couponDelete')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/referrals', 'Admin/referrals')->middleware(AdminAuth::class);
Route::post('admin/referral-withdrawals/:id/review', 'Admin/referralWithdrawReview')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::rule('admin/settings/referral', 'Admin/referralSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/lifecycle', 'Admin/lifecycleSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::get('admin/realname', 'Admin/realnames')->middleware(AdminAuth::class);
Route::rule('admin/realname/:id', 'Admin/realnameView', 'GET|POST')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::get('admin/realname/:id/file/:side', 'Admin/realnameFile')->middleware(AdminAuth::class)->pattern(['id' => '\d+', 'side' => 'front|back|face']);
Route::get('admin/recharges', 'Admin/recharges')->middleware(AdminAuth::class);
Route::post('admin/recharges/:id/confirm', 'Admin/rechargeConfirm')->middleware(AdminAuth::class)->pattern(['id' => '\d+']);
Route::rule('admin/settings/auth', 'Admin/authSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/mail', 'Admin/mailSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/sms', 'Admin/smsSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/wechat', 'Admin/wechatSettings', 'GET|POST')->middleware(AdminAuth::class);
Route::rule('admin/settings/realname', 'Admin/realnameSettings', 'GET|POST')->middleware(AdminAuth::class);

// ---------------------------------------------------------------------------
// API - 公开与客户
// ---------------------------------------------------------------------------
Route::post('api/auth/login', 'Api/authLogin');
Route::post('api/auth/email-code', 'Api/authEmailCode');
Route::post('api/auth/sms-code', 'Api/authSmsCode');
Route::post('api/auth/login-phone', 'Api/authLoginPhone');
Route::post('api/auth/register-phone', 'Api/authRegisterPhone');
Route::post('api/auth/register', 'Api/authRegister');
Route::post('api/auth/logout', 'Api/authLogout');
Route::get('api/me', 'Api/me');
// 客户 API v1（API Key）
Route::get('api/v1/me', 'CustomerApi/me')->middleware(CustomerApiAuth::class);
Route::get('api/v1/products', 'CustomerApi/products')->middleware(CustomerApiAuth::class);
Route::get('api/v1/products/:id', 'CustomerApi/product')->middleware(CustomerApiAuth::class)->pattern(['id' => '\d+']);
Route::get('api/v1/orders', 'CustomerApi/orders')->middleware(CustomerApiAuth::class);
Route::post('api/v1/orders', 'CustomerApi/createOrder')->middleware(CustomerApiAuth::class);
Route::get('api/v1/orders/:id', 'CustomerApi/order')->middleware(CustomerApiAuth::class)->pattern(['id' => '\d+']);
Route::get('api/v1/invoices', 'CustomerApi/invoices')->middleware(CustomerApiAuth::class);
Route::get('api/v1/invoices/:id', 'CustomerApi/invoice')->middleware(CustomerApiAuth::class)->pattern(['id' => '\d+']);
Route::get('api/v1/invoices/:id/pay-info', 'CustomerApi/invoicePayInfo')->middleware(CustomerApiAuth::class)->pattern(['id' => '\d+']);
Route::post('api/v1/invoices/:id/pay', 'CustomerApi/invoicePay')->middleware(CustomerApiAuth::class)->pattern(['id' => '\d+']);
Route::get('api/v1/services', 'CustomerApi/services')->middleware(CustomerApiAuth::class);
Route::get('api/v1/services/:id', 'CustomerApi/service')->middleware(CustomerApiAuth::class)->pattern(['id' => '\d+']);
Route::post('api/v1/services/:id/renew', 'CustomerApi/serviceRenew')->middleware(CustomerApiAuth::class)->pattern(['id' => '\d+']);
Route::get('api/v1/api-keys', 'CustomerApi/apiKeys')->middleware(CustomerApiAuth::class);
Route::get('api/products', 'Api/products');
Route::get('api/products/:id/options', 'Api/productOptions')->pattern(['id' => '\d+']);
Route::post('api/products/:id/quote', 'Api/productQuote')->pattern(['id' => '\d+']);
Route::get('api/products/:id', 'Api/product')->pattern(['id' => '\d+']);

Route::get('api/cart/count', 'Api/cartCount');
Route::get('api/cart', 'Api/cartIndex')->middleware(ApiAuth::class);
Route::post('api/cart/add', 'Api/cartAdd')->middleware(ApiAuth::class);
Route::post('api/cart/qty', 'Api/cartQty')->middleware(ApiAuth::class);
Route::post('api/cart/remove', 'Api/cartRemove')->middleware(ApiAuth::class);
Route::post('api/cart/checkout', 'Api/cartCheckout')->middleware(ApiAuth::class);
Route::post('api/cart/clear', 'Api/cartClear')->middleware(ApiAuth::class);
Route::post('api/coupon/validate', 'Api/couponValidate')->middleware(ApiAuth::class);

Route::post('api/orders', 'Api/orderCreate')->middleware(ApiAuth::class);
Route::get('api/orders', 'Api/orders')->middleware(ApiAuth::class);
Route::get('api/invoices', 'Api/invoices')->middleware(ApiAuth::class);
Route::post('api/invoices/:id/pay', 'Api/invoicePay')->middleware(ApiAuth::class)->pattern(['id' => '\d+']);
Route::get('api/services', 'Api/services')->middleware(ApiAuth::class);
Route::post('api/services/:id/renew', 'Api/serviceRenew')->middleware(ApiAuth::class)->pattern(['id' => '\d+']);
Route::get('api/balance', 'Api/balance')->middleware(ApiAuth::class);

// ---------------------------------------------------------------------------
// API - 后台令牌
// ---------------------------------------------------------------------------
Route::get('api/admin/suppliers', 'Api/adminSuppliers')->middleware(AdminToken::class);
Route::get('api/admin/products', 'Api/adminProducts')->middleware(AdminToken::class);
Route::get('api/admin/orders', 'Api/adminOrders')->middleware(AdminToken::class);
Route::get('api/admin/invoices', 'Api/adminInvoices')->middleware(AdminToken::class);
Route::get('api/admin/services', 'Api/adminServices')->middleware(AdminToken::class);
Route::post('api/admin/sync-products', 'Api/adminSyncProducts')->middleware(AdminToken::class);
Route::post('api/admin/suppliers/:id/test', 'Api/adminSupplierTest')->middleware(AdminToken::class)->pattern(['id' => '\d+']);
Route::get('api/admin/suppliers/:id/groups', 'Api/adminSupplierGroups')->middleware(AdminToken::class)->pattern(['id' => '\d+']);
Route::post('api/admin/products/:id/update', 'Api/adminProductUpdate')->middleware(AdminToken::class)->pattern(['id' => '\d+']);
Route::get('api/admin/upstream-hosts', 'Api/adminUpstreamHosts')->middleware(AdminToken::class);
Route::post('api/admin/import-host', 'Api/adminImportHost')->middleware(AdminToken::class);
Route::post('api/admin/services/:id/:action', 'Api/adminServiceAction')->middleware(AdminToken::class)->pattern(['id' => '\d+', 'action' => 'provision|suspend|unsuspend|terminate|activate']);
Route::post('api/admin/invoices/:id/confirm', 'Api/adminInvoiceConfirm')->middleware(AdminToken::class)->pattern(['id' => '\d+']);
Route::post('api/admin/users/:id/credit', 'Api/adminUserCredit')->middleware(AdminToken::class)->pattern(['id' => '\d+']);
Route::any('api/admin/:rest', 'Api/adminNotFound')->pattern(['rest' => '.*']);

Route::any('api/:rest', 'Api/notFound')->pattern(['rest' => '.*']);

// 未匹配路由
Route::miss('Home/notFound');
