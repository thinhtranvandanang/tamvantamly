<?php
// Admin page: Import JSON Test
if (!function_exists('dass21_render_import_page')) {
    function dass21_render_import_page() {
        if (!current_user_can('manage_options')) {
            wp_die('Bạn không có quyền truy cập trang này.');
        }

        global $wpdb;

        if (isset($_POST['import_json'])) {
            // Verify nonce
            if (!isset($_POST['dass21_import_nonce']) || !wp_verify_nonce($_POST['dass21_import_nonce'], 'dass21_import_json')) {
                echo '<div class="notice notice-error"><p>❌ Nonce không hợp lệ. Hủy thao tác.</p></div>';
            } else {
                if (!isset($_FILES['json_file']) || $_FILES['json_file']['error'] !== UPLOAD_ERR_OK) {
                    echo '<div class="notice notice-error"><p>❌ Lỗi: Chưa chọn file hoặc upload thất bại.</p></div>';
                } else {
                    $uploaded_file = $_FILES['json_file']['tmp_name'];
                    $json_data = file_get_contents($uploaded_file);

                    // 🔧 Xử lý BOM UTF-8 (nếu có)
                    $json_data = preg_replace('/^\xEF\xBB\xBF/', '', $json_data);

                    echo '<div class="notice notice-info"><p>🔍 DEBUG: File uploaded - Kích thước: ' . strlen($json_data) . ' bytes</p></div>';

                    // 🔧 Decode JSON + debug lỗi
                    $data = json_decode($json_data, true);
                    if ($data === null) {
                        echo '<div class="notice notice-error"><p>❌ Lỗi JSON: ' . json_last_error_msg() . '</p></div>';
                        echo '<div class="notice notice-info"><p>🔍 DEBUG: JSON raw (first 500 chars): ' . substr($json_data, 0, 500) . '</p></div>';
                        return;
                    }

                    // DEBUG: Hiển thị cấu trúc JSON CHI TIẾT
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: CẤU TRÚC JSON CHI TIẾT</p></div>';
                    foreach ($data as $key => $value) {
                        if (is_array($value)) {
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: ' . $key . ': ' . count($value) . ' items</p></div>';
                            if ($key === 'loaicauhoi' && !empty($value)) {
                                foreach ($value as $i => $item) {
                                    echo '<div class="notice notice-info"><p>🔍 DEBUG: loaicauhoi[' . $i . '] - MaLoaiCauHoi: "' . ($item['MaLoaiCauHoi'] ?? 'NULL') . '", TenLoai: "' . ($item['TenLoai'] ?? 'NULL') . '", SoLuaChon: ' . ($item['SoLuaChon'] ?? 'NULL') . '</p></div>';
                                    if (isset($item['luachon']) && is_array($item['luachon'])) {
                                        echo '<div class="notice notice-info"><p>🔍 DEBUG: loaicauhoi[' . $i . '] có ' . count($item['luachon']) . ' lựa chọn</p></div>';
                                    }
                                }
                            }
                        } else {
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: ' . $key . ': ' . (is_string($value) ? $value : json_encode($value)) . '</p></div>';
                        }
                    }

                    // --- Table names with prefix ---
                    $table_loai  = $wpdb->prefix . "loaibaitest";
                    $table_ch    = $wpdb->prefix . "cauhoi";
                    $table_tp    = $wpdb->prefix . "thanhphandiem";
                    $table_md    = $wpdb->prefix . "mucdophanloai";
                    $table_thang = $wpdb->prefix . "thangdiem";
                    $table_loai_ch = $wpdb->prefix . "loaicauhoi";
                    $table_lc    = $wpdb->prefix . "luachon";

                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Table names - ' . implode(', ', [$table_loai, $table_ch, $table_tp, $table_md, $table_thang, $table_loai_ch, $table_lc]) . '</p></div>';

                    // --- KIỂM TRA CẤU TRÚC BẢNG LUACHON ---
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Kiểm tra cấu trúc bảng wp_luachon</p></div>';
                    $table_structure = $wpdb->get_results("DESCRIBE {$table_lc}");
                    foreach ($table_structure as $column) {
                        echo '<div class="notice notice-info"><p>🔍 DEBUG: ' . $column->Field . ' - ' . $column->Type . ' - ' . $column->Null . '</p></div>';
                    }

                    // --- 1. Đọc loaibaitest ---
                    $test_raw = $data['loaibaitest'] ?? $data['Loaibaitest'] ?? null;
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: test_raw type: ' . gettype($test_raw) . '</p></div>';
                    
                    if (is_array($test_raw) && isset($test_raw[0])) {
                        $test = $test_raw[0];
                        echo '<div class="notice notice-info"><p>🔍 DEBUG: Lấy test từ mảng index 0</p></div>';
                    } else {
                        $test = $test_raw;
                        echo '<div class="notice notice-info"><p>🔍 DEBUG: Lấy test trực tiếp</p></div>';
                    }

                    if (empty($test) || !is_array($test)) {
                        echo '<div class="notice notice-error"><p>❌ JSON thiếu object <strong>loaibaitest</strong>.</p></div>';
                        echo '<div class="notice notice-info"><p>🔍 DEBUG: test = ' . var_export($test, true) . '</p></div>';
                        return;
                    }

                    $ten_loai = sanitize_text_field($test['TenLoai'] ?? $test['tenloai'] ?? '');
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: ten_loai = "' . $ten_loai . '"</p></div>';
                    
                    if (empty($ten_loai)) {
                        echo '<div class="notice notice-error"><p>❌ Thiếu TenLoai trong loaibaitest.</p></div>';
                        return;
                    }

                    // --- Check duplicate ---
                    $exists = $wpdb->get_var($wpdb->prepare(
                        "SELECT MaLoai FROM {$table_loai} WHERE TenLoai = %s",
                        $ten_loai
                    ));
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Check duplicate - exists = ' . var_export($exists, true) . '</p></div>';
                    
                    if ($exists) {
                        echo '<div class="notice notice-warning"><p>⚠️ Bài test <strong>' . esc_html($ten_loai) . '</strong> đã tồn tại (MaLoai = ' . esc_html($exists) . '). Import bị bỏ qua.</p></div>';
                        return;
                    }

                    // --- Insert LoaiBaiTest ---
                    $loai_cham_raw = $test['LoaiCham'] ?? $test['loaicham'] ?? 'tong_the';
                    $loai_cham = in_array($loai_cham_raw, ['tong_the', 'thanh_phan']) ? $loai_cham_raw : 'tong_the';

                    $insert_loai = [
                        'TenLoai'   => $ten_loai,
                        'TenDayDu'  => sanitize_text_field($test['TenDayDu'] ?? $ten_loai),
                        'MoTa'      => sanitize_textarea_field($test['MoTa'] ?? ''),
                        'SoCauHoi'  => intval($test['SoCauHoi'] ?? 0),
                        'CachTinhDiem' => sanitize_textarea_field(json_encode($test['CachTinhDiem'] ?? [], JSON_UNESCAPED_UNICODE)),
                        'TrangThai' => sanitize_text_field($test['TrangThai'] ?? 'active'),
                        'LoaiCham'  => $loai_cham
                    ];

                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert LoaiBaiTest data = ' . json_encode($insert_loai, JSON_UNESCAPED_UNICODE) . '</p></div>';

                    $res = $wpdb->insert($table_loai, $insert_loai);
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert LoaiBaiTest result = ' . var_export($res, true) . '</p></div>';
                    
                    if ($res === false) {
                        echo '<div class="notice notice-error"><p>❌ Lỗi INSERT vào bảng ' . esc_html($table_loai) . '.<br>Last error: ' . esc_html($wpdb->last_error) . '</p></div>';
                        return;
                    }

                    $maLoai = $wpdb->insert_id;
                    echo '<div class="notice notice-success"><p>✅ Đã thêm LoaiBaiTest <strong>' . esc_html($ten_loai) . '</strong> (MaLoai = ' . esc_html($maLoai) . ').</p></div>';
                    echo '<div class="notice notice-info"><p>ℹ️ Loại chấm điểm: <strong>' . esc_html($loai_cham) . '</strong></p></div>';

                    // --- 2. Import LoaiCauHoi & LuaChon ---
                    $loai_cauhoi_list = $data['loaicauhoi'] ?? $data['Loaicauhoi'] ?? [];
                    $imported_loai_cauhoi = [];

                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Tìm thấy ' . count($loai_cauhoi_list) . ' loại câu hỏi trong JSON</p></div>';

                    if (is_array($loai_cauhoi_list) && !empty($loai_cauhoi_list)) {
                        foreach ($loai_cauhoi_list as $index => $loai_ch) {
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: ===== XỬ LÝ LOAI CAU HOI INDEX ' . $index . ' =====</p></div>';
                            
                            if (empty($loai_ch['TenLoai']) || empty($loai_ch['MaLoaiCauHoi'])) {
                                echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua loaicauhoi index ' . $index . ': Thiếu TenLoai hoặc MaLoaiCauHoi</p></div>';
                                echo '<div class="notice notice-info"><p>🔍 DEBUG: TenLoai = "' . ($loai_ch['TenLoai'] ?? 'NULL') . '", MaLoaiCauHoi = "' . ($loai_ch['MaLoaiCauHoi'] ?? 'NULL') . '"</p></div>';
                                continue;
                            }

                            $maLoaiCauHoi_string = sanitize_text_field($loai_ch['MaLoaiCauHoi']);
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: MaLoaiCauHoi string = "' . $maLoaiCauHoi_string . '"</p></div>';
                            
                            // Kiểm tra trùng MaLoaiCauHoi trong CSDL
                            $exists_loai_ch = $wpdb->get_var($wpdb->prepare(
                                "SELECT MaLoaiCauHoi FROM {$table_loai_ch} WHERE MaLoaiCauHoi = %s",
                                $maLoaiCauHoi_string
                            ));
                            
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Check duplicate MaLoaiCauHoi = ' . var_export($exists_loai_ch, true) . '</p></div>';
                            
                            if ($exists_loai_ch) {
                                echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua loaicauhoi trùng: ' . esc_html($maLoaiCauHoi_string) . ' (đã tồn tại trong CSDL)</p></div>';
                                $imported_loai_cauhoi[] = $maLoaiCauHoi_string;
                                continue;
                            }

                            // INSERT LOẠI CÂU HỎI
                            $insert_loai_ch_data = [
                                'MaLoaiCauHoi' => $maLoaiCauHoi_string,
                                'TenLoai' => sanitize_text_field($loai_ch['TenLoai']),
                                'MoTa' => sanitize_textarea_field($loai_ch['MoTa'] ?? ''),
                                'SoLuaChon' => intval($loai_ch['SoLuaChon'] ?? 0),
                                'TrangThai' => sanitize_text_field($loai_ch['TrangThai'] ?? 'active')
                            ];
                            
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert LoaiCauHoi data = ' . json_encode($insert_loai_ch_data, JSON_UNESCAPED_UNICODE) . '</p></div>';
                            
                            $res_loai_ch = $wpdb->insert($table_loai_ch, $insert_loai_ch_data);
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert LoaiCauHoi result = ' . var_export($res_loai_ch, true) . '</p></div>';
                            
                            if ($res_loai_ch === false) {
                                echo '<div class="notice notice-error"><p>❌ Lỗi INSERT LoaiCauHoi ' . esc_html($loai_ch['TenLoai']) . ': ' . esc_html($wpdb->last_error) . '</p></div>';
                                continue;
                            }
                            
                            $imported_loai_cauhoi[] = $maLoaiCauHoi_string;
                            
                            echo '<div class="notice notice-success"><p>✅ Đã thêm LoaiCauHoi: ' . esc_html($loai_ch['TenLoai']) . ' (MaLoaiCauHoi = ' . $maLoaiCauHoi_string . ')</p></div>';

                            // ==================== 🟡 DEBUG CỰC KỲ CHI TIẾT PHẦN LỰA CHỌN ====================
                            $lua_chon_list = $loai_ch['luachon'] ?? $loai_ch['LuaChon'] ?? [];

                            echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: ===== BẮT ĐẦU XỬ LÝ LỰA CHỌN =====</p></div>';
                            echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: MaLoaiCauHoi HIỆN TẠI = "' . $maLoaiCauHoi_string . '"</p></div>';
                            echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: Số lượng lựa chọn = ' . count($lua_chon_list) . '</p></div>';
                            echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: Dữ liệu lua_chon_list = ' . json_encode($lua_chon_list, JSON_UNESCAPED_UNICODE) . '</p></div>';

                            if (is_array($lua_chon_list) && !empty($lua_chon_list)) {
                                $count_lc = 0;
                                $error_lc = 0;
                                
                                foreach ($lua_chon_list as $lc_index => $lc) {
                                    echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: ----- XỬ LÝ LỰA CHỌN ' . ($lc_index + 1) . ' -----</p></div>';
                                    echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: Nội dung: "' . ($lc['NoiDung'] ?? 'NULL') . '"</p></div>';
                                    echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: MaLoaiCauHoi HIỆN TẠI = "' . $maLoaiCauHoi_string . '"</p></div>';
                                    
                                    if (empty($lc['NoiDung'])) {
                                        $error_lc++;
                                        echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua lựa chọn ' . ($lc_index + 1) . ': Thiếu NoiDung</p></div>';
                                        continue;
                                    }
                                    
                                    // 🔍 KIỂM TRA KIỂU DỮ LIỆU TRƯỚC KHI INSERT
                                    if (!is_string($maLoaiCauHoi_string)) {
                                        echo '<div class="notice notice-error"><p>❌ LỖI CRITICAL: MaLoaiCauHoi không phải string: ' . gettype($maLoaiCauHoi_string) . '</p></div>';
                                        $error_lc++;
                                        continue;
                                    }

                                    // CHUẨN BỊ DỮ LIỆU INSERT - QUAN TRỌNG: DÙNG BIẾN $maLoaiCauHoi_string
                                    $insert_lc_data = [
                                        'MaLoaiCauHoi' => $maLoaiCauHoi_string,
                                        'NoiDung' => sanitize_text_field($lc['NoiDung']),
                                        'GiaTri' => intval($lc['GiaTri'] ?? 0),
                                        'ThuTu' => intval($lc['ThuTu'] ?? 1),
                                        'MauSac' => sanitize_text_field($lc['MauSac'] ?? '#6c757d')
                                    ];
                                    
                                    echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: Data insert = ' . json_encode($insert_lc_data, JSON_UNESCAPED_UNICODE) . '</p></div>';
                                    
                                    // THỰC HIỆN INSERT
                                    $res_lc = $wpdb->insert($table_lc, $insert_lc_data);
                                    echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: Insert result = ' . var_export($res_lc, true) . '</p></div>';
                                    echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: Last error = ' . $wpdb->last_error . '</p></div>';
                                    
                                    if ($res_lc !== false) {
                                        $count_lc++;
                                        $last_id = $wpdb->insert_id;
                                        echo '<div class="notice notice-success"><p>↳ ✅ Đã thêm lựa chọn: ' . esc_html($lc['NoiDung']) . ' (MaLuaChon: ' . $last_id . ', MaLoaiCauHoi: ' . $maLoaiCauHoi_string . ')</p></div>';
                                        
                                        // DEBUG: KIỂM TRA NGAY TRONG DATABASE
                                        $check_lc = $wpdb->get_row($wpdb->prepare(
                                            "SELECT * FROM {$table_lc} WHERE MaLuaChon = %d", 
                                            $last_id
                                        ));
                                        if ($check_lc) {
                                            echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: Kiểm tra DB - MaLuaChon: ' . $check_lc->MaLuaChon . ', MaLoaiCauHoi: "' . $check_lc->MaLoaiCauHoi . '", NoiDung: "' . $check_lc->NoiDung . '"</p></div>';
                                            
                                            // KIỂM TRA KIỂU DỮ LIỆU TRONG DB
                                            if ($check_lc->MaLoaiCauHoi === '0') {
                                                echo '<div class="notice notice-error"><p>❌ LỖI CRITICAL: MaLoaiCauHoi trong DB = "0" thay vì "' . $maLoaiCauHoi_string . '" - CÓ THỂ DO KIỂU DỮ LIỆU CỘT</p></div>';
                                            }
                                        } else {
                                            echo '<div class="notice notice-warning"><p>🔍 DEBUG LUACHON: Không tìm thấy bản ghi vừa insert!</p></div>';
                                        }
                                    } else {
                                        $error_lc++;
                                        echo '<div class="notice notice-error"><p>↳ ❌ Lỗi thêm lựa chọn: ' . esc_html($lc['NoiDung']) . ' - ' . esc_html($wpdb->last_error) . '</p></div>';
                                    }
                                }
                                
                                echo '<div class="notice notice-success"><p>↳ Đã thêm ' . $count_lc . ' lựa chọn cho loại câu hỏi ' . $maLoaiCauHoi_string . '.</p></div>';
                                if ($error_lc > 0) {
                                    echo '<div class="notice notice-warning"><p>↳ Có ' . $error_lc . ' lựa chọn bị lỗi khi thêm.</p></div>';
                                }
                            } else {
                                echo '<div class="notice notice-warning"><p>↳ Không có lựa chọn nào cho loại câu hỏi ' . $maLoaiCauHoi_string . '.</p></div>';
                            }
                            
                            echo '<div class="notice notice-info"><p>🔍 DEBUG LUACHON: ===== KẾT THÚC XỬ LÝ LỰA CHỌN =====</p></div>';
                        }
                    } else {
                        echo '<div class="notice notice-warning"><p>⚠️ JSON không có dữ liệu loaicauhoi hoặc mảng rỗng.</p></div>';
                    }

                    // Debug imported_loai_cauhoi
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Danh sách MaLoaiCauHoi đã import = ' . implode(', ', $imported_loai_cauhoi) . '</p></div>';

                    // --- 3. Import ThangDiem ---
                    $thang_list = $data['thangdiem'] ?? $data['ThangDiem'] ?? [];
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Tìm thấy ' . count($thang_list) . ' thang điểm trong JSON</p></div>';

                    if (is_array($thang_list) && !empty($thang_list)) {
                        $count_thang = 0;
                        $error_thang = 0;
                        foreach ($thang_list as $thang_index => $thang) {
                            $diem_min = $thang['DiemToiThieu'] ?? $thang['GiaTriMin'] ?? 0;
                            $diem_max = $thang['DiemToiDa'] ?? $thang['GiaTriMax'] ?? 100;
                            
                            if (!isset($diem_min) || !isset($diem_max)) {
                                $error_thang++;
                                echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua thang điểm index ' . $thang_index . ': Thiếu DiemToiThieu hoặc DiemToiDa</p></div>';
                                continue;
                            }
                            
                            $insert_thang_data = [
                                'MaLoai' => $maLoai,
                                'GiaTriMin' => intval($diem_min),
                                'GiaTriMax' => intval($diem_max),
                                'NhanGiaTriMin' => sanitize_text_field($thang['NhanGiaTriMin'] ?? $thang['MucDo'] ?? ''),
                                'NhanGiaTriMax' => sanitize_text_field($thang['NhanGiaTriMax'] ?? $thang['MucDo'] ?? ''),
                                'MoTaThangDiem' => sanitize_textarea_field($thang['MoTaThangDiem'] ?? $thang['MoTa'] ?? '')
                            ];
                            
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert ThangDiem - ' . json_encode($insert_thang_data) . '</p></div>';
                            
                            $res_thang = $wpdb->insert($table_thang, $insert_thang_data);
                            
                            if ($res_thang !== false) {
                                $count_thang++;
                                echo '<div class="notice notice-success"><p>✅ Đã thêm thang điểm: ' . $diem_min . ' - ' . $diem_max . '</p></div>';
                            } else {
                                $error_thang++;
                                echo '<div class="notice notice-error"><p>❌ Lỗi thêm thang điểm: ' . esc_html($wpdb->last_error) . '</p></div>';
                            }
                        }
                        if ($count_thang > 0) {
                            echo '<div class="notice notice-success"><p>✅ Đã thêm ' . $count_thang . ' thang điểm.</p></div>';
                        }
                        if ($error_thang > 0) {
                            echo '<div class="notice notice-warning"><p>⚠️ Có ' . $error_thang . ' thang điểm bị lỗi khi thêm.</p></div>';
                        }
                    } else {
                        echo '<div class="notice notice-info"><p>ℹ️ Không có dữ liệu thangdiem để import.</p></div>';
                    }

                    // --- 4. Import ThanhPhanDiem + MucDo ---
                    $tp_list = $data['thanhphandiem'] ?? $data['ThanhPhanDiem'] ?? [];
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Tìm thấy ' . count($tp_list) . ' thành phần điểm trong JSON</p></div>';

                    if (is_array($tp_list) && !empty($tp_list)) {
                        $count_tp = 0;
                        $error_tp = 0;
                        foreach ($tp_list as $tp_index => $tp) {
                            if (empty($tp['TenThanhPhan'])) {
                                $error_tp++;
                                echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua thành phần điểm index ' . $tp_index . ': Thiếu TenThanhPhan</p></div>';
                                continue;
                            }

                            $loai_thanh_phan = 'base';
                            if (isset($tp['LoaiThanhPhan']) && in_array($tp['LoaiThanhPhan'], ['base', 'composite'])) {
                                $loai_thanh_phan = $tp['LoaiThanhPhan'];
                            }

                            $insert_tp_data = [
                                'MaLoai' => $maLoai,
                                'LoaiThanhPhan' => $loai_thanh_phan,
                                'TenThanhPhan' => sanitize_text_field($tp['TenThanhPhan']),
                                'KyHieu' => sanitize_text_field($tp['KyHieu'] ?? $tp['MaThanhPhan'] ?? ''),
                                'ThuTu' => intval($tp['ThuTu'] ?? 1),
                                'CongThucTinh' => sanitize_textarea_field($tp['CongThucTinh'] ?? $tp['CongThuc'] ?? ''),
                                'MoTa' => sanitize_textarea_field($tp['MoTa'] ?? '')
                            ];
                            
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert ThanhPhanDiem - ' . json_encode($insert_tp_data) . '</p></div>';
                            
                            $res_tp = $wpdb->insert($table_tp, $insert_tp_data);
                            
                            if ($res_tp === false) {
                                echo '<div class="notice notice-error"><p>❌ Lỗi INSERT ThanhPhanDiem: ' . esc_html($tp['TenThanhPhan']) . ' - ' . esc_html($wpdb->last_error) . '</p></div>';
                                $error_tp++;
                                continue;
                            }
                            
                            $maTP = $wpdb->insert_id;
                            $count_tp++;
                            echo '<div class="notice notice-success"><p>✅ Đã thêm ThanhPhanDiem: ' . esc_html($tp['TenThanhPhan']) . ' (Loại: ' . $loai_thanh_phan . ')</p></div>';

                            $md_list = $tp['mucdophanloai'] ?? $tp['MucDo'] ?? [];
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Tìm thấy ' . count($md_list) . ' mức độ phân loại cho ' . $tp['TenThanhPhan'] . '</p></div>';
                            
                            if (is_array($md_list) && !empty($md_list)) {
                                $added = 0;
                                $error_md = 0;
                                foreach ($md_list as $md_index => $md) {
                                    $ten_muc_do = $md['TenMucDo'] ?? $md['MucDo'] ?? '';
                                    $diem_tu = $md['DiemTu'] ?? $md['DiemToiThieu'] ?? 0;
                                    $diem_den = $md['DiemDen'] ?? $md['DiemToiDa'] ?? 0;
                                    
                                    if (empty($ten_muc_do) || !isset($diem_tu) || !isset($diem_den)) {
                                        $error_md++;
                                        echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua mức độ phân loại index ' . $md_index . ': Thiếu dữ liệu</p></div>';
                                        continue;
                                    }
                                    
                                    $insert_md_data = [
                                        'MaThanhPhan' => $maTP,
                                        'TenMucDo' => sanitize_text_field($ten_muc_do),
                                        'DiemTu' => intval($diem_tu),
                                        'DiemDen' => intval($diem_den),
                                        'MauSac' => sanitize_text_field($md['MauSac'] ?? '#6c757d'),
                                        'ThuTu' => intval($md['ThuTu'] ?? 1),
                                        'GhiChu' => sanitize_textarea_field($md['GhiChu'] ?? $md['MoTa'] ?? '')
                                    ];
                                    
                                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert MucDoPhanLoai - ' . json_encode($insert_md_data) . '</p></div>';
                                    
                                    $res_md = $wpdb->insert($table_md, $insert_md_data);
                                    if ($res_md !== false) {
                                        $added++;
                                        echo '<div class="notice notice-success"><p>↳ ✅ Đã thêm mức độ: ' . esc_html($ten_muc_do) . ' (' . $diem_tu . '-' . $diem_den . ')</p></div>';
                                    } else {
                                        $error_md++;
                                        echo '<div class="notice notice-error"><p>↳ ❌ Lỗi thêm mức độ: ' . esc_html($ten_muc_do) . ' - ' . esc_html($wpdb->last_error) . '</p></div>';
                                    }
                                }
                                if ($added > 0) {
                                    echo '<div class="notice notice-success"><p>↳ Đã thêm ' . $added . ' mức độ phân loại cho ' . esc_html($tp['TenThanhPhan']) . '.</p></div>';
                                }
                                if ($error_md > 0) {
                                    echo '<div class="notice notice-warning"><p>↳ Có ' . $error_md . ' mức độ phân loại bị lỗi cho ' . esc_html($tp['TenThanhPhan']) . '.</p></div>';
                                }
                            } else {
                                echo '<div class="notice notice-warning"><p>↳ Không có mức độ phân loại nào cho ' . esc_html($tp['TenThanhPhan']) . '.</p></div>';
                            }
                        }
                        if ($count_tp > 0) {
                            echo '<div class="notice notice-success"><p>✅ Đã thêm ' . $count_tp . ' thành phần điểm.</p></div>';
                        }
                        if ($error_tp > 0) {
                            echo '<div class="notice notice-warning"><p>⚠️ Có ' . $error_tp . ' thành phần điểm bị lỗi khi thêm.</p></div>';
                        }
                    } else {
                        echo '<div class="notice notice-info"><p>ℹ️ Không có dữ liệu thanhphandiem để import.</p></div>';
                    }

                    // --- 5. Import CauHoi ---
                    $ch_list = $data['cauhoi'] ?? $data['CauHoi'] ?? [];
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Tìm thấy ' . count($ch_list) . ' câu hỏi trong JSON</p></div>';

                    if (is_array($ch_list) && !empty($ch_list)) {
                        $count_success = 0;
                        $error_ch = 0;
                        foreach ($ch_list as $ch_index => $ch) {
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Xử lý câu hỏi index ' . $ch_index . '</p></div>';
                            
                            if (empty($ch['NoiDung']) || !isset($ch['ThuTu'])) {
                                $error_ch++;
                                echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua câu hỏi index ' . $ch_index . ': Thiếu NoiDung hoặc ThuTu</p></div>';
                                continue;
                            }
                            
                            $maLoaiCauHoi_string = sanitize_text_field($ch['MaLoaiCauHoi'] ?? '');
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: MaLoaiCauHoi từ câu hỏi = "' . $maLoaiCauHoi_string . '"</p></div>';
                            
                            if (empty($maLoaiCauHoi_string)) {
                                echo '<div class="notice notice-error"><p>❌ Câu hỏi ' . $ch['ThuTu'] . ': Thiếu MaLoaiCauHoi</p></div>';
                                $error_ch++;
                                continue;
                            }
                            
                            // Kiểm tra xem MaLoaiCauHoi đã được import chưa
                            if (!in_array($maLoaiCauHoi_string, $imported_loai_cauhoi)) {
                                echo '<div class="notice notice-error"><p>❌ Câu hỏi ' . $ch['ThuTu'] . ': MaLoaiCauHoi "' . $maLoaiCauHoi_string . '" chưa được định nghĩa trong loaicauhoi</p></div>';
                                $error_ch++;
                                continue;
                            }

                            $insert_ch_data = [
                                'MaLoai' => $maLoai,
                                'MaLoaiCauHoi' => $maLoaiCauHoi_string,
                                'NoiDung' => sanitize_textarea_field($ch['NoiDung']),
                                'ThuTu' => intval($ch['ThuTu']),
                                'NhomCauHoi' => sanitize_text_field($ch['NhomCauHoi'] ?? $ch['Nhom'] ?? ''),
                                'LoaiCauHoi' => sanitize_text_field($ch['LoaiCauHoi'] ?? 'normal'),
                                'GhiChu' => sanitize_textarea_field($ch['GhiChu'] ?? '')
                            ];
                            
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert CauHoi data = ' . json_encode($insert_ch_data, JSON_UNESCAPED_UNICODE) . '</p></div>';
                            
                            $res_ch = $wpdb->insert($table_ch, $insert_ch_data);
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: Insert CauHoi result = ' . var_export($res_ch, true) . '</p></div>';
                            
                            if ($res_ch !== false) {
                                $count_success++;
                                $last_ch_id = $wpdb->insert_id;
                                echo '<div class="notice notice-success"><p>✅ Đã thêm câu hỏi ' . $ch['ThuTu'] . ': ' . esc_html(substr($ch['NoiDung'], 0, 50)) . '... (MaCH: ' . $last_ch_id . ', MaLoaiCauHoi: ' . $maLoaiCauHoi_string . ')</p></div>';
                            } else {
                                $error_ch++;
                                echo '<div class="notice notice-error"><p>❌ Lỗi INSERT câu hỏi ' . $ch['ThuTu'] . ': ' . esc_html($wpdb->last_error) . '</p></div>';
                            }
                        }
                        echo '<div class="notice notice-success"><p>✅ Đã thêm ' . $count_success . ' câu hỏi.</p></div>';
                        if ($error_ch > 0) {
                            echo '<div class="notice notice-warning"><p>⚠️ Có ' . $error_ch . ' câu hỏi bị lỗi khi thêm.</p></div>';
                        }
                    } else {
                        echo '<div class="notice notice-info"><p>ℹ️ Không có dữ liệu cauhoi để import.</p></div>';
                    }

                    // --- FINAL CHECK ---
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: ===== KIỂM TRA CUỐI CÙNG =====</p></div>';
                    
                    // Kiểm tra số lượng bản ghi
                    $counts = [
                        'loaibaitest' => $wpdb->get_var("SELECT COUNT(*) FROM {$table_loai} WHERE MaLoai = {$maLoai}"),
                        'loaicauhoi' => $wpdb->get_var("SELECT COUNT(*) FROM {$table_loai_ch} WHERE MaLoaiCauHoi IN ('" . implode("','", $imported_loai_cauhoi) . "')"),
                        'luachon' => $wpdb->get_var("SELECT COUNT(*) FROM {$table_lc} WHERE MaLoaiCauHoi IN ('" . implode("','", $imported_loai_cauhoi) . "')"),
                        'cauhoi' => $wpdb->get_var("SELECT COUNT(*) FROM {$table_ch} WHERE MaLoai = {$maLoai}")
                    ];
                    
                    echo '<div class="notice notice-info"><p>🔍 DEBUG: Tổng kết số lượng = ' . json_encode($counts) . '</p></div>';

                    // Kiểm tra chi tiết lựa chọn
                    if (!empty($imported_loai_cauhoi)) {
                        foreach ($imported_loai_cauhoi as $mlch) {
                            $lc_count = $wpdb->get_var($wpdb->prepare(
                                "SELECT COUNT(*) FROM {$table_lc} WHERE MaLoaiCauHoi = %s",
                                $mlch
                            ));
                            echo '<div class="notice notice-info"><p>🔍 DEBUG: MaLoaiCauHoi "' . $mlch . '" có ' . $lc_count . ' lựa chọn</p></div>';
                            
                            $lc_details = $wpdb->get_results($wpdb->prepare(
                                "SELECT MaLuaChon, NoiDung, MaLoaiCauHoi FROM {$table_lc} WHERE MaLoaiCauHoi = %s ORDER BY ThuTu",
                                $mlch
                            ));
                            foreach ($lc_details as $lc) {
                                echo '<div class="notice notice-info"><p>🔍 DEBUG: - LuaChon ' . $lc->MaLuaChon . ': "' . $lc->NoiDung . '" (MaLoaiCauHoi: "' . $lc->MaLoaiCauHoi . '")</p></div>';
                            }
                        }
                    }

                    echo '<div class="notice notice-success"><p>🎉 Import hoàn tất! MaLoai = ' . $maLoai . '</p></div>';
                }
            }
        }

        // --- Form Upload ---
        ?>
        <div class="wrap">
            <h2>📥 Import Bài Test Tâm Lý</h2>
            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('dass21_import_json','dass21_import_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th><label for="json_file">Chọn file JSON:</label></th>
                        <td>
                            <input type="file" name="json_file" id="json_file" accept=".json" required>
                            <p class="description">Chọn file JSON chứa dữ liệu bài test.</p>
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <input type="submit" name="import_json" class="button button-primary" value="Import JSON">
                </p>
            </form>
        </div>
        <?php
    }
}
?>