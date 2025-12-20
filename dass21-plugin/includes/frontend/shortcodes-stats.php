<?php
// 8. SHORTCODE: THỐNG KÊ CÁ NHÂN

function dass21_user_stats_shortcode() {
    global $wpdb;

    if (!is_user_logged_in()) {
        return "<p>⚠️ Vui lòng <a href='" . wp_login_url(get_permalink()) . "'>đăng nhập</a> để xem thống kê.</p>";
    }

    $user_id = get_current_user_id();
    $ma_sv = $wpdb->get_var($wpdb->prepare(
        "SELECT MaSV FROM {$wpdb->prefix}taikhoanlienket WHERE WPUserID = %d",
        $user_id
    ));
    if (!$ma_sv) {
        return "<p>⚠️ Tài khoản chưa liên kết với sinh viên. Vui lòng liên hệ admin.</p>";
    }
    
    $total_tests = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}baitest WHERE MaSV = %d AND MaLoai = 1", 
        $ma_sv
    ));
    
    $latest_test = $wpdb->get_results($wpdb->prepare(
        "SELECT kq.DiemThanhPhan, kq.MucDo, tp.TenThanhPhan, bt.NgayLam 
         FROM {$wpdb->prefix}baitest bt 
         JOIN {$wpdb->prefix}ketquabaitest kq ON bt.MaBT = kq.MaBT 
         JOIN {$wpdb->prefix}thanhphandiem tp ON kq.MaThanhPhan = tp.MaThanhPhan 
         WHERE bt.MaSV = %d AND bt.MaLoai = 1 AND bt.TrangThai = 'completed' 
         ORDER BY bt.NgayLam DESC LIMIT 3",
        $ma_sv
    ));
    
    $total_appointments = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}thamvan WHERE MaSV = %d", 
        $ma_sv
    ));

    ob_start();
    echo "<div class='user-stats' style='background: #f9f9f9; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>📊 Thống kê cá nhân</h3>";
    echo "<div style='display: flex; gap: 20px; text-align: center;'>";
    echo "<div style='flex: 1; background: white; padding: 15px; border-radius: 5px;'>
            <strong style='font-size: 1.5em; color: #0073aa;'>$total_tests</strong><br>
            <span style='color: #666;'>Số lần test</span>
          </div>";
    echo "<div style='flex: 1; background: white; padding: 15px; border-radius: 5px;'>
            <strong style='font-size: 1.5em; color: #0073aa;'>$total_appointments</strong><br>
            <span style='color: #666;'>Lịch hẹn</span>
          </div>";
    echo "</div>";
    
    if ($latest_test) {
        echo "<div style='margin-top: 20px; padding: 15px; background: white; border-radius: 5px;'>";
        echo "<h4>🔄 Test gần nhất (" . date('d/m/Y', strtotime($latest_test[0]->NgayLam)) . ")</h4>";
        foreach ($latest_test as $r) {
            echo "<p><strong>{$r->TenThanhPhan}:</strong> {$r->DiemThanhPhan} ({$r->MucDo})</p>";
        }
        echo "</div>";
    }
    
    echo "<div style='text-align: center; margin-top: 20px;'>";
    echo "<a href='/test-dass21' class='button' style='background: #0073aa; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin: 5px;'>Làm test mới</a>";
    echo "<a href='/dang-ky-tham-van' class='button' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin: 5px;'>Đăng ký tham vấn</a>";
    echo "</div>";
    echo "</div>";
    
    return ob_get_clean();
}
add_shortcode('dass21_user_stats', 'dass21_user_stats_shortcode');