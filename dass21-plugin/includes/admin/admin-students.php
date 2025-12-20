<?php  
if (!defined('ABSPATH')) {  
    exit;  
}  
  
function dass21_students_manager_page() {  
    global $wpdb;  
    $table_sinhvien = $wpdb->prefix . 'sinhvien';  
  

   // Xử lý thêm/sửa sinh viên  
if (isset($_POST['dass21_student_submit']) && wp_verify_nonce($_POST['dass21_student_nonce'], 'dass21_student_action')) {  
    $ma_sv = isset($_POST['ma_sv']) ? intval($_POST['ma_sv']) : 0;  
    $data = [  
        'MaSo' => sanitize_text_field($_POST['ma_so']),  
        'MatKhau' => !empty($_POST['mat_khau']) ? wp_hash_password($_POST['mat_khau']) : null,  
        'PhaiDoiMatKhau' => !empty($_POST['mat_khau']) ? 1 : 0,  
        'HoTen' => sanitize_text_field($_POST['ho_ten']),  
        'Lop' => sanitize_text_field($_POST['lop']),  
        'NgaySinh' => sanitize_text_field($_POST['ngay_sinh']),  
        'Email' => sanitize_email($_POST['email'])  
    ];  
  
    if (empty($data['MaSo'])) {  
        echo "<div class='error'><p>❌ Mã số sinh viên không được để trống!</p></div>";  
    } else {  
        // Kiểm tra trùng mã số khi thêm mới  
        if ($ma_sv == 0) {  
            $existing = $wpdb->get_var($wpdb->prepare(  
                "SELECT MaSV FROM {$table_sinhvien} WHERE MaSo = %s",  
                $data['MaSo']  
            ));  
            if ($existing) {  
                echo "<div class='error'><p>❌ Mã số sinh viên đã tồn tại!</p></div>";  
            } else {  
                // Thêm mới sinh viên  
                $result = $wpdb->insert($table_sinhvien, $data);  
                if ($result !== false) {  
                    $ma_sv_moi = $wpdb->insert_id;  
                      
                    // Tạo WordPress user nếu có mật khẩu  
                    if (!empty($_POST['mat_khau'])) {  
                        $user_id = wp_create_user(  
                            $data['MaSo'],  
                            $_POST['mat_khau'],  
                            $data['Email']  
                        );  
                          
                        if (!is_wp_error($user_id)) {  
                            // Tạo mapping  
                            $wpdb->insert("{$wpdb->prefix}taikhoanlienket", [  
                                'MaSV' => $ma_sv_moi,  
                                'WPUserID' => $user_id,  
                                'Email' => $data['Email'],  
                                'NgayLienKet' => current_time('mysql')  
                            ]);  
                              
                            // Gán role subscriber  
                            $user = new WP_User($user_id);  
                            $user->set_role('subscriber');  
                        }  
                    }  
                      
                    echo "<div class='updated'><p>✅ Thêm sinh viên thành công!</p></div>";  
                }  
            }  
        } else {  
            // Update mode  
            $result = $wpdb->update($table_sinhvien, $data, ['MaSV' => $ma_sv]);  
            echo "<div class='updated'><p>✅ Cập nhật sinh viên thành công!</p></div>";  
        }  
    }  
}
   
   
  
    // Xử lý xóa sinh viên  
    if (isset($_GET['delete']) && intval($_GET['delete']) > 0) {  
        $wpdb->delete($table_sinhvien, ['MaSV' => intval($_GET['delete'])]);  
        echo "<div class='updated'><p>✅ Xóa sinh viên thành công!</p></div>";  
    }  
  
    // Xử lý import CSV  
    if (isset($_POST['import_students']) && isset($_FILES['import_file']) && wp_verify_nonce($_POST['_wpnonce'], 'dass21_student_action')) {  
        $file = $_FILES['import_file'];  
        $success_count = 0;  
        $skip_count = 0;  
        $skip_reasons = [];  
  
        if ($file['type'] === 'text/csv' || $file['type'] === 'application/vnd.ms-excel') {  
            $handle = fopen($file['tmp_name'], 'r');  
            $header = fgetcsv($handle);  
            $line_number = 1;  
  
            while (($data = fgetcsv($handle)) !== false) {  
                $line_number++;  
                $data = array_map('trim', $data);  
                $reason = '';  
  
                // Chỉ kiểm tra MaSo và MatKhau bắt buộc  
                if (empty($data[0])) {  
                    $reason = "Dòng $line_number: Mã số sinh viên trống";  
                } elseif (empty($data[1])) {  
                    $reason = "Dòng $line_number: Mật khẩu trống";  
                }  
  
                if ($reason) {  
                    $skip_reasons[] = $reason;  
                    $skip_count++;  
                    continue;  
                }  
  
                $student_data = [  
                    'MaSo' => $data[0], // Bắt buộc  
                    'MatKhau' => wp_hash_password($data[1]), // Bắt buộc  
                    'PhaiDoiMatKhau' => 1,  
                    'HoTen' => isset($data[2]) ? $data[2] : '', // Tùy chọn  
                    'Email' => isset($data[3]) ? $data[3] : '', // Tùy chọn  
                    'Lop' => isset($data[4]) ? $data[4] : '', // Tùy chọn  
                    'NgaySinh' => isset($data[5]) && !empty($data[5]) ? date('Y-m-d', strtotime($data[5])) : null // Tùy chọn  
                ];  
  
                // Kiểm tra trùng Mã số  
                $existing = $wpdb->get_var($wpdb->prepare(  
                    "SELECT MaSV FROM {$table_sinhvien} WHERE MaSo = %s",  
                    $student_data['MaSo']  
                ));  
  
                if ($existing) {  
                    $skip_reasons[] = "Dòng $line_number: Mã số {$student_data['MaSo']} đã tồn tại, bỏ qua.";  
                    $skip_count++;  
                } else {  
                    $result = $wpdb->insert($table_sinhvien, $student_data);  
                    if ($result !== false) {  
                        // Lấy ID sinh viên vừa thêm  
                        $ma_sv = $wpdb->insert_id;  
  
                        // Tạo WordPress user với username = MaSo  
                        $user_id = wp_create_user(  
                            $student_data['MaSo'],  // username  
                            $data[1],              // password từ CSV (cột 1)  
                            $student_data['Email'] // email (có thể null)  
                        );  
  
                        if (!is_wp_error($user_id)) {  
                            // Success - tạo mapping như trên  
                            $user = new WP_User($user_id);  
                            $user->set_role('subscriber');  
  
                            $wpdb->insert("{$wpdb->prefix}taikhoanlienket", [  
                                'MaSV' => $ma_sv,  
                                'WPUserID' => $user_id,  
                                'Email' => $student_data['Email'],  
                                'NgayLienKet' => current_time('mysql')  
                            ]);  
                        } else {  
                            // Ghi đè thông báo lỗi WordPress  
                            $skip_reasons[] = "Dòng $line_number: Lỗi tạo tài khoản WordPress - " . $user_id->get_error_message();  
                            // Xóa sinh viên vừa thêm để tránh dữ liệu orphan  
                            $wpdb->delete($table_sinhvien, ['MaSV' => $ma_sv]);  
                            $skip_count++;  
                            continue; // Bỏ qua xử lý tiếp theo cho dòng này  
                        }  
  
                        $success_count++;  
                    } else {  
                        // Xử lý lỗi insert như cũ  
                        $db_error = $wpdb->last_error;  
                        if ($db_error) {  
                            $skip_reasons[] = "Dòng $line_number: Lỗi database - {$db_error}";  
                        } else {  
                            $skip_reasons[] = "Dòng $line_number: Lỗi khi thêm sinh viên.";  
                        }  
                        $skip_count++;  
                    }  
                }  
            }  
            fclose($handle);  
  
            echo "<div class='updated'><p>✅ Đã import $success_count dòng thành công, bỏ qua $skip_count dòng.</p></div>";  
            if (!empty($skip_reasons)) {  
                echo "<div class='error'><p>❌ Lý do bỏ qua:</p><ul>";  
                foreach ($skip_reasons as $reason) {  
                    echo "<li>$reason</li>";  
                }  
                echo "</ul></div>";  
            }  
        }  
    }  
  
    // Phân trang - Lấy số trang hiện tại  
    $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;  
    $per_page = 20;  
    $offset = ($current_page - 1) * $per_page;  
  
    // Lấy tổng số sinh viên  
    $total_students = $wpdb->get_var("SELECT COUNT(*) FROM {$table_sinhvien}");  
    $total_pages = ceil($total_students / $per_page);  
  
    // Lấy danh sách sinh viên với phân trang  
    $students = $wpdb->get_results(  
        $wpdb->prepare(  
            "SELECT * FROM {$table_sinhvien} ORDER BY MaSV DESC LIMIT %d OFFSET %d",  
            $per_page,  
            $offset  
        )  
    );  
  
    ?>  
    <div class="wrap">  
        <h1>Quản lý Sinh viên</h1>  
  
        <h2>Thêm / Sửa Sinh viên</h2>  
        <form method="post">  
            <?php wp_nonce_field('dass21_student_action', 'dass21_student_nonce'); ?>  
            <input type="hidden" name="ma_sv" value="<?php echo isset($_GET['edit']) ? intval($_GET['edit']) : 0; ?>">  
  
            <table class="form-table">  
                <tr>  
                    <th><label for="ma_so">Mã số sinh viên <span style="color:red">*</span></label></th>  
                    <td><input type="text" name="ma_so" value="" class="regular-text" required></td>  
                </tr>  
                <tr>  
                    <th><label for="mat_khau">Mật khẩu</label></th>  
                    <td><input type="password" name="mat_khau" value="" class="regular-text"></td>  
                </tr>  
                <tr>  
                    <th><label for="ho_ten">Họ tên</label></th>  
                    <td><input type="text" name="ho_ten" value="" class="regular-text"></td>  
                </tr>  
                <tr>  
                    <th><label for="lop">Lớp</label></th>  
                    <td><input type="text" name="lop" value="" class="regular-text"></td>  
                </tr>  
                <tr>  
                    <th><label for="ngay_sinh">Ngày sinh</label></th>  
                    <td><input type="date" name="ngay_sinh" value="" class="regular-text"></td>  
                </tr>  
                <tr>  
                    <th><label for="email">Email</label></th>  
                    <td><input type="email" name="email" value="" class="regular-text" autocomplete="off"></td>  
                </tr>  
            </table>  
            <?php submit_button('Lưu Sinh viên', 'primary', 'dass21_student_submit'); ?>  
        </form>  
  
        <h2>Import Sinh viên từ CSV</h2>  
        <form method="post" enctype="multipart/form-data">  
            <?php wp_nonce_field('dass21_student_action'); ?>  
            <input type="file" name="import_file" accept=".csv" required>  
            <?php submit_button('Import CSV', 'secondary', 'import_students'); ?>  
        </form>  
  
        <h2>Danh sách Sinh viên</h2>  
          
        <!-- Hiển thị thông tin phân trang -->  
        <div class="tablenav top">  
            <div class="tablenav-pages">  
                <span class="displaying-num"><?php echo $total_students; ?> sinh viên</span>  
                <?php  
                if ($total_pages > 1) {  
                    echo paginate_links(array(  
                        'base' => add_query_arg('paged', '%#%'),  
                        'format' => '',  
                        'prev_text' => '&laquo;',  
                        'next_text' => '&raquo;',  
                        'total' => $total_pages,  
                        'current' => $current_page  
                    ));  
                }  
                ?>  
            </div>  
        </div>  
  
        <table class="wp-list-table widefat fixed striped">  
            <thead>  
                <tr>  
                    <th>Mã SV</th>  
                    <th>Mã số</th>  
                    <th>Họ tên</th>  
                    <th>Email</th>  
                    <th>Lớp</th>  
                    <th>Ngày sinh</th>  
                    <th>Hành động</th>  
                </tr>  
            </thead>  
            <tbody>  
                <?php if ($students): ?>  
                    <?php foreach ($students as $student): ?>  
                        <tr>  
                            <td><?php echo $student->MaSV; ?></td>  
                            <td><?php echo esc_html($student->MaSo); ?></td>  
                            <td><?php echo esc_html($student->HoTen); ?></td>  
                            <td><?php echo esc_html($student->Email); ?></td>  
                            <td><?php echo esc_html($student->Lop); ?></td>  
                            <td><?php echo esc_html($student->NgaySinh); ?></td>  
                            <td>  
                                <a href="?page=dass21-students&edit=<?php echo $student->MaSV; ?>">Sửa</a> |   
                                <a href="?page=dass21-students&delete=<?php echo $student->MaSV; ?>" onclick="return confirm('Bạn có chắc muốn xóa?')">Xóa</a>  
                            </td>  
                        </tr>  
                    <?php endforeach; ?>  
                <?php else: ?>  
                    <tr><td colspan="7">Không có sinh viên nào.</td></tr>  
                <?php endif; ?>  
            </tbody>  
        </table>  
  
        <!-- Hiển thị phân trang ở dưới -->  
        <?php if ($total_pages > 1): ?>  
        <div class="tablenav bottom">  
            <div class="tablenav-pages">  
                <span class="displaying-num"><?php echo $total_students; ?> sinh viên</span>  
                <?php  
                echo paginate_links(array(  
                    'base' => add_query_arg('paged', '%#%'),  
                    'format' => '',  
                    'prev_text' => '&laquo;',  
                    'next_text' => '&raquo;',  
                    'total' => $total_pages,  
                    'current' => $current_page  
                ));  
                ?>  
            </div>  
        </div>  
        <?php endif; ?>  
    </div>  
    <?php  
}
