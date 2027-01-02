<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Cache-Control, Pragma');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once(__DIR__ . '/../controllers/CategoryLayoutController.php');

try {
    $controller = new CategoryLayoutController();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $isAdmin = !empty($_SESSION['user_id']) || (!empty($_SESSION['logged_in']) && $_SESSION['logged_in'] === true);

    if ($method === 'GET') {
        $target = strtolower(trim($_GET['target'] ?? 'desktop'));
        if (!in_array($target, ['desktop', 'mobile'], true)) {
            $target = 'desktop';
        }
        $action = $_GET['action'] ?? '';

        if ($action === 'all') {
            if (!$isAdmin) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Unauthorized: admin session required.']);
                exit;
            }
            echo json_encode(['success' => true, 'target' => $target, 'data' => $controller->getSections($target)]);
            exit;
        }

        echo json_encode(['success' => true, 'target' => $target, 'data' => $controller->getActiveSections($target)]);
        exit;
    }

    if ($method === 'POST') {
        if (!$isAdmin) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized: admin session required.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $action = $input['action'] ?? '';
        switch ($action) {
            case 'toggle_status':
                echo json_encode($controller->toggleSection((int)($input['id'] ?? 0), (string)($input['status'] ?? '')));
                exit;

            case 'reorder':
                $ids = $input['section_ids'] ?? [];
                if (!is_array($ids) || empty($ids)) {
                    echo json_encode(['success' => false, 'error' => 'Invalid section_ids array.']);
                    exit;
                }
                echo json_encode($controller->reorderSections($ids));
                exit;

            case 'create':
                echo json_encode($controller->createSection($input));
                exit;

            case 'update':
                echo json_encode($controller->updateSection((int)($input['id'] ?? 0), $input));
                exit;

            case 'delete':
                echo json_encode($controller->deleteSection((int)($input['id'] ?? 0)));
                exit;

            case 'reset_defaults':
                echo json_encode($controller->resetDefaults((string)($input['target'] ?? 'desktop')));
                exit;

            case 'upload_image':
                if (empty($_FILES['image']) || !isset($_FILES['image']['error'])) {
                    echo json_encode(['success' => false, 'error' => 'No image file uploaded.']);
                    exit;
                }
                $file = $_FILES['image'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    echo json_encode(['success' => false, 'error' => 'Upload failed (code ' . (int)$file['error'] . ').']);
                    exit;
                }
                if ($file['size'] > 5 * 1024 * 1024) {
                    echo json_encode(['success' => false, 'error' => 'Image must be 5 MB or smaller.']);
                    exit;
                }
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (!in_array($ext, $allowedExts, true) || !in_array($mime, $allowedMimes, true)) {
                    echo json_encode(['success' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.']);
                    exit;
                }
                $slot = preg_replace('/[^a-z0-9_-]/i', '', (string)($input['slot'] ?? 'img'));
                if ($slot === '') $slot = 'img';
                $targetDir = dirname(__DIR__) . '/uploads/category-banners/before-after';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0775, true);
                }
                $filename = 'ba_' . $slot . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $targetDir . '/' . $filename;
                if (!move_uploaded_file($file['tmp_name'], $dest)) {
                    echo json_encode(['success' => false, 'error' => 'Failed to save uploaded image.']);
                    exit;
                }
                echo json_encode([
                    'success' => true,
                    'url' => 'uploads/category-banners/before-after/' . $filename,
                    'message' => 'Image uploaded successfully.'
                ]);
                exit;

            default:
                echo json_encode(['success' => false, 'error' => 'Unknown action.']);
                exit;
        }
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
