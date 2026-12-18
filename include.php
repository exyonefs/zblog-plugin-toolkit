<?php
/**
 * 文章别名生成器（Exyone Article Alias）
 *
 * 单文件插件：插件注册、生命周期、配置、后台设置页、样式与脚本全部集中于此。
 * 唯一功能：在文章编辑页按可配置格式与占位符自动生成别名（Alias），并按日去重。
 *
 * 说明：Z-BlogPHP 加载插件时会 include_once 本文件（include.php），
 * 后台「插件管理」入口也直接访问本文件。文件末尾按 ZBP_PATH 是否定义分流两种角色。
 */

if (!function_exists('eaa_cfg_fields')) {

/* -------------------------------------------------------------------------
 * 配置
 * ------------------------------------------------------------------------- */

function eaa_cfg_fields()
{
    return array(
        array(
            'key'     => 'enabled',
            'label'   => '启用自动生成别名',
            'type'    => 'checkbox',
            'default' => 1,
            'desc'    => '关闭后，文章编辑页不再显示「生成别名」入口，也不会自动填充别名。',
        ),
        array(
            'key'     => 'alias_format',
            'label'   => '别名格式',
            'type'    => 'text',
            'default' => '{Y}{m}{d}{timestamp}',
            'desc'    => '可自由组合下方占位符；生成时自动清理为合法字符，并在当日去重。',
        ),
        array(
            'key'      => 'alias_tokens',
            'label'    => '可用占位符',
            'type'     => 'table',
            'readonly' => true,
            'default'  => '',
            'rows'     => array(
                array('{Y}', '四位年份，如 2026'),
                array('{y}', '两位年份，如 26'),
                array('{m}', '两位月份，如 12'),
                array('{d}', '两位日期，如 18'),
                array('{H}', '两位小时（24 小时制），如 09'),
                array('{i}', '两位分钟，如 07'),
                array('{s}', '两位秒数，如 05'),
                array('{w}', '星期数字，0 为周日'),
                array('{ymd}', '紧凑日期，如 261218'),
                array('{Ymd}', '完整紧凑日期，如 20261218'),
                array('{his}', '紧凑时间，如 090705'),
                array('{date}', '日期形式，如 2026-12-18'),
                array('{datetime}', '完整日期时间，如 20261218090705'),
                array('{timestamp}', '秒级时间戳'),
                array('{timestamp-ms}', '毫秒级时间戳'),
                array('{base36}', '毫秒时间戳的 36 进制短码'),
                array('{uniqid}', '时间戳短码 + 随机串'),
                array('{uuid}', 'UUID v4 形式标识'),
                array('{nanoid}', '21 位 URL 安全随机串'),
                array('{code}', '6 位纯数字验证码'),
                array('{seq}', '当日第几篇（自动去重）'),
                array('{uid}', '用户 ID，游客为 0'),
                array('{username}', '当前用户名'),
                array('{title}', '当前文章标题（自动清理）'),
                array('{str-random-8}', '8 位字母数字随机串，数字可改为 1-128'),
                array('{str-lower-6}', '6 位小写字母，数字可改为 1-128'),
                array('{str-upper-6}', '6 位大写字母，数字可改为 1-128'),
                array('{str-num-6}', '6 位纯数字，数字可改为 1-128'),
                array('{str-hex-8}', '8 位十六进制字符，数字可改为 1-128'),
            ),
        ),
    );
}

function eaa_cfg_defaults()
{
    $defaults = array();
    foreach (eaa_cfg_fields() as $field) {
        $defaults[$field['key']] = $field['default'];
    }
    return $defaults;
}

/**
 * Config::__set() 会清洗键名，因此逻辑键先映射为存储键。
 */
function eaa_cfg_storage_key($key)
{
    return preg_replace('/[^0-9A-Za-z_-]/', '_', (string)$key);
}

function eaa_cfg_get($key, $default = null)
{
    global $zbp;
    $logicalKey = (string)$key;
    $defaults = eaa_cfg_defaults();
    if ($default === null && array_key_exists($logicalKey, $defaults)) {
        $default = $defaults[$logicalKey];
    }
    if (!isset($zbp) || !is_object($zbp)) {
        return $default;
    }
    if (method_exists($zbp, 'HasConfig') && !$zbp->HasConfig('exyone_article_alias')) {
        return $default;
    }
    $cfg = $zbp->Config('exyone_article_alias');
    $storeKey = eaa_cfg_storage_key($logicalKey);
    if (isset($cfg->{$storeKey})) {
        return $cfg->{$storeKey};
    }
    return $default;
}

function eaa_cfg_set($key, $value)
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp)) {
        return;
    }
    $cfg = $zbp->Config('exyone_article_alias');
    $cfg->{eaa_cfg_storage_key($key)} = $value;
}

