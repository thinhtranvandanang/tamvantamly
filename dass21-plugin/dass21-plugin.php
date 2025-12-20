<?php
/**
 * Plugin Name: DASS21 Plugin - Hệ thống Test Tâm lý & Tham vấn
 * Description: Plugin quản lý test DASS-21 và lịch tham vấn cho sinh viên
 * Version: 2.0.0
 * Author: Your Name
 */

if (!defined('ABSPATH')) exit;

// Define plugin constants
define('DASS21_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DASS21_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DASS21_VERSION', '2.0.0');

/**
 * Load core files first
 */
require_once DASS21_PLUGIN_DIR . 'includes/core/helpers.php';
require_once DASS21_PLUGIN_DIR . 'includes/core/security.php';
require_once DASS21_PLUGIN_DIR . 'includes/core/install.php';
require_once DASS21_PLUGIN_DIR . 'includes/core/test-manager.php';

/**
 * Load admin files
 */
if (is_admin()) {
    require_once DASS21_PLUGIN_DIR . 'includes/admin/admin-pages.php';   // load page trước
    require_once DASS21_PLUGIN_DIR . 'includes/admin/admin-menu.php';    // rồi mới menu
    require_once DASS21_PLUGIN_DIR . 'includes/admin/admin-students.php';
    require_once DASS21_PLUGIN_DIR . 'includes/admin/admin-styles.php';
    require_once DASS21_PLUGIN_DIR . 'includes/admin/exports.php';
}

/**
 * Load frontend files (shortcodes)
 */

// Nạp REST API
require_once plugin_dir_path(__FILE__) . 'includes/core/test-manager-rest.php';
// Nạp shortcodes frontend
require_once plugin_dir_path(__FILE__) . 'includes/frontend/shortcodes-test.php';

require_once DASS21_PLUGIN_DIR . 'includes/frontend/shortcodes-thamvan.php';
require_once DASS21_PLUGIN_DIR . 'includes/frontend/shortcodes-history.php';
require_once DASS21_PLUGIN_DIR . 'includes/frontend/shortcodes-stats.php';
/**  
 * Load frontend files (shortcodes)  
 */  
  
// Nạp REST API  
require_once plugin_dir_path(__FILE__) . 'includes/core/test-manager-rest.php';  
// Nạp shortcodes frontend  
require_once plugin_dir_path(__FILE__) . 'includes/frontend/shortcodes-test.php';  
  
require_once DASS21_PLUGIN_DIR . 'includes/frontend/shortcodes-thamvan.php';  
require_once DASS21_PLUGIN_DIR . 'includes/frontend/shortcodes-history.php';  
require_once DASS21_PLUGIN_DIR . 'includes/frontend/shortcodes-stats.php';  
  
// === THÊM TÍNH NĂNG ĐỔI MẬT KHẨU Ở ĐÂY ===  
// Hook kiểm tra yêu cầu đổi mật khẩu khi login  
add_action('wp_login', 'dass21_check_password_change_required', 10, 2);  
  
function dass21_check_password_change_required($user_login, $user) {  
    global $wpdb;  
      
    $student = $wpdb->get_row($wpdb->prepare(  
        "SELECT PhaiDoiMatKhau FROM {$wpdb->prefix}sinhvien WHERE MaSo = %s",  
        $user_login  
    ));  
      
    if ($student && $student->PhaiDoiMatKhau) {  
        $_SESSION['redirect_after_password_change'] = $_SERVER['REQUEST_URI'];  
        wp_redirect(home_url('/doi-mat-khau?first_login=1'));  
        exit;  
    }  
}  
  
// Shortcode trang đổi mật khẩu  
add_shortcode('doi_mat_khau', 'dass21_doi_mat_khau_form');  
  
