<?php
/**
 * Exyone 工具箱 —— 单文件内核
 * 配置、路径、后台辅助与钩子集中在此，供三个功能共用。
 */

/* -------------------------------------------------------------------------
 * 路径
 * ------------------------------------------------------------------------- */

function exyone_toolkit_plugin_rel()
{
    return 'zb_users/plugin/exyone_toolkit/';
}

function exyone_toolkit_path($path = '')
{
    global $zbp;
    return rtrim($zbp->path, '/\\') . '/' . exyone_toolkit_plugin_rel() . ltrim(str_replace('\\', '/', $path), '/');
}

function exyone_toolkit_url($path = '')
{
    global $zbp;
    return rtrim($zbp->host, '/') . '/' . exyone_toolkit_plugin_rel() . ltrim(str_replace('\\', '/', $path), '/');
}

function exyone_toolkit_vendor_url($vendor, $file = '')
{
    return exyone_toolkit_url('vendor/' . $vendor . '/' . ltrim($file, '/'));
}

function exyone_toolkit_tools_url($tool = '')
{
    $url = exyone_toolkit_url('main.php');
    return $tool === '' ? $url : $url . '?tool=' . urlencode($tool);
}

function exyone_toolkit_settings_url()
{
    return exyone_toolkit_url('main.php?page=settings');
}

/* -------------------------------------------------------------------------
 * 配置
 * ------------------------------------------------------------------------- */

function exyone_toolkit_cfg_sections()
{
    return array(
        'assist_tools' => array(
            'label' => '辅助工具',
            'desc' => '文章编辑页自动别名、摘要分隔与布局调整',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用辅助工具', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'auto_alias', 'label' => '自动生成别名', 'type' => 'checkbox', 'default' => 1),
                array('key' => 'alias_format', 'label' => '别名格式（可组合多个占位符）', 'type' => 'text', 'default' => '{Y}{m}{d}{timestamp}'),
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
                        array('{d}', '两位日期，如 13'),
                        array('{H}', '两位小时（24 小时制），如 09'),
                        array('{i}', '两位分钟，如 07'),
                        array('{s}', '两位秒数，如 05'),
                        array('{w}', '星期数字，0 为周日'),
                        array('{ymd}', '紧凑日期，如 261213'),
                        array('{Ymd}', '完整紧凑日期，如 20261213'),
                        array('{his}', '紧凑时间，如 090705'),
                        array('{date}', '日期形式，如 2026-12-13'),
                        array('{datetime}', '完整日期时间，如 20261213090705'),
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
                array('key' => 'reorder_editor', 'label' => '调整编辑器布局', 'type' => 'checkbox', 'default' => 1),
            ),
        ),
        'database_console' => array(
            'label' => '数据库控制台',
            'desc' => 'Adminer 数据库管理',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用数据库控制台', 'type' => 'checkbox', 'default' => 1),
            ),
        ),
        'file_explorer' => array(
            'label' => '文件管理器',
            'desc' => 'Tiny File Manager 在线文件管理',
            'fields' => array(
                array('key' => 'enabled', 'label' => '启用文件管理器', 'type' => 'checkbox', 'default' => 1),
            ),
        ),
    );
}

function exyone_toolkit_cfg_defaults()
{
    $defaults = array();
    foreach (exyone_toolkit_cfg_sections() as $section => $def) {
        foreach ($def['fields'] as $field) {
            $defaults[$section . '.' . $field['key']] = $field['default'];
        }
    }
    return $defaults;
}

/**
 * Config::__set() 会清洗键名并删除 "."，所以逻辑键必须先映射为存储键。
 */
function exyone_toolkit_cfg_storage_key($key)
{
    return preg_replace('/[^0-9A-Za-z_-]/', '_', (string)$key);
}

function exyone_toolkit_cfg_get($key, $default = null)
{
    global $zbp;
    $logicalKey = (string)$key;
    $defaults = exyone_toolkit_cfg_defaults();
    if ($default === null && array_key_exists($logicalKey, $defaults)) {
        $default = $defaults[$logicalKey];
    }
    if (!isset($zbp) || !is_object($zbp)) {
        return $default;
    }
    if (method_exists($zbp, 'HasConfig') && !$zbp->HasConfig('exyone_toolkit')) {
        return $default;
    }
    $cfg = $zbp->Config('exyone_toolkit');
    $storeKey = exyone_toolkit_cfg_storage_key($logicalKey);
    if (isset($cfg->{$storeKey})) {
        return $cfg->{$storeKey};
    }
    $legacyKey = str_replace('.', '', $logicalKey);
    if ($legacyKey !== $storeKey && isset($cfg->{$legacyKey})) {
        return $cfg->{$legacyKey};
    }
    return $default;
}

function exyone_toolkit_cfg_set($key, $value)
{
    global $zbp;
    if (!isset($zbp) || !is_object($zbp)) {
        return;
    }
    $cfg = $zbp->Config('exyone_toolkit');
    $cfg->{exyone_toolkit_cfg_storage_key($key)} = $value;
}

function exyone_toolkit_cfg_save()
{
    global $zbp;
    if (isset($zbp) && is_object($zbp)) {
        $zbp->SaveConfig('exyone_toolkit');
    }
}

function exyone_toolkit_cfg_module_enabled($module)
{
    return exyone_toolkit_cfg_get($module . '.enabled', 1) == 1;
}

