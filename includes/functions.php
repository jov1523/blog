<?php

function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function flash_set($type, $message)
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function flash_take()
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $f = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $f;
}

function require_login()
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function can_write_posts()
{
    $role = $_SESSION['user_role'] ?? '';
    return $role === 'author' || $role === 'admin';
}

function is_admin()
{
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

/**
 * @return string|null basename on success, null if no file, false on validation/upload failure
 */
function save_uploaded_image(array $file, $uploadDir = 'image')
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return false;
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return false;
    }
    if (!class_exists('finfo')) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true)) {
            return false;
        }
        $suffix = $ext === 'jpeg' ? '.jpg' : '.' . $ext;
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $map = [
            'image/jpeg' => '.jpg',
            'image/png' => '.png',
            'image/webp' => '.webp',
            'image/gif' => '.gif',
        ];
        if (!isset($map[$mime])) {
            return false;
        }
        $suffix = $map[$mime];
    }
    $basename = bin2hex(random_bytes(8)) . $suffix;
    $dir = __DIR__ . '/../' . trim($uploadDir, '/\\');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $dest = $dir . DIRECTORY_SEPARATOR . $basename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return false;
    }
    return $basename;
}

function post_excerpt($content, $len = 180)
{
    $plain = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
    if (function_exists('mb_substr')) {
        return mb_strlen($plain) > $len ? mb_substr($plain, 0, $len) . '…' : $plain;
    }
    return strlen($plain) > $len ? substr($plain, 0, $len) . '…' : $plain;
}
