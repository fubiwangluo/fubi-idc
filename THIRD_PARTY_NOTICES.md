# 第三方组件许可

本项目原创代码使用 MIT License。以下第三方组件按各自许可证分发，MIT License 不改变其原有许可。

## PHP 依赖

| 组件 | 许可证 | 说明 |
| --- | --- | --- |
| ThinkPHP Framework / think-orm / think-filesystem | Apache-2.0 | 通过 Composer 安装，见 `composer.lock` |
| PHPMailer | LGPL-2.1 | `extend/phpmailer/LICENSE` |
| 其他 Composer 依赖 | 见各包 | `composer.lock` 与 `vendor/` 中的 LICENSE 文件 |

## 前端静态资源

| 组件 | 许可证 | 位置 |
| --- | --- | --- |
| Bootstrap 5.3.3 | MIT | `public/assets/vendor/bootstrap/`（LICENSE） |
| Bootstrap Icons | MIT | `public/assets/vendor/bootstrap-icons/`（LICENSE） |
| SweetAlert2 | MIT | `public/assets/vendor/sweetalert2/`（LICENSE） |
| qrcodejs | MIT | `public/assets/vendor/qrcode/`（LICENSE） |
| noVNC | MPL-2.0 | `public/assets/vendor/novnc/LICENSE.txt` |

## 说明

- ThinkPHP 的 Apache-2.0 许可见 [LICENSE-THINKPHP.txt](LICENSE-THINKPHP.txt) 及安装后的 `vendor/topthink/*` 目录。
- 本项目未包含 GSAP。若你需要动画效果，请自行按 GSAP 官方许可引入。
- 如果你再分发本项目，请保留本文件及第三方组件的许可证文件。
- 第三方组件的版权归其原作者所有。
