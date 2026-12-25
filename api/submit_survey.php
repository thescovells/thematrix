<?php
// ====================================================================
// The Matrix - Public Survey Submission API
// Records respondent card evaluations across dimensions
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$slug = clean_str($input['slug'] ?? '');

if (empty($slug)) {
    json_response(['error' => 'Survey slug is required.'], 400);
}

try {
    // 1. Fetch Survey & Project
    $stmtSurvey = $pdo->prepare("
        SELECT s.*, p.id as project_id 
        FROM thematrix_surveys s 
        JOIN thematrix_projects p ON s.project_id = p.id 
        WHERE s.slug = ?
    ");
    $stmtSurvey->execute([$slug]);
    $survey = $stmtSurvey->fetch();

    if (!$survey) {
        json_response(['error' => 'Survey not found.'], 404);
    }
    if ($survey['status'] === 'closed') {
        json_response(['error' => 'This survey has ended and is no longer accepting responses.'], 403);
    }

    $projectId = $survey['project_id'];
    $surveyId = $survey['id'];

    // 2. Fetch Dimensions to compute normalization
    $stmtDims = $pdo->prepare("SELECT id, min_value, max_value FROM thematrix_dimensions WHERE project_id = ?");
    $stmtDims->execute([$projectId]);
    $dimRows = $stmtDims->fetchAll();
    $dimMap = [];
    foreach ($dimRows as $d) {
        $dimMap[$d['id']] = $d;
    }

    // 3. Create Respondent
    $respondentName = clean_str($input['respondent_name'] ?? 'Anonymous');
    if (empty($respondentName)) $respondentName = 'Anonymous';
    $respondentEmail = filter_var($input['respondent_email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;
    $respondentRole = clean_str($input['respondent_role'] ?? '');

    $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $respondentId = get_uuid();

    $pdo->beginTransaction();

    $stmtResp = $pdo->prepare("
        INSERT INTO thematrix_respondents (id, survey_id, project_id, respondent_name, respondent_email, respondent_role, is_admin_entry, ip_hash) 
        VALUES (?, ?, ?, ?, ?, ?, 0, ?)
    ");
    $stmtResp->execute([$respondentId, $surveyId, $projectId, $respondentName, $respondentEmail, $respondentRole, $ipHash]);

    // 4. Record Ratings
    $ratings = $input['ratings'] ?? [];
    if (!is_array($ratings) || empty($ratings)) {
        $pdo->rollBack();
        json_response(['error' => 'No ratings provided.'], 400);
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
        $certainty = (int)($r['certainty_weight'] ?? 2);
        $comment = clean_str($r['comment'] ?? '');

        if (empty($cardId) || empty($dimId) || !isset($dimMap[$dimId])) continue;

        $dim = $dimMap[$dimId];
        $minVal = (float)$dim['min_value'];
        $maxVal = (float)$dim['max_value'];
        $range = $maxVal - $minVal;
        $midpoint = ($minVal + $maxVal) / 2.0;
        $halfRange = $range > 0 ? ($range / 2.0) : 1.0;

        // Calculate normalized score [-100, 100]
        $normScore = (($rawScore - $midpoint) / $halfRange) * 100.0;
        $normScore = max(-100, min(100, $normScore));

        $scoreId = get_uuid();
        $stmtScore->execute([$scoreId, $respondentId, $cardId, $dimId, $rawScore, $normScore, $certainty, $comment]);
    }

    $pdo->commit();

    // Set cookie on respondent's browser
    setcookie('thematrix_survey_' . $slug . '_completed', '1', [
        'expires' => time() + (86400 * 365),
        'path' => '/plot-twist/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    json_response(['success' => true, 'message' => 'Thank you! Your ratings have been recorded.']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Survey submission error: " . $e->getMessage());
    json_response(['error' => 'A database error occurred saving survey response.'], 500);
}
