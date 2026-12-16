<?php
// Isolated regression checks for WP Activity Log and Elementor Submissions Access installation.
define('ABSPATH', __DIR__ . '/');
define('WP_PLUGIN_DIR', __DIR__);
function add_action(...$args) {}
class WP_Error {
    private $message;
    function __construct($message = 'Error') { $this->message = $message; }
    function get_error_message() { return $this->message; }
}
function is_wp_error($value) { return $value instanceof WP_Error; }

$activation = null;
$activated_plugins = array();
$install = true;
$installed_urls = array();
$download_error = null;
$downloaded_urls = array();
$unzip_error = null;

function activate_plugin($plugin) {
    $GLOBALS['activated_plugins'][] = $plugin;
    return $GLOBALS['activation'];
}
class Automatic_Upgrader_Skin {}
class Plugin_Upgrader {
    function __construct($skin) {}
    function install($url) {
        $GLOBALS['installed_urls'][] = $url;
        return $GLOBALS['install'];
    }
}
function download_url($url) {
    $GLOBALS['downloaded_urls'][] = $url;
    if ($GLOBALS['download_error'] !== null) {
        return $GLOBALS['download_error'];
    }
    $tmp = tempnam(sys_get_temp_dir(), 'qs_');
    return $tmp;
}
function wp_mkdir_p($target) {
    return is_dir($target) || mkdir($target, 0777, true);
}
function unzip_file($file, $to) {
    if ($GLOBALS['unzip_error'] !== null) {
        return $GLOBALS['unzip_error'];
    }
    $slug_dir = $to . '/elementor-submissions-access-main';
    if (!is_dir($slug_dir)) {
        mkdir($slug_dir, 0777, true);
    }
    return true;
}

require dirname(__DIR__) . '/quick-setup.php';

$count = 0;
function check($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
    ++$GLOBALS['count'];
}

// 1. WP Security Audit Log (WP Activity Log) plugin installation
$res = execute_setup_step('wp_security_audit_log');
check($res['success'] === true, 'WSAL fresh install failed');
check(end($installed_urls) === 'https://downloads.wordpress.org/plugin/wp-security-audit-log.latest-stable.zip', 'Unexpected WSAL download URL');
check(end($activated_plugins) === 'wp-security-audit-log/wp-security-audit-log.php', 'Unexpected WSAL plugin file');

$activation = new WP_Error('Activation failed');
check(install_wp_security_audit_log_plugin()['success'] === false, 'WSAL activation error ignored');
$activation = null;

$install = new WP_Error('Download failed');
check(install_wp_security_audit_log_plugin()['success'] === false, 'WSAL install error ignored');
$install = true;

if (!mkdir(__DIR__ . '/wp-security-audit-log')) {
    throw new RuntimeException('Cannot create WSAL fixture directory');
}
try {
    $install = new WP_Error('Should not download');
    check(install_wp_security_audit_log_plugin()['success'] === true, 'Existing WSAL install failed');
    $activation = new WP_Error('Activation failed');
    check(install_wp_security_audit_log_plugin()['success'] === false, 'Existing WSAL activation error ignored');
    $activation = null;
} finally {
    rmdir(__DIR__ . '/wp-security-audit-log');
}

// 2. Editor user step is removed/disabled
check(!function_exists('create_editor_user'), 'create_editor_user should be removed');
$res_removed = execute_setup_step('editor_user');
check($res_removed['success'] === false, 'editor_user step should no longer exist');

// 3. Elementor Submissions Access plugin installation from GitHub
$res_esa = execute_setup_step('elementor_submissions_access');
check($res_esa['success'] === true, 'ESA fresh install failed');
check(end($downloaded_urls) === 'https://github.com/avinashpudota/elementor-submissions-access/archive/refs/heads/main.zip', 'Unexpected ESA GitHub URL');
check(end($activated_plugins) === 'elementor-submissions-access/elementor-submissions-access.php', 'Unexpected ESA plugin file');
check(is_dir(__DIR__ . '/elementor-submissions-access'), 'ESA plugin directory not created');

// Already installed branch
$download_error = new WP_Error('Should not download');
check(install_elementor_submissions_access_plugin()['success'] === true, 'Existing ESA install failed');
$activation = new WP_Error('Activation failed');
check(install_elementor_submissions_access_plugin()['success'] === false, 'Existing ESA activation error ignored');
$activation = null;
$download_error = null;
rmdir(__DIR__ . '/elementor-submissions-access');

// Download error branch
$download_error = new WP_Error('Network error');
check(install_elementor_submissions_access_plugin()['success'] === false, 'ESA download error ignored');
$download_error = null;

echo "PASS: $count New Options checks\n";
