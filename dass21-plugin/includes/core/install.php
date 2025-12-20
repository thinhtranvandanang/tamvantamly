<?php
// 1. TẠO BẢNG KHI CÀI ĐẶT - TÍCH HỢP CÁC BẢNG TỪ CSDL.TXT

register_activation_hook(plugin_dir_path(__DIR__) . 'dass21-plugin.php', 'dass21_install');

function dass21_install() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    // Tạo các bảng từ csdl.txt (tất cả bảng chính, giữ ngắn gọn)
    $tables = [
        // SinhVien
        "CREATE TABLE {$wpdb->prefix}sinhvien (
            MaSV INT AUTO_INCREMENT PRIMARY KEY,
            MaSo VARCHAR(20),
            HoTen VARCHAR(100) NOT NULL,
            Lop VARCHAR(50),
            NgaySinh DATE,
            Email VARCHAR(100) UNIQUE,
            NgayTao DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email (Email)
        ) $charset_collate;",

        // TaiKhoanLienKet
        "CREATE TABLE {$wpdb->prefix}taikhoanlienket (
            MaSV INT NOT NULL,
            WPUserID BIGINT(20) UNSIGNED NOT NULL,
            Email VARCHAR(100) NOT NULL,
            NgayLienKet DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (MaSV, WPUserID),
            INDEX idx_email (Email)
        ) $charset_collate;",

        // LoaiBaiTest
        "CREATE TABLE {$wpdb->prefix}loaibaitest (
            MaLoai INT AUTO_INCREMENT PRIMARY KEY,
            TenLoai VARCHAR(100) NOT NULL UNIQUE,
            TenDayDu VARCHAR(255) NOT NULL,
            MoTa TEXT,
            SoCauHoi INT NOT NULL,
            CachTinhDiem TEXT,
            TrangThai ENUM('active', 'inactive') DEFAULT 'active',
            NgayTao DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tenloai (TenLoai),
            INDEX idx_trangthai (TrangThai)
        ) $charset_collate;",

        // ThanhPhanDiem
        "CREATE TABLE {$wpdb->prefix}thanhphandiem (
            MaThanhPhan INT AUTO_INCREMENT PRIMARY KEY,
            MaLoai INT NOT NULL,
            TenThanhPhan VARCHAR(100) NOT NULL,
            KyHieu VARCHAR(20),
            ThuTu INT DEFAULT 1,
            CongThucTinh TEXT,
            MoTa TEXT,
            INDEX idx_maloai_thutu (MaLoai, ThuTu),
            INDEX idx_kyhieu (KyHieu)
        ) $charset_collate;",

        // MucDoPhanLoai
        "CREATE TABLE {$wpdb->prefix}mucdophanloai (
            MaMucDo INT AUTO_INCREMENT PRIMARY KEY,
            MaThanhPhan INT NOT NULL,
            TenMucDo VARCHAR(50) NOT NULL,
            DiemTu INT NOT NULL,
            DiemDen INT NOT NULL,
            MauSac VARCHAR(7) DEFAULT '#6c757d',
            GhiChu TEXT,
            ThuTu INT DEFAULT 1,
            INDEX idx_thanhphan_diem (MaThanhPhan, DiemTu, DiemDen)
        ) $charset_collate;",

        // ThangDiem
        "CREATE TABLE {$wpdb->prefix}thangdiem (
            MaThangDiem INT AUTO_INCREMENT PRIMARY KEY,
            MaLoai INT NOT NULL,
            GiaTriMin INT NOT NULL,
            GiaTriMax INT NOT NULL,
            NhanGiaTriMin VARCHAR(100),
            NhanGiaTriMax VARCHAR(100),
            MoTaThangDiem TEXT
        ) $charset_collate;",

        // CauHoi
        "CREATE TABLE {$wpdb->prefix}cauhoi (
            MaCH INT AUTO_INCREMENT PRIMARY KEY,
            MaLoai INT NOT NULL,
            NoiDung TEXT NOT NULL,
            ThuTu INT NOT NULL,
            NhomCauHoi VARCHAR(20),
            LoaiCauHoi ENUM('positive', 'negative', 'normal') DEFAULT 'normal',
            GhiChu TEXT,
            UNIQUE KEY unique_question_order (MaLoai, ThuTu),
            INDEX idx_maloai_nhom (MaLoai, NhomCauHoi),
            INDEX idx_loaicauhoi (LoaiCauHoi)
        ) $charset_collate;",

        // BaiTest
        "CREATE TABLE {$wpdb->prefix}baitest (
            MaBT INT AUTO_INCREMENT PRIMARY KEY,
            MaSV INT NOT NULL,
            MaLoai INT NOT NULL,
            NgayLam DATETIME DEFAULT CURRENT_TIMESTAMP,
            TrangThai ENUM('doing', 'completed', 'cancelled') DEFAULT 'doing',
            TongThoiGian INT DEFAULT 0,
            DiemIP VARCHAR(45),
            UserAgent TEXT,
            GhiChu TEXT,
            NgayCapNhat DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_masv_ngaylam (MaSV, NgayLam),
            INDEX idx_maloai_trangthai (MaLoai, TrangThai),
            INDEX idx_trangthai (TrangThai)
        ) $charset_collate;",

        // ChiTietBaiTest
        "CREATE TABLE {$wpdb->prefix}chitietbaitest (
            MaBT INT,
            MaCH INT,
            Diem INT NOT NULL,
            ThoiGianTraLoi INT DEFAULT 0,
            NgayTraLoi DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (MaBT, MaCH),
            INDEX idx_diem (Diem)
        ) $charset_collate;",

        // KetQuaBaiTest
        "CREATE TABLE {$wpdb->prefix}ketquabaitest (
            MaKetQua INT AUTO_INCREMENT PRIMARY KEY,
            MaBT INT NOT NULL,
            MaThanhPhan INT NOT NULL,
            DiemThanhPhan FLOAT NOT NULL,
            MucDo VARCHAR(50),
            MaMucDo INT,
            NgayTinh DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_result (MaBT, MaThanhPhan),
            INDEX idx_mabt (MaBT),
            INDEX idx_mathanhphan (MaThanhPhan),
            INDEX idx_mucdo (MucDo)
        ) $charset_collate;",

        // NhanVienTuVan
        "CREATE TABLE {$wpdb->prefix}nhanvientuvan (
            MaNV INT AUTO_INCREMENT PRIMARY KEY,
            HoTen VARCHAR(100) NOT NULL,
            Email VARCHAR(100) UNIQUE,
            SoDienThoai VARCHAR(20),
            ChucVu VARCHAR(50),
            ChuyenMon TEXT,
            KinhNghiem INT DEFAULT 0,
            TrangThai ENUM('active', 'inactive') DEFAULT 'active',
            NgayTao DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email (Email),
            INDEX idx_trangthai (TrangThai),
            INDEX idx_hoten (HoTen)
        ) $charset_collate;",

        // ThamVan
        "CREATE TABLE {$wpdb->prefix}thamvan (
            MaTV INT AUTO_INCREMENT PRIMARY KEY,
            MaSV INT NOT NULL,
            NgayGio DATETIME NOT NULL,
            HinhThuc VARCHAR(50) DEFAULT 'Trực tiếp',
            TrangThai ENUM('cho_xac_nhan', 'da_xac_nhan', 'dang_thuc_hien', 'hoan_thanh', 'huy_bo') DEFAULT 'cho_xac_nhan',
            MaBT INT,
            LyDoThamVan TEXT,
            DiaChi VARCHAR(255),
            LinkOnline VARCHAR(500),
            GhiChu TEXT,
            NgayTao DATETIME DEFAULT CURRENT_TIMESTAMP,
            NgayCapNhat DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_masv_ngaygio (MaSV, NgayGio),
            INDEX idx_ngaygio (NgayGio),
            INDEX idx_trangthai (TrangThai),
            INDEX idx_hinhthuc (HinhThuc)
        ) $charset_collate;",

        // PhanCongTuVan
        "CREATE TABLE {$wpdb->prefix}phancongtuvan (
            MaTV INT,
            MaNV INT,
            VaiTro ENUM('chinh', 'phu') DEFAULT 'chinh',
            NgayPhanCong DATETIME DEFAULT CURRENT_TIMESTAMP,
            GhiChu VARCHAR(255),
            PRIMARY KEY (MaTV, MaNV),
            INDEX idx_manv_vaitro (MaNV, VaiTro)
        ) $charset_collate;",

        // CauHoiTuVan
        "CREATE TABLE {$wpdb->prefix}cauhoituvan (
            MaCHTV INT AUTO_INCREMENT PRIMARY KEY,
            NoiDung TEXT NOT NULL,
            LoaiCauHoi ENUM('mo_dau', 'danh_gia', 'giai_phap', 'ket_thuc') DEFAULT 'danh_gia',
            ThuTu INT DEFAULT 1,
            TrangThai ENUM('active', 'inactive') DEFAULT 'active',
            GhiChu TEXT,
            INDEX idx_loai_thutu (LoaiCauHoi, ThuTu),
            INDEX idx_trangthai (TrangThai)
        ) $charset_collate;",

        // Bảng cũ để tương thích
        "CREATE TABLE {$wpdb->prefix}dass21_results (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT(20) UNSIGNED NOT NULL,
            scoreD INT, 
            scoreA INT, 
            scoreS INT,
            resultD VARCHAR(20), 
            resultA VARCHAR(20), 
            resultS VARCHAR(20),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_created_at (created_at)
        ) $charset_collate;"
    ];

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    foreach ($tables as $sql) {
        dbDelta($sql);
    }
}