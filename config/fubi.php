<?php
/**
 * 伏笔IDC 业务配置。
 *
 * 与框架配置分离，存放站点品牌、加密密钥与存储路径。
 */

return [
    'site' => [
        'name'    => env('SITE_NAME', '伏笔IDC'),
        'slogan'  => env('SITE_SLOGAN', '专业云服务器 · 虚拟主机 · 独立服务器'),
        'company' => env('SITE_COMPANY', '伏笔数据'),
    ],
    // SMTP 密码、证件号等敏感字段的 AES-256-GCM 派生密钥。
    // 建议单独设置 APP_KEY；未设置时兼容旧配置回退到 ADMIN_TOKEN。
    'app_key'     => env('APP_KEY', env('ADMIN_TOKEN', '')),
    // 旧版后台 API 使用 X-Admin-Token 鉴权。
    'admin_token' => env('ADMIN_TOKEN', ''),
    'debug'       => (bool) env('APP_DEBUG', false),
    'storage'     => [
        'root'     => root_path() . 'storage',
        'tickets'  => root_path() . 'storage' . DIRECTORY_SEPARATOR . 'tickets',
        'realname' => root_path() . 'storage' . DIRECTORY_SEPARATOR . 'realname',
    ],
];