function eaa_cfg_save()
{
    global $zbp;
    if (isset($zbp) && is_object($zbp)) {
        $zbp->SaveConfig('exyone_article_alias');
    }
}

function eaa_cfg_bool($value)
{
    return ($value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on') ? '1' : '0';
}

function eaa_is_enabled()
{
    return eaa_cfg_bool(eaa_cfg_get('enabled', 1)) === '1';
}

function eaa_init_config()
{
    global $zbp;
    $cfg = $zbp->Config('exyone_article_alias');
    foreach (eaa_cfg_defaults() as $key => $value) {
        $storeKey = eaa_cfg_storage_key($key);
        if (isset($cfg->{$storeKey})) {
            continue;
        }
        $cfg->{$storeKey} = $value;
    }
    $zbp->SaveConfig('exyone_article_alias');
}

/* -------------------------------------------------------------------------
 * 路径
 * ------------------------------------------------------------------------- */

function eaa_plugin_rel()
{
    return 'zb_users/plugin/exyone_article_alias/';
}

function eaa_url($path = '')
{
    global $zbp;
    $host = (isset($zbp) && is_object($zbp) && isset($zbp->host)) ? $zbp->host : '';
    if ($host === '' && isset($GLOBALS['bloghost'])) {
        $host = $GLOBALS['bloghost'];
    }
    $root = (isset($zbp) && is_object($zbp) && isset($zbp->path)) ? rtrim(str_replace('\\', '/', $zbp->path), '/') : '';
    $dir = rtrim(str_replace('\\', '/', dirname(__FILE__)), '/');
    $rel = '';
    if ($root !== '' && strpos($dir, $root) === 0) {
        $rel = ltrim(substr($dir, strlen($root)), '/');
    }
    if ($rel === '') {
        $rel = rtrim(eaa_plugin_rel(), '/');
    }
    return rtrim($host, '/') . '/' . $rel . '/' . ltrim(str_replace('\\', '/', $path), '/');
}

function eaa_settings_url()
{
    return eaa_url('include.php');
}

/* -------------------------------------------------------------------------
 * 后台辅助
 * ------------------------------------------------------------------------- */

function eaa_esc($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function eaa_admin_check()
{
    global $zbp;
    if (!$zbp->CheckRights('root')) {
        $zbp->ShowError(6);
        die();
    }
    if (!$zbp->CheckPlugin('exyone_article_alias')) {
        $zbp->ShowError(48);
        die();
    }
}

function eaa_admin_path()
{
    global $zbp, $blogpath;
    if (isset($blogpath) && $blogpath !== '') {
        $base = rtrim($blogpath, '/\\');
        if (is_dir($base . '/zb_system/admin')) {
            return $base . '/zb_system/admin/';
        }
        if (is_dir($base . '/admin')) {
            return $base . '/admin/';
        }
    }
    return rtrim($zbp->path, '/\\') . '/zb_system/admin/';
}

function eaa_admin_prepare_scope($title)
{
    global $zbp, $bloghost, $blogname, $blogsubname, $blogtitle, $blogversion;
    global $lang, $option, $action;

    if (!isset($bloghost) || $bloghost === '') {
        $bloghost = rtrim($zbp->host, '/') . '/';
    }
    if (!isset($blogname) || $blogname === '') {
        $blogname = $zbp->name;
    }
    if (!isset($blogsubname) || $blogsubname === '') {
        $blogsubname = isset($zbp->subname) ? $zbp->subname : '';
    }
    if (!isset($blogversion) || $blogversion === '') {
        $blogversion = defined('ZC_VERSION_DISPLAY') ? ZC_VERSION_DISPLAY : '';
    }
    if (!isset($lang) || !is_array($lang) || empty($lang)) {
        $lang = isset($zbp->lang) && is_array($zbp->lang) ? $zbp->lang : array();
    }
    if (!isset($lang['lang_bcp47']) || $lang['lang_bcp47'] === '') {
        $lang['lang_bcp47'] = 'zh-CN';
    }
    if (!isset($lang['msg']) || !is_array($lang['msg'])) {
        $lang['msg'] = array();
    }
    if (!isset($lang['msg']['error_load_js']) || $lang['msg']['error_load_js'] === '') {
        $lang['msg']['error_load_js'] = '后台脚本加载失败，是否查看帮助？';
    }
    if (!isset($lang['offical_urls']) || !is_array($lang['offical_urls'])) {
        $lang['offical_urls'] = array();
    }
    if (!isset($lang['offical_urls']['more_help']) || $lang['offical_urls']['more_help'] === '') {
        $lang['offical_urls']['more_help'] = 'https://www.zblogcn.com/';
    }
    if (!isset($option) || !is_array($option)) {
        $option = isset($zbp->option) && is_array($zbp->option) ? $zbp->option : array();
    }
    if (!isset($action) || $action === '') {
        $action = 'root';
    }
    $blogtitle = $title;
    $GLOBALS['blogtitle'] = $title;
}

function eaa_admin_header($title)
{
    global $zbp, $blogpath, $bloghost, $blogname, $blogsubname, $blogtitle;
    global $blogtheme, $blogstyle, $blogversion, $lang, $option, $action, $cookiespath;

    eaa_admin_check();
    eaa_admin_prepare_scope($title);

    $adminPath = eaa_admin_path();
    require $adminPath . 'admin_header.php';
    require $adminPath . 'admin_top.php';
}

function eaa_admin_footer()
{
    global $zbp, $blogpath, $bloghost, $blogname, $blogsubname, $blogtitle;
    global $blogtheme, $blogstyle, $blogversion, $lang, $option, $action, $cookiespath;

    $adminPath = eaa_admin_path();
    require $adminPath . 'admin_footer.php';
    RunTime();
}

function eaa_admin_hint($message, $type = 'good')
{
    global $zbp;
    if (method_exists($zbp, 'SetHint')) {
        $zbp->SetHint($type, $message);
    } elseif (method_exists($zbp, 'ShowHint')) {
        $zbp->ShowHint($type, $message);
    }
}

function eaa_get($key)
{
    if (function_exists('GetVars')) {
        return GetVars($key, 'GET');
    }
    return isset($_GET[$key]) ? $_GET[$key] : null;
}

/* -------------------------------------------------------------------------
 * 内联样式与脚本
 * ------------------------------------------------------------------------- */

function eaa_css()
{
    return <<<'CSS'
<style>
:root {
  --eaa-ink: #1f2933;
  --eaa-blue: #2a7ae2;
  --eaa-muted: #6b7280;
  --eaa-block: #f3f4f6;
  --eaa-rule: #e5e7eb;
  --eaa-serif: "Source Serif", Georgia, "Songti SC", serif;
  --eaa-sans: Inter, system-ui, -apple-system, "Segoe UI", sans-serif;
}
#divMain2 .eaa-section { margin: 0 0 36px; scroll-margin-top: 24px; }
#divMain2 .eaa-section-title {
  margin: 0; padding: 0 0 10px; border-bottom: 2px solid var(--eaa-ink);
  color: var(--eaa-ink); font-family: var(--eaa-sans); font-size: 15px;
  font-weight: 600; letter-spacing: .06em; line-height: 1.4;
}
#divMain2 .eaa-section-desc {
  margin: 12px 0 0; color: var(--eaa-muted);
  font-family: var(--eaa-serif); font-size: 13px; line-height: 1.6;
}
#divMain2 .eaa-panel { margin: 0; padding: 0; background: #fff; border: 0; border-bottom: 2px solid var(--eaa-ink); }
#divMain2 .eaa-field {
  display: flex; gap: 24px; padding: 14px 12px;
  border-bottom: 1px solid var(--eaa-rule);
}
#divMain2 .eaa-field:last-child { border-bottom: 0; }
#divMain2 .eaa-field-label {
  flex: 0 0 220px; width: 220px; padding-top: 4px; color: var(--eaa-ink);
  font-family: var(--eaa-sans); font-size: 12px; font-weight: 500;
  letter-spacing: .06em; line-height: 1.4;
}
#divMain2 .eaa-field-control { flex: 1; min-width: 0; color: var(--eaa-ink); font-family: var(--eaa-serif); font-size: 15px; }
#divMain2 .eaa-field-control input[type="text"],
#divMain2 .eaa-field-control input[type="number"],
#divMain2 .eaa-field-control select,
#divMain2 .eaa-field-control textarea {
  width: 100%; max-width: 520px; box-sizing: border-box; padding: 6px 10px;
  background: #fff; color: var(--eaa-ink); border: 1px solid var(--eaa-rule);
  border-radius: 4px; box-shadow: none; font-family: var(--eaa-sans); font-size: 13px; line-height: 1.5;
}
#divMain2 .eaa-field-control input[type="text"]:focus,
#divMain2 .eaa-field-control input[type="number"]:focus,
#divMain2 .eaa-field-control select:focus,
#divMain2 .eaa-field-control textarea:focus { border-color: var(--eaa-blue); outline: 1px solid var(--eaa-blue); }
#divMain2 .eaa-field-control input[type="checkbox"] { width: 16px; height: 16px; margin-top: 3px; accent-color: var(--eaa-blue); }
#divMain2 .eaa-field-hint { margin: 8px 0 0; color: var(--eaa-muted); font-family: var(--eaa-serif); font-size: 13px; line-height: 1.6; }
#divMain2 .eaa-token-table { width: 100%; max-width: 520px; margin: 0; border: 0; border-collapse: collapse; background: transparent; }
#divMain2 .eaa-token-table th {
  padding: 4px 8px; border: 0; border-bottom: 1px solid var(--eaa-rule);
  color: var(--eaa-muted); font-family: var(--eaa-sans); font-size: 12px;
  font-weight: 500; letter-spacing: .06em; text-align: left;
}
#divMain2 .eaa-token-table td {
  padding: 6px 8px; border: 0; border-bottom: 1px solid var(--eaa-rule);
  color: var(--eaa-ink); font-family: var(--eaa-sans); font-size: 13px; line-height: 1.5; vertical-align: top;
}
#divMain2 .eaa-token-table tbody tr:last-child td { border-bottom: 0; }
#divMain2 .eaa-token-table code { color: var(--eaa-blue); font-family: Consolas, Monaco, monospace; font-size: 12px; }
#divMain2 .eaa-submit { margin: 0 0 32px; padding: 0; }
#divMain2 .eaa-submit .button {
  height: auto; padding: 8px 20px; background: var(--eaa-blue); color: #fff;
  border: 1px solid var(--eaa-blue); border-radius: 4px; box-shadow: none; text-shadow: none;
  font-family: var(--eaa-sans); font-size: 13px; font-weight: 500; letter-spacing: .06em; cursor: pointer;
}
#divMain2 .eaa-submit .button:hover { background: #fff; color: var(--eaa-blue); }
.eaa-alias-btn { margin-left: 8px; color: var(--eaa-blue); font-size: 12px; cursor: pointer; }
@media (max-width: 720px) {
  #divMain2 .eaa-field { display: block; }
  #divMain2 .eaa-field-label { flex: none; width: auto; padding: 0 0 8px; }
  #divMain2 .eaa-field-control input[type="text"],
  #divMain2 .eaa-field-control input[type="number"],
  #divMain2 .eaa-field-control select,
  #divMain2 .eaa-field-control textarea,
  #divMain2 .eaa-token-table { max-width: 100%; }
}
</style>
CSS;
}

