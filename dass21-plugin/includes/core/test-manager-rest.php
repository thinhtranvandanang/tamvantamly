<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class DASS21_Test_Manager_REST {

    // Các bảng trong cùng DB với WordPress
    private static $t_sinhvien = 'SinhVien';
    private static $t_taikhoan = 'TaiKhoanLienKet';
    private static $t_baitest  = 'BaiTest';
    private static $t_chitiet  = 'ChiTietBaiTest';
    private static $t_ketqua   = 'KetQuaBaiTest';
    private static $t_thanhphan= 'ThanhPhanDiem';

    public static function init() {
        add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
		add_action( 'wp_login', [ __CLASS__, 'auto_link_user_by_masv' ], 10, 2 );
    }

    public static function register_routes() {
        register_rest_route( 'dass21/v1', '/start-test', [
            'methods' => 'POST',
            'callback' => [ __CLASS__, 'handle_start_test' ],
            'permission_callback' => fn() => is_user_logged_in(),
        ] );

        register_rest_route( 'dass21/v1', '/save-answer', [
            'methods' => 'POST',
            'callback' => [ __CLASS__, 'handle_save_answer' ],
            'permission_callback' => fn() => is_user_logged_in(),
        ] );

        register_rest_route( 'dass21/v1', '/complete-test', [
            'methods' => 'POST',
            'callback' => [ __CLASS__, 'handle_complete_test' ],
            'permission_callback' => fn() => is_user_logged_in(),
        ] );
    }

  /** 🔹 Link user WP với SinhVien dựa mã số */  
public static function auto_link_user_by_masv( $user_login, $user ) {  
    global $wpdb;  
    $maso = $user->user_login ?? ''; // Dùng user_login thay vì email  
    if ( ! $maso ) return;  
  
    $sv = $wpdb->get_row( $wpdb->prepare(  
        "SELECT MaSV FROM " . self::$t_sinhvien . " WHERE MaSo = %s LIMIT 1",  
        $maso  
    ), ARRAY_A );  
  
    if ( $sv ) {  
        $exists = $wpdb->get_var( $wpdb->prepare(  
            "SELECT 1 FROM " . self::$t_taikhoan . " WHERE MaSV = %d AND WPUserID = %d LIMIT 1",  
            intval($sv['MaSV']), get_current_user_id()  
        ) );  
  
        if ( ! $exists ) {  
            $wpdb->insert(  
                self::$t_taikhoan,  
                [  
                    'MaSV' => intval($sv['MaSV']),  
                    'WPUserID' => get_current_user_id(),  
                    'Email' => $user->user_email, // Giữ lại email để audit  
                    'NgayLienKet' => current_time( 'mysql' )  
                ],  
                [ '%d','%d','%s','%s' ]  
            );  
        }  
    }  
}


    /** 🔹 Bắt đầu test */
    public static function handle_start_test( WP_REST_Request $req ) {
        global $wpdb;
        $user_id = get_current_user_id();
        $maLoai  = intval( $req->get_param('maLoai') ?: 1 );

        $masv = $wpdb->get_var( $wpdb->prepare(
            "SELECT MaSV FROM " . self::$t_taikhoan . " WHERE WPUserID = %d LIMIT 1",
            $user_id
        ) );

        if ( ! $masv ) {
            return new WP_REST_Response([ 'error' => 'Không tìm thấy sinh viên' ], 400);
        }

        $wpdb->insert(
            self::$t_baitest,
            [
                'MaSV' => $masv,
                'MaLoai' => $maLoai,
                'TrangThai' => 'doing',
                'NgayLam' => current_time( 'mysql' )
            ],
            [ '%d','%d','%s','%s' ]
        );
        return new WP_REST_Response([ 'success' => true, 'MaBT' => $wpdb->insert_id ], 200);
    }

    /** 🔹 Lưu câu trả lời */
    public static function handle_save_answer( WP_REST_Request $req ) {
        global $wpdb;
        $MaBT = intval($req->get_param('MaBT'));
        $MaCH = intval($req->get_param('MaCH'));
        $Diem = intval($req->get_param('Diem'));

        if ( ! $MaBT || ! $MaCH ) {
            return new WP_REST_Response([ 'error' => 'Thiếu tham số' ], 400);
        }

        $sql = $wpdb->prepare(
            "INSERT INTO " . self::$t_chitiet . " (MaBT, MaCH, Diem, NgayTraLoi)
             VALUES (%d,%d,%d,%s)
             ON DUPLICATE KEY UPDATE Diem=VALUES(Diem), NgayTraLoi=VALUES(NgayTraLoi)",
            $MaBT, $MaCH, $Diem, current_time( 'mysql' )
        );
        $wpdb->query($sql);

        return new WP_REST_Response([ 'success' => true ], 200);
    }

    /** 🔹 Hoàn thành test */
    public static function handle_complete_test( WP_REST_Request $req ) {
        global $wpdb;
        $MaBT = intval($req->get_param('MaBT'));
        if ( ! $MaBT ) return new WP_REST_Response([ 'error' => 'Thiếu MaBT' ], 400);

        $wpdb->update(
            self::$t_baitest,
            [ 'TrangThai' => 'completed', 'NgayCapNhat' => current_time('mysql') ],
            [ 'MaBT' => $MaBT ],
            [ '%s','%s' ], [ '%d' ]
        );

        // gọi SP tính kết quả
        $wpdb->query( "CALL TinhKetQuaBaiTest(" . intval($MaBT) . ")" );

        $results = $wpdb->get_results( $wpdb->prepare(
            "SELECT k.MaThanhPhan, t.TenThanhPhan, k.DiemThanhPhan, k.MucDo
             FROM " . self::$t_ketqua . " k
             JOIN " . self::$t_thanhphan . " t ON k.MaThanhPhan=t.MaThanhPhan
             WHERE k.MaBT=%d",
            $MaBT
        ), ARRAY_A );

        return new WP_REST_Response([ 'success' => true, 'results' => $results ], 200);
    }
}

DASS21_Test_Manager_REST::init();
