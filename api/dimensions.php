<?php
// ====================================================================
// The Matrix - Dimensions Management API
// Handles CRUD for scoring dimensions
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

$userId = require_auth();
$action = clean_str($_GET['action'] ?? $_POST['action'] ?? 'list');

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

        $stmt = $pdo->prepare("SELECT * FROM thematrix_dimensions WHERE project_id = ? ORDER BY sort_order ASC, created_at ASC");
        $stmt->execute([$projectId]);
        $dims = $stmt->fetchAll();

        json_response(['dimensions' => $dims]);

    } elseif ($action === 'create' || $action === 'update') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $projectId = clean_str($input['project_id'] ?? '');
        verify_project_ownership($pdo, $projectId, $userId);

        $name = clean_str($input['name'] ?? '');
        $description = clean_str($input['description'] ?? '');
        $scaleType = clean_str($input['scale_type'] ?? 'bipolar');
        $minVal = isset($input['min_value']) ? (float)$input['min_value'] : -2.0;
        $maxVal = isset($input['max_value']) ? (float)$input['max_value'] : 2.0;
        $step = isset($input['step']) ? (float)$input['step'] : 1.0;
        $minLabel = clean_str($input['min_label'] ?? 'Low');
        $maxLabel = clean_str($input['max_label'] ?? 'High');
        $midLabel = clean_str($input['mid_label'] ?? 'Moderate');

        if (empty($name)) {
            json_response(['error' => 'Dimension name is required.'], 400);
        }
        if ($minVal >= $maxVal) {
            json_response(['error' => 'Maximum value must be strictly greater than minimum value.'], 400);
        }

        if ($action === 'create') {
            $dimId = get_uuid();
            $stmtOrder = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM thematrix_dimensions WHERE project_id = ?");
            $stmtOrder->execute([$projectId]);
            $sortOrder = $stmtOrder->fetchColumn();

            $stmt = $pdo->prepare("INSERT INTO thematrix_dimensions (id, project_id, name, description, scale_type, min_value, max_value, step, min_label, max_label, mid_label, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$dimId, $projectId, $name, $description, $scaleType, $minVal, $maxVal, $step, $minLabel, $maxLabel, $midLabel, $sortOrder]);

            json_response([
                'success' => true,
                'dimension' => [
                    'id' => $dimId,
                    'project_id' => $projectId,
                    'name' => $name,
                    'description' => $description,
                    'scale_type' => $scaleType,
                    'min_value' => $minVal,
                    'max_value' => $maxVal,
                    'step' => $step,
                    'min_label' => $minLabel,
                    'max_label' => $maxLabel,
                    'mid_label' => $midLabel,
                    'sort_order' => $sortOrder
                ]
            ]);

        } else { // update
            $dimId = clean_str($input['dimension_id'] ?? '');
            if (empty($dimId)) {
                json_response(['error' => 'Dimension ID is required for update.'], 400);
            }

            $stmt = $pdo->prepare("UPDATE thematrix_dimensions SET name = ?, description = ?, scale_type = ?, min_value = ?, max_value = ?, step = ?, min_label = ?, max_label = ?, mid_label = ? WHERE id = ? AND project_id = ?");
            $stmt->execute([$name, $description, $scaleType, $minVal, $maxVal, $step, $minLabel, $maxLabel, $midLabel, $dimId, $projectId]);

            json_response(['success' => true]);
        }

    } elseif ($action === 'delete') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $dimId = clean_str($input['dimension_id'] ?? '');
        $projectId = clean_str($input['project_id'] ?? '');

        verify_project_ownership($pdo, $projectId, $userId);

        $stmt = $pdo->prepare("DELETE FROM thematrix_dimensions WHERE id = ? AND project_id = ?");
        $stmt->execute([$dimId, $projectId]);

        json_response(['success' => true]);

    } else {
        json_response(['error' => 'Invalid action.'], 400);
    }

} catch (PDOException $e) {
    error_log("Dimensions API error: " . $e->getMessage());
    json_response(['error' => 'Database error in Dimensions API: ' . $e->getMessage()], 500);
}
