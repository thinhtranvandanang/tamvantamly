<?php
if (!defined('ABSPATH')) exit;

// 5. DASHBOARD ADMIN - MENU CHÍNH
add_action('admin_menu', 'dass21_admin_menu');
function dass21_admin_menu() {
    add_menu_page(
        'DASS21 & Tham vấn',
        'Tâm lý học đường',
        'manage_options',
        'dass21-dashboard',
        'dass21_dashboard_page',   // callback định nghĩa trong admin-pages.php
        'dashicons-heart',
        6
    );

    add_submenu_page(
        'dass21-dashboard',
        'Dashboard',
        '📊 Tổng quan',
        'manage_options',
        'dass21-dashboard',
        'dass21_dashboard_page'
    );

    add_submenu_page(
        'dass21-dashboard',
        'Kết quả Test',
        'Kết quả Test',
        'manage_options',
        'dass21-results',
        'dass21_results_page'
    );

    // ✅ Chỉ giữ 1 menu “Lịch tham vấn” → dùng luôn bản quản lý đầy đủ
    add_submenu_page(
        'dass21-dashboard',
        'Lịch tham vấn',
        'Lịch tham vấn',
        'manage_options',
        'dass21-manage-thamvan',
        'dass21_render_manage_thamvan_page'
    );

    add_submenu_page(
        'dass21-dashboard',
        'Quản lý Sinh viên',
        'Quản lý Sinh viên',
        'manage_options',
        'dass21-students',
        'dass21_students_manager_page'
    );

   
    // ✅ BỔ SUNG: Menu Quản lý Đề trắc nghiệm
    add_submenu_page(
        'dass21-dashboard',
        'Quản lý Đề trắc nghiệm',
        'Đề trắc nghiệm',
        'manage_options',
        'dass21_manage_tests',
        'dass21_render_manage_tests_page'
    );
	 // ✅ BỔ SUNG: Menu Import đề trắc nghiệm 
    add_submenu_page(
        'dass21-dashboard',
        'Import Đề tn',
        '📥 Import Đề tn',
        'manage_options',
        'dass21-import-tests',
        'dass21_render_import_page'
    );

}
