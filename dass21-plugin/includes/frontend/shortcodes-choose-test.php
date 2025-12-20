<?php
// includes/frontend/shortcodes-choose-test.php

if ( ! defined( 'ABSPATH' ) ) exit;

function dass21_choose_test_shortcode() {
    if ( ! is_user_logged_in() ) {
        return "<p>⚠️ Bạn cần <a href='" . wp_login_url(get_permalink()) . "'>đăng nhập</a> để chọn bài test.</p>";
    }

    global $wpdb;
    $tests = $wpdb->get_results("SELECT MaLoai, TenLoai, MoTa FROM multi_test_system.LoaiBaiTest", ARRAY_A);

    if ( ! $tests ) {
        return "<p>⚠️ Chưa có bài test nào trong hệ thống.</p>";
    }

    ob_start();
    echo "<div class='chon-bai-test'>";
    echo "<h3>📋 Danh sách bài test</h3><ul>";
    foreach ( $tests as $t ) {
        $url = add_query_arg( 'ma_loai', $t['MaLoai'], get_permalink() );
        echo "<li><a href='" . esc_url($url) . "'><strong>" . esc_html($t['TenLoai']) . "</strong></a> – " . esc_html($t['MoTa']) . "</li>";
    }
    echo "</ul></div>";

    echo "<style>
        .chon-bai-test ul { list-style: none; padding: 0; }
        .chon-bai-test li { margin: 10px 0; padding: 10px; background: #f9f9f9; border-radius: 5px; }
        .chon-bai-test a { font-weight: bold; color: #0073aa; text-decoration: none; }
    </style>";

    return ob_get_clean();
}
add_shortcode('chon_bai_test', 'dass21_choose_test_shortcode');


<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function shortcode_dass21_test() {
    if (!is_user_logged_in()) {
        return "<p>Bạn cần đăng nhập để làm bài test.</p>";
    }

    global $wpdb;
    $table_cauhoi = $wpdb->prefix . 'cauhoi';

    $maLoai = isset($_GET['ma_loai']) ? intval($_GET['ma_loai']) : 0;
    if (!$maLoai) {
        return "<p>⚠️ Vui lòng chọn bài test trước.</p>";
    }

    $questions = $wpdb->get_results(
        $wpdb->prepare("SELECT MaCH, NoiDung FROM $table_cauhoi WHERE MaLoai=%d ORDER BY MaCH ASC", $maLoai)
    );

    if (!$questions) {
        return "<p>❌ Không tìm thấy câu hỏi cho bài test này.</p>";
    }

    ob_start();
    echo "<form method='post'>";
    wp_nonce_field('dass21_test', 'dass21_nonce');

    foreach ($questions as $q) {
        echo "<div class='question-item'>";
        echo "<p><strong>Câu {$q->MaCH}:</strong> {$q->NoiDung}</p>";
        echo "<select name='answers[{$q->MaCH}]' required>
                <option value=''>-- Chọn --</option>
                <option value='0'>0 - Không đúng chút nào</option>
                <option value='1'>1 - Thỉnh thoảng đúng</option>
                <option value='2'>2 - Đúng phần nhiều</option>
                <option value='3'>3 - Hoàn toàn đúng</option>
            </select>";
        echo "</div>";
    }

    echo "<button type='submit' class='button'>Nộp bài</button>";
    echo "</form>";
    return ob_get_clean();
}
add_shortcode('dass21_test', 'shortcode_dass21_test');
