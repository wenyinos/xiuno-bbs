# Xiuno BBS v4.1.1

[English](./README.md) | 中文

Xiuno BBS 是轻量且可扩展的 PHP 论坛系统。  
本仓库为 **wenyinos** 定制维护的 **v4.1.1** 版本，包含论坛核心、后台管理、语言包、23 个内置插件、紫韵日/夜切换默认主题、多主题风格切换插件与统一认证接入。

## 环境要求

- PHP 8.4+（已在 PHP 8.5 完整回归验证）
- MySQL 5.7+ / MariaDB
- Nginx 或 Apache
- 可写目录：`upload/`、`plugin/`、`tmp/`、`log/`、`conf/`

## v4.1.1 主要更新

- **多主题风格扩展插件（`plugin/wenyin_themes/`）**：默认「紫韵」零改动，新增 **晴空蓝韵 / 竹影青松 / 素墨暖纸** 3 套明/暗双配色主题（100% 本地加载、零外链）；支持前台桌面+移动端自由切换，管理员可在后台「基本设置」或插件可视化双色卡页设置全站默认主题风格与是否允许前台切换。
- **升级自动同步版本与缓存**：覆盖升级包后首次访问自动清理旧 `tmp/` 编译缓存，并自动同步内存与 `conf/conf.php` 中的 `version` / `static_version`（只读 `conf.php` 亦自动内存兜底生效）。
- **WenYin 紫韵默认主题（日间 / 夜间切换）**：参考 `wenyinos.com` 主站风格，支持一键切换柔紫白日间与深暮紫夜间（与主站及认证中心共用 `localStorage['wenyin-theme']`），紧凑统计胶囊与全插件暗色适配。
- **全量安全加固**：涵盖附件权限、工具脚本 CLI 门禁、`bbs_token` HMAC-SHA256 + `token_ver` 服务端撤销、前后台 CSRF 防护、`DOMDocument` 白名单 `sitebrief` 净化、`xn_sso` `sso_uid` 绑定与权限降级回收、`xn_search`/`haya_*`/`abs_menu`/`huux_*` 等插件全面加固。
- **PHP 8.4 / 8.5 兼容**：修复大量弃用/空值/逻辑缺陷，全库零语法错误，同步 `xiunophp.min.php`。
- **自动打包发版**：推送 `v*` 标签自动通过 GitHub Actions 生成纯净部署包（不含配置与上传目录）并发布至 Releases。

完整变更与升级说明请查看 [CHANGELOG.md](./CHANGELOG.md)。

## 快速安装

1. 从 [GitHub Releases](https://github.com/wenyinos/xiuno-bbs/releases) 下载最新 `xiuno-bbs-<version>.zip` 并解压到网站根目录。
2. 访问 `/install/` 完成安装流程。
3. 安装完成后删除 `install/` 目录。
4. 仅为运行时目录（`upload/`、`plugin/`、`tmp/`、`log/`、`conf/`）配置写权限。

## 升级到 v4.1.1

- **从 4.1.0 升级**：**无需执行 SQL、无需手动修改 `conf/conf.php`**，直接解压 `xiuno-bbs-4.1.1.zip` 覆盖站点目录即可（首次访问会自动清理旧 `tmp/` 缓存并同步版本号与 `?4.1.1`），建议重载 PHP-FPM 清空 OPcache。
- **从 4.0.x 升级**：
  1. 先备份生产库，并执行幂等升级脚本 [tool/upgrade_4.1.0.sql](./tool/upgrade_4.1.0.sql)（自定义表前缀请先替换 `bbs_`）。
  2. 解压 Release 纯净源码包覆盖站点目录（不会覆盖 `conf/conf.php`、`conf/smtp.conf.php` 与 `upload/`）。
  3. 删除 2 个旧残留文件：`tool/resetpw.php`、`plugin/xn_ipaccess/hook/user_creaet_get_post.php`。
  4. 首次访问会自动重建 `tmp/` 编译缓存，建议重载 PHP-FPM 并更新 `conf/conf.php` 中 `version` 与 `static_version` 为 `'4.1.1'` / `'?4.1.1'`。
  5. 应用下方 Nginx 安全封禁规则并重载。

## 统一认证（wenyinos SSO）

本项目已接入**玟茵开源社区统一认证中心**：论坛的登录页、注册、退出与改密全部定向 / 同步到认证中心，实现社区各站点（论坛 / 禅道）单点通行。在 <https://wenyinos.com/auth/> 登录一次后，访问论坛自动处于登录态。

- 接入组件：[`plugin/xn_sso/`](./plugin/xn_sso/) — 配置项与**总开关**（可一键停用恢复原生登录）见其 [README](./plugin/xn_sso/README.md)。
- 全部接入代码均为插件 hook 注入，未修改任何 BBS 核心文件。

## Nginx 伪静态与安全规则

将以下规则加入 Nginx 站点配置（安全封禁段须放在 `location ~ \.php$` 之前）：

```nginx
# 封禁敏感目录与非入口 PHP 直连执行
location ~* ^/(conf|tmp|log|tool|xiunophp|model|route|admin/route)/ { return 404; }
location ~* ^/(upload|plugin)/.*\.php$ { return 404; }

# 伪静态规则
location ~* \.(htm)$ {
    rewrite "^(.*)/(.+?).htm(.*?)$" $1/index.php?$2.htm$3 last;
}
```

## 项目结构

- `index.php`、`index.inc.php`：应用入口与请求引导
- `model/`：核心业务与数据逻辑
- `route/`：前台路由处理
- `admin/`：后台路由与模板
- `plugin/`：插件模块与 Hook 扩展点
- `view/`：模板、CSS（含 `wenyin-theme.css`）、JS（含 `wenyin-theme.js`）静态资源
- `conf/`：运行时配置
- `tool/`：CLI 运维与数据库升级脚本（如 `upgrade_4.1.0.sql`）

## 安全建议

- 不要提交 `conf/conf.php`、`conf/smtp.conf.php` 或任何密钥配置。
- 仅给运行时目录授予写权限，并在 Nginx 中封禁敏感目录与 `/upload|/plugin` 下 `.php` 执行。
- 站点介绍（`sitebrief`）使用 `DOMDocument` 白名单净化输出（仅允许基础排版与安全链接标签）。
- 后台与前台 POST 写操作均校验 Origin/Referer 同源。
