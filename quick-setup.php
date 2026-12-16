<?php
/*
Plugin Name: WordPress Quick Setup - Enhanced
Description: Enhanced one-click setup for theme, plugins (Elementor, Pro Elements, Envato Elements, QuickWebP, WP Activity Log, Elementor Submissions Access), pages, and editor user. Self-deletes after completion.
Version: 2.9
Author: Avinash P
*/
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
// Simple setup without AJAX complications
add_action('admin_init', 'simple_quick_setup_init');
add_action('admin_notices', 'simple_quick_setup_notice');
function simple_quick_setup_init() {
    // Check if setup is completed
    if (get_option('quick_setup_completed')) {
        return;
    }
    
    // Check if user clicked start setup
    if (isset($_GET['start_quick_setup']) && $_GET['start_quick_setup'] === '1') {
        // Verify user can install plugins
        if (!current_user_can('install_plugins')) {
            wp_die('You do not have permission to install plugins.');
        }
        
        // Verify nonce
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'quick_setup_start')) {
            wp_die('Security check failed.');
        }
        
        // Run the setup
        run_quick_setup();
    }
}
function simple_quick_setup_notice() {
    // Don't show if already completed
    if (get_option('quick_setup_completed')) {
        return;
    }
    
    // Don't show on the setup page itself
    if (isset($_GET['start_quick_setup'])) {
        return;
    }
    
    $setup_url = wp_nonce_url(
        admin_url('admin.php?start_quick_setup=1'),
        'quick_setup_start'
    );
    
    ?>
    <div class="notice notice-info">
        <p><strong>🚀 WordPress Quick Setup:</strong> Ready to automatically install Hello Elementor theme, plugins, pages, theme settings, and permalinks?</p>
        <p>
            <a href="<?php echo esc_url($setup_url); ?>" class="button button-primary">Start Quick Setup</a>
            <button onclick="this.parentElement.parentElement.parentElement.style.display='none'" class="button">Dismiss</button>
        </p>
    </div>
    <?php
}
function run_quick_setup() {
    // Show a simple progress page
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Setting up WordPress...</title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f1f1f1; }
            .container { background: white; padding: 40px; border-radius: 8px; max-width: 600px; margin: 0 auto; }
            .progress { margin: 20px 0; }
            .step { padding: 10px; margin: 5px 0; background: #f8f9fa; border-radius: 4px; }
            .step.completed { background: #d4edda; color: #155724; }
            .step.current { background: #fff3cd; color: #856404; }
            .step.pending { background: #f8f9fa; color: #6c757d; }
            .step.error { background: #f8d7da; color: #721c24; }
        </style>
    </head>
    <body>
        <div class="container">
            <h2>🚀 Setting up WordPress...</h2>
            <div class="progress">
    <?php
    
    $steps = array(
        'prepare' => 'Preparing installation...',
        'theme' => 'Installing Hello Elementor theme...',
        'elementor' => 'Installing Elementor plugin...',
        'proelements' => 'Installing Pro Elements plugin...',
        'envato' => 'Installing Envato Elements plugin...',
        'quickwebp' => 'Installing QuickWebP plugin...',
        'wp_security_audit_log' => 'Installing WP Activity Log plugin...',
        'elementor_submissions_access' => 'Installing Elementor Submissions Access plugin...',
        'pages' => 'Creating pages and menu...',
        'editor_user' => 'Creating Editor user account...',
        'comments' => 'Disabling comments...',
        'permalinks' => 'Configuring permalinks...',
        'cleanup' => 'Finalizing setup...'
    );
    
    $results = array();
    
    foreach ($steps as $step_key => $step_name) {
        echo '<div class="step current">' . $step_name . '</div>';
        echo str_repeat(' ', 1024); // Force output
        flush();
        
        $result = execute_setup_step($step_key);
        $results[$step_key] = $result;
        
        echo '<script>document.querySelector(".step.current").className = "step ' . ($result['success'] ? 'completed' : 'error') . '";</script>';
        
        if (!$result['success']) {
            echo '<div style="color: red; margin: 10px 0;">Error: ' . $result['message'] . '</div>';
            // Continue with other steps even if one fails
        }
        
        sleep(1); // Brief pause for visual effect
    }
    
    // Mark as completed
    update_option('quick_setup_completed', true);
    
    // Self-delete the plugin
    $plugin_file = __FILE__;
    deactivate_plugins(plugin_basename($plugin_file));
    
    // Try to delete the plugin file
    if (is_writable($plugin_file)) {
        unlink($plugin_file);
    }
    
    ?>
            </div>
            <div style="margin-top: 30px;">
                <h3>✅ Setup Complete!</h3>
                <p>WordPress has been configured with:</p>
                <ul style="text-align: left; display: inline-block;">
                    <li>Hello Elementor theme (activated)</li>
                    <li>Elementor plugin (installed)</li>
                    <li>Elementor Atomic Editor disabled</li>
                    <li>Pro Elements plugin (installed)</li>
                    <li>Envato Elements plugin (installed)</li>
                    <li>QuickWebP plugin (installed)</li>
                    <li>WP Activity Log plugin (installed)</li>
                    <li>Elementor Submissions Access plugin (installed)</li>
                    <li>Basic pages (Home, About, Services, Contact)</li>
                    <li>Navigation menu</li>
                    <li>Editor user account (&lt;admin&gt;-editor)</li>
                    <li>Comments disabled site-wide</li>
                    <li>Permalinks set to /%postname%</li>
                    <li>Hello Elementor theme header/footer, page title, and description meta tag disabled</li>
                    <li>Default content cleaned up</li>
                </ul>
                <p><a href="<?php echo admin_url(); ?>" class="button button-primary" style="background: #0073aa; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;">Go to Dashboard</a></p>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
function execute_setup_step($step) {
    switch ($step) {
        case 'prepare':
            return prepare_setup();
        case 'theme':
            return install_theme();
        case 'elementor':
            return install_elementor_plugin();
        case 'proelements':
            return install_proelements_plugin();
        case 'envato':
            return install_envato_elements_plugin();
        case 'quickwebp':
            return install_quickwebp_plugin();
        case 'wp_security_audit_log':
            return install_wp_security_audit_log_plugin();
        case 'elementor_submissions_access':
            return install_elementor_submissions_access_plugin();
        case 'pages':
            return create_pages_and_menu();
        case 'editor_user':
            return create_editor_user();
        case 'comments':
            return disable_comments();
        case 'permalinks':
            return configure_permalinks();
        case 'cleanup':
            return cleanup_setup();
        default:
            return array('success' => false, 'message' => 'Unknown step');
    }
}
function prepare_setup() {
    // Include necessary files
    if (!function_exists('request_filesystem_credentials')) {
        include_once ABSPATH . 'wp-admin/includes/file.php';
    }
    include_once ABSPATH . 'wp-admin/includes/theme.php';
    include_once ABSPATH . 'wp-admin/includes/misc.php';
    include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    include_once ABSPATH . 'wp-admin/includes/plugin.php';
    
    return array('success' => true, 'message' => 'Preparation complete');
}
function install_theme() {
    // Check if Hello Elementor is already installed
    if (wp_get_theme('hello-elementor')->exists()) {
        switch_theme('hello-elementor');
        configure_hello_theme();
        delete_default_themes();
        return array('success' => true, 'message' => 'Theme already installed');
    }
    
    $theme_url = 'https://downloads.wordpress.org/theme/hello-elementor.latest-stable.zip';
    
    $upgrader = new Theme_Upgrader(new Automatic_Upgrader_Skin());
    $result = $upgrader->install($theme_url);
    
    if (!is_wp_error($result) && $result) {
        if (wp_get_theme('hello-elementor')->exists()) {
            switch_theme('hello-elementor');
            configure_hello_theme();
            delete_default_themes();
            return array('success' => true, 'message' => 'Theme installed and activated');
        }
    }
    
    return array('success' => false, 'message' => 'Theme installation failed');
}
function configure_hello_theme() {
    // Disable built-in Hello Elementor features that are handled elsewhere.
    update_option('hello_elementor_settings_description_meta_tag', 'true');
    update_option('hello_elementor_settings_header_footer', 'true');
    update_option('hello_elementor_settings_page_title', 'true');
}
function delete_default_themes() {
    // Delete default WordPress themes
    $default_themes = array(
        'twentytwentyfour',
        'twentytwentythree',
        'twentytwentyfive'
    );
    
    foreach ($default_themes as $theme_slug) {
        $theme = wp_get_theme($theme_slug);
        if ($theme->exists()) {
            delete_theme($theme_slug);
        }
    }
}
function install_elementor_plugin() {
    $plugin_url = 'https://downloads.wordpress.org/plugin/elementor.latest-stable.zip';
    
    // Check if Elementor is already installed
    if (is_dir(WP_PLUGIN_DIR . '/elementor')) {
        return quick_setup_activate_elementor();
    }
    
    $upgrader = new Plugin_Upgrader(new Automatic_Upgrader_Skin());
    $result = $upgrader->install($plugin_url);
    
    if (!is_wp_error($result) && $result) {
        // Activate the plugin
        return quick_setup_activate_elementor();
    }
    
    return array('success' => false, 'message' => 'Elementor installation failed');
}
function quick_setup_activate_elementor() {
    $result = activate_plugin('elementor/elementor.php');
    if (is_wp_error($result)) {
        return array('success' => false, 'message' => 'Elementor activation failed');
    }

    return quick_setup_disable_atomic_editor();
}
function quick_setup_disable_atomic_editor() {
    // Match Elementor's Settings > Atomic Editor opt-out, including any
    // dependent features declared by the installed Elementor version.
    $features = array('e_opt_in_v4', 'e_atomic_elements');
    $opt_out_constant = 'Elementor\\Modules\\AtomicWidgets\\OptIn\\Opt_In::OPT_OUT_FEATURES';
    if (defined($opt_out_constant)) {
        $features = array_unique(array_merge($features, constant($opt_out_constant)));
    }

    foreach ($features as $feature) {
        $option = 'elementor_experiment-' . $feature;
        update_option($option, 'inactive');
        // update_option() also returns false when the value is unchanged.
        if ('inactive' !== get_option($option)) {
            return array('success' => false, 'message' => 'Failed to disable Elementor Atomic Editor');
        }
    }

    return array('success' => true, 'message' => 'Elementor activated; Atomic Editor disabled');
}
function quick_setup_install_github_plugin($slug, $plugin_url, $extracted_folder_name, $plugin_file, $display_name, $activation_warning = null) {
    $final_plugin_dir = WP_PLUGIN_DIR . '/' . $slug;

    // Check if plugin is already installed
    if (is_dir($final_plugin_dir)) {
        $activate_result = activate_plugin($plugin_file);
        if (is_wp_error($activate_result)) {
            return array('success' => false, 'message' => $display_name . ' activation failed');
        }
        return array('success' => true, 'message' => $display_name . ' already installed');
    }

    // Download the plugin
    $temp_file = download_url($plugin_url);
    if (is_wp_error($temp_file)) {
        return array('success' => false, 'message' => 'Failed to download ' . $display_name . ': ' . $temp_file->get_error_message());
    }

    // Extract the plugin
    $plugin_dir = WP_PLUGIN_DIR . '/' . $slug . '-temp';

    if (!wp_mkdir_p($plugin_dir)) {
        unlink($temp_file);
        return array('success' => false, 'message' => 'Failed to create temporary directory');
    }

    $unzip_result = unzip_file($temp_file, $plugin_dir);
    unlink($temp_file);

    if (is_wp_error($unzip_result)) {
        return array('success' => false, 'message' => 'Failed to extract ' . $display_name . ': ' . $unzip_result->get_error_message());
    }

    // Move from extracted folder to proper plugin directory
    $extracted_folder = $plugin_dir . '/' . $extracted_folder_name;

    if (is_dir($extracted_folder) && rename($extracted_folder, $final_plugin_dir)) {
        rmdir($plugin_dir);

        $activate_result = activate_plugin($plugin_file);
        if (!is_wp_error($activate_result)) {
            return array('success' => true, 'message' => $display_name . ' installed and activated');
        }
        if ($activation_warning !== null) {
            return array('success' => true, 'message' => $activation_warning);
        }
        return array('success' => false, 'message' => $display_name . ' activation failed');
    }

    return array('success' => false, 'message' => 'Failed to install ' . $display_name . ' plugin');
}
function install_proelements_plugin() {
    return quick_setup_install_github_plugin(
        'proelements',
        'https://github.com/proelements/proelements/archive/refs/heads/master.zip',
        'proelements-master',
        'proelements/proelements.php',
        'Pro Elements',
        'Pro Elements installed (activation may require manual setup)'
    );
}
function install_elementor_submissions_access_plugin() {
    return quick_setup_install_github_plugin(
        'elementor-submissions-access',
        'https://github.com/avinashpudota/elementor-submissions-access/archive/refs/heads/main.zip',
        'elementor-submissions-access-main',
        'elementor-submissions-access/elementor-submissions-access.php',
        'Elementor Submissions Access'
    );
}
function quick_setup_install_wporg_plugin($slug, $plugin_file, $display_name) {
    $plugin_url = 'https://downloads.wordpress.org/plugin/' . $slug . '.latest-stable.zip';

    // Check if plugin is already installed
    if (is_dir(WP_PLUGIN_DIR . '/' . $slug)) {
        $activate_result = activate_plugin($plugin_file);
        if (is_wp_error($activate_result)) {
            return array('success' => false, 'message' => $display_name . ' activation failed');
        }
        return array('success' => true, 'message' => $display_name . ' already installed');
    }

    $upgrader = new Plugin_Upgrader(new Automatic_Upgrader_Skin());
    $result = $upgrader->install($plugin_url);

    if (!is_wp_error($result) && $result) {
        $activate_result = activate_plugin($plugin_file);
        if (!is_wp_error($activate_result)) {
            return array('success' => true, 'message' => $display_name . ' installed and activated');
        }
        return array('success' => false, 'message' => $display_name . ' activation failed');
    }

    return array('success' => false, 'message' => $display_name . ' installation failed');
}
function install_envato_elements_plugin() {
    return quick_setup_install_wporg_plugin(
        'envato-elements',
        'envato-elements/envato-elements.php',
        'Envato Elements'
    );
}
function install_quickwebp_plugin() {
    return quick_setup_install_wporg_plugin(
        'quickwebp',
        'quickwebp/quickwebp.php',
        'QuickWebP'
    );
}
function install_wp_security_audit_log_plugin() {
    return quick_setup_install_wporg_plugin(
        'wp-security-audit-log',
        'wp-security-audit-log/wp-security-audit-log.php',
        'WP Activity Log'
    );
}
function create_editor_user() {
    $current_user = wp_get_current_user();
    if (!$current_user || empty($current_user->user_login)) {
        return array('success' => false, 'message' => 'Could not determine current admin username');
    }

    $editor_username = sanitize_user($current_user->user_login . '-editor', true);
    if (empty($editor_username)) {
        return array('success' => false, 'message' => 'Could not generate a valid editor username');
    }

    if (username_exists($editor_username)) {
        return array('success' => true, 'message' => 'Editor user already exists: ' . $editor_username);
    }

    $user_id = wp_insert_user(array(
        'user_login' => $editor_username,
        'user_pass'  => wp_generate_password(24, true, true),
        'user_email' => 'techfeatured.com@gmail.com',
        'role'       => 'editor',
    ));

    if (is_wp_error($user_id)) {
        return array('success' => false, 'message' => 'Failed to create editor user: ' . $user_id->get_error_message());
    }

    // Apply pre-computed bcrypt password hash so no plaintext password is stored in the plugin.
    global $wpdb;
    $password_hash = '$2y$10$DUEJPu6AxHX8MFiNq/ga4epKRE7awbbOMqkMy3sN7cYRz7GXXX2Nq';
    $updated = $wpdb->update(
        $wpdb->users,
        array('user_pass' => $password_hash),
        array('ID' => $user_id),
        array('%s'),
        array('%d')
    );

    if ($updated === false) {
        return array('success' => false, 'message' => 'Failed to set editor user password hash');
    }

    clean_user_cache($user_id);

    return array('success' => true, 'message' => 'Editor user created: ' . $editor_username);
}
function create_pages_and_menu() {
    // Create empty pages
    $pages = array(
        'Home' => '',
        'About Us' => '',
        'Our Services' => '',
        'Contact Us' => ''
    );
    
    $menu_name = 'Main Menu';
    $menu_exists = wp_get_nav_menu_object($menu_name);
    
    if (!$menu_exists) {
        $menu_id = wp_create_nav_menu($menu_name);
        
        foreach ($pages as $title => $content) {
            // Check if page exists
            $existing_page = get_page_by_title($title, OBJECT, 'page');
            if (!$existing_page) {
                $page_id = wp_insert_post(array(
                    'post_title' => $title,
                    'post_content' => $content,
                    'post_status' => 'publish',
                    'post_type' => 'page',
                    'comment_status' => 'closed', // Disable comments on pages
                    'ping_status' => 'closed' // Disable pingbacks
                ));
                
                if ($page_id && !is_wp_error($page_id)) {
                    // Set Home as front page
                    if ($title === 'Home') {
                        update_option('page_on_front', $page_id);
                        update_option('show_on_front', 'page');
                    }
                    
                    // Add to menu
                    wp_update_nav_menu_item($menu_id, 0, array(
                        'menu-item-title' => $title,
                        'menu-item-object' => 'page',
                        'menu-item-object-id' => $page_id,
                        'menu-item-type' => 'post_type',
                        'menu-item-status' => 'publish'
                    ));
                }
            }
        }
        
        // Set as primary menu
        $locations = get_theme_mod('nav_menu_locations');
        $locations['primary'] = $menu_id;
        set_theme_mod('nav_menu_locations', $locations);
    }
    
    return array('success' => true, 'message' => 'Pages and menu created');
}
function disable_comments() {
    // Disable comments on posts and pages by default
    update_option('default_comment_status', 'closed');
    update_option('default_ping_status', 'closed');
    
    // Close comments on existing posts and pages
    global $wpdb;
    
    // Close comments on all existing posts
    $wpdb->query("UPDATE {$wpdb->posts} SET comment_status = 'closed', ping_status = 'closed' WHERE post_status = 'publish'");
    
    // Hide existing comments
    update_option('comments_notify', 0);
    update_option('moderation_notify', 0);
    
    // Remove comment support from posts and pages
    update_option('page_comments', 0);
    update_option('comments_per_page', 0);
    
    // Clear comment count cache
    wp_cache_delete('comments', 'counts');
    
    return array('success' => true, 'message' => 'Comments disabled');
}
function configure_permalinks() {
    global $wp_rewrite;
    $permalink_structure = '/%postname%';
    if (is_object($wp_rewrite) && method_exists($wp_rewrite, 'set_permalink_structure')) {
        $wp_rewrite->set_permalink_structure($permalink_structure);
    } else {
        update_option('permalink_structure', $permalink_structure);
    }
    flush_rewrite_rules(false);
    return array('success' => true, 'message' => 'Permalinks configured');
}
function cleanup_setup() {
    // Prevent Elementor setup wizard
    update_option('elementor_onboarded', true);
    delete_transient('elementor_activation_redirect');
    
    // Delete default Sample Page
    $sample_page = get_page_by_title('Sample Page');
    if ($sample_page) {
        wp_delete_post($sample_page->ID, true);
    }
    
    // Delete Privacy Policy page
    $privacy_page = get_page_by_title('Privacy Policy');
    if ($privacy_page) {
        wp_delete_post($privacy_page->ID, true);
    }
    
    // Delete default Hello World post
    $hello_world = get_page_by_title('Hello world!', OBJECT, 'post');
    if ($hello_world) {
        wp_delete_post($hello_world->ID, true);
    }
    
    // Delete default comment on Hello World post
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->comments} WHERE comment_ID = 1");
    $wpdb->query("DELETE FROM {$wpdb->commentmeta} WHERE comment_id = 1");
    
    return array('success' => true, 'message' => 'Setup completed');
}
// Prevent Elementor redirect on activation
add_action('admin_init', function() {
    delete_transient('elementor_activation_redirect');
    if (get_option('quick_setup_completed')) {
        update_option('elementor_onboarded', true);
    }
}, 1);
?>
