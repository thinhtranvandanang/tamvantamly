<?php
// includes/test-manager.php
if (!defined('WPINC')) { die; }

global $wpdb;

/**
 * Lấy tên bảng (cấu hình nếu cần)
 * Nếu bạn muốn dùng prefix wp_, set option 'dass21_table_prefix' hoặc sửa hàm này.
 */
function dass21_get_table($short) {
    $prefix = ''; // mặc định theo csdl.txt (no prefix). Nếu bạn dùng wp_, set $prefix = $wpdb->prefix;
    $map = [
        'LoaiBaiTest' => $prefix . 'LoaiBaiTest',
        'ThangDiem' => $prefix . 'ThangDiem',
        'ThanhPhanDiem' => $prefix . 'ThanhPhanDiem',
        'MucDoPhanLoai' => $prefix . 'MucDoPhanLoai',
        'CauHoi' => $prefix . 'CauHoi',
        'BaiTest' => $prefix . 'BaiTest',
        'ChiTietBaiTest' => $prefix . 'ChiTietBaiTest',
        'KetQuaBaiTest' => $prefix . 'KetQuaBaiTest',
    ];
    return isset($map[$short]) ? $map[$short] : $short;
}

/* -------------------------
   CRUD cơ bản (ví dụ)
   ------------------------- */

function dass21_create_loai_bai_test($data) {
    global $wpdb;
    $table = dass21_get_table('LoaiBaiTest');
    $wpdb->insert($table, [
        'TenLoai' => $data['TenLoai'],
        'TenDayDu' => $data['TenDayDu'],
        'MoTa' => $data['MoTa'] ?? '',
        'SoCauHoi' => intval($data['SoCauHoi'] ?? 0),
        'CachTinhDiem' => $data['CachTinhDiem'] ?? '',
        'TrangThai' => $data['TrangThai'] ?? 'active',
    ], ['%s','%s','%s','%d','%s','%s']);
    return $wpdb->insert_id;
}

function dass21_create_thanh_phan($data) {
    global $wpdb;
    $table = dass21_get_table('ThanhPhanDiem');
    $wpdb->insert($table, [
        'MaLoai' => intval($data['MaLoai']),
        'TenThanhPhan' => $data['TenThanhPhan'],
        'KyHieu' => $data['KyHieu'] ?? null,
        'ThuTu' => intval($data['ThuTu'] ?? 1),
        'CongThucTinh' => $data['CongThucTinh'] ?? null,
        'MoTa' => $data['MoTa'] ?? null
    ], ['%d','%s','%s','%d','%s','%s']);
    return $wpdb->insert_id;
}

function dass21_create_cau_hoi($data) {
    global $wpdb;
    $table = dass21_get_table('CauHoi');
    $wpdb->insert($table, [
        'MaLoai' => intval($data['MaLoai']),
        'NoiDung' => $data['NoiDung'],
        'ThuTu' => intval($data['ThuTu']),
        'NhomCauHoi' => $data['NhomCauHoi'] ?? null,
        'LoaiCauHoi' => $data['LoaiCauHoi'] ?? 'normal',
        'GhiChu' => $data['GhiChu'] ?? null
    ], ['%d','%s','%d','%s','%s','%s']);
    return $wpdb->insert_id;
}

function dass21_create_muc_do($data) {
    global $wpdb;
    $table = dass21_get_table('MucDoPhanLoai');
    $wpdb->insert($table, [
        'MaThanhPhan' => intval($data['MaThanhPhan']),
        'TenMucDo' => $data['TenMucDo'],
        'DiemTu' => intval($data['DiemTu']),
        'DiemDen' => intval($data['DiemDen']),
        'MauSac' => $data['MauSac'] ?? '#6c757d',
        'GhiChu' => $data['GhiChu'] ?? null,
        'ThuTu' => intval($data['ThuTu'] ?? 1),
    ], ['%d','%s','%d','%d','%s','%s','%d']);
    return $wpdb->insert_id;
}

/* -------------------------
   Parser công thức an toàn
   Hỗ trợ:
   - SUM(câu 3,5,10)  -> lấy các câu theo số thứ tự
   - SUM(các câu MP)   -> lấy tất cả câu có NhomCauHoi = 'MP'
   phép toán + - * /
   ------------------------- */

