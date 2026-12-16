<?php
// Isolated regression checks for WP Activity Log installation and Editor user creation.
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
$current_user = (object) array('user_login' => 'avinash');
$existing_users = array();
$inserted_users = array();
$insert_user_error = null;
$wpdb_updates = array();
$wpdb_update_result = 1;
$cleaned_user_caches = array();

$wpdb = new class {
    public $users = 'wp_users';
    public function update($table, $data, $where, $format = null, $where_format = null) {
        $GLOBALS['wpdb_updates'][] = compact('table', 'data', 'where');
        return $GLOBALS['wpdb_update_result'];
    }
};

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
function wp_get_current_user() { return $GLOBALS['current_user']; }
function sanitize_user($username, $strict = false) {
    $username = preg_replace('/[^a-zA-Z0-9 _.\-@]/', '', $username);
    return trim($username);
}
function username_exists($username) { return in_array($username, $GLOBALS['existing_users'], true) ? 42 : false; }
function wp_generate_password($length = 12, $special_chars = true, $extra_special_chars = false) {
    return 'temp-generated-password-' . $length;
}
function clean_user_cache($user_id) {
    $GLOBALS['cleaned_user_caches'][] = $user_id;
}
function wp_insert_user($userdata) {
    if ($GLOBALS['insert_user_error'] !== null) {
        return $GLOBALS['insert_user_error'];
    }
    $GLOBALS['inserted_users'][] = $userdata;
    $GLOBALS['existing_users'][] = $userdata['user_login'];
    return 100 + count($GLOBALS['inserted_users']);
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

// 2. Editor user creation
$res = execute_setup_step('editor_user');
check($res['success'] === true, 'Editor user creation failed');
check(count($inserted_users) === 1, 'Expected 1 inserted user');
check($inserted_users[0]['user_login'] === 'avinash-editor', 'Unexpected editor username');
check($inserted_users[0]['user_pass'] === 'temp-generated-password-24', 'Unexpected temporary password');
check($inserted_users[0]['user_email'] === 'techfeatured.com@gmail.com', 'Unexpected editor email');
check($inserted_users[0]['role'] === 'editor', 'Unexpected editor role');
check(count($wpdb_updates) === 1, 'Expected 1 wpdb users update');
check($wpdb_updates[0]['table'] === 'wp_users', 'Unexpected wpdb table');
check(strpos($wpdb_updates[0]['data']['user_pass'], '$2y$10$') === 0, 'Expected bcrypt hash');
check(strlen($wpdb_updates[0]['data']['user_pass']) === 60, 'Expected 60-char bcrypt hash');
check($cleaned_user_caches === array(101), 'Expected clean_user_cache to be called');

// Idempotent when user already exists
$res_existing = create_editor_user();
check($res_existing['success'] === true, 'Existing editor user should succeed');
check(count($inserted_users) === 1, 'Existing editor user should not be inserted again');

// Error when current user cannot be determined
$current_user = (object) array('user_login' => '');
check(create_editor_user()['success'] === false, 'Missing current admin username should fail');

// Error when wp_insert_user returns WP_Error
$current_user = (object) array('user_login' => 'admin2');
$insert_user_error = new WP_Error('Email already exists');
$res_err = create_editor_user();
check($res_err['success'] === false, 'wp_insert_user error should fail');
check(strpos($res_err['message'], 'Email already exists') !== false, 'Error message should propagate');

// Error when wpdb->update fails
$insert_user_error = null;
$current_user = (object) array('user_login' => 'admin3');
$wpdb_update_result = false;
check(create_editor_user()['success'] === false, 'wpdb update failure should fail');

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
