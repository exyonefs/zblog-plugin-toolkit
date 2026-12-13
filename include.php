<?php
/**
 * Exyone 工具箱 —— 插件入口
 */

RegisterPlugin('exyone_toolkit', 'ActivePlugin_exyone_toolkit');

require_once __DIR__ . '/core.php';

function ActivePlugin_exyone_toolkit()
{
    exyone_toolkit_hooks_register();
}

function InstallPlugin_exyone_toolkit()
{
    exyone_toolkit_init_config();
}

function UninstallPlugin_exyone_toolkit()
{
}

function UpdatePlugin_exyone_toolkit()
{
    exyone_toolkit_init_config();
}
