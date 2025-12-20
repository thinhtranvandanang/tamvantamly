<?php
// 7. THÊM CSS CHO ADMIN

add_action('admin_head', 'dass21_admin_styles');
function dass21_admin_styles() {
    $screen = get_current_screen();
    if (strpos($screen->id, 'dass21') !== false) {
        echo "<style>
        .dass21-stats { display: flex; gap: 15px; margin: 20px 0; }
        .stat-box { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); flex: 1; text-align: center; }
        .stat-box h3 { margin: 0; font-size: 2em; color: #0073aa; }
        .stat-box p { margin: 5px 0 0; color: #666; }
        .quick-actions { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-top: 20px; }
        .widefat th, .widefat td { text-align: center; }
        .button { margin: 2px; }
        .student-form { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .student-form .form-table th { width: 150px; }
        .student-form .form-table input, .student-form .form-table select { width: 100%; max-width: 300px; }
        </style>";
    }
}