<?php
// 3. SHORTCODE: ĐĂNG KÝ THAM VẤN - CẬP NHẬT ĐỂ TƯƠNG THÍCH

function thamvan_form_shortcode() {
    global $wpdb;

    if (!is_user_logged_in()) {
        return "<p>⚠️ Vui lòng <a href='" . wp_login_url(get_permalink()) . "'>đăng nhập</a> để đăng ký lịch tham vấn.</p>";
    }

    ob_start();
    $user_id = get_current_user_id();
    $ma_sv = $wpdb->get_var($wpdb->prepare(
        "SELECT MaSV FROM {$wpdb->prefix}taikhoanlienket WHERE WPUserID = %d",
        $user_id
    ));
    if (!$ma_sv) {
        return "<p>⚠️ Tài khoản chưa liên kết với sinh viên. Vui lòng liên hệ admin.</p>";
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ngaygio']) && wp_verify_nonce($_POST['thamvan_nonce'], 'thamvan_form')) {
        $ngaygio = sanitize_text_field($_POST['ngaygio']);
        $hinhthuc = sanitize_text_field($_POST['hinhthuc']);

        if (strtotime($ngaygio) < time()) {
            echo "<div class='error'><p>❌ Không thể đặt lịch trong quá khứ!</p></div>";
        } else {
            $inserted = $wpdb->insert("{$wpdb->prefix}thamvan", [
                'MaSV' => $ma_sv,
                'NgayGio' => $ngaygio,
                'HinhThuc' => $hinhthuc
            ]);

            if ($inserted) {
                echo "<div class='success'><p>✅ Đăng ký thành công! Vui lòng chờ xác nhận.</p></div>";
            } else {
                echo "<div class='error'><p>❌ Có lỗi xảy ra, vui lòng thử lại!</p></div>";
            }
        }
    }

    $existing = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}thamvan WHERE MaSV = %d ORDER BY NgayGio DESC",
        $ma_sv
    ));

    if ($existing) {
        echo "<h4>📅 Lịch đã đăng ký:</h4>";
        echo "<table style='width:100%; border-collapse: collapse;'>";
        echo "<tr style='background:#f1f1f1;'><th>Ngày giờ</th><th>Hình thức</th><th>Trạng thái</th></tr>";
        foreach ($existing as $item) {
            echo "<tr>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>" . date('d/m/Y H:i', strtotime($item->NgayGio)) . "</td>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>{$item->HinhThuc}</td>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>{$item->TrangThai}</td>";
            echo "</tr>";
        }
        echo "</table><br>";
    }

    echo '<div class="thamvan-form">';
    echo '<h3>📝 Đăng ký lịch tham vấn mới</h3>';
    echo '<form method="POST">';
    echo wp_nonce_field('thamvan_form', 'thamvan_nonce');
    echo '<table>';
    echo '<tr><td><label>Ngày giờ:</label></td><td><input type="datetime-local" name="ngaygio" required style="width:100%; padding:8px;"></td></tr>';
    echo '<tr><td><label>Hình thức:</label></td><td><select name="hinhthuc" required style="width:100%; padding:8px;">
            <option value="">-- Chọn --</option>
            <option value="Trực tiếp">Trực tiếp</option>
            <option value="Online">Online (Zoom/Teams)</option>
        </select></td></tr>';
    echo '<tr><td colspan="2" style="text-align:center; padding:20px;"><button type="submit" class="button">Đăng ký</button></td></tr>';
    echo '</table>';
    echo '</form>';
    echo '</div>';

    echo "<style>
    .thamvan-form { max-width: 500px; margin: 20px auto; padding: 20px; background: #f9f9f9; border-radius: 8px; }
    .thamvan-form table { width: 100%; }
    .thamvan-form td { padding: 8px; }
    .success { background: #d4edda; padding: 10px; border-radius: 4px; color: #155724; }
    .error { background: #f8d7da; padding: 10px; border-radius: 4px; color: #721c24; }
    </style>";

    return ob_get_clean();
}
add_shortcode('thamvan_form', 'thamvan_form_shortcode');