function eaa_js()
{
    return <<<'JS'
(function ($) {
  'use strict';

  var config = window.EAAConfig || {};
  var CHARSETS = {
    alnum: 'abcdefghijklmnopqrstuvwxyz0123456789',
    lower: 'abcdefghijklmnopqrstuvwxyz',
    upper: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
    num: '0123456789',
    hex: '0123456789abcdef',
    url: 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_'
  };
  var LS_DAY = 'eaa_lstDay';
  var LS_USED = 'eaa_listUsed';

  function pad(value, length) {
    var out = String(value);
    while (out.length < length) { out = '0' + out; }
    return out.slice(-length);
  }

  function pad2(value) { return pad(value, 2); }

  function randomString(length, type) {
    var chars = CHARSETS[type || 'alnum'];
    var out = '';
    for (var i = 0; i < length; i++) {
      out += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return out;
  }

  function uuid4() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      var r = Math.floor(Math.random() * 16);
      var v = c === 'x' ? r : ((r & 0x3) | 0x8);
      return v.toString(16);
    });
  }

  function clampLength(value, fallback) {
    var n = parseInt(value, 10);
    if (isNaN(n)) { n = fallback; }
    return Math.min(128, Math.max(1, n));
  }

  function sanitizeAlias(value) {
    return String(value)
      .replace(/[\s\/\\]+/g, '-')
      .replace(/[^\w\u4e00-\u9fa5-]+/g, '-')
      .replace(/-+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  function renderAlias(format, ctx) {
    ctx = ctx || {};
    var date = ctx.date || new Date();
    var year = date.getFullYear();
    var shortYear = year % 100;
    var month = date.getMonth() + 1;
    var day = date.getDate();
    var hour = date.getHours();
    var minute = date.getMinutes();
    var second = date.getSeconds();
    var millis = date.getTime();
    var seq = ctx.seq || 1;

    var tokens = {
      Y: String(year),
      y: pad2(shortYear),
      m: pad2(month),
      d: pad2(day),
      H: pad2(hour),
      i: pad2(minute),
      s: pad2(second),
      w: String(date.getDay()),
      ymd: pad2(shortYear) + pad2(month) + pad2(day),
      Ymd: String(year) + pad2(month) + pad2(day),
      his: pad2(hour) + pad2(minute) + pad2(second),
      date: String(year) + '-' + pad2(month) + '-' + pad2(day),
      datetime: String(year) + pad2(month) + pad2(day) + pad2(hour) + pad2(minute) + pad2(second),
      timestamp: Math.floor(millis / 1000).toString(),
      'timestamp-ms': millis.toString(),
      base36: millis.toString(36),
      uniqid: millis.toString(36) + randomString(6),
      uuid: uuid4(),
      nanoid: randomString(21, 'url'),
      code: randomString(6, 'num'),
      seq: String(seq),
      uid: (config.uid === undefined ? 0 : config.uid).toString(),
      username: sanitizeAlias(config.username || ''),
      title: sanitizeAlias(ctx.title || '')
    };

    var dynamic = [
      [/^str-random-(\d+)$/, 'alnum'],
      [/^str-lower-(\d+)$/, 'lower'],
      [/^str-upper-(\d+)$/, 'upper'],
      [/^str-num-(\d+)$/, 'num'],
      [/^str-hex-(\d+)$/, 'hex']
    ];

    return (format || '{Y}{m}{d}{timestamp}').replace(/\{([A-Za-z0-9_-]+)\}/g, function (match, key) {
      if (tokens[key] !== undefined) { return tokens[key]; }
      for (var j = 0; j < dynamic.length; j++) {
        var found = dynamic[j][0].exec(key);
        if (found) { return randomString(clampLength(found[1], 8), dynamic[j][1]); }
      }
      return match;
    });
  }

  function getStore(key, def) {
    var item = localStorage.getItem(key);
    if (item) {
      try { return JSON.parse(item); } catch (e) { return def; }
    }
    return def;
  }

  function setStore(key, value) {
    localStorage.setItem(key, JSON.stringify(value));
  }

  function fnAutoAlias(force) {
    var form = document.forms['edit'];
    if (!form || !form.edtAlias) { return; }
    if (!force && form.edtAlias.value.trim() !== '') { return; }

    var date = new Date();
    var dayKey = date.getFullYear().toString() + pad2(date.getMonth() + 1) + pad2(date.getDate());
    var format = config.alias_format || '{Y}{m}{d}{timestamp}';
    var lstDay = getStore(LS_DAY, '0');
    var listUsed = getStore(LS_USED, []);
    if (!Array.isArray(listUsed)) { listUsed = []; }
    if (lstDay !== dayKey) { lstDay = dayKey; listUsed = []; }

    var title = form.edtTitle ? form.edtTitle.value : '';
    var alias = '';
    for (var i = 0; i < 20; i++) {
      var ctx = { date: date, title: title, seq: listUsed.length + 1 + i };
      alias = sanitizeAlias(renderAlias(format, ctx));
      if (alias !== '' && listUsed.indexOf(alias) === -1) { break; }
      alias = '';
    }
    if (alias === '') { return; }

    listUsed.push(alias);
    setStore(LS_DAY, lstDay);
    setStore(LS_USED, listUsed);
    form.edtAlias.value = alias;
  }

  $(function () {
    var aliasLink = $('<a href="javascript:;" class="eaa-alias-btn" title="按当前格式生成别名">「生成别名」</a>');
    $('#edtAlias').after(aliasLink);
    aliasLink.on('click', function (event) {
      event.preventDefault();
      fnAutoAlias(true);
    });
    fnAutoAlias(false);
  });
})(jQuery);
JS;
}