function dass21_compute_from_formula($formula, $answers, $questions_meta = []) {
    // $answers: [thuTu => diem] (thuTu = số thứ tự câu: 1..N)
    // $questions_meta: optional map thuTu => ['NhomCauHoi'=>'MP','LoaiCauHoi'=>'negative'|'positive']
    // Trả về float (tổng)
    $f = trim($formula);

    // 1) chuẩn hóa: đổi "SUM các câu MP" thành SUM_GROUP(MP)
    $f = preg_replace_callback('/SUM\(\s*các\s*câu\s*([A-Za-z0-9_+-]+)\s*\)/iu', function($m){
        return "SUM_GROUP(" . strtoupper(trim($m[1])) . ")";
    }, $f);

    // 2) đổi "SUM(câu 3,5,10)" => SUM_LIST(3,5,10)
    $f = preg_replace_callback('/SUM\(\s*câu\s*([0-9,\s]+)\)/iu', function($m){
        $list = preg_replace('/\s+/', '', $m[1]);
        return "SUM_LIST(" . $list . ")";
    }, $f);

    // 3) hiện chỉ hỗ trợ SUM_LIST và SUM_GROUP, và phép toán + - * /
    // implement SUM_LIST
    $f = preg_replace_callback('/SUM_LIST\(([0-9,]+)\)/', function($m) use ($answers, $questions_meta){
        $parts = explode(',', $m[1]);
        $sum = 0;
        foreach($parts as $p) {
            $i = intval($p);
            if (!isset($answers[$i])) { $val = 0; } else { $val = $answers[$i]; }
            // handle question meta negative -> invert (3 - val) for typical 0..3 scales
            if (isset($questions_meta[$i]) && isset($questions_meta[$i]['LoaiCauHoi']) && $questions_meta[$i]['LoaiCauHoi'] === 'negative') {
                $val = 3 - $val;
            }
            $sum += $val;
        }
        return $sum;
    }, $f);

    // implement SUM_GROUP(NAME) -> sum answers where NhomCauHoi == NAME
    $f = preg_replace_callback('/SUM_GROUP\(([A-Z0-9_+-]+)\)/', function($m) use ($answers, $questions_meta){
        $group = $m[1];
        $sum = 0;
        foreach($questions_meta as $thuTu => $meta) {
            if (isset($meta['NhomCauHoi']) && strtoupper($meta['NhomCauHoi']) === $group) {
                $val = isset($answers[$thuTu]) ? $answers[$thuTu] : 0;
                if (isset($meta['LoaiCauHoi']) && $meta['LoaiCauHoi'] === 'negative') {
                    $val = 3 - $val;
                }
                $sum += $val;
            }
        }
        return $sum;
    }, $f);

    // giờ f chỉ còn là biểu thức số (ví dụ "14 * 2" hoặc "10 + 5/2")
    // để an toàn, chỉ cho phép chữ số, khoảng trắng và toán tử +-*/(). Nếu có kí tự khác -> trả 0
    if (preg_match('/[^0-9+\-.*\/() \t]/', $f)) {
        return 0; // detect unsafe token
    }

    // safe eval: sử dụng PHP math bằng cách tokenizing, nhưng để ngắn gọn ta dùng eval trong sandbox nhỏ:
    // TỐT HƠN LÀ VIẾT MỘT ÉVALUATOR THU NHỎ. Ở đây giới hạn để chỉ phép toán cơ bản.
    try {
        // replace double dots, etc
        $result = 0;
        // use create_functionless eval: (we still must be careful)
        $result = 0;
        // use math_eval: allow only numbers and operators
        // eval wrapper
        @eval('$result = ' . $f . ';');
        if (!is_numeric($result)) return 0;
        return floatval($result);
    } catch (Exception $e) {
        return 0;
    }
}

/* -------------------------
   Hàm tính điểm tổng quát cho 1 bài test dựa trên ChiTietBaiTest
   - Lấy danh sách thành phần từ ThanhPhanDiem (có CongThucTinh)
   - Lấy câu trả lời từ ChiTietBaiTest (MaBT)
   - Lưu kết quả vào KetQuaBaiTest
   ------------------------- */

