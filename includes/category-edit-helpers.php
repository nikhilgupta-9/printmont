<?php
// Shared helpers for the category edit pages (edit-category.php,
// edit-category-desktop.php, edit-category-mobile.php) so the upload/remove
// logic is defined once instead of duplicated per page.

if (!function_exists('uploadEditImg')) {
    function uploadEditImg($fileKey, $subdir, $existing = '') {
        if (empty($_FILES[$fileKey]['name'])) return $existing;
        $file = $_FILES[$fileKey];
        $allowed = ['jpg','jpeg','png','gif','webp','svg'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed) || $file['size'] > 5*1024*1024) return $existing;
        $subdir = trim($subdir, '/');
        $prefix = $subdir !== '' ? "{$subdir}/" : '';
        $dir = __DIR__ . "/../uploads/category/{$prefix}";
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        // Remove old file
        if ($existing && file_exists(__DIR__ . '/../' . $existing)) @unlink(__DIR__ . '/../' . $existing);
        $fn = uniqid() . '_' . time() . '.' . $ext;
        return move_uploaded_file($file['tmp_name'], $dir . $fn) ? "uploads/category/{$prefix}{$fn}" : $existing;
    }
}

if (!function_exists('removeImg')) {
    function removeImg($col, $category) {
        if (!empty($category[$col]) && file_exists(__DIR__ . '/../' . $category[$col])) {
            @unlink(__DIR__ . '/../' . $category[$col]);
        }
        return '';
    }
}
