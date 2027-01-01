<?php
header("Content-Type: application/json");
require_once(__DIR__ . '/cors.php');
require_once(__DIR__ . '/../config/database.php');
require_once(__DIR__ . '/../config/product-filters-schema.php');

try {
    $database = new Database();
    $db = $database->getConnection();
    $filters = pfGetApiFilterGroups($db);

    echo json_encode([
        "success" => true,
        "filters" => $filters,
        "count"   => count($filters),
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage(),
    ]);
}