function exyone_toolkit_cfg_bool($value)
{
    return ($value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on') ? '1' : '0';
}

function exyone_toolkit_init_config()
{
    global $zbp;
    $cfg = $zbp->Config('exyone_toolkit');
    foreach (exyone_toolkit_cfg_defaults() as $key => $value) {
        $storeKey = exyone_toolkit_cfg_storage_key($key);
        if (isset($cfg->{$storeKey})) {
            continue;
        }
        $cfg->{$storeKey} = $value;
    }
    $zbp->SaveConfig('exyone_toolkit');
}

/* -------------------------------------------------------------------------
 * 后台辅助
 * ------------------------------------------------------------------------- */

function exyone_toolkit_admin_check()
{
    global $zbp;
    if (!$zbp->CheckRights('root')) {
        $zbp->ShowError(6);
        die();
    }
    if (!$zbp->CheckPlugin('exyone_toolkit')) {
        $zbp->ShowError(48);
        die();
    }
}

function exyone_toolkit_admin_path()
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

function exyone_toolkit_admin_prepare_scope($title)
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

function exyone_toolkit_admin_header($title)
{
    global $zbp, $blogpath, $bloghost, $blogname, $blogsubname, $blogtitle;
    global $blogtheme, $blogstyle, $blogversion, $lang, $option, $action, $cookiespath;

    exyone_toolkit_admin_check();
    exyone_toolkit_admin_prepare_scope($title);

    $adminPath = exyone_toolkit_admin_path();
    require $adminPath . 'admin_header.php';
    require $adminPath . 'admin_top.php';
}

function exyone_toolkit_admin_footer()
{
    global $zbp, $blogpath, $bloghost, $blogname, $blogsubname, $blogtitle;
    global $blogtheme, $blogstyle, $blogversion, $lang, $option, $action, $cookiespath;

    $adminPath = exyone_toolkit_admin_path();
    require $adminPath . 'admin_footer.php';
    RunTime();
}

function exyone_toolkit_admin_hint($message, $type = 'good')
{
    global $zbp;
    if (method_exists($zbp, 'SetHint')) {
        $zbp->SetHint($type, $message);
    } elseif (method_exists($zbp, 'ShowHint')) {
        $zbp->ShowHint($type, $message);
    }
}

function exyone_toolkit_get($key)
{
    if (function_exists('GetVars')) {
        return GetVars($key, 'GET');
    }
    return isset($_GET[$key]) ? $_GET[$key] : null;
}

/* -------------------------------------------------------------------------
 * 钩子
 * ------------------------------------------------------------------------- */

function exyone_toolkit_hooks_register()
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    Add_Filter_Plugin('Filter_Plugin_Admin_Header', 'exyone_toolkit_hooks_admin_header');
    Add_Filter_Plugin('Filter_Plugin_Admin_Footer', 'exyone_toolkit_hooks_admin_footer');
    Add_Filter_Plugin('Filter_Plugin_Admin_TopMenu', 'exyone_toolkit_hooks_top_menu');
    Add_Filter_Plugin('Filter_Plugin_Admin_LeftMenu', 'exyone_toolkit_hooks_left_menu');
}

function exyone_toolkit_hooks_admin_header()
{
    echo '<link rel="stylesheet" href="' . exyone_toolkit_url('assets/admin.css') . '" type="text/css" />' . "\r\n";
}

function exyone_toolkit_hooks_admin_footer()
{
    if (!exyone_toolkit_cfg_module_enabled('assist_tools')
        || exyone_toolkit_get('act') !== 'ArticleEdt') {
        return;
    }
    global $zbp;
    $uid = (isset($zbp->user) && isset($zbp->user->ID)) ? (int)$zbp->user->ID : 0;
    $userName = (isset($zbp->user) && isset($zbp->user->Name)) ? $zbp->user->Name : '';
    $config = array(
        'auto_alias' => (exyone_toolkit_cfg_get('assist_tools.auto_alias', 1) == 1),
        'alias_format' => (string)exyone_toolkit_cfg_get('assist_tools.alias_format', '{Y}{m}{d}{timestamp}'),
        'uid' => $uid,
        'username' => $userName,
        'reorder_editor' => (exyone_toolkit_cfg_get('assist_tools.reorder_editor', 1) == 1),
    );
    $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    echo '<script type="text/javascript">window.ExyoneToolkitAssistConfig = ' . $json . ';</script>' . "\r\n";
    echo '<script type="text/javascript" src="' . exyone_toolkit_url('assets/assist.js') . '"></script>' . "\r\n";
}

function exyone_toolkit_hooks_top_menu(&$m)
{
    $logo = exyone_toolkit_url('logo.png');
    array_unshift($m, MakeTopMenu(
        'root',
        '<img src="' . $logo . '" style="margin:-3px 2px 0 -2px;vertical-align:middle;width:16px;"> 拓展工具箱',
        exyone_toolkit_url('main.php'),
        '_self',
        'topmenu_exyone_toolkit'
    ));
}

function exyone_toolkit_hooks_left_menu(&$m)
{
    if (exyone_toolkit_cfg_module_enabled('database_console')) {
        $m[] = MakeLeftMenu('root', '数据管理', exyone_toolkit_tools_url('database'), 'nav_exyone_toolkit_database', 'aExtraApiDatabase', exyone_toolkit_url('assets/icons/database.svg'));
    }
    if (exyone_toolkit_cfg_module_enabled('file_explorer')) {
        $m[] = MakeLeftMenu('root', '文件管理', exyone_toolkit_tools_url('files'), 'nav_exyone_toolkit_files', 'aExtraApiFiles', exyone_toolkit_url('assets/icons/files.svg'));
    }
    $m[] = MakeLeftMenu('root', '工具设置', exyone_toolkit_settings_url(), 'nav_exyone_toolkit_settings', 'aExtraApiSettings', exyone_toolkit_url('assets/icons/settings.svg'));
}
