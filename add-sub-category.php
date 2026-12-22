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
$builderLevel   = 2;
$createLevel    = 2;
$error          = '';
$category       = [];
$mainCategories = $controller->getMainCategories();
$subCategories  = [];
$preselectParentId = isset($_GET['parent_id']) && is_numeric($_GET['parent_id']) ? (int)$_GET['parent_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/category-save-create.php';
}

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

require __DIR__ . '/includes/category-add-builder.php';
