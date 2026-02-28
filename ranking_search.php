<?php
/**
 * Arena 7x7 - Ranking Search AJAX Endpoint
 * Busca jogadores em todas as páginas do ranking
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

Auth::startSession();

header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');
$sortBy = $_GET['sort'] ?? 'rating_points';
$sortOrder = $_GET['order'] ?? 'desc';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

// Processar filtro de classes (mesmos slugs do ranking.php)
$validClassSlugs = ['ab','bio','gx','mecha','musa','ranger','rg','rk','sc','shura','sorc','trova','wl'];
$selectedClasses = [];
if (!empty($_GET['classes']) && is_array($_GET['classes'])) {
    foreach ($_GET['classes'] as $slug) {
        if (in_array($slug, $validClassSlugs)) {
            $selectedClasses[] = $slug;
        }
    }
}
$classIds = !empty($selectedClasses) ? getClassIdsBySlug($selectedClasses) : [];
$classWhere = !empty($classIds)
    ? 'AND COALESCE(c.class, mp.job_class) IN (' . implode(',', array_map('intval', $classIds)) . ')'
    : '';
$classWhereRanking = !empty($classIds)
    ? 'AND COALESCE(c.class, 0) IN (' . implode(',', array_map('intval', $classIds)) . ')'
    : '';

// Mapear campos de ordenação
$sortMap = [
    'rating_points' => 'points',
    'matches_played' => 'matches_played',
    'wins' => 'wins',
    'total_kills' => 'total_kills',
    'total_deaths' => 'total_deaths',
    'avg_damage' => 'avg_damage',
    'total_skills' => 'total_skills',
    'total_items' => 'total_items',
    'win_rate' => 'win_rate',
    'kd_ratio' => 'kd_ratio',
    'apm' => 'apm'
];

$orderColumn = isset($sortMap[$sortBy]) ? $sortMap[$sortBy] : 'points';
$orderDirection = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

$filterDate = DateFilter::getWhereCondition("m.end_time");

if ($filterDate !== null) {
    $sql = "SELECT 
                mp.char_id,
                mp.char_name,
                COALESCE(c.class, mp.job_class) as class,
                COALESCE(c.base_level, mp.base_level) as base_level,
                COUNT(DISTINCT m.match_id) as matches_played,
                SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN m.winner_team != mp.team AND m.winner_team != 0 THEN 1 ELSE 0 END) as losses,
                SUM(CASE WHEN m.winner_team = 0 THEN 1 ELSE 0 END) as ties,
                SUM(CASE WHEN m.winner_team = mp.team THEN 3 WHEN m.winner_team = 0 THEN 0 ELSE 0 END) as points,
                SUM(CASE WHEN m.winner_team = mp.team THEN 3 WHEN m.winner_team = 0 THEN 0 ELSE 0 END) as rating_points,
                COALESCE(SUM(ms.kills), 0) as total_kills,
                COALESCE(SUM(ms.deaths), 0) as total_deaths,
                COALESCE(SUM(ms.assists), 0) as total_assists,
                COALESCE(SUM(ms.damage_done), 0) as total_damage,
                COALESCE(SUM(ms.skills_used), 0) as total_skills,
                COALESCE(SUM(ms.items_used), 0) as total_items,
                COALESCE(SUM(ms.damage_done) / NULLIF(COUNT(DISTINCT m.match_id), 0), 0) as avg_damage,
                COALESCE(SUM(ms.kills) / NULLIF(SUM(ms.deaths), 0), 0) as kd_ratio,
                COALESCE(100.0 * SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) / NULLIF(COUNT(DISTINCT m.match_id), 0), 0) as win_rate,
                COALESCE(AVG((ms.skills_used + ms.items_used) / GREATEST((ms.time_alive / 60000.0), 0.0167)), 0) as apm
            FROM arena7x7_match_players mp
            JOIN arena7x7_matches m ON m.match_id = mp.match_id
            LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = mp.char_id
            LEFT JOIN arena7x7_match_stats ms ON ms.match_id = mp.match_id AND ms.char_id = mp.char_id
            WHERE m.status = 2 AND {$filterDate} AND mp.char_name LIKE :name $classWhere
            GROUP BY mp.char_id, mp.char_name, COALESCE(c.class, mp.job_class), COALESCE(c.base_level, mp.base_level)
            HAVING matches_played > 0
            ORDER BY {$orderColumn} {$orderDirection}, points DESC
            LIMIT 50";
    
    $players = db()->fetchAll($sql, ['name' => '%' . $query . '%']);
} else {
    $sql = "SELECT 
                r.char_id,
                r.char_name,
                r.points as rating_points,
                r.matches_played,
                r.wins,
                r.losses,
                r.ties,
                r.total_kills,
                r.total_deaths,
                r.total_assists,
                r.total_damage_done as total_damage,
                COALESCE(r.total_skills_used, 0) as total_skills,
                COALESCE(r.total_items_used, 0) as total_items,
                COALESCE(c.class, 0) as class,
                COALESCE(c.base_level, 0) as base_level,
                (r.wins * 100.0 / NULLIF(r.matches_played, 0)) as win_rate,
                (r.total_kills * 1.0 / NULLIF(r.total_deaths, 0)) as kd_ratio,
                (r.total_damage_done * 1.0 / NULLIF(r.matches_played, 0)) as avg_damage,
                COALESCE((
                    SELECT ROUND(
                        (SUM(ms.skills_used) + SUM(ms.items_used)) / 
                        GREATEST((SUM(ms.time_alive) / 60000.0), 0.0167), 1
                    )
                    FROM arena7x7_match_stats ms
                    WHERE ms.char_id = r.char_id
                ), 0) as apm
            FROM arena7x7_ranking r
            LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = r.char_id
            WHERE r.matches_played > 0 AND r.char_name LIKE :name $classWhereRanking
            ORDER BY {$orderColumn} {$orderDirection}, r.points DESC
            LIMIT 50";
    
    $players = db()->fetchAll($sql, ['name' => '%' . $query . '%']);
}

// Calcular posição global para cada jogador encontrado
$results = [];
foreach ($players as $p) {
    $matches = (int)$p['matches_played'];
    $results[] = [
        'char_name' => htmlspecialchars($p['char_name']),
        'url' => playerUrl($p['char_name']),
        'class_name' => getClassName($p['class']),
        'base_level' => $p['base_level'],
        'rating_points' => formatNumber($p['rating_points']),
        'matches_played' => $matches,
        'wins' => (int)$p['wins'],
        'losses' => (int)$p['losses'],
        'ties' => (int)($p['ties'] ?? 0),
        'win_rate' => $matches > 0 ? round(($p['wins'] / $matches) * 100, 1) : 0,
        'total_kills' => (int)$p['total_kills'],
        'total_deaths' => (int)$p['total_deaths'],
        'kd_ratio' => number_format(calculateKDA($p['total_kills'], $p['total_deaths'], $p['total_assists'] ?? 0), 2),
        'avg_damage' => formatNumber($matches > 0 ? round($p['total_damage'] / $matches) : 0),
        'apm' => round($p['apm'] ?? 0, 1),
        'avg_skills' => $matches > 0 ? formatNumber(round($p['total_skills'] / $matches)) : 0,
        'avg_items' => $matches > 0 ? formatNumber(round($p['total_items'] / $matches)) : 0,
        'position' => '-'
    ];
}

echo json_encode($results);
