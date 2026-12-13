<?php
/**
 * Exyone 工具箱 —— 唯一后台入口
 * 仪表盘、设置保存与运维工具转发都在此完成。
 */

require_once '../../../zb_system/function/c_system_base.php';
require_once '../../../zb_system/function/c_system_admin.php';

$action = 'root';
$zbp->Load();
exyone_toolkit_admin_check();

if (!function_exists('exyone_toolkit_settings_esc')) {
    function exyone_toolkit_settings_esc($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

/* 运维工具：直接进入第三方运行时，避免为其保留独立插件外壳 */
$tool = exyone_toolkit_get('tool');
if ($tool === 'database' || $tool === 'files') {
    $module = $tool === 'database' ? 'database_console' : 'file_explorer';
    if (!exyone_toolkit_cfg_module_enabled($module)) {
        exyone_toolkit_admin_hint('该模块已在设置中关闭');
        Redirect(exyone_toolkit_url('main.php'));
    }
    $toolDir = exyone_toolkit_path('vendor/' . ($tool === 'database' ? 'adminer' : 'tiny_file_manager') . '/');
    chdir($toolDir);
    include $toolDir . 'main.php';
    exit;
}

$sections = exyone_toolkit_cfg_sections();

/* 设置页：保存全部配置 */
if (exyone_toolkit_get('page') === 'settings' && isset($_POST['save'])) {
    if (function_exists('CheckIsRefererValid')) {
        CheckIsRefererValid();
    }
    $posted = isset($_POST['exyone_toolkit']) && is_array($_POST['exyone_toolkit'])
        ? $_POST['exyone_toolkit'] : array();
    foreach ($sections as $sectionKey => $definition) {
        foreach ($definition['fields'] as $field) {
            if (!empty($field['readonly'])) {
                continue;
            }
            $name = $field['key'];
            if (isset($posted[$sectionKey][$name])) {
                $value = $posted[$sectionKey][$name];
            } else {
                $value = $field['type'] === 'checkbox' ? '0' : '';
            }
            if ($field['type'] === 'checkbox') {
                $value = exyone_toolkit_cfg_bool($value);
            }
            exyone_toolkit_cfg_set($sectionKey . '.' . $name, $value);
        }
    }
    exyone_toolkit_cfg_save();
    exyone_toolkit_admin_hint('设置已保存');
    Redirect(exyone_toolkit_settings_url());
}

/* 设置页 */
if (exyone_toolkit_get('page') === 'settings') {
    exyone_toolkit_admin_header('拓展工具箱 · 设置');
    ?>
    <div id="divMain">
      <div class="divHeader">工具设置</div>
      <div class="SubMenu"></div>
      <div id="divMain2">
        <form method="post" action="<?php echo exyone_toolkit_settings_esc(exyone_toolkit_settings_url()); ?>" class="exyone-toolkit-form">
          <input type="hidden" name="csrfToken" value="<?php echo exyone_toolkit_settings_esc($zbp->GetCSRFToken()); ?>">
          <?php foreach ($sections as $sectionKey => $definition) { ?>
            <section class="exyone-toolkit-section" id="section-<?php echo exyone_toolkit_settings_esc($sectionKey); ?>">
              <h3 class="exyone-toolkit-section-title"><?php echo exyone_toolkit_settings_esc($definition['label']); ?></h3>
              <p class="exyone-toolkit-section-desc"><?php echo exyone_toolkit_settings_esc($definition['desc']); ?></p>
              <div class="exyone-toolkit-panel">
                <?php foreach ($definition['fields'] as $field) { ?>
                  <?php
                  $key = $sectionKey . '.' . $field['key'];
                  $value = exyone_toolkit_cfg_get($key, isset($field['default']) ? $field['default'] : '');
                  $inputName = 'exyone_toolkit[' . $sectionKey . '][' . $field['key'] . ']';
                  $inputId = 'exyone_toolkit_' . $sectionKey . '_' . $field['key'];
                  $type = isset($field['type']) ? $field['type'] : 'text';
                  ?>
                  <div class="exyone-toolkit-field">
                    <label class="exyone-toolkit-field-label"<?php if ($type !== 'table') { ?> for="<?php echo exyone_toolkit_settings_esc($inputId); ?>"<?php } ?>><?php echo exyone_toolkit_settings_esc($field['label']); ?></label>
                    <div class="exyone-toolkit-field-control">
                      <?php if ($type === 'table') { ?>
                        <table class="exyone-toolkit-token-table">
                          <thead><tr><th>占位符</th><th>含义</th></tr></thead>
                          <tbody>
                            <?php foreach ((array)(isset($field['rows']) ? $field['rows'] : array()) as $row) { ?>
                              <tr><td><code><?php echo exyone_toolkit_settings_esc($row[0]); ?></code></td><td><?php echo exyone_toolkit_settings_esc($row[1]); ?></td></tr>
                            <?php } ?>
                          </tbody>
                        </table>
                      <?php } elseif (!empty($field['readonly'])) { ?>
                        <span class="exyone-toolkit-readonly" id="<?php echo exyone_toolkit_settings_esc($inputId); ?>"><?php echo exyone_toolkit_settings_esc($value); ?></span>
                      <?php } elseif ($type === 'checkbox') { ?>
                        <input type="hidden" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" value="0">
                        <input type="checkbox" id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" value="1"<?php echo ($value == 1) ? ' checked="checked"' : ''; ?>>
                      <?php } elseif ($type === 'textarea') { ?>
                        <textarea id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" rows="5"><?php echo exyone_toolkit_settings_esc($value); ?></textarea>
                      <?php } elseif ($type === 'select') { ?>
                        <select id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>">
                          <?php foreach ((array)(isset($field['options']) ? $field['options'] : array()) as $optionValue => $optionLabel) { ?>
                            <option value="<?php echo exyone_toolkit_settings_esc($optionValue); ?>"<?php echo ((string)$value === (string)$optionValue) ? ' selected="selected"' : ''; ?>><?php echo exyone_toolkit_settings_esc($optionLabel); ?></option>
                          <?php } ?>
                        </select>
                      <?php } elseif ($type === 'number') { ?>
                        <input type="number" id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" value="<?php echo exyone_toolkit_settings_esc($value); ?>">
                      <?php } else { ?>
                        <input type="text" id="<?php echo exyone_toolkit_settings_esc($inputId); ?>" name="<?php echo exyone_toolkit_settings_esc($inputName); ?>" value="<?php echo exyone_toolkit_settings_esc($value); ?>">
                      <?php } ?>
                    </div>
                  </div>
                <?php } ?>
              </div>
            </section>
          <?php } ?>
          <p class="exyone-toolkit-submit"><input type="submit" name="save" value="保存设置" class="button"></p>
        </form>
      </div>
    </div>
    <?php
    exyone_toolkit_admin_footer();
    exit;
}

/* 仪表盘 */
exyone_toolkit_admin_header('拓展工具箱');

$toolMap = array(
    'database_console' => 'database',
    'file_explorer'    => 'files',
);
?>
<div id="divMain">
  <div class="divHeader">拓展工具箱</div>
  <div class="SubMenu"></div>
  <div id="divMain2">
    <table class="exyone-toolkit-table">
      <thead>
        <tr>
          <th>功能</th>
          <th class="exyone-toolkit-col-action">操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sections as $key => $section) { ?>
          <tr>
            <td>
              <div class="exyone-toolkit-table-title"><?php echo htmlspecialchars($section['label'], ENT_QUOTES, 'UTF-8'); ?><span class="exyone-toolkit-id"><?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?></span></div>
              <div class="exyone-toolkit-table-desc"><?php echo htmlspecialchars($section['desc'], ENT_QUOTES, 'UTF-8'); ?></div>
            </td>
            <td class="exyone-toolkit-col-action">
              <?php if (isset($toolMap[$key]) && exyone_toolkit_cfg_module_enabled($key)) { ?>
                <a class="exyone-toolkit-btn" href="<?php echo htmlspecialchars(exyone_toolkit_tools_url($toolMap[$key]), ENT_QUOTES, 'UTF-8'); ?>">打开工具</a>
              <?php } ?>
              <a class="exyone-toolkit-link" href="<?php echo htmlspecialchars(exyone_toolkit_settings_url() . '#section-' . $key, ENT_QUOTES, 'UTF-8'); ?>">设置</a>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php
exyone_toolkit_admin_footer();
