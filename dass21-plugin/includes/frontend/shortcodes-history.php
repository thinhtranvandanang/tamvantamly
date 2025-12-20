<?php
// 4. SHORTCODE: LỊCH SỬ TEST - CẬP NHẬT

function dass21_history_shortcode() {
    global $wpdb;

    if (!is_user_logged_in()) {
        return "<p>⚠️ Vui lòng <a href='" . wp_login_url(get_permalink()) . "'>đăng nhập</a> để xem lịch sử kết quả.</p>";
    }

    $user_id = get_current_user_id();
    $ma_sv = $wpdb->get_var($wpdb->prepare(
        "SELECT MaSV FROM {$wpdb->prefix}taikhoanlienket WHERE WPUserID = %d",
        $user_id
    ));
    if (!$ma_sv) {
        return "<p>⚠️ Tài khoản chưa liên kết với sinh viên. Vui lòng liên hệ admin.</p>";
    }

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT bt.MaBT, bt.NgayLam, kq.DiemThanhPhan, kq.MucDo, tp.TenThanhPhan 
         FROM {$wpdb->prefix}baitest bt 
         JOIN {$wpdb->prefix}ketquabaitest kq ON bt.MaBT = kq.MaBT 
         JOIN {$wpdb->prefix}thanhphandiem tp ON kq.MaThanhPhan = tp.MaThanhPhan 
         WHERE bt.MaSV = %d AND bt.MaLoai = 1 AND bt.TrangThai = 'completed' 
         ORDER BY bt.NgayLam DESC",
        $ma_sv
    ));

    ob_start();
    echo "<div class='history-container'>";
    echo "<h3>📜 Lịch sử Test DASS-21</h3>";
    
    if (empty($rows)) {
        echo "<p>Bạn chưa làm test nào. <a href='/test-dass21'>Làm test ngay</a></p>";
    } else {
        $tests = [];
        foreach ($rows as $r) {
            $tests[$r->MaBT][] = $r;
        }
        echo "<table style='width:100%; border-collapse: collapse;'>";
        echo "<thead><tr style='background:#f1f1f1;'>
                <th style='padding:10px; border:1px solid #ddd;'>Ngày làm test</th>
                <th style='padding:10px; border:1px solid #ddd;'>Trầm cảm</th>
                <th style='padding:10px; border:1px solid #ddd;'>Lo âu</th>
                <th style='padding:10px; border:1px solid #ddd;'>Căng thẳng</th>
              </tr></thead><tbody>";
        
        foreach ($tests as $test) {
            $depression = $anxiety = $stress = '';
            foreach ($test as $r) {
                if ($r->TenThanhPhan == 'Trầm cảm') $depression = "{$r->DiemThanhPhan} ({$r->MucDo})";
                if ($r->TenThanhPhan == 'Lo âu') $anxiety = "{$r->DiemThanhPhan} ({$r->MucDo})";
                if ($r->TenThanhPhan == 'Căng thẳng') $stress = "{$r->DiemThanhPhan} ({$r->MucDo})";
            }
            echo "<tr>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>" . date('d/m/Y H:i', strtotime($test[0]->NgayLam)) . "</td>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>{$depression}</td>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>{$anxiety}</td>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>{$stress}</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
    }
    echo "</div>";
    
    echo "<style>
    .history-container { max-width: 800px; margin: 20px auto; }
    .history-container table { margin-top: 20px; }
    </style>";
    
    return ob_get_clean();
}
add_shortcode('dass21_history', 'dass21_history_shortcode');