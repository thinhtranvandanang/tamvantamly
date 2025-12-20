<?php
// includes/helpers.php
if (!defined('ABSPATH')) exit;

function dass_table($name) {
    global $wpdb;
    // try with prefix
    $pref = $wpdb->prefix . $name;
    $exists_pref = $wpdb->get_var( $wpdb->prepare("SHOW TABLES LIKE %s", $pref) );
    if ($exists_pref) return $pref;
    // try raw
    $exists_raw = $wpdb->get_var( $wpdb->prepare("SHOW TABLES LIKE %s", $name) );
    if ($exists_raw) return $name;
    // fallback to prefixed name
    return $pref;
}

function dass21_map_wpuser_to_student( $wp_user_id ) {
    global $wpdb;

    // 1. Kiểm tra đã có mapping chưa
    $maSV = $wpdb->get_var(
        $wpdb->prepare("SELECT MaSV FROM {$wpdb->prefix}taikhoanlienket WHERE WPUserID = %d", $wp_user_id)
    );

    if ( $maSV ) {
        return $maSV;
    }

    // 2. Lấy thông tin WP User
    $user = get_userdata( $wp_user_id );
    if ( ! $user ) {
        wp_die("⚠️ Không tìm thấy thông tin tài khoản WordPress.");
    }

$maSV = $wpdb->get_var(  
    $wpdb->prepare("SELECT MaSV FROM {$wpdb->prefix}sinhvien WHERE MaSo = %s", $user->user_login)  
);  
  
if ( ! $maSV ) {  
    // ❌ Nếu chưa có trong hệ thống → chặn login  
    wp_die("⚠️ Mã số {$user->user_login} không tồn tại trong hệ thống. Vui lòng liên hệ quản trị viên.");  
}


    // 4. Nếu có sinh viên, tạo mapping
    $wpdb->insert("{$wpdb->prefix}taikhoanlienket", [
        'MaSV'     => $maSV,
        'WPUserID' => $wp_user_id,
        'Email'    => $user->user_email,
        'NgayLienKet' => current_time('mysql')
    ]);

    return $maSV;
}