/* -------------------------------------------------------------------------
 * 钩子
 * ------------------------------------------------------------------------- */

function eaa_hooks_register()
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    Add_Filter_Plugin('Filter_Plugin_Admin_Header', 'eaa_hook_admin_header');
    Add_Filter_Plugin('Filter_Plugin_Admin_Footer', 'eaa_hook_admin_footer');
    Add_Filter_Plugin('Filter_Plugin_Admin_TopMenu', 'eaa_hook_top_menu');
    Add_Filter_Plugin('Filter_Plugin_Admin_LeftMenu', 'eaa_hook_left_menu');
}

function eaa_hook_admin_header()
{
    echo eaa_css() . "\r\n";
}

function eaa_hook_admin_footer()
{
    if (!eaa_is_enabled() || eaa_get('act') !== 'ArticleEdt') {
        return;
    }
    global $zbp;
    $uid = (isset($zbp->user) && isset($zbp->user->ID)) ? (int)$zbp->user->ID : 0;
    $userName = (isset($zbp->user) && isset($zbp->user->Name)) ? $zbp->user->Name : '';
    $config = array(
        'uid' => $uid,
        'username' => $userName,
        'alias_format' => (string)eaa_cfg_get('alias_format', '{Y}{m}{d}{timestamp}'),
    );
    $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    echo '<script type="text/javascript">window.EAAConfig = ' . $json . ';</script>' . "\r\n";
    echo '<script type="text/javascript">' . eaa_js() . '</script>' . "\r\n";
}

