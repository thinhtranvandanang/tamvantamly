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

                    // 🔧 Decode JSON + debug lỗi
                    $data = json_decode($json_data, true);
                    if ($data === null) {
                        echo '<div class="notice notice-error"><p>❌ Lỗi JSON: ' . json_last_error_msg() . '</p></div>';
                        return;
                    }

                    // --- Table names with prefix ---
                    $table_loai  = $wpdb->prefix . "loaibaitest";
                    $table_ch    = $wpdb->prefix . "cauhoi";
                    $table_tp    = $wpdb->prefix . "thanhphandiem";
                    $table_md    = $wpdb->prefix . "mucdophanloai";
                    $table_thang = $wpdb->prefix . "thangdiem";
                    $table_loai_ch = $wpdb->prefix . "loaicauhoi";
                    $table_lc    = $wpdb->prefix . "luachon";

                    // --- 1. Đọc loaibaitest (có thể là object hoặc array) ---
                    $test_raw = $data['loaibaitest'] ?? $data['Loaibaitest'] ?? null;
                    if (is_array($test_raw) && isset($test_raw[0])) {
                        $test = $test_raw[0]; // nếu là mảng, lấy phần tử đầu tiên
                    } else {
                        $test = $test_raw;
                    }

                    if (empty($test) || !is_array($test)) {
                        echo '<div class="notice notice-error"><p>❌ JSON thiếu object <strong>loaibaitest</strong>.</p></div>';
                        return;
                    }

                    $ten_loai = sanitize_text_field($test['TenLoai'] ?? $test['tenloai'] ?? '');
                    if (empty($ten_loai)) {
                        echo '<div class="notice notice-error"><p>❌ Thiếu TenLoai trong loaibaitest.</p></div>';
                        return;
                    }

                    // --- Check duplicate ---
                    $exists = $wpdb->get_var($wpdb->prepare(
                        "SELECT MaLoai FROM {$table_loai} WHERE TenLoai = %s",
                        $ten_loai
                    ));
                    if ($exists) {
                        echo '<div class="notice notice-warning"><p>⚠️ Bài test <strong>' . esc_html($ten_loai) . '</strong> đã tồn tại (MaLoai = ' . esc_html($exists) . '). Import bị bỏ qua.</p></div>';
                        return;
                    }

                    // --- Insert LoaiBaiTest ---
                    $loai_cham_raw = $test['LoaiCham'] ?? $test['loaicham'] ?? 'tong_the';
                    
                    $loai_cham = in_array($loai_cham_raw, ['tong_the', 'thanh_phan']) 
                        ? $loai_cham_raw 
                        : 'tong_the';

                    $insert_loai = [
                        'TenLoai'   => $ten_loai,
                        'TenDayDu'  => sanitize_text_field($test['TenDayDu'] ?? $ten_loai),
                        'MoTa'      => sanitize_textarea_field($test['MoTa'] ?? ''),
                        'SoCauHoi'  => intval($test['SoCauHoi'] ?? 0),
                        'CachTinhDiem' => sanitize_textarea_field(json_encode($test['CachTinhDiem'] ?? [], JSON_UNESCAPED_UNICODE)),
                        'TrangThai' => sanitize_text_field($test['TrangThai'] ?? 'active'),
                        'LoaiCham'  => $loai_cham
                    ];

                    $res = $wpdb->insert($table_loai, $insert_loai);
                    if ($res === false) {
                        echo '<div class="notice notice-error"><p>❌ Lỗi INSERT vào bảng ' . esc_html($table_loai) . '.<br>Last error: ' . esc_html($wpdb->last_error) . '</p></div>';
                        return;
                    }

                    $maLoai = $wpdb->insert_id;
                    echo '<div class="notice notice-success"><p>✅ Đã thêm LoaiBaiTest <strong>' . esc_html($ten_loai) . '</strong> (MaLoai = ' . esc_html($maLoai) . ').</p></div>';
                    echo '<div class="notice notice-info"><p>ℹ️ Loại chấm điểm: <strong>' . esc_html($loai_cham) . '</strong></p></div>';

                    // --- 2. Import LoaiCauHoi & LuaChon ---
                    $loai_cauhoi_list = $data['loaicauhoi'] ?? $data['Loaicauhoi'] ?? [];
                    $imported_loai_cauhoi = []; // Lưu các MaLoaiCauHoi đã import

                    if (is_array($loai_cauhoi_list) && !empty($loai_cauhoi_list)) {
                        foreach ($loai_cauhoi_list as $loai_ch) {
                            if (empty($loai_ch['TenLoai']) || empty($loai_ch['MaLoaiCauHoi'])) {
                                echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua loaicauhoi: Thiếu TenLoai hoặc MaLoaiCauHoi</p></div>';
                                continue;
                            }

                            $maLoaiCauHoi_string = sanitize_text_field($loai_ch['MaLoaiCauHoi']);
                            
                            // Kiểm tra trùng MaLoaiCauHoi trong CSDL
                            $exists_loai_ch = $wpdb->get_var($wpdb->prepare(
                                "SELECT MaLoaiCauHoi FROM {$table_loai_ch} WHERE MaLoaiCauHoi = %s",
                                $maLoaiCauHoi_string
                            ));
                            
                            if ($exists_loai_ch) {
                                echo '<div class="notice notice-warning"><p>⚠️ Bỏ qua loaicauhoi trùng: ' . esc_html($maLoaiCauHoi_string) . ' (đã tồn tại trong CSDL)</p></div>';
                                $imported_loai_cauhoi[] = $maLoaiCauHoi_string; // Vẫn thêm vào danh sách để câu hỏi có thể tham chiếu
                                continue;
                            }

                            // 🟡 INSERT LOẠI CÂU HỎI - PHÙ HỢP VỚI CẤU TRÚC BẢNG
                            $res_loai_ch = $wpdb->insert($table_loai_ch, [
                                'MaLoaiCauHoi' => $maLoaiCauHoi_string,
                                'TenLoai' => sanitize_text_field($loai_ch['TenLoai']),
                                'MoTa' => sanitize_textarea_field($loai_ch['MoTa'] ?? ''),
                                'SoLuaChon' => intval($loai_ch['SoLuaChon'] ?? 0),
                                'TrangThai' => sanitize_text_field($loai_ch['TrangThai'] ?? 'active')
                            ]);
                            
                            if ($res_loai_ch === false) {
                                echo '<div class="notice notice-error"><p>❌ Lỗi INSERT LoaiCauHoi ' . esc_html($loai_ch['TenLoai']) . ': ' . esc_html($wpdb->last_error) . '</p></div>';
                                continue;
                            }
                            
                            $imported_loai_cauhoi[] = $maLoaiCauHoi_string;
                            
                            echo '<div class="notice notice-success"><p>✅ Đã thêm LoaiCauHoi: ' . esc_html($loai_ch['TenLoai']) . ' (MaLoaiCauHoi = ' . $maLoaiCauHoi_string . ')</p></div>';

                            // 🟡 INSERT LỰA CHỌN
                            $lua_chon_list = $loai_ch['luachon'] ?? $loai_ch['LuaChon'] ?? [];
                            if (is_array($lua_chon_list) && !empty($lua_chon_list)) {
                                $count_lc = 0;
                                $error_lc = 0;
                                foreach ($lua_chon_list as $lc) {
                                    if (empty($lc['NoiDung'])) {
                                        $error_lc++;
                                        continue;
                                    }
                                    
                                    $res_lc = $wpdb->insert($table_lc, [
                                        'MaLoaiCauHoi' => $maLoaiCauHoi_string,
                                        'NoiDung' => sanitize_text_field($lc['NoiDung']),
                                        'GiaTri' => intval($lc['GiaTri'] ?? 0),
                                        'ThuTu' => intval($lc['ThuTu'] ?? 1),
                                        'MauSac' => sanitize_text_field($lc['MauSac'] ?? '#6c757d')
                                    ]);
                                    
                                    if ($res_lc !== false) {
                                        $count_lc++;
                                    } else {
                                        $error_lc++;
                                        echo '<div class="notice notice-warning"><p>↳ Lỗi thêm lựa chọn: ' . esc_html($lc['NoiDung']) . ' - ' . esc_html($wpdb->last_error) . '</p></div>';
                                    }
                                }
                                echo '<div class="notice notice-success"><p>↳ Đã thêm ' . $count_lc . ' lựa chọn cho loại câu hỏi này.</p></div>';
                                if ($error_lc > 0) {
                                    echo '<div class="notice notice-warning"><p>↳ Có ' . $error_lc . ' lựa chọn bị lỗi khi thêm.</p></div>';
                                }
                            } else {
                                echo '<div class="notice notice-warning"><p>↳ Không có lựa chọn nào cho loại câu hỏi này.</p></div>';
                            }
                        }
                    } else {
                        echo '<div class="notice notice-warning"><p>⚠️ JSON không có dữ liệu loaicauhoi hoặc mảng rỗng.</p></div>';
                    }

                    // --- 3. Import ThangDiem ---
                    $thang_list = $data['thangdiem'] ?? $data['ThangDiem'] ?? [];
                    if (is_array($thang_list) && !empty($thang_list)) {
                        $count_thang = 0;
                        $error_thang = 0;
                        foreach ($thang_list as $thang) {
                            $diem_min = $thang['DiemToiThieu'] ?? $thang['GiaTriMin'] ?? 0;
                            $diem_max = $thang['DiemToiDa'] ?? $thang['GiaTriMax'] ?? 100;
                            
                            if (!isset($diem_min) || !isset($diem_max)) {
                                $error_thang++;
                                continue;
                            }
                            
                            $res_thang = $wpdb->insert($table_thang, [
                                'MaLoai' => $maLoai,
                                'GiaTriMin' => intval($diem_min),
                                'GiaTriMax' => intval($diem_max),
                                'NhanGiaTriMin' => sanitize_text_field($thang['NhanGiaTriMin'] ?? $thang['MucDo'] ?? ''),
                                'NhanGiaTriMax' => sanitize_text_field($thang['NhanGiaTriMax'] ?? $thang['MucDo'] ?? ''),
                                'MoTaThangDiem' => sanitize_textarea_field($thang['MoTaThangDiem'] ?? $thang['MoTa'] ?? '')
                            ]);
                            
                            if ($res_thang !== false) {
                                $count_thang++;
                            } else {
                                $error_thang++;
                                echo '<div class="notice notice-warning"><p>↳ Lỗi thêm thang điểm: ' . esc_html($wpdb->last_error) . '</p></div>';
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
                    if (is_array($tp_list) && !empty($tp_list)) {
                        $count_tp = 0;
                        $error_tp = 0;
                        foreach ($tp_list as $tp) {
                            if (empty($tp['TenThanhPhan'])) {
                                $error_tp++;
                                continue;
                            }

                            $loai_thanh_phan = 'base';
                            if (isset($tp['LoaiThanhPhan']) && in_array($tp['LoaiThanhPhan'], ['base', 'composite'])) {
                                $loai_thanh_phan = $tp['LoaiThanhPhan'];
                            }

                            $res_tp = $wpdb->insert($table_tp, [
                                'MaLoai' => $maLoai,
                                'LoaiThanhPhan' => $loai_thanh_phan,
                                'TenThanhPhan' => sanitize_text_field($tp['TenThanhPhan']),
                                'KyHieu' => sanitize_text_field($tp['KyHieu'] ?? $tp['MaThanhPhan'] ?? ''),
                                'ThuTu' => intval($tp['ThuTu'] ?? 1),
                                'CongThucTinh' => sanitize_textarea_field($tp['CongThucTinh'] ?? $tp['CongThuc'] ?? ''),
                                'MoTa' => sanitize_textarea_field($tp['MoTa'] ?? '')
                            ]);
                            
                            if ($res_tp === false) {
                                echo '<div class="notice notice-error"><p>❌ Lỗi INSERT ThanhPhanDiem: ' . esc_html($tp['TenThanhPhan']) . ' - ' . esc_html($wpdb->last_error) . '</p></div>';
                                $error_tp++;
                                continue;
                            }
                            
                            $maTP = $wpdb->insert_id;
                            $count_tp++;
                            echo '<div class="notice notice-success"><p>✅ Đã thêm ThanhPhanDiem: ' . esc_html($tp['TenThanhPhan']) . ' (Loại: ' . $loai_thanh_phan . ')</p></div>';

                            $md_list = $tp['mucdophanloai'] ?? $tp['MucDo'] ?? [];
                            if (is_array($md_list) && !empty($md_list)) {
                                $added = 0;
                                $error_md = 0;
                                foreach ($md_list as $md) {
                                    $ten_muc_do = $md['TenMucDo'] ?? $md['MucDo'] ?? '';
                                    $diem_tu = $md['DiemTu'] ?? $md['DiemToiThieu'] ?? 0;
                                    $diem_den = $md['DiemDen'] ?? $md['DiemToiDa'] ?? 0;
                                    
                                    if (empty($ten_muc_do) || !isset($diem_tu) || !isset($diem_den)) {
                                        $error_md++;
                                        continue;
                                    }
                                    
                                    $res_md = $wpdb->insert($table_md, [
                                        'MaThanhPhan' => $maTP,
                                        'TenMucDo' => sanitize_text_field($ten_muc_do),
                                        'DiemTu' => intval($diem_tu),
                                        'DiemDen' => intval($diem_den),
                                        'MauSac' => sanitize_text_field($md['MauSac'] ?? '#6c757d'),
                                        'ThuTu' => intval($md['ThuTu'] ?? 1),
                                        'GhiChu' => sanitize_textarea_field($md['GhiChu'] ?? $md['MoTa'] ?? '')
                                    ]);
                                    if ($res_md !== false) {
                                        $added++;
                                    } else {
                                        $error_md++;
                                        echo '<div class="notice notice-warning"><p>↳ Lỗi thêm mức độ: ' . esc_html($ten_muc_do) . ' - ' . esc_html($wpdb->last_error) . '</p></div>';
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
                    if (is_array($ch_list) && !empty($ch_list)) {
                        $count_success = 0;
                        $error_ch = 0;
                        foreach ($ch_list as $ch) {
                            if (empty($ch['NoiDung']) || !isset($ch['ThuTu'])) {
                                $error_ch++;
                                continue;
                            }
                            
                            // 🟡 SỬ DỤNG TRỰC TIẾP MaLoaiCauHoi string từ JSON
                            $maLoaiCauHoi_string = sanitize_text_field($ch['MaLoaiCauHoi'] ?? '');
                            
                            // Kiểm tra xem MaLoaiCauHoi đã được import hoặc tồn tại trong CSDL chưa
                            if (!in_array($maLoaiCauHoi_string, $imported_loai_cauhoi)) {
                                // Kiểm tra xem có tồn tại trong CSDL không
                                $exists_in_db = $wpdb->get_var($wpdb->prepare(
                                    "SELECT MaLoaiCauHoi FROM {$table_loai_ch} WHERE MaLoaiCauHoi = %s",
                                    $maLoaiCauHoi_string
                                ));
                                if (!$exists_in_db) {
                                    echo '<div class="notice notice-warning"><p>⚠️ Câu hỏi ' . $ch['ThuTu'] . ': MaLoaiCauHoi "' . $maLoaiCauHoi_string . '" chưa được định nghĩa trong loaicauhoi.</p></div>';
                                } else {
                                    $imported_loai_cauhoi[] = $maLoaiCauHoi_string; // Thêm vào danh sách đã import
                                }
                            }

                            $res_ch = $wpdb->insert($table_ch, [
                                'MaLoai' => $maLoai,
                                'MaLoaiCauHoi' => $maLoaiCauHoi_string,
                                'NoiDung' => sanitize_textarea_field($ch['NoiDung']),
                                'ThuTu' => intval($ch['ThuTu']),
                                'NhomCauHoi' => sanitize_text_field($ch['NhomCauHoi'] ?? $ch['Nhom'] ?? ''),
                                'LoaiCauHoi' => sanitize_text_field($ch['LoaiCauHoi'] ?? 'normal'),
                                'GhiChu' => sanitize_textarea_field($ch['GhiChu'] ?? '')
                            ]);
                            
                            if ($res_ch !== false) {
                                $count_success++;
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

                    echo '<div class="notice notice-success"><p>🎉 Import hoàn tất!</p></div>';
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
                            <p class="description">Chọn file JSON chứa dữ liệu bài test (loaibaitest, loaicauhoi, thanhphandiem, thangdiem, cauhoi, mucdophanloai).</p>
                            <p class="description"><strong>Lưu ý:</strong> MaLoaiCauHoi phải là string (ví dụ: "GAD7_1_1")</p>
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