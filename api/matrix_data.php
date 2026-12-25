<?php
// ====================================================================
// The Matrix - Matrix Data & Statistical Calculation API
// Returns cards, dimensions, presets, and aggregated statistics
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

$projectId = clean_str($_GET['project_id'] ?? '');
$surveyFilter = clean_str($_GET['survey_id'] ?? '');
$roleFilter = clean_str($_GET['role'] ?? '');

if (empty($projectId)) {
    json_response(['error' => 'Project ID is required.'], 400);
}

try {
    // Check permission: either logged in user or project allows public view
    $userId = $_SESSION['thematrix_user_id'] ?? null;
    $shareToken = clean_str($_GET['share_token'] ?? '');

    $stmtProj = $pdo->prepare("SELECT * FROM thematrix_projects WHERE id = ?");
    $stmtProj->execute([$projectId]);
    $project = $stmtProj->fetch();

    if (!$project) {
        json_response(['error' => 'Project not found.'], 404);
    }

    $hasAccess = false;
    if ($userId && $project['user_id'] === $userId) {
        $hasAccess = true;
    } elseif ($project['allow_public_view'] == 1) {
        $hasAccess = true;
    } elseif (!empty($shareToken) && $project['share_token'] === $shareToken) {
        $hasAccess = true;
    }

    if (!$hasAccess) {
        json_response(['error' => 'Unauthorized access to project data.'], 403);
    }

    // 1. Fetch Cards
    $stmtCards = $pdo->prepare("SELECT * FROM thematrix_cards WHERE project_id = ? ORDER BY sort_order ASC, created_at ASC");
    $stmtCards->execute([$projectId]);
    $cards = $stmtCards->fetchAll();

    // 2. Fetch Dimensions
    $stmtDims = $pdo->prepare("SELECT * FROM thematrix_dimensions WHERE project_id = ? ORDER BY sort_order ASC, created_at ASC");
    $stmtDims->execute([$projectId]);
    $dimensions = $stmtDims->fetchAll();

    // 3. Fetch Presets
    $stmtPresets = $pdo->prepare("SELECT * FROM thematrix_presets WHERE project_id = ? ORDER BY sort_order ASC, created_at ASC");
    $stmtPresets->execute([$projectId]);
    $presets = $stmtPresets->fetchAll();

    // 4. Fetch Surveys for filters
    $stmtSurveys = $pdo->prepare("SELECT id, title, slug, status, created_at FROM thematrix_surveys WHERE project_id = ? ORDER BY created_at DESC");
    $stmtSurveys->execute([$projectId]);
    $surveys = $stmtSurveys->fetchAll();

    // 5. Build Respondent filter clause
    $respQuery = "SELECT r.id, r.respondent_name, r.respondent_role, r.is_admin_entry 
                  FROM thematrix_respondents r 
                  WHERE r.project_id = ?";
    $respParams = [$projectId];

    if (!empty($surveyFilter)) {
        $respQuery .= " AND r.survey_id = ?";
        $respParams[] = $surveyFilter;
    }
    if (!empty($roleFilter)) {
        $respQuery .= " AND r.respondent_role = ?";
        $respParams[] = $roleFilter;
    }

    $stmtResp = $pdo->prepare($respQuery);
    $stmtResp->execute($respParams);
    $respondents = $stmtResp->fetchAll();
    $respondentCount = count($respondents);

    $respMap = [];
    foreach ($respondents as $r) {
        $respMap[$r['id']] = $r;
    }

    // 6. Fetch Scores for this cohort
    $stats = [];
    // Initialize stats structure for all cards and dimensions
    foreach ($cards as $c) {
        $stats[$c['id']] = [];
        foreach ($dimensions as $d) {
            $stats[$c['id']][$d['id']] = [
                'n' => 0,
                'mean' => 0,
                'weighted_mean' => 0,
                'normalized_weighted_mean' => 0,
                'standard_deviation' => 0,
                'consensus_score' => 100,
                'respondents_points' => [],
                'comments' => []
            ];
        }
    }

    if (!empty($respondents)) {
        $respIds = array_keys($respMap);
        $inClause = implode(',', array_fill(0, count($respIds), '?'));

        $scoreSql = "SELECT s.respondent_id, s.card_id, s.dimension_id, s.score_value, s.normalized_score, s.certainty_weight, s.comment 
                     FROM thematrix_scores s 
                     WHERE s.respondent_id IN ($inClause)";
        $stmtScores = $pdo->prepare($scoreSql);
        $stmtScores->execute($respIds);
        $scores = $stmtScores->fetchAll();

        // Group scores by card and dimension
        $grouped = [];
        foreach ($scores as $s) {
            $grouped[$s['card_id']][$s['dimension_id']][] = $s;
        }

        // Map dimensions by id for quick min/max lookup
        $dimMap = [];
        foreach ($dimensions as $d) {
            $dimMap[$d['id']] = $d;
        }

        // Calculate statistics
        foreach ($grouped as $cardId => $dimScores) {
            foreach ($dimScores as $dimId => $rows) {
                $n = count($rows);
                if ($n === 0) continue;

                $dim = $dimMap[$dimId] ?? null;
                $minVal = $dim ? (float)$dim['min_value'] : -2.0;
                $maxVal = $dim ? (float)$dim['max_value'] : 2.0;
                $range = $maxVal - $minVal;
                $midpoint = ($minVal + $maxVal) / 2.0;
                $halfRange = $range > 0 ? ($range / 2.0) : 1.0;

                $sum = 0;
                $sumW = 0;
                $sumScoreTimesW = 0;
                $respPoints = [];
                $comments = [];

                foreach ($rows as $r) {
                    $val = (float)$r['score_value'];
                    $cw = (int)($r['certainty_weight'] ?: 2);
                    $sum += $val;
                    $sumW += $cw;
                    $sumScoreTimesW += ($val * $cw);

                    $rInfo = $respMap[$r['respondent_id']] ?? null;
                    $normPt = (($val - $midpoint) / $halfRange) * 100.0;
                    $normPt = max(-100, min(100, $normPt));

                    $respPoints[] = [
                        'resp_id' => $r['respondent_id'],
                        'resp_name' => $rInfo ? $rInfo['respondent_name'] : 'Participant',
                        'resp_role' => $rInfo ? $rInfo['respondent_role'] : '',
                        'raw_score' => round($val, 2),
                        'norm_score' => round($normPt, 2),
                        'certainty' => $cw,
                        'comment' => $r['comment']
                    ];

                    if (!empty($r['comment'])) {
                        $comments[] = [
                            'resp_name' => $rInfo ? $rInfo['respondent_name'] : 'Participant',
                            'resp_role' => $rInfo ? $rInfo['respondent_role'] : '',
                            'comment' => $r['comment']
                        ];
                    }
                }

                $mean = $sum / $n;
                $wMean = $sumW > 0 ? ($sumScoreTimesW / $sumW) : $mean;

                // Standard deviation
                $sumSqDiff = 0;
                foreach ($rows as $r) {
                    $sumSqDiff += pow(((float)$r['score_value']) - $mean, 2);
                }
                $sd = $n > 1 ? sqrt($sumSqDiff / ($n - 1)) : 0;

                // Delphi Consensus Score (0 - 100%)
                // Bounded by maximum possible SD (halfRange)
                $consensus = max(0, min(100, (1 - ($sd / $halfRange)) * 100.0));

                // Normalized weighted mean for plotting on [-100, 100]
                $normWMean = (($wMean - $midpoint) / $halfRange) * 100.0;
                $normWMean = max(-100, min(100, $normWMean));

                $stats[$cardId][$dimId] = [
                    'n' => $n,
                    'mean' => round($mean, 2),
                    'weighted_mean' => round($wMean, 2),
                    'normalized_weighted_mean' => round($normWMean, 2),
                    'standard_deviation' => round($sd, 2),
                    'consensus_score' => round($consensus, 1),
                    'respondents_points' => $respPoints,
                    'comments' => $comments
                ];
            }
        }
    }

    json_response([
        'project' => [
            'id' => $project['id'],
            'name' => $project['name'],
            'description' => $project['description'],
            'share_token' => $project['share_token'],
            'allow_public_view' => (bool)$project['allow_public_view']
        ],
        'cards' => $cards,
        'dimensions' => $dimensions,
        'presets' => $presets,
        'surveys' => $surveys,
        'respondent_count' => $respondentCount,
        'stats' => $stats
    ]);

} catch (PDOException $e) {
    error_log("Matrix data API error: " . $e->getMessage());
    json_response(['error' => 'Database error generating matrix dataset: ' . $e->getMessage()], 500);
}