function dass21_doi_mat_khau_form() {  
    // Kiểm tra user đã login chưa  
    if (!is_user_logged_in()) {  
        return '<p>Vui lòng <a href="' . wp_login_url(get_permalink()) . '">đăng nhập</a> để đổi mật khẩu.</p>';  
    }  
      
    $user = wp_get_current_user();  
    $message = '';  
      
    // Xử lý form submit  
    if (isset($_POST['dass21_change_password'])) {  
        $old_password = $_POST['old_password'];  
        $new_password = $_POST['new_password'];  
        $confirm_password = $_POST['confirm_password'];  
          
        // Validation  
        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {  
            $message = '<div class="error">❌ Vui lòng điền đầy đủ thông tin.</div>';  
        } elseif (!wp_check_password($old_password, $user->user_pass, $user->ID)) {  
            $message = '<div class="error">❌ Mật khẩu cũ không đúng.</div>';  
        } elseif ($new_password !== $confirm_password) {  
            $message = '<div class="error">❌ Mật khẩu mới không khớp.</div>';  
        } elseif (strlen($new_password) < 6) {  
            $message = '<div class="error">❌ Mật khẩu mới phải có ít nhất 6 ký tự.</div>';  
        } else {  
            // Đổi mật khẩu thành công  
            wp_set_password($new_password, $user->ID);  
              
            // Cập nhật flag PhaiDoiMatKhau = 0  
            global $wpdb;  
            $wpdb->update(  
                $wpdb->prefix . 'sinhvien',  
                ['PhaiDoiMatKhau' => 0],  
                ['MaSo' => $user->user_login]  
            );  
              
            $message = '<div class="success">✅ Đổi mật khẩu thành công!</div>';  
              
            // Redirect về trang cũ sau 2 giây  
            $redirect_url = isset($_SESSION['redirect_after_password_change'])   
                ? $_SESSION['redirect_after_password_change']   
                : home_url();  
            unset($_SESSION['redirect_after_password_change']);  
              
            echo "<script>setTimeout(function() { window.location.href = '$redirect_url'; }, 2000);</script>";  
        }  
    }  
      
    // Hiển thị form  
    ob_start();  
    ?>  
    <div class="dass21-password-change">  
        <h3>Đổi mật khẩu</h3>  
        <?php echo $message; ?>  
          
        <form method="post" class="password-change-form">  
            <p>  
                <label for="old_password">Mật khẩu cũ:<br>  
                <input type="password" id="old_password" name="old_password" required></label>  
            </p>  
            <p>  
                <label for="new_password">Mật khẩu mới:<br>  
                <input type="password" id="new_password" name="new_password" required minlength="6"></label>  
            </p>  
            <p>  
                <label for="confirm_password">Xác nhận mật khẩu mới:<br>  
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6"></label>  
            </p>  
            <p>  
                <input type="submit" name="dass21_change_password" value="Đổi mật khẩu" class="button button-primary">  
            </p>  
        </form>  
    </div>  
      
    <style>  
    .dass21-password-change {  
        max-width: 400px;  
        margin: 40px auto;  
        padding: 20px;  
        border: 1px solid #ddd;  
        border-radius: 5px;  
        background: #f9f9f9;  
    }  
    .dass21-password-change .error {  
        background: #fff3f3;  
        border: 1px solid #ffc6c6;  
        padding: 10px;  
        margin-bottom: 15px;  
        border-radius: 3px;  
    }  
    .dass21-password-change .success {  
        background: #f0fff0;  
        border: 1px solid #b0e0b0;  
        padding: 10px;  
        margin-bottom: 15px;  
        border-radius: 3px;  
    }  
    .password-change-form input[type="password"] {  
        width: 100%;  
        padding: 8px;  
        margin: 5px 0;  
    }  
    </style>  
    <?php  
    return ob_get_clean();  
}
// === KẾT THÚC TÍNH NĂNG ĐỔI MẬT KHẨU ===  
  
/**  
 * Load tools  
 */
/**
 * Load tools
 */
if (is_admin()) {
    require_once DASS21_PLUGIN_DIR . 'includes/tools/import-tests.php';
}

/**
 * Activation/Deactivation hooks
 */
register_activation_hook(__FILE__, 'dass21_install');
register_deactivation_hook(__FILE__, 'dass21_deactivate');

function dass21_deactivate() {
    // Cleanup tasks if needed
}