<?php
// 6. EXPORT DỮ LIỆU RA CSV

function dass21_export_results_csv() {
    if (!current_user_can('manage_options')) return;
    if (isset($_GET['dass21_export']) && $_GET['dass21_export'] === 'results') {
        global $wpdb;
        $rows = $wpdb->get_results("SELECT bt.*, kq.DiemThanhPhan, kq.MucDo, tp.TenThanhPhan, sv.HoTen, sv.Email 
                                    FROM {$wpdb->prefix}baitest bt 
                                    JOIN {$wpdb->prefix}ketquabaitest kq ON bt.MaBT = kq.MaBT 
                                    JOIN {$wpdb->prefix}thanhphandiem tp ON kq.MaThanhPhan = tp.MaThanhPhan 
                                    JOIN {$wpdb->prefix}sinhvien sv ON bt.MaSV = sv.MaSV 
                                    WHERE bt.MaLoai = 1 
                                    ORDER BY bt.NgayLam DESC");

        header("Content-Type: text/csv; charset=utf-8");
        header("Content-Disposition: attachment; filename=dass21_results_" . date('Y-m-d') . ".csv");

        $out = fopen("php://output", "w");
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['ID', 'Sinh viên', 'Email', 'Trầm cảm', 'Lo âu', 'Căng thẳng', 'Ngày test']);
        
        $tests = [];
        foreach ($rows as $r) {
            $tests[$r->MaBT][] = $r;
        }
        foreach ($tests as $test) {
            $depression = $anxiety = $stress = '';
            foreach ($test as $r) {
                if ($r->TenThanhPhan == 'Trầm cảm') $depression = "{$r->DiemThanhPhan} ({$r->MucDo})";
                if ($r->TenThanhPhan == 'Lo âu') $anxiety = "{$r->DiemThanhPhan} ({$r->MucDo})";
                if ($r->TenThanhPhan == 'Căng thẳng') $stress = "{$r->DiemThanhPhan} ({$r->MucDo})";
            }
            fputcsv($out, [
                $test[0]->MaBT,
                $test[0]->HoTen,
                $test[0]->Email,
                $depression,
                $anxiety,
                $stress,
                date('Y-m-d H:i:s', strtotime($test[0]->NgayLam))
            ]);
        }
        fclose($out);
        exit;
    }
}
add_action('admin_init', 'dass21_export_results_csv');

function dass21_export_thamvan_csv() {
    if (!current_user_can('manage_options')) return;
    if (isset($_GET['dass21_export']) && $_GET['dass21_export'] === 'thamvan') {
        global $wpdb;
        $rows = $wpdb->get_results("SELECT tv.*, sv.HoTen, sv.Email 
                                    FROM {$wpdb->prefix}thamvan tv 
                                    JOIN {$wpdb->prefix}sinhvien sv ON tv.MaSV = sv.MaSV 
                                    ORDER BY tv.NgayGio ASC");

        header("Content-Type: text/csv; charset=utf-8");
        header("Content-Disposition: attachment; filename=dass21_thamvan_" . date('Y-m-d') . ".csv");

        $out = fopen("php://output", "w");
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['ID', 'Sinh viên', 'Email', 'Ngày giờ hẹn', 'Hình thức', 'Trạng thái', 'Ngày đăng ký']);
        
        foreach ($rows as $r) {
            fputcsv($out, [
                $r->MaTV,
                $r->HoTen,
                $r->Email,
                $r->NgayGio,
                $r->HinhThuc,
                $r->TrangThai,
                $r->NgayTao
            ]);
        }
        fclose($out);
        exit;
    }
}
add_action('admin_init', 'dass21_export_thamvan_csv');