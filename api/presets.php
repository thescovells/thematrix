<?php
// ====================================================================
// The Matrix - Presets Management API
// Handles CRUD for saved matrix arrangements and quadrant names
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

        $stmt = $pdo->prepare("SELECT * FROM thematrix_presets WHERE project_id = ? ORDER BY sort_order ASC, created_at ASC");
        $stmt->execute([$projectId]);
        $presets = $stmt->fetchAll();

        json_response(['presets' => $presets]);

    } elseif ($action === 'create' || $action === 'update') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $projectId = clean_str($input['project_id'] ?? '');
        verify_project_ownership($pdo, $projectId, $userId);

        $name = clean_str($input['name'] ?? '');
        $description = clean_str($input['description'] ?? '');
        $xDimId = clean_str($input['x_dimension_id'] ?? '');
        $yDimId = clean_str($input['y_dimension_id'] ?? '');
        $zDimId = !empty($input['z_dimension_id']) ? clean_str($input['z_dimension_id']) : null;

        $quadTL = clean_str($input['quad_tl_name'] ?? 'Top Left');
        $quadTR = clean_str($input['quad_tr_name'] ?? 'Top Right');
        $quadBL = clean_str($input['quad_bl_name'] ?? 'Bottom Left');
        $quadBR = clean_str($input['quad_br_name'] ?? 'Bottom Right');

        if (empty($name)) {
            json_response(['error' => 'Preset name is required.'], 400);
        }
        if (empty($xDimId) || empty($yDimId)) {
            json_response(['error' => 'Both X and Y dimensions must be selected.'], 400);
        }

        if ($action === 'create') {
            $presetId = get_uuid();
            $stmtOrder = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM thematrix_presets WHERE project_id = ?");
            $stmtOrder->execute([$projectId]);
            $sortOrder = $stmtOrder->fetchColumn();

            $stmt = $pdo->prepare("INSERT INTO thematrix_presets (id, project_id, name, description, x_dimension_id, y_dimension_id, z_dimension_id, quad_tl_name, quad_tr_name, quad_bl_name, quad_br_name, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$presetId, $projectId, $name, $description, $xDimId, $yDimId, $zDimId, $quadTL, $quadTR, $quadBL, $quadBR, $sortOrder]);

            json_response([
                'success' => true,
                'preset' => [
                    'id' => $presetId,
                    'project_id' => $projectId,
                    'name' => $name,
                    'description' => $description,
                    'x_dimension_id' => $xDimId,
                    'y_dimension_id' => $yDimId,
                    'z_dimension_id' => $zDimId,
                    'quad_tl_name' => $quadTL,
                    'quad_tr_name' => $quadTR,
                    'quad_bl_name' => $quadBL,
                    'quad_br_name' => $quadBR,
                    'sort_order' => $sortOrder
                ]
            ]);

        } else { // update
            $presetId = clean_str($input['preset_id'] ?? '');
            if (empty($presetId)) {
                json_response(['error' => 'Preset ID is required for update.'], 400);
            }

            $stmt = $pdo->prepare("UPDATE thematrix_presets SET name = ?, description = ?, x_dimension_id = ?, y_dimension_id = ?, z_dimension_id = ?, quad_tl_name = ?, quad_tr_name = ?, quad_bl_name = ?, quad_br_name = ? WHERE id = ? AND project_id = ?");
            $stmt->execute([$name, $description, $xDimId, $yDimId, $zDimId, $quadTL, $quadTR, $quadBL, $quadBR, $presetId, $projectId]);

            json_response(['success' => true]);
        }

    } elseif ($action === 'delete') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $presetId = clean_str($input['preset_id'] ?? '');
        $projectId = clean_str($input['project_id'] ?? '');

        verify_project_ownership($pdo, $projectId, $userId);

        $stmt = $pdo->prepare("DELETE FROM thematrix_presets WHERE id = ? AND project_id = ?");
        $stmt->execute([$presetId, $projectId]);

        json_response(['success' => true]);

    } else {
        json_response(['error' => 'Invalid action.'], 400);
    }

} catch (PDOException $e) {
    error_log("Presets API error: " . $e->getMessage());
    json_response(['error' => 'Database error in Presets API: ' . $e->getMessage()], 500);
}
