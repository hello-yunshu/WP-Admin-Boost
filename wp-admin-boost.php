<?php

/**
 * Plugin Name: WP Admin Boost
 * Description: 可将 WordPress 后台静态资源切换到 CDN。
 * Author: 云云朮
 * Author URI:https://www.idleleo.com/
 * Version: 1.0.6
 * Network: True
 * License: GPLv3 or later
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

(new WP_ADMIN_BOOST)->init();

class WP_ADMIN_BOOST
{
    private $page_url;
    private $is_network_settings;
    private $plugins;
    private $active_plugins;
    private $blocked_plugins;
    private $allowed_plugins;

    public function __construct()
    {
        $this->is_network_settings = is_multisite();
        $this->plugins = null;
        $this->active_plugins = null;
        $this->blocked_plugins = null;
        $this->allowed_plugins = null;
        $this->page_url = $this->is_network_settings
            ? network_admin_url('settings.php?page=wp-admin-boost')
            : admin_url('options-general.php?page=wp-admin-boost');
    }

    public function init()
    {
        if (is_admin() && !(defined('DOING_AJAX') && DOING_AJAX)) {
            add_filter(sprintf('%splugin_action_links_%s', is_multisite() ? 'network_admin_' : '', plugin_basename(__FILE__)), function ($links) {
                return array_merge(
                    [sprintf('<a href="%s">%s</a>', $this->page_url, '设置')],
                    $links
                );
            });

            add_action(is_multisite() ? 'network_admin_menu' : 'admin_menu', function () {
                add_submenu_page(
                    is_multisite() ? 'settings.php' : 'options-general.php',
                    'WP Admin Boost',
                    'WP Admin Boost',
                    is_multisite() ? 'manage_network_options' : 'manage_options',
                    'wp-admin-boost',
                    [$this, 'options_page_html']
                );
            });

            if (!(defined('DOING_AJAX') && DOING_AJAX)) {
                add_filter('script_loader_src', [$this, 'filter_asset_url']);
                add_filter('style_loader_src', [$this, 'filter_asset_url']);
                add_action('admin_head', [$this, 'print_preconnect_hints'], 1);
            }
        }
        if (is_admin()) {
            add_action('admin_init', function () {
                add_settings_section(
                    'wpab_section_main',
                    '设置',
                    [$this, 'field_section_main'],
                    'wpab'
                );

                add_settings_field(
                    'wpab_field_select_admin',
                    '加速管理后台',
                    [$this, 'field_admin'],
                    'wpab',
                    'wpab_section_main'
                );

                add_settings_field(
                    'wpab_field_select_googlefonts',
                    '加速谷歌字体',
                    [$this, 'field_admin_googlefonts'],
                    'wpab',
                    'wpab_section_main'
                );

                add_settings_field(
                    'wpab_field_select_googleajax',
                    '加速谷歌前端公共库',
                    [$this, 'field_admin_googleajax'],
                    'wpab',
                    'wpab_section_main'
                );

                add_settings_field(
                    'wpab_field_select_admin_plugin',
                    '加速后台插件',
                    [$this, 'field_admin_plugin'],
                    'wpab',
                    'wpab_section_main'
                );

                add_settings_field(
                    'wpab_field_select_block_plugin',
                    '禁用加速插件',
                    [$this, 'field_select_block_plugin'],
                    'wpab',
                    'wpab_section_main'
                );
            });
        }
    }

    public function field_section_main()
    {
?>
        <p class="description">使用jsdelivr提供的CDN加速WordPress后台，包括核心小文件与插件小文件</p>
    <?php
    }

    public function field_admin()
    {
        $this->field_cb('wpab_admin', '将WordPress核心所依赖的静态文件切换为公共资源，此选项极大的加快管理后台访问速度', true);
    }

    public function field_admin_googlefonts()
    {
        $this->field_cb('wpab_admin_googlefonts', '将加速谷歌字体，使用谷歌在中国的服务，<b>未包含谷歌字体没必要使用</b>', true);
    }

    public function field_admin_googleajax()
    {
        $this->field_cb('wpab_admin_googleajax', '将加速谷歌前端公共库，使用中科大的服务，<b>未包含谷歌前端公共库没必要使用</b>', true);
    }

    public function field_admin_plugin()
    {
        $this->field_cb('wpab_admin_plugin', '仅加速下方明确勾选的插件资源。请确认 CDN 上存在该插件版本的公开文件。', true);
    }

    public function field_select_block_plugin()
    {
        $allowed = (array) $this->get_option_value('wpab_allow_plugins', []);
        $active = (array) get_option('active_plugins', []);
        if (is_multisite()) {
            foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $site_id) {
                switch_to_blog($site_id);
                $active = array_merge($active, (array) get_option('active_plugins', []));
                restore_current_blog();
            }
            $active = array_merge($active, array_keys((array) get_site_option('active_sitewide_plugins', [])));
        }
        $plugins = get_plugins();
        $plugin_roots = [];
        foreach (array_unique($active) as $plugin_file) {
            if (isset($plugins[$plugin_file])) {
                $plugin_roots[explode('/', $plugin_file)[0]] = $plugins[$plugin_file];
            }
        }
    ?>
        <p class="description">
            仅勾选你确认 CDN 上存在对应版本公开文件的插件：
        </p>
        <table>
            <thead>
                <tr>
                    <th>
                        插件名
                    </th>
                    <th>
                        版本号
                    </th>
                    <th>
                        允许加速
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php
                foreach ($plugin_roots as $slug => $plugin) {
                ?>
                        <tr>
                            <td><?php echo esc_html($plugin['Name']); ?></td>
                            <td><?php echo esc_html($plugin['Version']); ?></td>
                            <td><label><input type="checkbox" value="<?php echo esc_attr($slug); ?>" name="allow_plugins[]" <?php if (in_array($slug, $allowed, true)) {
                                                                                                                                    echo 'checked="checked"';
                                                                                                                                } ?>></label></td>
                        </tr>
                <?php
                    }
                ?>
            </tbody>
        </table>
    <?php
    }

    private function field_cb($option_name, $description, $is_global = false)
    {
        $option_value = $this->get_option_value($option_name, '2');
    ?>
        <label>
            <input type="radio" value="1" name="<?php echo $option_name; ?>" <?php checked($option_value, '1'); ?>><?php echo $is_global ? '启用&emsp;&emsp;' : '全局启用&emsp;&emsp;' ?>
        </label>
        <label>
            <input type="radio" value="2" name="<?php echo $option_name; ?>" <?php checked($option_value, '2'); ?>>禁用
        </label>
        <p class="description">
            <?php echo $description; ?>
        </p>
    <?php
    }

    private function get_option_value($name, $default = '')
    {
        if (!$this->is_network_settings) {
            return get_option($name, $default);
        }
        $value = get_site_option($name, false);
        if ($value !== false) {
            return $value;
        }
        $main_site_id = get_main_site_id();
        switch_to_blog($main_site_id);
        $legacy_value = get_option($name, false);
        restore_current_blog();
        if ($legacy_value !== false) {
            update_site_option($name, $legacy_value);
            return $legacy_value;
        }
        return $default;
    }

    private function update_option_value($name, $value)
    {
        return $this->is_network_settings ? update_site_option($name, $value) : update_option($name, $value);
    }

    public function filter_asset_url($src)
    {
        if (!is_admin() || !is_string($src) || $src === '') {
            return $src;
        }

        $version = isset($GLOBALS['wp_version']) ? $GLOBALS['wp_version'] : '';
        if ($this->get_option_value('wpab_admin', '2') === '1'
            && strpos($version, 'alpha') === false && strpos($version, 'beta') === false) {
            $core_base = set_url_scheme(site_url());
            if (strpos($src, $core_base . '/wp-includes/') === 0 || strpos($src, $core_base . '/wp-admin/') === 0) {
                return sprintf('https://cdn.jsdelivr.net/gh/WordPress/WordPress@%s%s', rawurlencode($version), substr($src, strlen($core_base)));
            }
        }

        if ($this->get_option_value('wpab_admin_googlefonts', '2') === '1') {
            $src = preg_replace('~^(https?:)?//fonts\.googleapis\.com(?=[:/])~i', '$1//fonts.font.im', $src);
        }
        if ($this->get_option_value('wpab_admin_googleajax', '2') === '1') {
            $src = preg_replace('~^(https?:)?//ajax\.googleapis\.com(?=[:/])~i', '$1//ajax.proxy.ustclug.org', $src);
        }

        if ($this->get_option_value('wpab_admin_plugin', '2') !== '1') {
            return $src;
        }
        if ($this->plugins === null) {
            $this->plugins = get_plugins();
            $this->active_plugins = (array) get_option('active_plugins', []);
            if (is_multisite()) {
                $this->active_plugins = array_merge($this->active_plugins, array_keys((array) get_site_option('active_sitewide_plugins', [])));
            }
            $this->allowed_plugins = (array) $this->get_option_value('wpab_allow_plugins', []);
        }
        foreach (array_unique($this->active_plugins) as $plugin_file) {
            if (empty($this->plugins[$plugin_file]) || strpos($plugin_file, '/') === false) {
                continue;
            }
            $plugin_root = explode('/', $plugin_file)[0];
            if (!in_array($plugin_root, $this->allowed_plugins, true)) {
                continue;
            }
            $plugin_base = trailingslashit(plugins_url('', WP_PLUGIN_DIR . '/' . $plugin_root . '/' . $plugin_root . '.php'));
            if (strpos($src, $plugin_base) !== 0 || !preg_match('~\.(?:css|js|woff2?|jpe?g|png|gif|svg|webp)(?:[?#]|$)~i', $src)) {
                continue;
            }
            $relative = substr($src, strlen($plugin_base));
            return sprintf('https://cdn.jsdelivr.net/wp/plugins/%s/tags/%s/%s', rawurlencode($plugin_root), rawurlencode($this->plugins[$plugin_file]['Version']), $relative);
        }
        return $src;
    }

    public function print_preconnect_hints()
    {
        $hosts = [];
        if ($this->get_option_value('wpab_admin', '2') === '1' || $this->get_option_value('wpab_admin_plugin', '2') === '1') {
            $hosts[] = 'https://cdn.jsdelivr.net';
        }
        if ($this->get_option_value('wpab_admin_googlefonts', '2') === '1') {
            $hosts[] = 'https://fonts.font.im';
        }
        if ($this->get_option_value('wpab_admin_googleajax', '2') === '1') {
            $hosts[] = 'https://ajax.proxy.ustclug.org';
        }

        foreach (array_unique($hosts) as $host) {
            printf('<link rel="preconnect" href="%s" crossorigin />\n', esc_url($host));
        }
    }

    public function options_page_html()
    {
        $capability = $this->is_network_settings ? 'manage_network_options' : 'manage_options';
        if (!current_user_can($capability)) {
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('wpab_save_settings', 'wpab_nonce');
            foreach (['wpab_admin', 'wpab_admin_googlefonts', 'wpab_admin_googleajax', 'wpab_admin_plugin'] as $option) {
                $value = isset($_POST[$option]) ? sanitize_text_field(wp_unslash($_POST[$option])) : '2';
                $this->update_option_value($option, in_array($value, ['1', '2'], true) ? $value : '2');
            }
            $blocked = isset($_POST['block_activate_plugin']) ? (array) wp_unslash($_POST['block_activate_plugin']) : [];
            $this->update_option_value('wpab_block_activate_plugin', implode(',', array_map('sanitize_text_field', $blocked)));
            $allowed = isset($_POST['allow_plugins']) ? (array) wp_unslash($_POST['allow_plugins']) : [];
            $this->update_option_value('wpab_allow_plugins', array_values(array_unique(array_map('sanitize_text_field', $allowed))));
            echo '<div class="notice notice-success settings-error is-dismissible"><p><strong>设置已保存</strong></p></div>';
        }

        settings_errors('wpab_messages');
    ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="<?php echo esc_url($this->page_url); ?>" method="post">
                <?php
                wp_nonce_field('wpab_save_settings', 'wpab_nonce');
                do_settings_sections('wpab');
                submit_button('保存配置');
                ?>
            </form>
        </div>
        <p style="text-align:right;">
            欢迎访问<a href="https://www.idleleo.com/" target="_blank">无主界</a>！获取更多的WordPress技巧。<br />
            感谢<a href="https://wp-china.org" target="_blank">WP中国本土化社区</a>的源代码。
        </p>
<?php
    }
}
