# 文章别名生成器

Z-BlogPHP 单文件插件：在文章编辑页按可配置格式与占位符自动生成别名（Alias），并按日去重。插件仅此一项功能。

## 基本信息

| 项目 | 内容 |
| --- | --- |
| 插件 ID | `exyone_article_alias` |
| 名称 | 文章别名生成器 |
| 版本 | 2.0.0 |
| 作者 | exyone |
| 邮箱 | exyone.dev@icloud.com |
| 网站 | https://blog.exyon.ee |
| 开源地址 | https://github.com/exyonefs/zblog-plugin-article-alias |
| 价格 | 免费（0） |
| PHP 版本 | 7.4 |
| 发布日期 | 2026-12-09 |
| 最后修改 | 2026-12-18 |
| 代码文件 | `include.php`（同时作为插件注册文件与后台设置入口） |
| 级别 | 1 |

## 目录结构

扁平化、单代码文件架构；CSS 与 JavaScript 均内联在 `include.php` 中，无第三方运行时。

```text
zblog-plugin-article-alias/
├── plugin.xml    插件声明（<include> 与 <path> 均为 include.php）
├── include.php   唯一代码文件：配置 / 钩子 / 后台设置页 / 内联样式与脚本
├── logo.png      插件图标
└── README.md
```

## 功能与入口

- 后台顶部菜单「文章别名」→ 插件设置页
- 左侧菜单「别名设置」→ 插件设置页
- 文章编辑页：别名输入框后出现「生成别名」链接；开启后进入编辑页时若别名为空会自动生成一次，点击链接可随时重新生成

设置项：`启用自动生成别名`、`别名格式`。关闭启用后，文章编辑页不再注入脚本。

## 占位符

别名格式支持自由组合以下占位符：

- 日期时间：`{Y}` `{y}` `{m}` `{d}` `{H}` `{i}` `{s}` `{w}` `{ymd}` `{Ymd}` `{his}` `{date}` `{datetime}` `{timestamp}` `{timestamp-ms}` `{base36}`
- 随机与唯一：`{uniqid}` `{uuid}` `{nanoid}` `{code}` `{str-random-8}` `{str-lower-6}` `{str-upper-6}` `{str-num-6}` `{str-hex-8}`（末尾数字可改为 1-128）
- 上下文：`{seq}` 当日第几篇、`{uid}` 用户 ID、`{username}` 用户名、`{title}` 当前文章标题

示例：

```text
{ymd}-{title}-{str-num-4}
{date}-{seq}-{nanoid}
{uuid}
```

生成的别名会清理空白与不合法字符，并在当日通过浏览器本地存储去重；跨天后计数自动重置。