function eaa_hook_top_menu(&$m)
{
    $logo = eaa_url('logo.png');
    array_unshift($m, MakeTopMenu(
        'root',
        '<img src="' . eaa_esc($logo) . '" style="margin:-3px 2px 0 -2px;vertical-align:middle;width:16px;"> 文章别名',
        eaa_settings_url(),
        '_self',
        'topmenu_exyone_article_alias'
    ));
}

function eaa_hook_left_menu(&$m)
{
    $m[] = MakeLeftMenu('root', '别名设置', eaa_settings_url(), 'nav_exyone_article_alias', 'aExyoneArticleAlias', '', 'icon-gear-fill');
}

/* -------------------------------------------------------------------------
 * 后台设置页
 * ------------------------------------------------------------------------- */

function eaa_handle_save()
{
    if (eaa_get('page') !== 'settings' || !isset($_POST['save'])) {
        return;
    }
    if (function_exists('CheckIsRefererValid')) {
        CheckIsRefererValid();
    }
    $posted = isset($_POST['exyone_article_alias']) && is_array($_POST['exyone_article_alias'])
        ? $_POST['exyone_article_alias'] : array();
    foreach (eaa_cfg_fields() as $field) {
        if (!empty($field['readonly'])) {
            continue;
        }
        $name = $field['key'];
        if (isset($posted[$name])) {
            $value = $posted[$name];
        } else {
            $value = $field['type'] === 'checkbox' ? '0' : '';
        }
        if ($field['type'] === 'checkbox') {
            $value = eaa_cfg_bool($value);
        }
        eaa_cfg_set($name, $value);
    }
    eaa_cfg_save();
    eaa_admin_hint('设置已保存');
    Redirect(eaa_settings_url());
}

