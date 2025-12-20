<?php
// security.php
// 9. SECURITY & VALIDATION

function dass21_validate_nonce($action, $nonce_field = '_wpnonce') {
    if (!isset($_POST[$nonce_field]) || !wp_verify_nonce($_POST[$nonce_field], $action)) {
        wp_die('Security check failed');
    }
}

function dass21_sanitize_input($data) {
    if (is_array($data)) {
        return array_map('dass21_sanitize_input', $data);
    }
    return sanitize_text_field($data);
}

function dass21_check_permissions($capability = 'read') {
    if (!current_user_can($capability)) {
        wp_die('You do not have permission to access this page');
    }
}