<?php
// Saves only the "SEO" tab's fields (Meta Title, Meta Descriptions, Meta Keyword).
// Expects $categoryController, $categoryId, $category already set by the caller.

$data = [
    'meta_title'       => trim($_POST['meta_title'] ?? ($category['meta_title'] ?? '')),
    'meta_description' => trim($_POST['meta_description'] ?? ($category['meta_description'] ?? '')),
    'meta_keywords'    => trim($_POST['meta_keywords'] ?? ($category['meta_keywords'] ?? '')),
];

if ($categoryController->updateCategory($categoryId, $data)) {
    $_SESSION['success_message'] = 'SEO settings updated successfully!';
    header('Location: edit-category.php?id=' . $categoryId . '&tab=seo');
    exit;
} else {
    $error = 'Failed to update SEO settings. Please try again.';
}
