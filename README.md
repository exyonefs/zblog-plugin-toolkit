# Exyone的工具箱

Z-BlogPHP 轻量工具箱，只做三件事：数据库控制台、文件管理、辅助工具。

## 基本信息

| 项目 | 内容 |
| --- | --- |
| 插件 ID | `exyone_toolkit` |
| 名称 | Exyone 工具箱 |
| 版本 | 1.0.0 |
| 作者 | exyone |
| 邮箱 | exyone.dev@icloud.com |
| 网站 | https://blog.exyon.ee |
| 开源地址 | https://github.com/exyonefs/zblog-plugin-extra-api |
| 价格 | 免费（0） |
| PHP 版本 | 7.4 |
| 发布日期 | 2026-12-09 |
| 最后修改 | 2026-12-09 |
| 入口文件 | `main.php`（注册在 `include.php`） |
| 级别 | 1 |

## 极简结构

```text
exyone_toolkit/
├── plugin.xml              插件声明
├── include.php             注册与生命周期（4 个函数）
├── core.php                唯一内核：配置 / 路径 / 后台 / 钩子
├── main.php                唯一后台入口：仪表盘 / 设置 / 工具转发
├── assets/
│   ├── admin.css           后台与辅助工具样式
│   ├── assist.js           辅助工具脚本
│   └── icons/              后台菜单统一风格 SVG 图标
├── vendor/
│   ├── adminer/            Adminer 运行时与引擎
│   └── tiny_file_manager/  Tiny File Manager 运行时
├── logo.png
└── README.md
```

## 功能入口

- 后台顶部菜单「拓展工具箱」→ `main.php`
- 左侧菜单「数据管理」→ `main.php?tool=database`
- 左侧菜单「文件管理」→ `main.php?tool=files`
- 左侧菜单「工具设置」→ `main.php?page=settings`

三个功能都可以在设置页单独关闭。关闭后直接访问对应工具入口也会被拦截。

## 辅助工具占位符

别名格式支持自由组合占位符。旧占位符全部保留，并新增以下常用形式：

- 日期时间：`{Y}` `{y}` `{m}` `{d}` `{H}` `{i}` `{s}` `{w}` `{ymd}` `{Ymd}` `{his}` `{date}` `{datetime}` `{timestamp}` `{timestamp-ms}` `{base36}`
- 随机与唯一：`{uniqid}` `{uuid}` `{nanoid}` `{code}` `{str-random-8}` `{str-lower-6}` `{str-upper-6}` `{str-num-6}` `{str-hex-8}`（末尾数字可改为 1-128）
- 上下文：`{seq}` 当日第几篇、`{uid}` 用户 ID、`{username}` 用户名、`{title}` 当前文章标题

示例：

```text
{ymd}-{title}-{str-num-4}
{date}-{seq}-{nanoid}
{uuid}
```

## 整合来源

adminer（Adminer 4.17.1 / 5.5.1 单文件引擎）、TinyFileManager（迷你文件管理器）；以上原插件全部可以在 Z-BlogPHP 官方应用商店搜索到。
