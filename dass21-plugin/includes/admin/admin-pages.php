<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ------------------------- DASHBOARD ------------------------- */
function dass21_dashboard_page() {
    global $wpdb;

    // Lấy danh sách các loại bài test trong hệ thống
    $tests = $wpdb->get_results("SELECT MaLoai, TenDayDu FROM {$wpdb->prefix}loaibaitest WHERE TrangThai = 'active'");

    // Đếm kết quả theo từng loại test
    $test_counts = [];
    foreach ($tests as $t) {
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}baitest WHERE MaLoai = %d AND TrangThai = 'completed'",
            $t->MaLoai
        ));
        $test_counts[] = [
            'title' => "Tổng số {$t->TenDayDu}",
            'value' => $count
        ];
    }

    // Các thống kê khác
    $total_appointments   = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}thamvan");
    $pending_appointments = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}thamvan WHERE TrangThai = 'cho_xac_nhan'");
    $total_users          = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}sinhvien");

    echo '<div class="wrap">';
    echo '<h1>📊 Quản lý DASS-21 & Tham vấn</h1>';

    echo '<div style="display:flex;gap:20px;margin:20px 0;flex-wrap:wrap;">';

    // Box cho từng loại test
    foreach ($test_counts as $b) {
        echo "<div style='background:#fff;padding:20px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);flex:1;min-width:220px;text-align:center;'>
                <h3 style='margin:0;color:#0073aa;'>{$b['value']}</h3>
                <p style='margin:5px 0 0;color:#666;'>{$b['title']}</p>
              </div>";
    }

    // Box chung khác
    $boxes = [
        ['title' => 'Tổng lịch hẹn', 'value' => $total_appointments],
        ['title' => 'Chờ xác nhận', 'value' => $pending_appointments],
        ['title' => 'Tổng sinh viên', 'value' => $total_users],
    ];
    foreach ($boxes as $b) {
        echo "<div style='background:#fff;padding:20px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);flex:1;min-width:220px;text-align:center;'>
                <h3 style='margin:0;color:#0073aa;'>{$b['value']}</h3>
                <p style='margin:5px 0 0;color:#666;'>{$b['title']}</p>
              </div>";
    }

    echo '</div>';

    echo "<div style='background:#fff;padding:20px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);'>";
    echo "<h3>🚀 Thao tác nhanh</h3>";
    echo "<p>
            <a href='admin.php?page=dass21-results' class='button button-primary'>Xem kết quả test</a>
            <a href='admin.php?page=dass21-manage-thamvan' class='button button-secondary'>Quản lý lịch hẹn</a>
            <a href='?dass21_export=results' class='button'>Export Test CSV</a>
            <a href='?dass21_export=thamvan' class='button'>Export Lịch hẹn CSV</a>
          </p>";
    echo "</div>";

    echo '</div>';
}

