<?php
// ====================================================================
// The Matrix - Seed Demo Agency Project API
// Generates a rich, realistic agency innovation project with cards,
// dimensions, matrix presets, and simulated survey respondent ratings.
// ====================================================================

require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');

$userId = require_auth();

try {
    $pdo->beginTransaction();

    // 1. Create Project
    $projectId = get_uuid();
    $shareToken = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare("
        INSERT INTO thematrix_projects (id, user_id, name, description, share_token, allow_public_view)
        VALUES (?, ?, 'Q4 Agency Venture & Innovation Pipeline', 'Evaluation of 8 exploratory business and product opportunities across strategic, financial, and execution dimensions.', ?, 1)
    ");
    $stmt->execute([$projectId, $userId, $shareToken]);

    // 2. Create 4 Bespoke Dimensions
    $dimensions = [
        [
            'id' => get_uuid(),
            'name' => 'Market Differentiation',
            'description' => 'Uniqueness compared to current agency offerings and market incumbents.',
            'scale_type' => 'bipolar',
            'min_val' => -2, 'max_val' => 2, 'step' => 1,
            'min_label' => 'Commodity / Imitative',
            'max_label' => 'Radical / Disruptive',
            'mid_label' => 'Differentiated',
            'order' => 1
        ],
        [
            'id' => get_uuid(),
            'name' => 'Implementation Feasibility',
            'description' => 'Speed and ease of bringing the venture to market with current team skills.',
            'scale_type' => 'bipolar',
            'min_val' => -2, 'max_val' => 2, 'step' => 1,
            'min_label' => 'Extremely Complex / Heavy',
            'max_label' => 'Fast & Lean to Ship',
            'mid_label' => 'Moderate Effort',
            'order' => 2
        ],
        [
            'id' => get_uuid(),
            'name' => 'Revenue & Commercial Upside',
            'description' => 'Projected 3-year recurring revenue and margin potential.',
            'scale_type' => 'bipolar',
            'min_val' => -2, 'max_val' => 2, 'step' => 1,
            'min_label' => 'Low Margin / Incremental',
            'max_label' => 'High Scale / Exponential',
            'mid_label' => 'Solid Profitability',
            'order' => 3
        ],
        [
            'id' => get_uuid(),
            'name' => 'Brand & Strategic Alignment',
            'description' => 'Consistency with the agency ethos, reputation, and client relationships.',
            'scale_type' => 'bipolar',
            'min_val' => -2, 'max_val' => 2, 'step' => 1,
            'min_label' => 'Distracting / Off-Brand',
            'max_label' => 'Core Signature Asset',
            'mid_label' => 'Neutral Fit',
            'order' => 4
        ]
    ];

    $stmtDim = $pdo->prepare("
        INSERT INTO thematrix_dimensions (id, project_id, name, description, scale_type, min_value, max_value, step, min_label, max_label, mid_label, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($dimensions as $d) {
        $stmtDim->execute([$d['id'], $projectId, $d['name'], $d['description'], $d['scale_type'], $d['min_val'], $d['max_val'], $d['step'], $d['min_label'], $d['max_label'], $d['mid_label'], $d['order']]);
    }

    // 3. Create 8 Cards (New Business Ideas)
    $cards = [
        [
            'id' => get_uuid(),
            'title' => 'AI Creative Brief Generator',
            'description' => 'A SaaS micro-tool for agency strategists to instantly turn raw client discovery notes into structured creative briefs.',
            'url' => 'https://scovell.xyz/plot-twist',
            'image_url' => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&w=400&q=80',
            'color' => '#6366f1',
            'order' => 1
        ],
        [
            'id' => get_uuid(),
            'title' => 'Curated Micro-Influencer Collective',
            'description' => 'Vetted network of niche micro-creators with direct performance-based booking for boutique brands.',
            'url' => 'https://scovell.xyz/plot-twist',
            'image_url' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=400&q=80',
            'color' => '#ec4899',
            'order' => 2
        ],
        [
            'id' => get_uuid(),
            'title' => 'Virtual WebGL Product Showroom',
            'description' => 'Interactive 3D photorealistic digital showrooms for luxury goods, automotive, and interior design clients.',
            'url' => 'https://scovell.xyz/plot-twist',
            'image_url' => 'https://images.unsplash.com/photo-1550745165-9bc0b252726f?auto=format&fit=crop&w=400&q=80',
            'color' => '#10b981',
            'order' => 3
        ],
        [
            'id' => get_uuid(),
            'title' => 'Subscription Cold Brew D2C Brand',
            'description' => 'In-house coffee venture testing branding, packaging, and Shopify subscription funnel optimization in real-time.',
            'url' => 'https://scovell.xyz/plot-twist',
            'image_url' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=400&q=80',
            'color' => '#f59e0b',
            'order' => 4
        ],
        [
            'id' => get_uuid(),
            'title' => 'Real-Time Sentiment Matrix Tool',
            'description' => 'Live stakeholder alignment software to map consensus on creative pitches during board presentations.',
            'url' => 'https://scovell.xyz/plot-twist',
            'image_url' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=400&q=80',
            'color' => '#3b82f6',
            'order' => 5
        ],
        [
            'id' => get_uuid(),
            'title' => 'Design System Tokens as a Service',
            'description' => 'Automated Figma-to-Code sync engine that keeps enterprise brand design tokens harmonized across platforms.',
            'url' => 'https://scovell.xyz/plot-twist',
            'image_url' => 'https://images.unsplash.com/photo-1507238691740-187a5b1d37b8?auto=format&fit=crop&w=400&q=80',
            'color' => '#8b5cf6',
            'order' => 6
        ],
        [
            'id' => get_uuid(),
            'title' => 'Augmented Reality Packaging Portals',
            'description' => 'QR-activated WebAR stories on retail physical packaging without requiring any app download.',
            'url' => 'https://scovell.xyz/plot-twist',
            'image_url' => 'https://images.unsplash.com/photo-1592478411213-6153e4ebc07d?auto=format&fit=crop&w=400&q=80',
            'color' => '#14b8a6',
            'order' => 7
        ],
        [
            'id' => get_uuid(),
            'title' => 'Agency Alumni Talent Guild',
            'description' => 'Curated network of past agency teammates for flexible contractor surge capacity during high-demand campaigns.',
            'url' => 'https://scovell.xyz/plot-twist',
            'image_url' => 'https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=400&q=80',
            'color' => '#64748b',
            'order' => 8
        ]
    ];

    $stmtCard = $pdo->prepare("
        INSERT INTO thematrix_cards (id, project_id, title, description, url, image_url, color, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($cards as $c) {
        $stmtCard->execute([$c['id'], $projectId, $c['title'], $c['description'], $c['url'], $c['image_url'], $c['color'], $c['order']]);
    }

    // 4. Create 3 Matrix Presets with Custom Quadrants
    $presets = [
        [
            'id' => get_uuid(),
            'name' => 'Opportunity Matrix (Impact vs Feasibility)',
            'description' => 'Identifies quick wins vs long-term moonshots.',
            'x_dim' => $dimensions[1]['id'], // Feasibility
            'y_dim' => $dimensions[2]['id'], // Revenue
            'z_dim' => $dimensions[0]['id'], // Differentiation
            'quad_tl' => 'Big Bets (Moonshots)',
            'quad_tr' => 'Quick Wins (Prioritize)',
            'quad_bl' => 'Money Pits (Avoid)',
            'quad_br' => 'Fill-Ins (Low Hanging Fruit)',
            'order' => 1
        ],
        [
            'id' => get_uuid(),
            'name' => 'Strategic Moat (Differentiation vs Brand Fit)',
            'description' => 'Evaluates brand authenticity against competitive disruption.',
            'x_dim' => $dimensions[0]['id'], // Differentiation
            'y_dim' => $dimensions[3]['id'], // Brand Fit
            'z_dim' => $dimensions[2]['id'], // Revenue
            'quad_tl' => 'Core Brand Extensions',
            'quad_tr' => 'Breakthrough Category Kings',
            'quad_bl' => 'Irrelevant Distractions',
            'quad_br' => 'Risky Experiments',
            'order' => 2
        ],
        [
            'id' => get_uuid(),
            'name' => 'Venture Viability 3D Cube',
            'description' => 'Full 3D spatial mapping across Differentiation, Feasibility, and Revenue.',
            'x_dim' => $dimensions[0]['id'],
            'y_dim' => $dimensions[2]['id'],
            'z_dim' => $dimensions[1]['id'],
            'quad_tl' => 'High Revenue / Low Differentiation',
            'quad_tr' => 'Triple Threat Ventures',
            'quad_bl' => 'Low Viability',
            'quad_br' => 'High Differentiation / Low Yield',
            'order' => 3
        ]
    ];

    $stmtPreset = $pdo->prepare("
        INSERT INTO thematrix_presets (id, project_id, name, description, x_dimension_id, y_dimension_id, z_dimension_id, quad_tl_name, quad_tr_name, quad_bl_name, quad_br_name, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($presets as $p) {
        $stmtPreset->execute([$p['id'], $projectId, $p['name'], $p['description'], $p['x_dim'], $p['y_dim'], $p['z_dim'], $p['quad_tl'], $p['quad_tr'], $p['quad_bl'], $p['quad_br'], $p['order']]);
    }

    // 5. Create Collaborative Survey
    $surveyId = get_uuid();
    $surveySlug = bin2hex(random_bytes(6));
    $stmtSurvey = $pdo->prepare("
        INSERT INTO thematrix_surveys (id, project_id, title, description, slug, status, include_certainty, allow_comments)
        VALUES (?, ?, 'Wave 1: Agency Leadership & Client Panel Review', 'Please rate each venture concept across our 4 strategic dimensions.', ?, 'active', 1, 1)
    ");
    $stmtSurvey->execute([$surveyId, $projectId, $surveySlug]);

    // 6. Generate 6 Mock Respondents with nuanced opinions to illustrate consensus & range!
    $respondents = [
        ['name' => 'Sarah Chen', 'role' => 'Head of Strategy', 'email' => 'sarah@agency.example'],
        ['name' => 'Marcus Vance', 'role' => 'Executive Creative Director', 'email' => 'marcus@agency.example'],
        ['name' => 'Elena Rostova', 'role' => 'VP Technology & AI', 'email' => 'elena@agency.example'],
        ['name' => 'Liam O\'Connor', 'role' => 'Managing Director', 'email' => 'liam@agency.example'],
        ['name' => 'Priya Patel', 'role' => 'Client Representative (Retail Brand)', 'email' => 'priya@client.example'],
        ['name' => 'Tom Reynolds', 'role' => 'Head of Growth & Ventures', 'email' => 'tom@agency.example']
    ];

    // Pre-defined realistic score tendencies for each card to produce visible consensus vs divergence:
    // [Diff, Feas, Rev, Brand]
    $cardArchetypes = [
        // AI Creative Brief: High feasibility, moderate differentiation, high agreement
        0 => ['base' => [1, 1.5, 1.2, 1.4], 'spread' => 0.5],
        // Micro-influencer: Divergent on brand and differentiation
        1 => ['base' => [0.2, 0.8, 1.0, 0.1], 'spread' => 1.2],
        // WebGL Showroom: High differentiation, low feasibility, divergent on revenue
        2 => ['base' => [1.8, -1.2, 1.5, 1.2], 'spread' => 0.8],
        // Cold Brew Coffee: High divergence! Creative loves it, Strategy hates the margin
        3 => ['base' => [-0.8, 0.4, -0.9, -0.5], 'spread' => 1.4],
        // Real-time Sentiment Matrix: Very high across the board, high consensus
        4 => ['base' => [1.6, 0.9, 1.4, 1.8], 'spread' => 0.4],
        // Design System Tokens: High feasibility & tech alignment, niche revenue
        5 => ['base' => [0.8, 1.4, 0.5, 1.1], 'spread' => 0.6],
        // AR Portals: High differentiation, moderate feasibility
        6 => ['base' => [1.3, -0.2, 0.8, 0.9], 'spread' => 0.9],
        // Alumni Guild: Easy to do, low differentiation
        7 => ['base' => [-0.5, 1.7, 0.2, 0.7], 'spread' => 0.7]
    ];

    $stmtResp = $pdo->prepare("
        INSERT INTO thematrix_respondents (id, survey_id, project_id, respondent_name, respondent_email, respondent_role, is_admin_entry)
        VALUES (?, ?, ?, ?, ?, ?, 0)
    ");

    $stmtScore = $pdo->prepare("
        INSERT INTO thematrix_scores (id, respondent_id, card_id, dimension_id, score_value, normalized_score, certainty_weight, comment)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $commentsPool = [
        'Huge upside if executed with the right launch partners.',
        'Worried the engineering overhead will slow down our core client retainers.',
        'Clients have specifically asked for this during Q3 pitches.',
        'Brilliant concept, perfectly aligned with where modern agencies need to play.',
        'Might be a bit ahead of market timing, but strong first-mover moat.'
    ];

    foreach ($respondents as $rIndex => $r) {
        $respId = get_uuid();
        $stmtResp->execute([$respId, $surveyId, $projectId, $r['name'], $r['email'], $r['role']]);

        foreach ($cards as $cIndex => $card) {
            $archetype = $cardArchetypes[$cIndex];

            foreach ($dimensions as $dIndex => $dim) {
                $baseVal = $archetype['base'][$dIndex];
                $spread = $archetype['spread'];
                
                // Add controlled random jitter based on respondent persona
                $jitter = ((sin($rIndex * 3 + $cIndex * 5 + $dIndex * 7) * 0.5) + (cos($rIndex * 2 + $dIndex) * 0.5)) * $spread;
                $rawScore = max(-2.0, min(2.0, round($baseVal + $jitter, 1)));

                // Normalize to [-100, 100]
                $normScore = ($rawScore / 2.0) * 100.0;

                // Certainty: 1 to 3
                $certainty = (($rIndex + $cIndex + $dIndex) % 3) + 1;

                $comment = ($rIndex % 2 === 0 && $dIndex === 0) ? $commentsPool[($rIndex + $cIndex) % count($commentsPool)] : null;

                $scoreId = get_uuid();
                $stmtScore->execute([$scoreId, $respId, $card['id'], $dim['id'], $rawScore, $normScore, $certainty, $comment]);
            }
        }
    }

    $pdo->commit();

    json_response([
        'success' => true,
        'project_id' => $projectId,
        'message' => 'Demo Agency Project generated successfully!'
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Seed demo error: " . $e->getMessage());
    json_response(['error' => 'Failed to seed demo project: ' . $e->getMessage()], 500);
}
