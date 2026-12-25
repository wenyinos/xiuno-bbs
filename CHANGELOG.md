# Changelog

## [v4.1.1] - 2026-12-25

### ✨ 新特性
- **多主题风格扩展插件（`plugin/wenyin_themes/`）**：在保留默认「紫韵」主题零改动的前提下，新增 3 套明/暗双配色主题风格，100% 本地加载、零在线资源：
  - **晴空蓝韵 (`ocean`)**：日间晴空浅蓝 / 夜间深海极夜，12px 利落圆角开源科技风。
  - **竹影青松 (`forest`)**：日间竹林晨雾 / 夜间松林夜色，14px 柔和圆角清新护眼绿。
  - **素墨暖纸 (`amber`)**：日间暖羊皮纸 + 沉稳炭棕顶栏 / 夜间暖炭黑鎏金，10px 书卷编辑风。
- **前台自由切换**：桌面端导航栏与移动端自适应按钮均提供调色盘弹层，支持一键切换风格及「跟随站点默认」，首帧防闪烁并与明/暗切换正交组合（`data-style` × `data-theme`）。
- **后台双入口配置默认主题**：管理员可在「后台 → 设置 → 基本设置」直接选择全站默认主题风格与开关「允许前台切换主题」，也可进入「后台 → 插件 → 多主题风格切换 → 设置」使用可视化日/夜双色卡预览页一键试色并保存。
- **版本号与静态资源后缀自动同步**：`index.php` 在运行时自动对齐 `version` 与 `static_version` 为 `XIUNO_CODE_VER`（内存兜底，即使 `conf/conf.php` 只读也立即生效），并在首次升级时通过非阻塞排他锁一次性回写 `conf/conf.php` 的 `version` 与 `static_version`，无需手工修改生产配置。

### ⬆️ 升级说明
- **从 4.1.0 升级至 4.1.1**：**无数据库结构变更**。直接解压 Release 资产 `xiuno-bbs-4.1.1.zip`（或 `.tar.gz`）覆盖站点根目录即可，首次访问会自动清理旧 `tmp/` 编译缓存、自动同步 `conf/conf.php` 版本号与静态资源缓存后缀 `?4.1.1`（建议顺手重载 PHP-FPM 清空 OPcache）。
- **从 4.0.x 升级至 4.1.1**：请先执行 [tool/upgrade_4.1.0.sql](./tool/upgrade_4.1.0.sql)，再按下方 4.1.0 步骤覆盖升级并移除废弃旧文件。

## [v4.1.0] - 2026-12-25

### ✨ 新特性与主题重设计
- **WenYin 紫韵默认主题（支持日间 / 夜间切换）**：参考 `wenyinos.com` 主站视觉体系，新增 `view/css/wenyin-theme.css` 与 `view/js/wenyin-theme.js`：
  - 日间（柔紫白）与夜间（深暮紫）一键切换，偏好与主站及认证中心共用 `localStorage['wenyin-theme']`，支持跟随系统主题与首帧防闪烁。
  - 粘性紫韵渐变导航栏、16px 圆角卡片、舒适详情页排版，以及桌面端与移动端自适应切换按钮。
  - 首页去除冗余欢迎横幅，将「主题数 / 帖子数 / 用户数 / 在线数」以紧凑微胶囊集成到主列表卡片头部右侧。
  - 优化前台右侧栏：站点公告卡片增加喇叭图标与虚线分隔（正文左对齐更易读），搜索框与按钮无缝拼接，友情链接升级为两列精致微卡片；版块页发新帖按钮视觉统一。
  - 后台管理（`admin/`）完整适配紫韵日/夜主题（全本地加载，与前台共享 `wenyin-theme` 偏好），覆盖后台首页、设置、插件管理、表单、表格、标签按钮组及移动端折叠菜单。
  - 深度适配全部 22 个内置插件及 UMEditor 暗色模式；主题 CSS/JS 及字体图标均 100% 本地加载，零外部 CDN 依赖。
