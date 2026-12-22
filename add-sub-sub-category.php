<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/includes/category-edit-helpers.php';

$controller     = new CategoryController();
$builderLevel   = 3;
$createLevel    = 3;
$error          = '';
$category       = [];
$mainCategories = $controller->getMainCategories();
$mainMap = [];
foreach ($mainCategories as $mc) {
    $mainMap[(int)$mc['id']] = $mc['name'];
}
$subCategories = [];
foreach ($controller->getSubCategories() as $sc) {
    $sc['parent_name'] = $mainMap[(int)($sc['parent_id'] ?? 0)] ?? '';
    $subCategories[] = $sc;
}
$preselectParentId = isset($_GET['parent_id']) && is_numeric($_GET['parent_id']) ? (int)$_GET['parent_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/category-save-create.php';
}

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

require __DIR__ . '/includes/category-add-builder.php';
