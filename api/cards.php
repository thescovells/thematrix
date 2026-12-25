<?php
// ====================================================================
// The Matrix - Cards Management API
// Handles CRUD and image uploads for cards
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

$userId = require_auth();
$action = clean_str($_GET['action'] ?? $_POST['action'] ?? 'list');

// Helper to verify project ownership
function verify_project_ownership($pdo, $projectId, $userId) {
    $stmt = $pdo->prepare("SELECT id FROM thematrix_projects WHERE id = ? AND user_id = ?");
    $stmt->execute([$projectId, $userId]);
    if (!$stmt->fetchColumn()) {
        json_response(['error' => 'Project not found or access denied.'], 403);
    }
}

try {
    if ($action === 'list') {
        $projectId = clean_str($_GET['project_id'] ?? '');
        verify_project_ownership($pdo, $projectId, $userId);

        $stmt = $pdo->prepare("SELECT * FROM thematrix_cards WHERE project_id = ? ORDER BY sort_order ASC, created_at ASC");
        $stmt->execute([$projectId]);
        $cards = $stmt->fetchAll();

        json_response(['cards' => $cards]);

    } elseif ($action === 'create' || $action === 'update') {
        $projectId = clean_str($_POST['project_id'] ?? '');
        verify_project_ownership($pdo, $projectId, $userId);

        $title = clean_str($_POST['title'] ?? '');
        $description = clean_str($_POST['description'] ?? '');
        $url = filter_var($_POST['url'] ?? '', FILTER_VALIDATE_URL) ? trim($_POST['url']) : null;
        $color = clean_str($_POST['color'] ?? '#3b82f6');
        $imageUrl = clean_str($_POST['image_url'] ?? '');

        if (empty($title)) {
            json_response(['error' => 'Card title is required.'], 400);
        }

        // Handle file upload if present
        if (!empty($_FILES['image_file']['tmp_name'])) {
            $file = $_FILES['image_file'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime, $allowedTypes)) {
                json_response(['error' => 'Invalid image format. Allowed: JPG, PNG, WebP, GIF.'], 400);
            }

            $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
            $ext = $extMap[$mime] ?? 'png';
            $filename = 'card_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $targetPath = THEMATRIX_UPLOAD_DIR . $filename;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $imageUrl = THEMATRIX_UPLOAD_URL . $filename;
            } else {
                json_response(['error' => 'Failed to save uploaded image.'], 500);
            }
        }

        if ($action === 'create') {
            $cardId = get_uuid();
            $stmtOrder = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM thematrix_cards WHERE project_id = ?");
            $stmtOrder->execute([$projectId]);
            $sortOrder = $stmtOrder->fetchColumn();

            $stmt = $pdo->prepare("INSERT INTO thematrix_cards (id, project_id, title, description, url, image_url, color, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$cardId, $projectId, $title, $description, $url, $imageUrl, $color, $sortOrder]);

            json_response([
                'success' => true,
                'card' => [
                    'id' => $cardId,
                    'project_id' => $projectId,
                    'title' => $title,
                    'description' => $description,
                    'url' => $url,
                    'image_url' => $imageUrl,
                    'color' => $color,
                    'sort_order' => $sortOrder
                ]
            ]);

        } else { // update
            $cardId = clean_str($_POST['card_id'] ?? '');
            if (empty($cardId)) {
                json_response(['error' => 'Card ID is required for update.'], 400);
            }

            // If new image was not uploaded, keep old image
            if (empty($imageUrl) && !empty($_POST['existing_image_url'])) {
                $imageUrl = clean_str($_POST['existing_image_url']);
            }

            $stmt = $pdo->prepare("UPDATE thematrix_cards SET title = ?, description = ?, url = ?, image_url = ?, color = ? WHERE id = ? AND project_id = ?");
            $stmt->execute([$title, $description, $url, $imageUrl, $color, $cardId, $projectId]);

            json_response(['success' => true]);
        }

    } elseif ($action === 'delete') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $cardId = clean_str($input['card_id'] ?? '');
        $projectId = clean_str($input['project_id'] ?? '');

        verify_project_ownership($pdo, $projectId, $userId);

        $stmt = $pdo->prepare("DELETE FROM thematrix_cards WHERE id = ? AND project_id = ?");
        $stmt->execute([$cardId, $projectId]);

        json_response(['success' => true]);

    } else {
        json_response(['error' => 'Invalid action.'], 400);
    }

} catch (PDOException $e) {
    error_log("Cards API error: " . $e->getMessage());
    json_response(['error' => 'Database error in Cards API: ' . $e->getMessage()], 500);
}
