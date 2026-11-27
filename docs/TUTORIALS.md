# 教程中心

## 一、后台发布

后台 → 文档中心 → 教程中心（`/admin/tutorials`）。

- 新增/编辑教程：标题、分类、简介、排序、发布状态；
- 封面：jpg / png / webp / gif，≤5MB，保存在 `public/uploads/tutorials`；
- 附件：pdf / zip / rar / 7z / doc(x) / xls(x) / ppt(x) / txt / mp4 / mov / webm，≤200MB，
  保存在 `storage/tutorials`，只能通过 `/tutorials/{id}/file` 下载；
- 正文支持 HTML，会原样显示在教程详情页（仅管理员可编辑）。

权限：`tutorial.create` / `tutorial.edit` / `tutorial.delete`（挂在文档中心菜单下），
查看列表需要 `doc.view`。

## 二、前台

教程中心是「文档中心」里的一个分类，和网站资讯、网站公告、资源下载并列：

- `/docs?tab=tutorials`：教程卡片列表，上方有二级分类按钮（全部 + 各分类）；
- 支持 `q` 搜索（标题/简介/正文），`tcat` 筛选分类；
- 详情：`/tutorials/{id}`，展示封面、正文与附件下载；
- 下载：`/tutorials/{id}/file`（校验教程已发布后才允许下载）；
- 旧地址 `/tutorials` 会 302 跳转到 `/docs?tab=tutorials`。

教程中心不单独出现在前台导航栏，统一从「文档中心」进入。

## 三、与旧文档的关系

旧的 `fa_docs` 文档体系已移除：数据清空并删除表、`/docs/{slug}` 详情路由删除，
登录/注册/帮助页里指向 `docs/faq` 的链接已改为教程中心。

`/docs` 保留为「文档中心」，只展示后台可维护的三类：网站资讯、网站公告、资源下载。

## 四、迁移

`docs/sql/20261102_tutorials.sql`：创建 `fa_tutorials`、清空 `fa_docs`、新增教程权限。