/* ------------------------- RESULTS ------------------------- */
function dass21_results_page() {
    global $wpdb;

    $per_page = 20;
    $current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $offset = ($current_page - 1) * $per_page;

    $total = intval( $wpdb->get_var("
        SELECT COUNT(*) 
        FROM {$wpdb->prefix}ketquabaitest kq
        JOIN {$wpdb->prefix}baitest bt ON bt.MaBT = kq.MaBT
    ") );

    $rows = $wpdb->get_results( $wpdb->prepare("
        SELECT bt.MaBT, bt.NgayLam,
               sv.HoTen, sv.Email,
               tp.TenThanhPhan, kq.Diem_mahoa, kq.EncryptionVersion,
               l.TenDayDu, u.display_name, u.user_email
        FROM {$wpdb->prefix}baitest bt
        JOIN {$wpdb->prefix}ketquabaitest kq ON bt.MaBT = kq.MaBT
        JOIN {$wpdb->prefix}thanhphandiem tp ON kq.MaThanhPhan = tp.MaThanhPhan
        JOIN {$wpdb->prefix}loaibaitest l ON bt.MaLoai = l.MaLoai
        LEFT JOIN {$wpdb->prefix}sinhvien sv ON bt.MaSV = sv.MaSV
        LEFT JOIN {$wpdb->prefix}taikhoanlienket lk ON sv.MaSV = lk.MaSV
        LEFT JOIN {$wpdb->users} u ON lk.WPUserID = u.ID
        ORDER BY bt.NgayLam DESC
        LIMIT %d OFFSET %d
    ", $per_page, $offset ) );

    echo '<div class="wrap">';
    echo '<h2>📋 Danh sách kết quả các bài Test</h2>';
    echo "<p><a href='" . esc_url(add_query_arg(array('dass21_export' => 'results'))) . "' class='button'>📥 Export CSV</a></p>";

    if (empty($rows)) {
        echo '<p>⚠️ Chưa có kết quả test nào.</p>';
        echo '</div>';
        return;
    }

    echo "<table class='widefat fixed striped'><thead>
            <tr>
                <th>ID</th>
                <th>Sinh viên</th>
                <th>Tài khoản WP</th>
                <th>Bài test</th>
                <th>Thành phần</th>
                <th>Điểm</th>
                <th>Ngày làm</th>
            </tr>
          </thead><tbody>";

    foreach ($rows as $it) {
        echo "<tr>
                <td>{$it->MaBT}</td>
                <td>" . esc_html($it->HoTen ?: '-') . " (" . esc_html($it->Email ?: '-') . ")</td>
                <td>" . esc_html($it->display_name ?: '-') . " (" . esc_html($it->user_email ?: '-') . ")</td>
                <td>" . esc_html($it->TenDayDu) . "</td>
                <td>" . esc_html($it->TenThanhPhan) . "</td>
                <td>🔒 Đã mã hóa</td>
                <td>" . date('d/m/Y H:i', strtotime($it->NgayLam)) . "</td>
              </tr>";
    }

    echo "</tbody></table>";

    $total_pages = ceil($total / $per_page);
    if ($total_pages > 1) {
        echo '<div class="tablenav"><div class="tablenav-pages">';
        echo paginate_links(array(
            'base'      => add_query_arg('paged', '%#%'),
            'format'    => '',
            'prev_text' => '« Trước',
            'next_text' => 'Sau »',
            'total'     => $total_pages,
            'current'   => $current_page,
        ));
        echo '</div></div>';
    }

    echo '</div>';
}

// ---------------- EXPORT CSV ----------------
// ---------------- EXPORT CSV ----------------
add_action('admin_init', function() {
    if (isset($_GET['dass21_export']) && $_GET['dass21_export'] === 'results') {
        global $wpdb;

        // Query: lấy tất cả các trường cần thiết
        $rows = $wpdb->get_results("
            SELECT bt.MaBT, bt.NgayLam, sv.HoTen, sv.Email,
                   tp.TenThanhPhan, 
                   kq.Diem_mahoa, kq.EncryptionVersion,
                   l.TenDayDu, u.display_name, u.user_email
            FROM {$wpdb->prefix}baitest bt
            JOIN {$wpdb->prefix}ketquabaitest kq ON bt.MaBT = kq.MaBT
            JOIN {$wpdb->prefix}thanhphandiem tp ON kq.MaThanhPhan = tp.MaThanhPhan
            JOIN {$wpdb->prefix}loaibaitest l ON bt.MaLoai = l.MaLoai
            LEFT JOIN {$wpdb->prefix}sinhvien sv ON bt.MaSV = sv.MaSV
            LEFT JOIN {$wpdb->prefix}taikhoanlienket lk ON sv.MaSV = lk.MaSV
            LEFT JOIN {$wpdb->users} u ON lk.WPUserID = u.ID
            ORDER BY bt.NgayLam DESC
        ", ARRAY_A);

        if (empty($rows)) {
            wp_die("Không có dữ liệu để export");
        }

        // Header xuất file CSV
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="results.csv"');

        $out = fopen('php://output', 'w');

        // Ghi BOM để Excel hiểu UTF-8
        echo "\xEF\xBB\xBF";

        // ✅ Lấy tên cột từ keys của mảng
        $headers = array_keys($rows[0]);
        fputcsv($out, $headers);

        // ✅ Ghi toàn bộ dữ liệu
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }

        fclose($out);
        exit;
    }
});

function dass21_render_manage_tests_page() {
    global $wpdb;

    $table_loai = $wpdb->prefix . "loaibaitest";

    // ---- XỬ LÝ THAY ĐỔI TRẠNG THÁI ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['toggle_status']) && !empty($_POST['test_id'])) {
            $test_id = intval($_POST['test_id']);
            $current_test = $wpdb->get_row($wpdb->prepare("SELECT TrangThai FROM $table_loai WHERE MaLoai = %d", $test_id));
            
            if ($current_test) {
                $new_status = $current_test->TrangThai === 'active' ? 'inactive' : 'active';
                $status_text = $new_status === 'active' ? 'mở khóa' : 'khóa';
                
                $wpdb->update(
                    $table_loai,
                    ['TrangThai' => $new_status],
                    ['MaLoai' => $test_id]
                );
                
                echo "<div class='notice notice-success is-dismissible'><p>✅ Đã {$status_text} bài test!</p></div>";
            }
        }

        // Xử lý xóa đề (giữ nguyên code cũ)
        if (isset($_POST['delete_test']) && !empty($_POST['test_id'])) {
            $id = intval($_POST['test_id']);
            $wpdb->delete($wpdb->prefix . "cauhoi", ['MaLoai' => $id]);
            $wpdb->delete($wpdb->prefix . "thangdiem", ['MaLoai' => $id]);
            $wpdb->delete($wpdb->prefix . "loaibaitest", ['MaLoai' => $id]);
            echo "<div class='notice notice-success is-dismissible'><p>✅ Đã xóa đề trắc nghiệm ID $id và các dữ liệu liên quan.</p></div>";
        }
    }

    // Lấy danh sách các loại bài test
    $tests = $wpdb->get_results("SELECT * FROM $table_loai ORDER BY NgayTao DESC");

    echo '<div class="wrap">';
    echo '<h2>📝 Quản lý Đề trắc nghiệm</h2>';

    // Thống kê nhanh
    $stats = $wpdb->get_row("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN TrangThai = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN TrangThai = 'inactive' THEN 1 ELSE 0 END) as inactive
        FROM $table_loai
    ");

    echo "<div class='test-stats' style='background:#fff;padding:15px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);margin-bottom:20px;'>";
    echo "<h3>📊 Thống kê</h3>";
    echo "<p>Tổng đề: <strong>{$stats->total}</strong> | ";
    echo "Đang mở: <strong style='color:green;'>{$stats->active}</strong> | ";
    echo "Đã khóa: <strong style='color:red;'>{$stats->inactive}</strong></p>";
    echo "</div>";

    if (empty($tests)) {
        echo '<div class="notice notice-warning"><p>Chưa có đề nào trong hệ thống.</p></div>';
    } else {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Tên bài test</th>
                    <th>Mô tả</th>
                    <th>Số câu</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
              </thead>
              <tbody>';
        
        foreach ($tests as $t) {
            $status_class = $t->TrangThai === 'active' ? 'status-active' : 'status-inactive';
            $status_text = $t->TrangThai === 'active' ? '🟢 Đang mở' : '🔴 Đã khóa';
            $toggle_text = $t->TrangThai === 'active' ? 'Khóa' : 'Mở';
            $toggle_class = $t->TrangThai === 'active' ? 'button-secondary' : 'button-primary';
            
            echo "<tr>";
            echo "<td>{$t->MaLoai}</td>";
            echo "<td><strong>{$t->TenDayDu}</strong><br><small>{$t->TenLoai}</small></td>";
            echo "<td>{$t->MoTa}</td>";
            echo "<td>{$t->SoCauHoi}</td>";
            echo "<td><span class='{$status_class}'>{$status_text}</span></td>";
            echo "<td>" . date('d/m/Y H:i', strtotime($t->NgayTao)) . "</td>";
            echo "<td>";
            
            // Form mở/khóa
            echo "<form method='POST' style='display:inline; margin-right:5px;'>";
            echo "<input type='hidden' name='test_id' value='{$t->MaLoai}'>";
            echo "<button type='submit' name='toggle_status' class='button {$toggle_class}' 
                    onclick='return confirm(\"Bạn có chắc muốn {$toggle_text} bài test {$t->TenDayDu}?\")'>
                    " . ($t->TrangThai === 'active' ? '🔒 Khóa' : '🔓 Mở') . "
                  </button>";
            echo "</form>";
            
            // Form xem chi tiết
            echo "<form method='POST' style='display:inline; margin-right:5px;'>";
            echo "<input type='hidden' name='test_id' value='{$t->MaLoai}'>";
            echo "<button type='submit' name='view_test' class='button'>👁️ Xem</button>";
            echo "</form>";
            
            // Form xóa
            echo "<form method='POST' style='display:inline;'>";
            echo "<input type='hidden' name='test_id' value='{$t->MaLoai}'>";
            echo "<button type='submit' name='delete_test' class='button button-link-delete' 
                    onclick='return confirm(\"⚠️ Bạn có chắc muốn XÓA VĨNH VIỄN bài test {$t->TenDayDu}?\\n\\nHành động này không thể hoàn tác!\")'>
                    🗑️ Xóa
                  </button>";
            echo "</form>";
            
            echo "</td>";
            echo "</tr>";
        }
        
        echo "</tbody></table>";
    }

    // Xử lý xem chi tiết (giữ nguyên code cũ)
    if (isset($_POST['view_test']) && !empty($_POST['test_id'])) {
        $id = intval($_POST['test_id']);
        echo "<div style='background:#fff;padding:20px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);margin-top:20px;'>";
        echo "<h3>📋 Chi tiết đề ID: $id</h3>";

        $cauhoi = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}cauhoi WHERE MaLoai = $id");
        if ($cauhoi) {
            echo "<ol>";
            foreach ($cauhoi as $ch) {
                echo "<li style='margin-bottom:15px;'>";
                echo "<strong>" . esc_html($ch->NoiDung) . "</strong>";
                
                // Hiển thị các lựa chọn nếu có
                $options = ['LuaChonA', 'LuaChonB', 'LuaChonC', 'LuaChonD'];
                echo "<ul style='margin:5px 0 0 20px;color:#666;'>";
                foreach ($options as $opt) {
                    if (!empty($ch->$opt)) {
                        $mark = ($ch->DapAn === $opt) ? '✅ ' : '○ ';
                        echo "<li>{$mark}" . esc_html($ch->$opt) . "</li>";
                    }
                }
                echo "</ul>";
                echo "</li>";
            }
            echo "</ol>";
        } else {
            echo "<p>Đề này chưa có câu hỏi.</p>";
        }
        echo "</div>";
    }

    echo '</div>';

    // CSS styling
    ?>
    <style>
    .status-active { color: #46b450; font-weight: bold; }
    .status-inactive { color: #dc3232; font-weight: bold; }
    .test-stats h3 { margin-top: 0; color: #0073aa; }
    .test-stats p { margin: 5px 0; }
    .button-link-delete { color: #dc3232; text-decoration: none; }
    .button-link-delete:hover { color: #a00; }
    </style>
    <?php
}

function dass21_render_manage_thamvan_page() {
    global $wpdb;

    $table_thamvan   = $wpdb->prefix . "thamvan";
    $table_sinhvien  = $wpdb->prefix . "sinhvien";
    $table_pc        = $wpdb->prefix . "phancongtuvan";
    $table_nv        = $wpdb->prefix . "nhanvientuvan";

    $page_slug = 'dass21-manage-thamvan'; // 👈 slug phải khớp với add_menu_page()

    // ---- XỬ LÝ HÀNH ĐỘNG ----
    if (isset($_GET['action'], $_GET['id'], $_GET['_wpnonce'])) {
        $id = intval($_GET['id']);
        $action = sanitize_text_field($_GET['action']);

        if (wp_verify_nonce($_GET['_wpnonce'], "thamvan_action_$id")) {
            if ($action === 'approve') {
                $wpdb->update($table_thamvan, ['TrangThai' => 'da_xac_nhan'], ['id' => $id]);
                echo "<div class='updated'><p>✅ Đã xác nhận tham vấn #$id</p></div>";
            }

            if ($action === 'complete') {
                $wpdb->update($table_thamvan, ['TrangThai' => 'hoan_thanh'], ['id' => $id]);
                echo "<div class='updated'><p>🎉 Đã hoàn thành tham vấn #$id</p></div>";
            }

            if ($action === 'delete') {
                $wpdb->delete($table_thamvan, ['id' => $id]);
                echo "<div class='updated'><p>🗑️ Đã xóa tham vấn #$id</p></div>";
            }
        } else {
            echo "<div class='error'><p>⚠️ Link không hợp lệ hoặc hết hạn.</p></div>";
        }
    }

    // ---- LẤY DỮ LIỆU ----
    $rows = $wpdb->get_results("
        SELECT tv.*, sv.HoTen, sv.Email, sv.Lop,
               GROUP_CONCAT(nv.HoTen SEPARATOR ', ') AS TuVanVien
        FROM {$table_thamvan} tv
        LEFT JOIN {$table_sinhvien} sv ON tv.MaSV = sv.MaSV
        LEFT JOIN {$table_pc} pc ON tv.id = pc.MaTV
        LEFT JOIN {$table_nv} nv ON pc.MaNV = nv.MaNV
        GROUP BY tv.id
        ORDER BY tv.NgayGio DESC
    ");
    ?>
    <div class="wrap">
        <h1>📋 Quản lý tham vấn</h1>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Sinh viên</th>
                    <th>Lớp</th>
                    <th>Email</th>
                    <th>Ngày giờ</th>
                    <th>Hình thức</th>
                    <th>Tư vấn viên</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($rows): ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?php echo $row->id; ?></td>
                        <td><?php echo esc_html($row->HoTen); ?></td>
                        <td><?php echo esc_html($row->Lop); ?></td>
                        <td><?php echo esc_html($row->Email); ?></td>
                        <td><?php echo esc_html($row->NgayGio); ?></td>
                        <td><?php echo esc_html($row->HinhThuc); ?></td>
                        <td><?php echo esc_html($row->TuVanVien); ?></td>
                        <td><?php echo esc_html($row->TrangThai); ?></td>
                        <td>
                            <?php
                            $approve_url  = wp_nonce_url(admin_url("admin.php?page=$page_slug&action=approve&id={$row->id}"),  "thamvan_action_{$row->id}");
                            $complete_url = wp_nonce_url(admin_url("admin.php?page=$page_slug&action=complete&id={$row->id}"), "thamvan_action_{$row->id}");
                            $delete_url   = wp_nonce_url(admin_url("admin.php?page=$page_slug&action=delete&id={$row->id}"),   "thamvan_action_{$row->id}");
                            ?>
                            <a href="<?php echo $approve_url; ?>">✅ Xác nhận</a> | 
                            <a href="<?php echo $complete_url; ?>">🎉 Hoàn thành</a> | 
                            <a href="<?php echo $delete_url; ?>" onclick="return confirm('Xóa tham vấn này?');">🗑️ Xóa</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="9">❌ Chưa có dữ liệu</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
	

    </div>
	<?php
}