function dass21_calculate_results_for_baitest($maBaiTest) {
    global $wpdb;
    $tb_tp = dass21_get_table('ThanhPhanDiem');
    $tb_ct = dass21_get_table('ChiTietBaiTest');
    $tb_ch = dass21_get_table('CauHoi');
    $tb_kq = dass21_get_table('KetQuaBaiTest');

    // 1) Lấy MaLoai của bài test
    $maLoai = $wpdb->get_var($wpdb->prepare("SELECT MaLoai FROM " . dass21_get_table('BaiTest') . " WHERE MaBT = %d", $maBaiTest));
    if (!$maLoai) return new WP_Error('no_baitest', 'Bài test không tồn tại');

    // 2) Lấy tất cả câu trả lời của bài test: map thuTu => diem
    $rows = $wpdb->get_results($wpdb->prepare("
        SELECT ch.ThuTu, ch.MaCH, ch.NhomCauHoi, ch.LoaiCauHoi, ct.Diem
        FROM {$tb_ct} ct
        JOIN {$tb_ch} ch ON ct.MaCH = ch.MaCH
        WHERE ct.MaBT = %d
    ", $maBaiTest), ARRAY_A);

    $answers = [];
    $questions_meta = [];
    foreach($rows as $r) {
        $answers[intval($r['ThuTu'])] = intval($r['Diem']);
        $questions_meta[intval($r['ThuTu'])] = [
            'MaCH' => $r['MaCH'],
            'NhomCauHoi' => $r['NhomCauHoi'],
            'LoaiCauHoi' => $r['LoaiCauHoi']
        ];
    }

    // 3) Lấy thành phần điểm của MaLoai
    $components = $wpdb->get_results($wpdb->prepare("SELECT MaThanhPhan, KyHieu, CongThucTinh FROM {$tb_tp} WHERE MaLoai = %d", $maLoai), ARRAY_A);

    // Xóa các KetQua cũ cho bài test
    $wpdb->delete($tb_kq, ['MaBT' => $maBaiTest], ['%d']);

    foreach($components as $comp) {
        $maThanhPhan = intval($comp['MaThanhPhan']);
        $kyHieu = $comp['KyHieu'];
        $formula = $comp['CongThucTinh'];

        // nếu formula null -> thử dùng KyHieu dạng "SUM(các câu KyHieu)" (EQ-Lyusin uses 'SUM các câu MP' trong csdl)
        if (empty($formula) && !empty($kyHieu)) {
            // common pattern in csdl: 'SUM(các câu MP)'
            $formula = "SUM(các câu " . $kyHieu . ")";
        }

        $diem = dass21_compute_from_formula($formula, $answers, $questions_meta);

        // tìm MucDoPhanLoai tương ứng
        $mucRow = $wpdb->get_row($wpdb->prepare("
            SELECT MaMucDo, TenMucDo FROM " . dass21_get_table('MucDoPhanLoai') . " 
            WHERE MaThanhPhan = %d AND %f BETWEEN DiemTu AND DiemDen LIMIT 1
        ", $maThanhPhan, $diem), ARRAY_A);

        $mucDo = $mucRow ? $mucRow['TenMucDo'] : 'Chưa phân loại';
        $maMucDo = $mucRow ? intval($mucRow['MaMucDo']) : null;

        // Insert KetQuaBaiTest
        $wpdb->insert($tb_kq, [
            'MaBT' => $maBaiTest,
            'MaThanhPhan' => $maThanhPhan,
            'DiemThanhPhan' => floatval($diem),
            'MucDo' => $mucDo,
            'MaMucDo' => $maMucDo
        ], ['%d','%d','%f','%s','%d']);
    }

    // cập nhật trạng thái bài test = completed
    $wpdb->update(dass21_get_table('BaiTest'), ['TrangThai' => 'completed'], ['MaBT' => $maBaiTest], ['%s'], ['%d']);

    return true;
}

/* -------------------------
   Import helper: import CSV câu hỏi
   - CSV mẫu:
     MaLoai,ThuTu,NhomCauHoi,LoaiCauHoi,NoiDung
   - Hàm parse & insert
   ------------------------- */

function dass21_import_questions_from_csv($csv_path, $maLoai) {
    if (!file_exists($csv_path)) return new WP_Error('no_file', 'CSV not found');
    $handle = fopen($csv_path, 'r');
    if (!$handle) return new WP_Error('open_failed', 'Cannot open file');

    // Expect header
    $header = fgetcsv($handle);
    $cnt = 0;
    while(($row = fgetcsv($handle)) !== false) {
        // map by header
        $r = array_combine($header, $row);
        dass21_create_cau_hoi([
            'MaLoai' => $maLoai,
            'NoiDung' => $r['NoiDung'] ?? '',
            'ThuTu' => intval($r['ThuTu'] ?? 0),
            'NhomCauHoi' => $r['NhomCauHoi'] ?? null,
            'LoaiCauHoi' => $r['LoaiCauHoi'] ?? 'normal',
        ]);
        $cnt++;
    }
    fclose($handle);
    return $cnt;
}

// ========================
// DELETE TEST FUNCTIONS
// ========================
if ( ! defined( 'ABSPATH' ) ) exit;

function dass21_delete_test_by_name( $tenLoai ) {
    global $wpdb;
    $table_loai = $wpdb->prefix . "LoaiBaiTest";

    // Tìm MaLoai theo tên
    $maLoai = $wpdb->get_var( $wpdb->prepare(
        "SELECT MaLoai FROM {$table_loai} WHERE TenLoai = %s", $tenLoai
    ) );

    if ( ! $maLoai ) return false;

    // Xóa toàn bộ dữ liệu liên quan (ON DELETE CASCADE trong csdl.txt lo xử lý)
    $wpdb->delete( $table_loai, [ 'MaLoai' => $maLoai ], [ '%d' ] );

    return true;
}

function dass21_get_all_tests() {
    global $wpdb;
    $table_loai = $wpdb->prefix . "LoaiBaiTest";
    return $wpdb->get_results("SELECT TenLoai, TenDayDu FROM {$table_loai} ORDER BY TenLoai ASC");
}