function eaa_page_settings()
{
    global $zbp;

    eaa_admin_header('文章别名生成器 · 设置');
    echo eaa_css();
    ?>
    <div id="divMain">
      <div class="divHeader">文章别名生成器</div>
      <div class="SubMenu"></div>
      <div id="divMain2">
        <form method="post" action="<?php echo eaa_esc(eaa_settings_url()); ?>" class="eaa-form">
          <input type="hidden" name="csrfToken" value="<?php echo eaa_esc($zbp->GetCSRFToken()); ?>">
          <section class="eaa-section" id="section-alias">
            <h3 class="eaa-section-title">别名生成</h3>
            <p class="eaa-section-desc">在文章编辑页自动填充别名（Alias）；格式由下方占位符自由组合。</p>
            <div class="eaa-panel">
              <?php foreach (eaa_cfg_fields() as $field) { ?>
                <?php
                $key = $field['key'];
                $value = eaa_cfg_get($key, isset($field['default']) ? $field['default'] : '');
                $inputName = 'exyone_article_alias[' . $key . ']';
                $inputId = 'exyone_article_alias_' . $key;
                $type = isset($field['type']) ? $field['type'] : 'text';
                ?>
                <div class="eaa-field">
                  <label class="eaa-field-label"<?php if ($type !== 'table') { ?> for="<?php echo eaa_esc($inputId); ?>"<?php } ?>><?php echo eaa_esc($field['label']); ?></label>
                  <div class="eaa-field-control">
                    <?php if ($type === 'table') { ?>
                      <table class="eaa-token-table">
                        <thead><tr><th>占位符</th><th>含义</th></tr></thead>
                        <tbody>
                          <?php foreach ((array)(isset($field['rows']) ? $field['rows'] : array()) as $row) { ?>
                            <tr><td><code><?php echo eaa_esc($row[0]); ?></code></td><td><?php echo eaa_esc($row[1]); ?></td></tr>
                          <?php } ?>
                        </tbody>
                      </table>
                    <?php } elseif ($type === 'checkbox') { ?>
                      <input type="hidden" name="<?php echo eaa_esc($inputName); ?>" value="0">
                      <input type="checkbox" id="<?php echo eaa_esc($inputId); ?>" name="<?php echo eaa_esc($inputName); ?>" value="1"<?php echo ($value == 1) ? ' checked="checked"' : ''; ?>>
                    <?php } elseif ($type === 'textarea') { ?>
                      <textarea id="<?php echo eaa_esc($inputId); ?>" name="<?php echo eaa_esc($inputName); ?>" rows="5"><?php echo eaa_esc($value); ?></textarea>
                    <?php } elseif ($type === 'select') { ?>
                      <select id="<?php echo eaa_esc($inputId); ?>" name="<?php echo eaa_esc($inputName); ?>">
                        <?php foreach ((array)(isset($field['options']) ? $field['options'] : array()) as $optionValue => $optionLabel) { ?>
                          <option value="<?php echo eaa_esc($optionValue); ?>"<?php echo ((string)$value === (string)$optionValue) ? ' selected="selected"' : ''; ?>><?php echo eaa_esc($optionLabel); ?></option>
                        <?php } ?>
                      </select>
                    <?php } elseif ($type === 'number') { ?>
                      <input type="number" id="<?php echo eaa_esc($inputId); ?>" name="<?php echo eaa_esc($inputName); ?>" value="<?php echo eaa_esc($value); ?>">
                    <?php } else { ?>
                      <input type="text" id="<?php echo eaa_esc($inputId); ?>" name="<?php echo eaa_esc($inputName); ?>" value="<?php echo eaa_esc($value); ?>">
                    <?php } ?>
                    <?php if (!empty($field['desc'])) { ?>
                      <p class="eaa-field-hint"><?php echo eaa_esc($field['desc']); ?></p>
                    <?php } ?>
                  </div>
                </div>
              <?php } ?>
            </div>
          </section>
          <p class="eaa-submit"><input type="submit" name="save" value="保存设置" class="button"></p>
        </form>
      </div>
    </div>
    <?php
    eaa_admin_footer();
    exit;
}

/* -------------------------------------------------------------------------
 * 生命周期
 * ------------------------------------------------------------------------- */

function ActivePlugin_exyone_article_alias()
{
    eaa_hooks_register();
}

function InstallPlugin_exyone_article_alias()
{
    eaa_init_config();
}

function UninstallPlugin_exyone_article_alias()
{
}

function UpdatePlugin_exyone_article_alias()
{
    eaa_init_config();
}

/* -------------------------------------------------------------------------
 * 入口分流：被 include 时注册插件；被直接访问时渲染后台设置页
 * ------------------------------------------------------------------------- */

if (!defined('ZBP_PATH')) {
    require_once dirname(__FILE__) . '/../../../zb_system/function/c_system_base.php';
    require_once dirname(__FILE__) . '/../../../zb_system/function/c_system_admin.php';
    $GLOBALS['action'] = 'root';
    $zbp->Load();
    eaa_admin_check();
    eaa_handle_save();
    eaa_page_settings();
}

RegisterPlugin('exyone_article_alias', 'ActivePlugin_exyone_article_alias');

}