- **升级自愈与降级保护**：`index.php` 增加 `XIUNO_CODE_VER` 构建标识，覆盖升级后自动清理一次旧 `tmp/*.php` 与 `tmp/*.htm` 编译缓存，防止旧 `model.min.php` 与新模板不匹配导致页面截断；`xn_sitebrief_safe()` 增加无 `DOMDocument` 扩展时的安全正则白名单降级。
- **GitHub Actions 自动打包发布**：新增 `.github/workflows/release.yml`，推送 `v*` 标签自动执行 PHP 8.4 语法门禁、打包纯净部署包（`.zip` / `.tar.gz`）、附带升级 SQL 与 `SHA256SUMS.txt` 并发布至 GitHub Releases。

### 🔒 安全加固
- **附件与上传**：补齐删除附件归属/版主权限校验，加强下载权限与响应头清理，收紧头像与版块图标上传的图片重编码校验，移除高危上传白名单后缀。
- **认证与会话**：`bbs_token` 升级为 HMAC-SHA256 + `token_ver` 服务端可撤销令牌；补齐 `cookie_test` 与 `bbs_admin_token` 的 `HttpOnly`/`SameSite` 属性；修复后台 `admin_bind_ip` 逻辑与登录失败限速；修复找回密码限流与重置顺序缺陷。
- **CSRF 与 XSS 防护**：完善后台同源 Origin/Referer 校验（支持非标准端口并拒绝空头）及高危管理操作 POST 化；补充前台写操作同源校验；`sitebrief` 与版块简介改用 `DOMDocument` 白名单净化；修复 `abs_menu` 反序列化（`allowed_classes => false`）及多处模板/插件 XSS 隐患。
- **核心框架与工具脚本**：移除旧版 `tool/resetpw.php`，为其余工具脚本添加 CLI 门禁与 SSRF 防护；加固 `xiunophp/db.func.php` SQL 拼接与数值判断、`xn_zip` 解压路径预检、`xn_html_safe` 与 `xn_send_mail`；重新生成同步 `xiunophp.min.php`。
- **统一认证与社区插件**：`xn_sso` 支持 `sso_uid` 不可变绑定、管理组降级回收、撤票后即时重置当前请求用户态与 cURL TLS 校验；修复 `xn_search` `like` 模式版块权限过滤与递归参数；修复 `xn_ipaccess` hook 文件名拼写错误使注册限流恢复生效；补齐 `haya_favorite` / `haya_post_like` 权限与唯一索引保护、`huux_hlight` / `huux_notice` / `xn_friendlink` 安全加固。

### 🐞 兼容与修复（PHP 8.4 / 8.5）
- 全库非 hook 源码与编译缓存通过 PHP 8.4 / 8.5 语法零错误检查。
- 修复多处动态属性弃用、`curl_close` / `imagedestroy` 兼容处理、空值数组下标告警、`attach_count()` / `is_email()` / `forum_is_mod()` / `setting_smtp.htm` / `bbs.js` / `xiuno.js` / 语言包等缺陷。

### ⬆️ 从 4.0.x 升级至 4.1.0
1. **备份并升级数据库**：在生产库执行 [tool/upgrade_4.1.0.sql](./tool/upgrade_4.1.0.sql)（幂等脚本，自定义表前缀请先替换 `bbs_`）。
2. **覆盖纯净源码包**：解压 Release 资产 `xiuno-bbs-4.1.0.zip`（或 `.tar.gz`）覆盖站点根目录（包内已排除 `conf/conf.php`、`conf/smtp.conf.php`、`upload/`、`log/`、`tmp/`）。
3. **删除 2 个已废弃旧文件**：
   - `tool/resetpw.php`
   - `plugin/xn_ipaccess/hook/user_creaet_get_post.php`
4. **清空编译缓存**：删除 `tmp/*.php` 与 `tmp/*.htm`，并重载 PHP-FPM（清空 OPcache）；建议同步更新 `conf/conf.php` 中的 `static_version` 为 `'?4.1.0'` 与 `version` 为 `'4.1.0'`。
5. **加固 Nginx 配置**：封禁 `/conf/`、`/tmp/`、`/log/`、`/tool/`、`/xiunophp/`、`/model/`、`/route/`、`/admin/route/` 目录及 `/upload/*.php`、`/plugin/*/*.php` 直连访问，重载 Nginx。
6. **登录态说明**：由于 `bbs_token` 升级为 HMAC-SHA256 + `token_ver`，存量旧 Cookie 将自动失效，用户通过 SSO 或重新登录一次即可恢复。
