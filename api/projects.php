<?php
// ====================================================================
// The Matrix - Projects API
// Handles CRUD for projects
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

$userId = require_auth();
$action = clean_str($_GET['action'] ?? $_POST['action'] ?? 'list');

try {
    if ($action === 'list') {
        $stmt = $pdo->prepare("
            SELECT p.*,
                   COUNT(DISTINCT c.id) as card_count,
                   COUNT(DISTINCT d.id) as dimension_count,
                   COUNT(DISTINCT s.id) as survey_count,
                   COUNT(DISTINCT r.id) as respondent_count
            FROM thematrix_projects p
            LEFT JOIN thematrix_cards c ON p.id = c.project_id
            LEFT JOIN thematrix_dimensions d ON p.id = d.project_id
            LEFT JOIN thematrix_surveys s ON p.id = s.project_id
            LEFT JOIN thematrix_respondents r ON p.id = r.project_id
            WHERE p.user_id = ?
            GROUP BY p.id
            ORDER BY p.updated_at DESC, p.created_at DESC
        ");
        $stmt->execute([$userId]);
        $projects = $stmt->fetchAll();

        json_response(['projects' => $projects]);

    } elseif ($action === 'create') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $name = clean_str($input['name'] ?? '');
        $description = clean_str($input['description'] ?? '');
        $allowPublicView = isset($input['allow_public_view']) ? (int)$input['allow_public_view'] : 0;

        if (empty($name)) {
            json_response(['error' => 'Project title is required.'], 400);
        }

        $projectId = get_uuid();
        $shareToken = bin2hex(random_bytes(16));

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO thematrix_projects (id, user_id, name, description, share_token, allow_public_view) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$projectId, $userId, $name, $description, $shareToken, $allowPublicView]);

        // Automatically create 3 default starter dimensions for convenience
        $defaultDims = [
            ['name' => 'Market Differentiation', 'scale_type' => 'bipolar', 'min_val' => -2, 'max_val' => 2, 'min_label' => 'Commodity / Common', 'max_label' => 'Breakthrough / Unique', 'mid_label' => 'Moderate'],
            ['name' => 'Feasibility & Effort', 'scale_type' => 'bipolar', 'min_val' => -2, 'max_val' => 2, 'min_label' => 'High Effort / Complex', 'max_label' => 'Low Effort / Easy', 'mid_label' => 'Moderate'],
            ['name' => 'Revenue & Growth Potential', 'scale_type' => 'bipolar', 'min_val' => -2, 'max_val' => 2, 'min_label' => 'Modest Upside', 'max_label' => 'Transformative Upside', 'mid_label' => 'Healthy Margin']
        ];

        $dimIds = [];
        foreach ($defaultDims as $i => $dd) {
            $dId = get_uuid();
            $dimIds[] = $dId;
            $stmtD = $pdo->prepare("INSERT INTO thematrix_dimensions (id, project_id, name, scale_type, min_value, max_value, step, min_label, max_label, mid_label, sort_order) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)");
            $stmtD->execute([$dId, $projectId, $dd['name'], $dd['scale_type'], $dd['min_val'], $dd['max_val'], $dd['min_label'], $dd['max_label'], $dd['mid_label'], $i + 1]);
        }

        // Automatically create default starter 2D preset
        $presetId = get_uuid();
        $stmtP = $pdo->prepare("
            INSERT INTO thematrix_presets (id, project_id, name, description, x_dimension_id, y_dimension_id, z_dimension_id, quad_tl_name, quad_tr_name, quad_bl_name, quad_br_name, sort_order)
            VALUES (?, ?, 'Strategic Value Matrix', 'Effort vs Revenue Impact', ?, ?, ?, 'Quick Wins', 'Strategic Pillars', 'Low Priority', 'Time Traps', 1)
        ");
        $stmtP->execute([$presetId, $projectId, $dimIds[1], $dimIds[2], $dimIds[0]]);

        $pdo->commit();

        json_response([
            'success' => true,
            'project' => [
                'id' => $projectId,
                'name' => $name,
                'description' => $description,
                'share_token' => $shareToken,
                'allow_public_view' => $allowPublicView
            ]
        ]);

    } elseif ($action === 'update') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $projectId = clean_str($input['project_id'] ?? '');
        $name = clean_str($input['name'] ?? '');
        $description = clean_str($input['description'] ?? '');
        $allowPublicView = isset($input['allow_public_view']) ? (int)$input['allow_public_view'] : 0;

        if (empty($name)) {
            json_response(['error' => 'Project title is required.'], 400);
        }

        $stmt = $pdo->prepare("UPDATE thematrix_projects SET name = ?, description = ?, allow_public_view = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$name, $description, $allowPublicView, $projectId, $userId]);

        json_response(['success' => true]);

    } elseif ($action === 'delete') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $projectId = clean_str($input['project_id'] ?? '');

        $stmt = $pdo->prepare("DELETE FROM thematrix_projects WHERE id = ? AND user_id = ?");
        $stmt->execute([$projectId, $userId]);

        json_response(['success' => true]);

    } else {
        json_response(['error' => 'Invalid action.'], 400);
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Projects API error: " . $e->getMessage());
    json_response(['error' => 'Database error in Projects API: ' . $e->getMessage()], 500);
}
