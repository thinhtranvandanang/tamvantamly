<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// === Hàm mã hoá ===
function dass21_encrypt_to_json($plaintext) {
    $pub_path = plugin_dir_path(__FILE__) . '../../keys/admin_public.pem';
    $public_pem = file_get_contents($pub_path);
    if (!$public_pem) return false;

    $aes_key = random_bytes(32);
    $iv = random_bytes(12);
    $tag = '';

    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $aes_key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false) return false;

    $pub = openssl_pkey_get_public($public_pem);
    if (!$pub) return false;
    $ok = openssl_public_encrypt($aes_key, $enc_key_bin, $pub, OPENSSL_PKCS1_OAEP_PADDING);
    openssl_free_key($pub);
    if (!$ok) return false;

    return wp_json_encode([
        'ciphertext'    => base64_encode($cipher),
        'iv'            => base64_encode($iv),
        'tag'           => base64_encode($tag),
        'encrypted_key' => base64_encode($enc_key_bin),
    ]);
}

// === Hàm debug - hiển thị toàn bộ kết quả chi tiết ===
function dass21_debug_detailed_results($maBT, $answers, $calculated_scores, $questions, $thanhphan_list) {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        return; // Chỉ admin mới xem được debug
    }
    
    // TẠO BIẾN $answers_by_thutu TỪ $answers và $questions
    $answers_by_thutu = [];
    foreach ($questions as $q) {
        $answers_by_thutu[$q->ThuTu] = $answers[$q->MaCH] ?? 0;
    }
        
    echo "<div class='debug-results' style='background:#fff3cd;border:2px solid #856404;padding:20px;margin:20px 0;border-radius:8px;'>";
    echo "<h4 style='color:#856404;margin-top:0;border-bottom:2px solid #856404;padding-bottom:10px;'>🐛 DEBUG CHI TIẾT - KẾT QUẢ CHƯA MÃ HÓA</h4>";
    
    // 1. THÔNG TIN CƠ BẢN
    echo "<div style='background:#ffeaa7;padding:10px;border-radius:5px;margin-bottom:15px;'>";
    echo "<h5 style='margin:0 0 5px 0;'>📋 THÔNG TIN BÀI TEST</h5>";
    echo "<p style='margin:2px;'><strong>MaBT:</strong> {$maBT}</p>";
    echo "<p style='margin:2px;'><strong>Tổng số câu:</strong> " . count($questions) . "</p>";
    echo "<p style='margin:2px;'><strong>Số câu đã trả lời:</strong> " . count(array_filter($answers)) . "</p>";
    echo "</div>";
    
    // 2. CHI TIẾT TỪNG CÂU TRẢ LỜI
    echo "<h5 style='color:#856404;'>📝 CHI TIẾT CÂU TRẢ LỜI (wp_chitietbaitest)</h5>";
    echo "<div style='max-height:400px;overflow-y:auto;border:1px solid #ddd;margin-bottom:15px;'>";
    echo "<table style='width:100%;border-collapse:collapse;font-size:13px;'>";
    echo "<tr style='background:#856404;color:white;'>";
    echo "<th style='padding:8px;border:1px solid #ddd;text-align:center;'>STT</th>";
    echo "<th style='padding:8px;border:1px solid #ddd;text-align:center;'>MaCH</th>";
    echo "<th style='padding:8px;border:1px solid #ddd;'>Nội dung câu hỏi</th>";
    echo "<th style='padding:8px;border:1px solid #ddd;text-align:center;'>Điểm</th>";
    echo "<th style='padding:8px;border:1px solid #ddd;'>Trạng thái</th>";
    echo "</tr>";
    
    foreach ($questions as $index => $q) {
        $diem = $answers[$q->MaCH] ?? 0;
        $trang_thai = ($diem > 0) ? "✅ Đã trả lời" : "❌ Chưa trả lời";
        $bg_color = ($index % 2 == 0) ? '#f8f9fa' : '#ffffff';
        
        echo "<tr style='background:{$bg_color};'>";
        echo "<td style='padding:8px;border:1px solid #ddd;text-align:center;font-weight:bold;'>{$q->ThuTu}</td>";
        echo "<td style='padding:8px;border:1px solid #ddd;text-align:center;'>{$q->MaCH}</td>";
        echo "<td style='padding:8px;border:1px solid #ddd;'>" . esc_html($q->NoiDung) . "</td>";
        echo "<td style='padding:8px;border:1px solid #ddd;text-align:center;font-weight:bold;color:" . ($diem > 0 ? '#28a745' : '#dc3545') . ";'>{$diem}</td>";
        echo "<td style='padding:8px;border:1px solid #ddd;text-align:center;'>{$trang_thai}</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // 3. TỔNG HỢP ĐIỂM THEO THỨ TỰ CÂU HỎI
    echo "<h5 style='color:#856404;'>📊 TỔNG HỢP ĐIỂM THEO THỨ TỰ</h5>";
    echo "<div style='background:#e9ecef;padding:10px;border-radius:5px;margin-bottom:15px;font-family:monospace;font-size:12px;'>";
    echo "<strong>Dãy điểm:</strong> ";
    $diem_theo_thutu = [];
    for ($i = 1; $i <= count($questions); $i++) {
        $diem_theo_thutu[] = $answers_by_thutu[$i] ?? 0;
    }
    echo implode(" | ", $diem_theo_thutu);
    echo "</div>";
    
    // 4. KẾT QUẢ TÍNH TOÁN THÀNH PHẦN
    if (!empty($calculated_scores) && !empty($thanhphan_list)) {
        echo "<h5 style='color:#856404;'>🧮 KẾT QUẢ TÍNH TOÁN THÀNH PHẦN (wp_ketquabaitest)</h5>";
        echo "<table style='width:100%;border-collapse:collapse;font-size:13px;margin-bottom:15px;'>";
        echo "<tr style='background:#856404;color:white;'>";
        echo "<th style='padding:8px;border:1px solid #ddd;'>Thành phần</th>";
        echo "<th style='padding:8px;border:1px solid #ddd;'>MaThanhPhan</th>";
        echo "<th style='padding:8px;border:1px solid #ddd;'>Công thức</th>";
        echo "<th style='padding:8px;border:1px solid #ddd;'>Điểm gốc</th>";
        echo "<th style='padding:8px;border:1px solid #ddd;'>Điểm nhân hệ số</th>";
        echo "<th style='padding:8px;border:1px solid #ddd;'>Mức độ</th>";
        echo "</tr>";
        
        foreach ($thanhphan_list as $index => $tp) {
            $score = $calculated_scores[$tp->MaThanhPhan] ?? 0;
            $bg_color = ($index % 2 == 0) ? '#f8f9fa' : '#ffffff';
            
            // Tính điểm gốc trước khi nhân hệ số
            $diem_goc = 0;
            if (preg_match('/SUM\(([^)]+)\)\s*(\*\s*(\d+))?/', $tp->CongThucTinh, $matches)) {
                $cau_list = explode(',', $matches[1]);
                foreach ($cau_list as $cau_so_str) {
                    $cau_so = intval(trim($cau_so_str));
                    $diem_goc += ($answers_by_thutu[$cau_so] ?? 0);
                }
            }
            
            echo "<tr style='background:{$bg_color};'>";
            echo "<td style='padding:8px;border:1px solid #ddd;'><strong>{$tp->TenThanhPhan}</strong><br><small>{$tp->KyHieu}</small></td>";
            echo "<td style='padding:8px;border:1px solid #ddd;text-align:center;'>{$tp->MaThanhPhan}</td>";
            echo "<td style='padding:8px;border:1px solid #ddd;font-family:monospace;font-size:11px;'>{$tp->CongThucTinh}</td>";
            echo "<td style='padding:8px;border:1px solid #ddd;text-align:center;'>{$diem_goc}</td>";
            echo "<td style='padding:8px;border:1px solid #ddd;text-align:center;font-weight:bold;color:#007bff;'>{$score}</td>";
            
            // Hiển thị mức độ phân loại
            $mucdo = $wpdb->get_row(
                $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mucdophanloai 
                              WHERE MaThanhPhan = %d AND %d BETWEEN DiemTu AND DiemDen",
                              $tp->MaThanhPhan, $score)
            );
            $tenMucDo = $mucdo ? $mucdo->TenMucDo : 'Không xác định';
            echo "<td style='padding:8px;border:1px solid #ddd;text-align:center;'>{$tenMucDo}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 5. THÔNG TIN DỮ LIỆU SẼ LƯU
    echo "<h5 style='color:#856404;'>💾 DỮ LIỆU SẼ ĐƯỢC LƯU VÀO DATABASE</h5>";
    echo "<div style='background:#e9ecef;padding:10px;border-radius:5px;font-size:12px;font-family:monospace;'>";
    echo "<strong>wp_baitest:</strong> MaBT={$maBT}, MaSV=..., MaLoai=..., TrangThai='completed'<br>";
    echo "<strong>wp_chitietbaitest:</strong> " . count($questions) . " bản ghi (đã mã hóa)<br>";
    echo "<strong>wp_ketquabaitest:</strong> " . count($thanhphan_list) . " bản ghi (đã mã hóa)";
    echo "</div>";
    
    echo "<p style='margin-top:15px;font-style:italic;color:#856404;'>";
    echo "🔒 <strong>Lưu ý:</strong> Dữ liệu thực tế trong database sẽ được MÃ HÓA. Thông tin trên chỉ để debug.";
    echo "</p>";
    echo "</div>";
}

// === Hàm xóa dữ liệu debug ===
function dass21_clean_debug_data($maBT) {
    global $wpdb;
    
    if (!current_user_can('manage_options')) {
        return "❌ Bạn không có quyền xóa dữ liệu debug";
    }
    
    $tables = [
        $wpdb->prefix . "chitietbaitest",
        $wpdb->prefix . "ketquabaitest", 
        $wpdb->prefix . "baitest"
    ];
    
    $results = [];
    foreach ($tables as $table) {
        $deleted = $wpdb->delete($table, ['MaBT' => $maBT]);
        $results[] = "{$table}: " . ($deleted !== false ? "✅ Đã xóa {$deleted} bản ghi" : "❌ Lỗi");
    }
    
    return implode("<br>", $results);
}

// === HỆ THỐNG XỬ LÝ CÔNG THỨC MỞ RỘNG ===
class FormulaProcessor {
    private $answers_by_thutu;
    private $questions;
    private $all_questions_count;
    private $max_score_per_question;
    private $precalculated_scores;
    
    public function __construct($answers_by_thutu, $questions, $all_questions_count, $max_score_per_question = 5, $precalculated_scores = []) {
        $this->answers_by_thutu = $answers_by_thutu;
        $this->questions = $questions;
        $this->all_questions_count = $all_questions_count;
        $this->max_score_per_question = $max_score_per_question;
        $this->precalculated_scores = $precalculated_scores;
    }
    
    public function calculate($formula) {
        $formula = trim($formula);
        
        // DANH SÁCH CÁC CÔNG THỨC ĐƯỢC HỖ TRỢ - DỄ DÀNG MỞ RỘNG
        $supported_formulas = [
            'SUM(ALL)' => 'processSumAll',
            'SUM' => 'processSum',
            'COMPOSITE' => 'processComposite'
        ];
        
        foreach ($supported_formulas as $pattern => $method) {
            if ($this->matchesPattern($formula, $pattern)) {
                return $this->$method($formula);
            }
        }
        
        // Nếu không khớp với công thức nào
        return $this->processUnknown($formula);
    }
    
    private function matchesPattern($formula, $pattern) {
        switch ($pattern) {
            case 'SUM(ALL)':
                return $formula === 'SUM(ALL)';
            case 'SUM':
                return preg_match('/^SUM\([^)]+\)(\s*\*\s*\d+)?$/', $formula);
            case 'COMPOSITE':
                return preg_match('/[A-Z]+\s*\+\s*[A-Z]+/', $formula);
            default:
                return false;
        }
    }
    
    // ==================== CÁC PHƯƠNG THỨC XỬ LÝ CÔNG THỨC ====================
    
    private function processSumAll($formula) {
        $this->debug("🔢 SUM(ALL) - Tổng tất cả câu hỏi");
        $score = array_sum($this->answers_by_thutu);
        $this->debugResult("Tổng điểm tất cả câu hỏi", $score);
        return $score;
    }
    
    private function processSum($formula) {
        preg_match('/SUM\(([^)]+)\)\s*(\*\s*(\d+))?/', $formula, $matches);
        $cau_list_str = $matches[1];
        $he_so_nhan = isset($matches[3]) ? intval($matches[3]) : 1;
        
        $this->debug("➕ SUM với hệ số nhân: ×{$he_so_nhan}");
        
        $diem_goc = 0;
        $cau_list = explode(',', $cau_list_str);
        
        foreach ($cau_list as $cau_so_str) {
            $cau_so_str = trim($cau_so_str);
            $cau_info = $this->parseQuestionNumber($cau_so_str);
            
            if ($cau_info['found']) {
                $diem_cau = $cau_info['score'];
                $diem_goc += $diem_cau;
                
                $this->debugQuestion($cau_info['so'], $cau_info['mach'], $diem_cau, $cau_info['noidung'], $cau_info['is_reverse']);
            } else {
                $this->debugMissingQuestion($cau_info['so']);
            }
        }
        
        $score = $diem_goc * $he_so_nhan;
        $this->debugCalculation($diem_goc, $he_so_nhan, $score);
        return $score;
    }
    
    private function processComposite($formula) {
        $this->debug("🔗 COMPOSITE - Cộng các thành phần");
        
        // Tách các thành phần bằng dấu +
        $components = preg_split('/\s*\+\s*/', $formula);
        $total_score = 0;
        $component_details = [];
        
        foreach ($components as $component) {
            $component = trim($component);
            if (isset($this->precalculated_scores[$component])) {
                $total_score += $this->precalculated_scores[$component];
                $component_details[] = "{$component}: {$this->precalculated_scores[$component]}";
            }
        }
        
        $this->debug("Thành phần: " . implode(' + ', $component_details));
        $this->debugResult("Tổng điểm thành phần", $total_score);
        return $total_score;
    }
    
    private function processUnknown($formula) {
        $this->debug("❌ KHÔNG HỖ TRỢ: {$formula}");
        return 0;
    }
    
    // ==================== CÁC PHƯƠNG THỨC HỖ TRỢ ====================
    
    private function parseQuestionNumber($cau_so_str) {
        $is_reverse = false;
        $cau_so_clean = $cau_so_str;
        
        if (strpos($cau_so_str, 'R') !== false) {
            $is_reverse = true;
            $cau_so_clean = str_replace('R', '', $cau_so_str);
        }
        
        $cau_so = intval($cau_so_clean);
        $found_question = null;
        
        foreach ($this->questions as $q) {
            if ($q->ThuTu == $cau_so) {
                $found_question = $q;
                break;
            }
        }
        
        if ($found_question) {
            $diem_cau = $this->answers_by_thutu[$cau_so] ?? 0;
            
            // Xử lý đảo ngược
            if ($is_reverse) {
                $diem_cau = ($this->max_score_per_question + 1) - $diem_cau;
            }
            
            return [
                'found' => true,
                'so' => $cau_so,
                'mach' => $found_question->MaCH,
                'score' => $diem_cau,
                'noidung' => $found_question->NoiDung,
                'is_reverse' => $is_reverse
            ];
        }
        
        return [
            'found' => false,
            'so' => $cau_so
        ];
    }
    
    // ==================== PHƯƠNG THỨC DEBUG ====================
    
    private function debug($message) {
        if (current_user_can('manage_options')) {
            echo "<div style='margin:5px 0;padding:8px;background:#e7f3ff;border-radius:3px;'>";
            echo "{$message}";
            echo "</div>";
        }
    }
    
    private function debugQuestion($so, $mach, $diem, $noidung, $is_reverse = false) {
        if (current_user_can('manage_options')) {
            $icon = $is_reverse ? '🔄' : '✅';
            $reverse_info = $is_reverse ? ' (ĐẢO NGƯỢC)' : '';
            echo "<div style='margin:3px 0;padding:6px;background:#f8f9fa;border-radius:3px;font-size:12px;'>";
            echo "{$icon} <strong>Câu {$so}{$reverse_info}</strong> (MaCH:{$mach}): ";
            echo "<span style='color:" . ($diem > 0 ? '#28a745' : '#dc3545') . ";font-weight:bold;'>{$diem} điểm</span><br>";
            echo "<small style='color:#666;'>" . esc_html($noidung) . "</small>";
            echo "</div>";
        }
    }
    
    private function debugMissingQuestion($so) {
        if (current_user_can('manage_options')) {
            echo "<div style='margin:3px 0;padding:6px;background:#ffeaa7;border-radius:3px;font-size:12px;'>";
            echo "❌ <strong>Câu {$so}</strong>: KHÔNG TÌM THẤY!";
            echo "</div>";
        }
    }
    
    private function debugCalculation($diem_goc, $he_so_nhan, $score) {
        if (current_user_can('manage_options')) {
            echo "<div style='margin:10px 0;padding:10px;background:#d4edda;border-radius:5px;'>";
            echo "📊 <strong>KẾT QUẢ:</strong><br>";
            echo "Tổng điểm gốc: {$diem_goc}<br>";
            echo "Hệ số nhân: × {$he_so_nhan}<br>";
            echo "Điểm thành phần: <strong style='color:#007bff;font-size:18px;'>{$score}</strong>";
            echo "</div>";
        }
    }
    
    private function debugResult($message, $score) {
        if (current_user_can('manage_options')) {
            echo "<div style='margin:10px 0;padding:10px;background:#d4edda;border-radius:5px;'>";
            echo "📊 <strong>{$message}:</strong> <strong style='color:#007bff;font-size:18px;'>{$score}</strong>";
            echo "</div>";
        }
    }
}

// === Shortcode chọn bài test ===
function shortcode_chon_bai_test() {
    global $wpdb;
    $table_loai = $wpdb->prefix . "loaibaitest";

    $tests = $wpdb->get_results("SELECT MaLoai, TenLoai, TenDayDu, MoTa 
                                 FROM {$table_loai} 
                                 WHERE TrangThai = 'active' 
                                 ORDER BY NgayTao DESC");

    ob_start();
    if (empty($tests)) {
        echo "<p>⚠️ Hiện chưa có bài test nào trong hệ thống.</p>";
    } else {
        echo "<div class='chon-bai-test'>";
        echo "<h3>👉 Vui lòng chọn một bài test để bắt đầu:</h3>";
        echo "<ul>";
        foreach ($tests as $t) {
            $test_page = site_url('/lam-bai-test/');
            $link = add_query_arg(['test_id' => $t->MaLoai], $test_page);

            echo "<li>";
            echo "<a href='" . esc_url($link) . "'>";
            echo "<strong>" . esc_html($t->TenDayDu) . "</strong>";
            echo "</a><br><em>" . esc_html($t->MoTa) . "</em>";
            echo "</li>";
        }
        echo "</ul>";
        echo "</div>";
    }
    return ob_get_clean();
}
add_shortcode('chon_bai_test', 'shortcode_chon_bai_test');

// === Shortcode làm bài test ===
function shortcode_lam_bai_test() {
    global $wpdb;

    if (!is_user_logged_in()) {
        $redirect_url = add_query_arg('test_id', intval($_GET['test_id'] ?? 0), get_permalink());
        return "<p>⚠️ Bạn cần <a href='" . wp_login_url($redirect_url) . "'>đăng nhập</a> để làm test.</p>";
    }

    ob_start();
    $wp_user_id = get_current_user_id();
    $user = get_userdata($wp_user_id);

    // XỬ LÝ XÓA DEBUG (nếu có request)
    if (isset($_GET['debug_clean']) && isset($_GET['maBT'])) {
        $result = dass21_clean_debug_data(intval($_GET['maBT']));
        echo "<div class='notice notice-info'><p>🧹 Kết quả xóa debug:</p><p>{$result}</p></div>";
    }

    // B1: tìm MaSV từ bảng sinhvien
	$maSV = $wpdb->get_var(  
		$wpdb->prepare("SELECT MaSV FROM {$wpdb->prefix}sinhvien WHERE MaSo = %s", $user->user_login)  
	);
    if (!$maSV) {
       echo "<p>❌ Mã số <strong>" . esc_html($user->user_login) . "</strong> không tồn tại trong hệ thống.</p>";
        return ob_get_clean();
    }

    // B2: mapping WPUserID vào bảng taikhoanlienket
    $mapped = $wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}taikhoanlienket WHERE MaSV = %d AND WPUserID = %d", $maSV, $wp_user_id)
    );
    if (!$mapped) {
        $wpdb->insert("{$wpdb->prefix}taikhoanlienket", [
            'MaSV'        => $maSV,
            'WPUserID'    => $wp_user_id,
            'Email'       => $user->user_email,
            'NgayLienKet' => current_time('mysql')
        ]);
    }

    $test_id = isset($_GET['test_id']) ? intval($_GET['test_id']) : 0;
    if ($test_id <= 0) {
        echo "<p>⚠️ Không tìm thấy bài test.</p>";
        return ob_get_clean();
    }

    $test = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM {$wpdb->prefix}loaibaitest WHERE MaLoai = %d", $test_id)
    );
    if (!$test) {
        echo "<p>❌ Bài test không tồn tại.</p>";
        return ob_get_clean();
    }

    // Lấy câu hỏi với MaLoaiCauHoi thay vì MaLoaiCH
    $questions = $wpdb->get_results(
        $wpdb->prepare("SELECT * FROM {$wpdb->prefix}cauhoi WHERE MaLoai = %d ORDER BY ThuTu ASC", $test_id)
    );

    // === Nếu nộp bài ===
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answers'])) {
        $answers = array_map('intval', $_POST['answers']);
        
        // Kiểm tra đã trả lời đầy đủ
        $answered_count = count(array_filter($answers, function($value) {
            return $value !== '' && $value !== null;
        }));
        
        if ($answered_count < count($questions)) {
            echo "<div class='error-message'>";
            echo "<p>❌ Vui lòng trả lời tất cả <strong>" . count($questions) . "</strong> câu hỏi trước khi nộp bài!</p>";
            echo "<p>Bạn đã trả lời: <strong>{$answered_count}</strong> câu.</p>";
            
            // Hiển thị các câu chưa trả lời để debug
            if (current_user_can('manage_options')) {
                $unanswered = [];
                foreach ($questions as $q) {
                    if (empty($answers[$q->MaCH]) || $answers[$q->MaCH] === 0) {
                        $unanswered[] = "Câu {$q->ThuTu} (MaCH: {$q->MaCH})";
                    }
                }
                if (!empty($unanswered)) {
                    echo "<div style='background:#ffeaa7;padding:10px;margin:10px 0;border-radius:5px;'>";
                    echo "<strong>Debug - Câu chưa trả lời:</strong><br>";
                    echo implode("<br>", $unanswered);
                    echo "</div>";
                }
            }
            echo "</div>";
        } else {
            // 1. Lưu bài test vào bảng baitest
            $wpdb->insert("{$wpdb->prefix}baitest", [
                'MaSV'      => $maSV,
                'MaLoai'    => $test_id,
                'TrangThai' => 'completed',
                'NgayLam'   => current_time('mysql')
            ]);
            $maBT = $wpdb->insert_id;

            // 2. Lưu chi tiết câu trả lời (mã hoá) vào bảng chitietbaitest
            foreach ($questions as $q) {
                $diem = $answers[$q->MaCH] ?? 0;
                $enc_json = dass21_encrypt_to_json(wp_json_encode(['Diem' => $diem]));
                $wpdb->insert("{$wpdb->prefix}chitietbaitest", [
                    'MaBT'              => $maBT,
                    'MaCH'              => $q->MaCH,
                    'Diem_mahoa'        => $enc_json,
                    'EncryptionVersion' => 1,
                    'ThoiGianTraLoi'    => 0,
                    'NgayTraLoi'        => current_time('mysql')
                ]);
            }

            // 3. TÍNH ĐIỂM THÀNH PHẦN SỬ DỤNG HỆ THỐNG XỬ LÝ CÔNG THỨC MỞ RỘNG
            $thanhphan_list = $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM {$wpdb->prefix}thanhphandiem WHERE MaLoai = %d ORDER BY ThuTu ASC", $test_id)
            );

            $calculated_scores = [];
            
            // 🚨 QUAN TRỌNG: KHỞI TẠO BIẾN $answers_by_thutu
            $answers_by_thutu = [];
            foreach ($questions as $q) {
                $answers_by_thutu[$q->ThuTu] = $answers[$q->MaCH] ?? 0;
            }

            // Tính điểm cho từng thành phần
            foreach ($thanhphan_list as $tp) {
                if (current_user_can('manage_options')) {
                    echo "<div style='background:#e7f3ff;padding:15px;margin:10px 0;border-radius:5px;border:2px solid #0073aa;'>";
                    echo "<h5 style='margin:0 0 10px 0;color:#0073aa;'>🧮 ĐANG TÍNH: {$tp->TenThanhPhan} ({$tp->KyHieu})</h5>";
                    echo "<p><strong>Công thức:</strong> <code style='background:#f1f1f1;padding:5px;'>{$tp->CongThucTinh}</code></p>";
                }
                
                $score = 0;
                
                if ($tp->LoaiThanhPhan === 'base') {
                    $processor = new FormulaProcessor($answers_by_thutu, $questions, count($questions), 5, $calculated_scores);
                    $score = $processor->calculate($tp->CongThucTinh);
                }
                
                $calculated_scores[$tp->MaThanhPhan] = $score;
                $calculated_scores[$tp->KyHieu] = $score; // Lưu cả theo ký hiệu để dùng cho công thức cộng
                
                // 4. TRA BẢNG MỨC ĐỘ PHÂN LOẠI
                $mucdo = $wpdb->get_row(
                    $wpdb->prepare("SELECT * FROM {$wpdb->prefix}mucdophanloai 
                                  WHERE MaThanhPhan = %d AND %d BETWEEN DiemTu AND DiemDen",
                                  $tp->MaThanhPhan, $score)
                );
                
                $maMucDo = null;
                $tenMucDo = 'Không xác định';
                
                if ($mucdo) {
                    $maMucDo = $mucdo->MaMucDo;
                    $tenMucDo = $mucdo->TenMucDo;
                }

                // 5. MÃ HOÁ VÀ LƯU KẾT QUẢ vào bảng ketquabaitest
                $plain_data = [
                    'DiemThanhPhan' => $score,
                    'MucDo' => $tenMucDo,
                    'KyHieu' => $tp->KyHieu,
                    'TenThanhPhan' => $tp->TenThanhPhan
                ];
                
                $enc_json = dass21_encrypt_to_json(wp_json_encode($plain_data));
                
                $wpdb->insert("{$wpdb->prefix}ketquabaitest", [
                    'MaBT'              => $maBT,
                    'MaThanhPhan'       => $tp->MaThanhPhan,
                    'Diem_mahoa'        => $enc_json,
                    'MaMucDo'           => $maMucDo,
                    'EncryptionVersion' => 1,
                    'NgayTinh'          => current_time('mysql')
                ]);
                
                if (current_user_can('manage_options')) {
                    echo "</div>"; // Đóng div debug cho thành phần
                }
            }

            // 🐛 HIỂN THỊ DEBUG CHI TIẾT (CHỈ ADMIN)
            if (current_user_can('manage_options')) {
                dass21_debug_detailed_results($maBT, $answers, $calculated_scores, $questions, $thanhphan_list);
                
                // Nút xóa dữ liệu debug
                $clean_url = add_query_arg([
                    'debug_clean' => '1',
                    'maBT' => $maBT,
                    'test_id' => $test_id
                ], get_permalink());
                
                echo "<div class='debug-actions' style='text-align:center; margin:20px 0; padding:15px; background:#f8f9fa; border-radius:5px;'>";
                echo "<h4 style='margin:0 0 10px 0;'>🧹 QUẢN LÝ DEBUG</h4>";
                echo "<a href='" . esc_url($clean_url) . "' class='button button-primary' 
                      onclick='return confirm(\"⚠️ XÓA HOÀN TOÀN dữ liệu debug MaBT={$maBT}?\\n\\nTất cả dữ liệu trong 3 bảng sẽ bị xóa vĩnh viễn!\")'>
                      🗑️ XÓA DỮ LIỆU DEBUG NÀY</a>";
                echo "<p style='margin:10px 0 0 0; font-size:12px; color:#666;'>";
                echo "Chỉ xóa khi cần test lại hoặc dữ liệu không chính xác";
                echo "</p>";
                echo "</div>";
            }

            // Thông báo hoàn thành
            echo "<div class='dass21-results'>";
            echo "<h3>📊 Bài test {$test->TenDayDu} đã hoàn thành!</h3>";
            echo "<p>✅ Kết quả đã được lưu (mã hoá). Vui lòng đăng ký tham vấn nếu cần.</p>";
            
            // Hiển thị thông báo debug cho admin
            if (current_user_can('manage_options')) {
                echo "<div style='background:#d1ecf1;padding:15px;margin:15px 0;border-radius:5px;border-left:4px solid #007bff;'>";
                echo "<h5 style='margin:0 0 10px 0;color:#007bff;'>👨‍💻 CHẾ ĐỘ DEBUG (Chỉ Admin)</h5>";
                echo "<p style='margin:0;font-size:14px;'>";
                echo "• Đã hiển thị toàn bộ kết quả chi tiết phía trên<br>";
                echo "• Dữ liệu thực đã được MÃ HÓA và lưu vào database<br>";
                echo "• Sử dụng nút 'XÓA DỮ LIỆU DEBUG' để test lại";
                echo "</p>";
                echo "</div>";
            }
            
            echo "<div class='next-action'><a href='/dang-ky-tham-van' class='button'>👉 Đăng ký lịch tham vấn</a></div>";
            echo "</div>";
            
            return ob_get_clean();
        }
    }

    // Form làm test
    echo '<div class="dass21-form">';
    echo "<h3>📝 {$test->TenDayDu}</h3>";
    echo "<p class='test-description'><em>{$test->MoTa}</em></p>";
    echo "<p class='total-questions'>Tổng số câu: <strong>" . count($questions) . "</strong></p>";
    
    echo "<form method='POST' id='test-form'>";
    
    foreach ($questions as $q) {
        echo "<div class='question-item'>";
        echo "<p><strong>Câu {$q->ThuTu}:</strong> {$q->NoiDung}</p>";
        
        // SỬA QUAN TRỌNG: Sử dụng MaLoaiCauHoi thay vì MaLoaiCH
        $maLoaiCauHoi = $q->MaLoaiCauHoi ?? '';
        
        if (!empty($maLoaiCauHoi)) {
            // Lấy lựa chọn từ CSDL dựa trên MaLoaiCauHoi
            $choices = $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM {$wpdb->prefix}luachon WHERE MaLoaiCauHoi = %s ORDER BY ThuTu", $maLoaiCauHoi)
            );
        } else {
            $choices = [];
        }
        
        // Hiển thị lựa chọn
        if (!empty($choices)) {
            echo "<select name='answers[{$q->MaCH}]' required class='answer-select'>";
            echo "<option value=''>-- Chọn mức độ --</option>";
            
            foreach ($choices as $choice) {
                echo "<option value='{$choice->GiaTri}'>{$choice->GiaTri} - {$choice->NoiDung}</option>";
            }
            
            echo "</select>";
        } else {
            // Fallback nếu không tìm thấy lựa chọn
            echo "<select name='answers[{$q->MaCH}]' required class='answer-select'>";
            echo "<option value=''>-- Chọn mức độ --</option>";
            echo "<option value='0'>0 - Không đúng với tôi chút nào cả</option>";
            echo "<option value='1'>1 - Đúng với tôi phần nào, hoặc thỉnh thoảng mới đúng</option>";
            echo "<option value='2'>2 - Đúng với tôi phần nhiều, hoặc phần lớn thời gian là đúng</option>";
            echo "<option value='3'>3 - Hoàn toàn đúng với tôi, hoặc hầu hết thời gian là đúng</option>";
            echo "</select>";
        }
        echo "</div>";
    }
    
    echo "<div style='text-align:center; margin:20px 0;'>
            <button type='submit' class='button button-primary'>Nộp bài</button>
            <div class='progress-info' style='margin-top: 10px; font-size: 14px; color: #666;'>
                Đã trả lời: <span id='answered-count'>0</span>/" . count($questions) . " câu
            </div>
          </div>";
    echo "</form></div>";
    
    // JavaScript để validate và đếm câu đã trả lời
    ?>
    <script>
    jQuery(document).ready(function($) {
        // Đếm số câu đã trả lời
        function updateAnsweredCount() {
            var answered = $('select.answer-select').filter(function() {
                return $(this).val() !== '';
            }).length;
            $('#answered-count').text(answered);
        }
        
        // Cập nhật khi thay đổi lựa chọn
        $('select.answer-select').change(updateAnsweredCount);
        updateAnsweredCount(); // Khởi tạo ban đầu
        
        // Validate form
        $('form#test-form').on('submit', function(e) {
            var allAnswered = true;
            var firstEmpty = null;
            
            $('select.answer-select').each(function() {
                if ($(this).val() === '') {
                    allAnswered = false;
                    $(this).addClass('error');
                    if (!firstEmpty) firstEmpty = $(this);
                } else {
                    $(this).removeClass('error');
                }
            });
            
            if (!allAnswered) {
                e.preventDefault();
                alert('⚠️ Vui lòng trả lời tất cả các câu hỏi trước khi nộp bài!');
                if (firstEmpty) {
                    $('html, body').animate({
                        scrollTop: firstEmpty.offset().top - 100
                    }, 500);
                    firstEmpty.focus();
                }
            }
        });
    });
    </script>
    <style>
    .dass21-form { max-width: 800px; margin: 0 auto; }
    .question-item { 
        margin: 20px 0; 
        padding: 15px; 
        border: 1px solid #ddd; 
        border-radius: 5px; 
        background: #f9f9f9; 
    }
    .question-item p { margin: 0 0 10px 0; }
    select.answer-select { 
        width: 100%; 
        padding: 8px; 
        border: 1px solid #ccc; 
        border-radius: 4px; 
    }
    select.error { 
        border: 2px solid #dc3232; 
        background-color: #ffeaea; 
    }
    .test-description { color: #666; font-style: italic; }
    .total-questions { color: #0073aa; font-weight: bold; }
    .dass21-results { 
        text-align: center; 
        padding: 30px; 
        background: #f0f8f0; 
        border: 1px solid #7ad03a; 
        border-radius: 5px; 
    }
    .next-action { margin-top: 20px; }
    .button { 
        padding: 10px 20px; 
        background: #0073aa; 
        color: white; 
        text-decoration: none; 
        border-radius: 3px; 
        display: inline-block; 
    }
    .button:hover { background: #005a87; }
    .error-message { 
        background: #ffeaea; 
        border: 1px solid #dc3232; 
        padding: 15px; 
        border-radius: 5px; 
        margin: 20px 0; 
    }
    </style>
    <?php

    return ob_get_clean();
}
add_shortcode('lam_bai_test', 'shortcode_lam_bai_test');

// === Shortcode lịch sử ===
function shortcode_lich_su_test() {
    if (!is_user_logged_in()) {
        return "<p>⚠️ Bạn cần đăng nhập để xem kết quả.</p>";
    }

    global $wpdb;
    $wp_user_id = get_current_user_id();
    $user = get_userdata($wp_user_id);

    // Tìm MaSV từ bảng taikhoanlienket
    $maSV = $wpdb->get_var(
        $wpdb->prepare("SELECT MaSV FROM {$wpdb->prefix}taikhoanlienket WHERE WPUserID = %d", $wp_user_id)
    );
    if (!$maSV) {
     return "<p>❌ Tài khoản chưa liên kết với sinh viên. Vui lòng liên hệ admin.</p>";
    }

    $table_bt   = $wpdb->prefix . "baitest";
    $table_loai = $wpdb->prefix . "loaibaitest";

    $tests = $wpdb->get_results($wpdb->prepare(
        "SELECT bt.MaBT, bt.NgayLam, l.TenDayDu
         FROM {$table_bt} bt
         JOIN {$table_loai} l ON bt.MaLoai = l.MaLoai
         WHERE bt.MaSV = %d AND bt.TrangThai = 'completed'
         ORDER BY bt.NgayLam DESC",
        $maSV
    ));

    ob_start();
    echo "<div class='lich-su-test'>";
    echo "<h3>📊 Lịch sử làm bài test</h3>";
    if (empty($tests)) {
        echo "<p>⚠️ Bạn chưa có kết quả test nào.</p>";
    } else {
        echo "<table class='wp-list-table widefat striped'>";
        echo "<thead><tr><th>Ngày làm</th><th>Bài test</th><th>Kết quả</th></tr></thead><tbody>";
        foreach ($tests as $t) {
            echo "<tr>";
            echo "<td>" . esc_html($t->NgayLam) . "</td>";
            echo "<td>" . esc_html($t->TenDayDu) . "</td>";
            echo "<td><em>Kết quả đã được lưu (mã hoá)</em></td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
    }
    echo "</div>";
    return ob_get_clean();
}
add_shortcode('lich_su_test', 'shortcode_lich_su_test');