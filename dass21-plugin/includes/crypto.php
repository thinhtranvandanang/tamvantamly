<?php
// includes/crypto.php

// Đường dẫn tới public key
function dass21_get_public_key_pem() {
    // sửa đường dẫn cho phù hợp
    $pub_path = plugin_dir_path(__FILE__) . '../keys/admin_public.pem';
    if (!file_exists($pub_path)) return false;
    return file_get_contents($pub_path);
}

/**
 * Mã hoá $plaintext (string) trả về JSON string chứa ciphertext, iv, tag, encrypted_key (base64)
 * Nếu lỗi trả false.
 */
function dass21_encrypt_to_json($plaintext) {
    $public_pem = dass21_get_public_key_pem();
    if (!$public_pem) return false;

    // 1) sinh AES-256 key
    $aes_key = random_bytes(32); // 32 bytes = 256 bits
    $iv = random_bytes(12);      // 12 bytes recommended for GCM
    $tag = '';

    // AES-256-GCM encrypt, lấy raw output (OPENSSL_RAW_DATA) và tag
    $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $aes_key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false) return false;

    // 2) mã hoá AES key bằng RSA public key (OAEP)
    $pub = openssl_pkey_get_public($public_pem);
    if (!$pub) return false;
    $ok = openssl_public_encrypt($aes_key, $enc_key_bin, $pub, OPENSSL_PKCS1_OAEP_PADDING);
    openssl_free_key($pub);
    if (!$ok) return false;

    // 3) build JSON (base64 tất cả thành phần nhị phân)
    $obj = array(
        'ciphertext'    => base64_encode($cipher),
        'iv'            => base64_encode($iv),
        'tag'           => base64_encode($tag),
        'encrypted_key' => base64_encode($enc_key_bin),
        // optional: 'kver' => 1
    );

    return wp_json_encode($obj); // dùng WP helper, an toàn
}
