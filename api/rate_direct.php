<?php
// ====================================================================
// The Matrix - Direct Admin/Internal Rating API
// Allows project owners and internal team to score cards directly
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

$userId = require_auth();
$action = clean_str($_GET['action'] ?? $_POST['action'] ?? 'get');

function verify_project_ownership($pdo, $projectId, $userId) {
    $stmt = $pdo->prepare("SELECT id FROM thematrix_projects WHERE id = ? AND user_id = ?");
    $stmt->execute([$projectId, $userId]);
    if (!$stmt->fetchColumn()) {
        json_response(['error' => 'Project not found or access denied.'], 403);
    }
}

try {
    if ($action === 'get') {
        $projectId = clean_str($_GET['project_id'] ?? '');
        verify_project_ownership($pdo, $projectId, $userId);

        // Fetch or identify admin respondent
        $stmtResp = $pdo->prepare("SELECT id FROM thematrix_respondents WHERE project_id = ? AND is_admin_entry = 1 LIMIT 1");
        $stmtResp->execute([$projectId]);
        $adminRespId = $stmtResp->fetchColumn();

        $scores = [];
        if ($adminRespId) {
            $stmtScores = $pdo->prepare("SELECT card_id, dimension_id, score_value, certainty_weight, comment FROM thematrix_scores WHERE respondent_id = ?");
            $stmtScores->execute([$adminRespId]);
            $scores = $stmtScores->fetchAll();
        }

        json_response(['scores' => $scores]);

    } elseif ($action === 'save') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $projectId = clean_str($input['project_id'] ?? '');
        verify_project_ownership($pdo, $projectId, $userId);

        $ratings = $input['ratings'] ?? [];
        if (!is_array($ratings)) {
            json_response(['error' => 'Ratings array is required.'], 400);
        }

        // Fetch dimensions for normalization
        $stmtDims = $pdo->prepare("SELECT id, min_value, max_value FROM thematrix_dimensions WHERE project_id = ?");
        $stmtDims->execute([$projectId]);
        $dimRows = $stmtDims->fetchAll();
        $dimMap = [];
        foreach ($dimRows as $d) {
            $dimMap[$d['id']] = $d;
        }

        $pdo->beginTransaction();

        // Ensure admin respondent exists
        $stmtResp = $pdo->prepare("SELECT id FROM thematrix_respondents WHERE project_id = ? AND is_admin_entry = 1 LIMIT 1");
        $stmtResp->execute([$projectId]);
        $adminRespId = $stmtResp->fetchColumn();

        if (!$adminRespId) {
            $adminRespId = get_uuid();
            $userName = $_SESSION['thematrix_name'] ?? 'Agency Admin';
            $userEmail = $_SESSION['thematrix_email'] ?? null;
            $stmtInsResp = $pdo->prepare("
                INSERT INTO thematrix_respondents (id, survey_id, project_id, respondent_name, respondent_email, respondent_role, is_admin_entry)
                VALUES (?, NULL, ?, ?, ?, 'Project Owner', 1)
            ");
            $stmtInsResp->execute([$adminRespId, $projectId, $userName, $userEmail]);
        }

        $stmtScore = $pdo->prepare("
            INSERT INTO thematrix_scores (id, respondent_id, card_id, dimension_id, score_value, normalized_score, certainty_weight, comment)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                score_value = VALUES(score_value),
                normalized_score = VALUES(normalized_score),
                certainty_weight = VALUES(certainty_weight),
                comment = VALUES(comment)
        ");

        foreach ($ratings as $r) {
            $cardId = clean_str($r['card_id'] ?? '');
            $dimId = clean_str($r['dimension_id'] ?? '');
            $rawScore = (float)($r['score_value'] ?? 0);
            $certainty = (int)($r['certainty_weight'] ?? 3); // High confidence default for admin
            $comment = clean_str($r['comment'] ?? '');

            if (empty($cardId) || empty($dimId) || !isset($dimMap[$dimId])) continue;

            $dim = $dimMap[$dimId];
            $minVal = (float)$dim['min_value'];
            $maxVal = (float)$dim['max_value'];
            $range = $maxVal - $minVal;
            $midpoint = ($minVal + $maxVal) / 2.0;
            $halfRange = $range > 0 ? ($range / 2.0) : 1.0;

            $normScore = (($rawScore - $midpoint) / $halfRange) * 100.0;
            $normScore = max(-100, min(100, $normScore));

            $scoreId = get_uuid();
            $stmtScore->execute([$scoreId, $adminRespId, $cardId, $dimId, $rawScore, $normScore, $certainty, $comment]);
        }

        $pdo->commit();
        json_response(['success' => true]);

    } else {
        json_response(['error' => 'Invalid action.'], 400);
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Direct rating error: " . $e->getMessage());
    json_response(['error' => 'Database error saving direct ratings.'], 500);
}
