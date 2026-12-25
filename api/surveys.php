<?php
// ====================================================================
// The Matrix - Surveys Management API
// Handles creation and management of survey campaigns
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

$userId = require_auth();
$action = clean_str($_GET['action'] ?? $_POST['action'] ?? 'list');

// Automatically ensure surveys and respondents tables exist
function ensure_surveys_schema($pdo) {
    static $ensured = false;
    if ($ensured) return;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `thematrix_surveys` (
                `id` CHAR(36) NOT NULL PRIMARY KEY,
                `project_id` CHAR(36) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `description` TEXT DEFAULT NULL,
                `slug` VARCHAR(64) NOT NULL UNIQUE,
                `status` ENUM('active', 'closed') DEFAULT 'active',
                `include_certainty` TINYINT(1) DEFAULT 1,
                `allow_comments` TINYINT(1) DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_project_surveys` (`project_id`),
                INDEX `idx_survey_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `thematrix_respondents` (
                `id` CHAR(36) NOT NULL PRIMARY KEY,
                `survey_id` CHAR(36) DEFAULT NULL,
                `project_id` CHAR(36) NOT NULL,
                `respondent_name` VARCHAR(255) DEFAULT 'Anonymous',
                `respondent_email` VARCHAR(255) DEFAULT NULL,
                `respondent_role` VARCHAR(255) DEFAULT NULL,
                `is_admin_entry` TINYINT(1) DEFAULT 0,
                `ip_hash` VARCHAR(64) DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_survey_respondents` (`survey_id`),
                INDEX `idx_project_respondents` (`project_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        $ensured = true;
    } catch (Throwable $t) {
        error_log("Schema auto-ensure failed in surveys.php: " . $t->getMessage());
    }
}

function verify_project_ownership($pdo, $projectId, $userId) {
    if (empty($projectId)) {
        json_response(['error' => 'Missing project ID.'], 400);
    }
    // Allow project owner or projects with allow_public_view enabled
    $stmt = $pdo->prepare("SELECT id FROM thematrix_projects WHERE id = ? AND (user_id = ? OR allow_public_view = 1)");
    $stmt->execute([$projectId, $userId]);
    if (!$stmt->fetchColumn()) {
        json_response(['error' => 'Project not found or access denied.'], 403);
    }
}

try {
    ensure_surveys_schema($pdo);
    if ($action === 'list') {
        $projectId = clean_str($_GET['project_id'] ?? '');
        verify_project_ownership($pdo, $projectId, $userId);

        $stmt = $pdo->prepare("
            SELECT s.*, 
                   COUNT(DISTINCT r.id) as respondent_count,
                   MAX(r.created_at) as latest_response_at
            FROM thematrix_surveys s
            LEFT JOIN thematrix_respondents r ON s.id = r.survey_id
            WHERE s.project_id = ?
            GROUP BY s.id
            ORDER BY s.created_at DESC
        ");
        $stmt->execute([$projectId]);
        $surveys = $stmt->fetchAll();

        json_response(['surveys' => $surveys]);

    } elseif ($action === 'create') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $projectId = clean_str($input['project_id'] ?? '');
        verify_project_ownership($pdo, $projectId, $userId);

        $title = clean_str($input['title'] ?? 'Stakeholder Feedback');
        $description = clean_str($input['description'] ?? '');
        $includeCertainty = isset($input['include_certainty']) ? (int)$input['include_certainty'] : 1;
        $allowComments = isset($input['allow_comments']) ? (int)$input['allow_comments'] : 1;

        $surveyId = get_uuid();
        $slug = bin2hex(random_bytes(6)); // 12-char unique slug

        $stmt = $pdo->prepare("INSERT INTO thematrix_surveys (id, project_id, title, description, slug, status, include_certainty, allow_comments) VALUES (?, ?, ?, ?, ?, 'active', ?, ?)");
        $stmt->execute([$surveyId, $projectId, $title, $description, $slug, $includeCertainty, $allowComments]);

        $surveyUrl = get_base_url() . '/survey.php?slug=' . $slug;

        json_response([
            'success' => true,
            'survey' => [
                'id' => $surveyId,
                'project_id' => $projectId,
                'title' => $title,
                'description' => $description,
                'slug' => $slug,
                'survey_url' => $surveyUrl,
                'status' => 'active'
            ]
        ]);

    } elseif ($action === 'toggle_status') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $surveyId = clean_str($input['survey_id'] ?? '');
        $projectId = clean_str($input['project_id'] ?? '');
        $status = clean_str($input['status'] ?? 'active');

        if (!in_array($status, ['active', 'closed'])) {
            json_response(['error' => 'Invalid status.'], 400);
        }

        verify_project_ownership($pdo, $projectId, $userId);

        $stmt = $pdo->prepare("UPDATE thematrix_surveys SET status = ? WHERE id = ? AND project_id = ?");
        $stmt->execute([$status, $surveyId, $projectId]);

        json_response(['success' => true]);

    } elseif ($action === 'delete') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $surveyId = clean_str($input['survey_id'] ?? '');
        $projectId = clean_str($input['project_id'] ?? '');

        verify_project_ownership($pdo, $projectId, $userId);

        $stmt = $pdo->prepare("DELETE FROM thematrix_surveys WHERE id = ? AND project_id = ?");
        $stmt->execute([$surveyId, $projectId]);

        json_response(['success' => true]);

    } else {
        json_response(['error' => 'Invalid action.'], 400);
    }

} catch (Throwable $e) {
    error_log("Surveys API error: " . $e->getMessage());
    json_response(['error' => 'Surveys API error: ' . $e->getMessage()], 500);
}
