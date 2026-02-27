<?php
/**
 * Arena 7x7 - Detalhes da Guilda (COM FILTRO-MESTRE)
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/site_auth.php';
require_once 'includes/functions.php';
require_once 'includes/date_filter.php';

Auth::startSession();

// Verificar se usuario esta logado no site (primeiro nivel)

// Processar filtro de data antes de qualquer output
DateFilter::processFilter();

require_once 'includes/require_site_login.php';

// Aceitar nome ou ID
$guildName = getParam('name');
$guildId = getInt('id');

if ($guildName) {
    // Buscar por nome
    $guildId = db()->fetchColumn("SELECT guild_id FROM `guild` WHERE name = :name", ['name' => $guildName]);
}

if (!$guildId) {
    setFlash('error', 'Guilda nao encontrada.');
    redirect('guilds.php');
}

// Obter condição WHERE do filtro-mestre
$filterCondition = DateFilter::getWhereCondition('m.end_time');

// Buscar estatisticas da guilda
$guild = db()->fetchOne(
    "SELECT 
        gr.*,
        g.name as guild_name_db,
        g.master as master_name,
        g.max_member,
        g.emblem_len
     FROM arena7x7_guild_ranking gr
     LEFT JOIN `guild` g ON g.guild_id = gr.guild_id
     WHERE gr.guild_id = :guild_id",
    ['guild_id' => $guildId]
);

// Se nao tem no ranking, buscar info basica da guild e calcular stats das partidas
if (!$guild) {
    $guildInfo = db()->fetchOne(
        "SELECT g.*, g.master as master_name
         FROM `guild` g
         WHERE g.guild_id = :guild_id",
        ['guild_id' => $guildId]
    );
    
    if (!$guildInfo) {
        setFlash('error', 'Guilda nao encontrada.');
        redirect('guilds.php');
    }
    
    // Calcular estatisticas diretamente das partidas COM FILTRO
    $statsFromMatches = db()->fetchOne(
        "SELECT 
            SUM(wins) as wins,
            SUM(losses) as losses,
            SUM(ties) as ties,
            SUM(matches_played) as matches_played,
            SUM(points) as points,
            MAX(last_match) as last_match
         FROM (
            SELECT 
                SUM(CASE WHEN m.winner_team = 1 THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN m.winner_team = 2 THEN 1 ELSE 0 END) as losses,
                SUM(CASE WHEN m.winner_team = 0 THEN 1 ELSE 0 END) as ties,
                COUNT(*) as matches_played,
                SUM(CASE WHEN m.winner_team = 1 THEN 25 WHEN m.winner_team = 0 THEN 10 ELSE 0 END) as points,
                MAX(m.end_time) as last_match
            FROM arena7x7_matches m
            WHERE m.status = 2 AND m.blue_guild_id = :guild_id1
            " . ($filterCondition ? "AND $filterCondition" : "") . "
            
            UNION ALL
            
            SELECT 
                SUM(CASE WHEN m.winner_team = 2 THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN m.winner_team = 1 THEN 1 ELSE 0 END) as losses,
                SUM(CASE WHEN m.winner_team = 0 THEN 1 ELSE 0 END) as ties,
                COUNT(*) as matches_played,
                SUM(CASE WHEN m.winner_team = 2 THEN 25 WHEN m.winner_team = 0 THEN 10 ELSE 0 END) as points,
                MAX(m.end_time) as last_match
            FROM arena7x7_matches m
            WHERE m.status = 2 AND m.red_guild_id = :guild_id2
            " . ($filterCondition ? "AND $filterCondition" : "") . "
         ) combined",
        ['guild_id1' => $guildId, 'guild_id2' => $guildId]
    );
    
    // Calcular stats de jogadores da guilda COM FILTRO
    $playerStats = db()->fetchOne(
        "SELECT 
            SUM(ms.kills) as total_kills,
            SUM(ms.deaths) as total_deaths,
            SUM(ms.assists) as total_assists,
            SUM(ms.damage_done) as total_damage,
            SUM(ms.healing_done) as total_healing
         FROM arena7x7_match_stats ms
         INNER JOIN arena7x7_match_players mp ON mp.match_id = ms.match_id AND mp.char_id = ms.char_id
         INNER JOIN arena7x7_matches m ON m.match_id = mp.match_id
         WHERE mp.guild_id = :guild_id
           AND m.status = 2
           " . ($filterCondition ? "AND $filterCondition" : ""),
        ['guild_id' => $guildId]
    );
    
    $guild = array_merge($guildInfo, $statsFromMatches ?: [], $playerStats ?: []);
    $guild['guild_name'] = $guildInfo['name'];
}

// APM da guilda (calculado de forma simplificada)
// Como a coluna actions_per_minute não existe, vamos calcular baseado em skills_used
$guildAPMData = db()->fetchOne(
    "SELECT 
        COUNT(DISTINCT mp.match_id) as total_matches,
        SUM(ms.skills_used) as total_skills,
        SUM(TIMESTAMPDIFF(SECOND, m.start_time, m.end_time)) as total_seconds
     FROM arena7x7_match_stats ms
     INNER JOIN arena7x7_match_players mp ON mp.match_id = ms.match_id AND mp.char_id = ms.char_id
     INNER JOIN arena7x7_matches m ON m.match_id = mp.match_id
     WHERE mp.guild_id = :guild_id
       AND m.status = 2
       " . ($filterCondition ? "AND $filterCondition" : ""),
    ['guild_id' => $guildId]
);

// APM = (total_skills / total_seconds) * 60
$guildAPM = ($guildAPMData && $guildAPMData['total_seconds'] > 0)
    ? number_format(($guildAPMData['total_skills'] / $guildAPMData['total_seconds']) * 60, 1)
    : '0.0';

// Calcular win rate e kda
$winRate = $guild['matches_played'] > 0 
    ? round(($guild['wins'] / $guild['matches_played']) * 100, 1) 
    : 0;

$kda = ($guild['total_deaths'] ?? 0) > 0 
    ? round((($guild['total_kills'] ?? 0) + ($guild['total_assists'] ?? 0) / 2) / $guild['total_deaths'], 2)
    : ($guild['total_kills'] ?? 0);

// Buscar membros ativos na arena COM FILTRO
$activeMembers = db()->fetchAll(
    "SELECT DISTINCT
        c.char_id,
        c.name as char_name,
        c.class,
        COUNT(DISTINCT mp.match_id) as matches_played,
        SUM(CASE 
            WHEN (mp.team = 1 AND m.winner_team = 1) OR (mp.team = 2 AND m.winner_team = 2) 
            THEN 1 ELSE 0 
        END) as wins,
        COALESCE(SUM(ms.kills), 0) as kills,
        COALESCE(SUM(ms.deaths), 0) as deaths
     FROM arena7x7_match_players mp
     INNER JOIN `char` c ON c.char_id = mp.char_id
     INNER JOIN arena7x7_matches m ON m.match_id = mp.match_id
     LEFT JOIN arena7x7_match_stats ms ON ms.match_id = mp.match_id AND ms.char_id = mp.char_id
     WHERE mp.guild_id = :guild_id
       AND m.status = 2
       " . ($filterCondition ? "AND $filterCondition" : "") . "
     GROUP BY c.char_id, c.name, c.class
     ORDER BY wins DESC, kills DESC
     LIMIT 10",
    ['guild_id' => $guildId]
);

// Buscar partidas recentes da guilda COM FILTRO
$recentMatches = db()->fetchAll(
    "SELECT m.*, 
            CASE 
                WHEN m.blue_guild_id = :guild_id1 THEN 1 
                WHEN m.red_guild_id = :guild_id2 THEN 2 
                ELSE 0 
            END as our_team,
            CASE 
                WHEN m.blue_guild_id = :guild_id3 AND m.winner_team = 1 THEN 'win'
                WHEN m.red_guild_id = :guild_id4 AND m.winner_team = 2 THEN 'win'
                WHEN m.winner_team = 0 THEN 'draw'
                ELSE 'loss'
            END as result
     FROM arena7x7_matches m
     WHERE m.status = 2 AND (m.blue_guild_id = :guild_id5 OR m.red_guild_id = :guild_id6)
     " . ($filterCondition ? "AND $filterCondition" : "") . "
     ORDER BY m.end_time DESC
     LIMIT 6",
    [
        'guild_id1' => $guildId, 'guild_id2' => $guildId,
        'guild_id3' => $guildId, 'guild_id4' => $guildId,
        'guild_id5' => $guildId, 'guild_id6' => $guildId
    ]
);

// ESTATÍSTICAS POR ARENA COM FILTRO
$arenaStats = db()->fetchAll(
    "SELECT 
        m.map_name,
        COUNT(*) as total_matches,
        SUM(CASE 
            WHEN (m.blue_guild_id = :gid1 AND m.winner_team = 1) OR 
                 (m.red_guild_id = :gid2 AND m.winner_team = 2) 
            THEN 1 ELSE 0 
        END) as wins,
        SUM(CASE 
            WHEN (m.blue_guild_id = :gid3 AND m.winner_team = 2) OR 
                 (m.red_guild_id = :gid4 AND m.winner_team = 1) 
            THEN 1 ELSE 0 
        END) as losses,
        AVG(TIMESTAMPDIFF(SECOND, m.start_time, m.end_time)) as avg_duration_seconds
     FROM arena7x7_matches m
     WHERE m.status = 2 
       AND (m.blue_guild_id = :gid5 OR m.red_guild_id = :gid6)
       AND m.map_name IS NOT NULL 
       AND m.map_name != ''
       " . ($filterCondition ? "AND $filterCondition" : "") . "
     GROUP BY m.map_name
     HAVING total_matches > 0
     ORDER BY total_matches DESC",
    [
        'gid1' => $guildId, 'gid2' => $guildId,
        'gid3' => $guildId, 'gid4' => $guildId,
        'gid5' => $guildId, 'gid6' => $guildId
    ]
);
// ESTATÍSTICAS POR ARENA COM FILTRO
$arenaStats = db()->fetchAll(
    "SELECT 
        m.map_name,
        COUNT(*) as total_matches,
        SUM(CASE 
            WHEN (m.blue_guild_id = :gid1 AND m.winner_team = 1) OR 
                 (m.red_guild_id = :gid2 AND m.winner_team = 2) 
            THEN 1 ELSE 0 
        END) as wins,
        SUM(CASE 
            WHEN (m.blue_guild_id = :gid3 AND m.winner_team = 2) OR 
                 (m.red_guild_id = :gid4 AND m.winner_team = 1) 
            THEN 1 ELSE 0 
        END) as losses,
        AVG(TIMESTAMPDIFF(SECOND, m.start_time, m.end_time)) as avg_duration_seconds
     FROM arena7x7_matches m
     WHERE m.status = 2 
       AND (m.blue_guild_id = :gid5 OR m.red_guild_id = :gid6)
       AND m.map_name IS NOT NULL 
       AND m.map_name != ''
       " . ($filterCondition ? "AND $filterCondition" : "") . "
     GROUP BY m.map_name
     HAVING total_matches > 0
     ORDER BY total_matches DESC",
    [
        'gid1' => $guildId, 'gid2' => $guildId,
        'gid3' => $guildId, 'gid4' => $guildId,
        'gid5' => $guildId, 'gid6' => $guildId
    ]
);

// Buscar rank position da guilda
$rankPosition = db()->fetchColumn(
    "SELECT COUNT(*) + 1
     FROM arena7x7_guild_ranking
     WHERE points > :points",
    ['points' => $guild['points'] ?? 0]
) ?: '-';

$pageTitle = $guild['guild_name'];
include 'includes/header.php';
?>

<!-- Cabecalho do Perfil da Guilda -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-2 text-center">
                <div class="guild-emblem-lg mx-auto" style="width: 100px; height: 100px;">
                    <img src="<?= guildEmblem($guild['guild_id']) ?>" 
                         alt="<?= e($pageTitle) ?>"
                         style="width: 100%; height: 100%; object-fit: contain;"
                         onerror="this.src='assets/images/guild_placeholder.png'">
                </div>
            </div>
            <div class="col-md-6">
                <h1 class="mb-1 text-warning"><?= e($pageTitle) ?></h1>
                <p class="text-muted mb-2">
                    Lider: <a href="<?= playerUrl($guild['master_name'] ?? '') ?>" class="text-info"><?= e($guild['master_name'] ?? 'Desconhecido') ?></a>
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <span class="badge bg-warning fs-6">
                        <i class="bi bi-trophy me-1"></i>Rank #<?= $rankPosition ?>
                    </span>
                    <span class="badge bg-primary fs-6">
                        <i class="bi bi-star me-1"></i><?= formatNumber($guild['points']) ?> pts
                    </span>
                    <span class="badge bg-info fs-6">
                        <i class="bi bi-people me-1"></i><?= $guild['active_players'] ?> jogadores ativos
                    </span>
                </div>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="guilds.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Voltar ao Ranking
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Estatisticas Principais -->
<div class="row g-4 mb-4">
    <div class="col-md-2 col-6">
        <div class="card stat-card stat-rating">
            <i class="bi bi-controller stat-icon"></i>
            <div class="stat-value"><?= $guild['matches_played'] ?></div>
            <div class="stat-label">Partidas</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card stat-card stat-wins">
            <i class="bi bi-trophy stat-icon"></i>
            <div class="stat-value"><?= $guild['wins'] ?></div>
            <div class="stat-label">Vitorias</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card stat-card stat-deaths">
            <i class="bi bi-x-circle stat-icon"></i>
            <div class="stat-value"><?= $guild['losses'] ?></div>
            <div class="stat-label">Derrotas</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card stat-card">
            <i class="bi bi-dash-circle stat-icon text-secondary"></i>
            <div class="stat-value"><?= $guild['ties'] ?? 0 ?></div>
            <div class="stat-label">Empates</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card stat-card">
            <i class="bi bi-percent stat-icon text-info"></i>
            <div class="stat-value <?= getWinRateClass($winRate) ?>"><?= $winRate ?>%</div>
            <div class="stat-label">Win Rate</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card stat-card stat-kills">
            <i class="bi bi-bullseye stat-icon"></i>
            <div class="stat-value <?= getKdaClass($kda) ?>"><?= $kda ?></div>
            <div class="stat-label">KDA</div>
        </div>
    </div>
</div>

<!-- Segunda linha de stats -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-6">
        <div class="card stat-card stat-kills">
            <i class="bi bi-crosshair stat-icon"></i>
            <div class="stat-value text-success"><?= formatNumber($guild['total_kills']) ?></div>
            <div class="stat-label">Total Kills</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card stat-card stat-deaths">
            <i class="bi bi-heartbreak stat-icon"></i>
            <div class="stat-value text-danger"><?= formatNumber($guild['total_deaths']) ?></div>
            <div class="stat-label">Total Deaths</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card stat-card stat-damage">
            <i class="bi bi-fire stat-icon"></i>
            <div class="stat-value text-danger"><?= formatNumber($guild['total_damage']) ?></div>
            <div class="stat-label">Dano Total</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card stat-card">
            <div style="display: flex; justify-content: center; align-items: center; height: 75px;">
                <img src="assets/images/flash.png" alt="APM" style="width: 75px; height: 75px; object-fit: contain;">
            </div>
            <div class="stat-value <?= getApmClass($guildAPM) ?>"><?= $guildAPM ?></div>
            <div class="stat-label">APM</div>
        </div>
    </div>
</div>

<!-- Estatísticas de Arenas -->
<?php if (!empty($arenaStats)): ?>
<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="bi bi-map me-2 text-info"></i>Estatísticas de Arenas
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <?php foreach ($arenaStats as $arena): ?>
                <?php
                    $arenaWinRate = $arena['total_matches'] > 0 
                        ? round(($arena['wins'] / $arena['total_matches']) * 100, 1) 
                        : 0;
                    
                    $arenaImage = 'assets/images/arenas/ros1.bmp';
                    $arenaName = getArenaName($arena['map_name']);
                    
                    if (strpos($arena['map_name'], 'ros2024') !== false) {
                        $arenaImage = 'assets/images/arenas/ros1.bmp';
                    } elseif (strpos($arena['map_name'], 'ros2025_1') !== false) {
                        $arenaImage = 'assets/images/arenas/ros2.bmp';
                    } elseif (strpos($arena['map_name'], 'ros2025_2') !== false) {
                        $arenaImage = 'assets/images/arenas/ros3.bmp';
                    } elseif (strpos($arena['map_name'], 'ros2025_3') !== false) {
                        $arenaImage = 'assets/images/arenas/ros4.bmp';
                    } elseif (strpos($arena['map_name'], 'ros2025_4') !== false) {
                        $arenaImage = 'assets/images/arenas/ros5.bmp';
                    } elseif (strpos($arena['map_name'], 'ros2025_5') !== false) {
                        $arenaImage = 'assets/images/arenas/ros6.bmp';
                    } elseif (strpos($arena['map_name'], 'ros2025_6') !== false) {
                        $arenaImage = 'assets/images/arenas/ros7.bmp';
                    }
                    
                    $avgMinutes = floor($arena['avg_duration_seconds'] / 60);
                    $avgSeconds = round($arena['avg_duration_seconds'] % 60);
                    $avgDuration = sprintf('%d:%02d', $avgMinutes, $avgSeconds);
                ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card arena-stat-card">
                        <div class="card-body text-center">
                            <h6 class="text-muted mb-3"><?= e($arenaName) ?> - <?= $arena['total_matches'] ?> <?= $arena['total_matches'] == 1 ? 'partida' : 'partidas' ?></h6>
                            
                            <div class="d-flex align-items-center justify-content-center gap-3 mb-2">
                                <div class="text-center">
                                    <div class="fs-3 fw-bold text-success"><?= $arena['wins'] ?></div>
                                    <small class="text-muted">Vitórias</small>
                                </div>
                                
                                <div class="position-relative" style="width: 180px;">
                                    <div class="text-center mb-2" style="white-space: nowrap;">
                                        <span class="text-muted" style="font-size: 0.7rem;">Tempo médio por partida: </span><span class="fw-bold text-white" style="font-size: 0.95rem;"><?= $avgDuration ?></span>
                                    </div>
                                    <img src="<?= $arenaImage ?>" 
                                         alt="<?= e($arenaName) ?>" 
                                         style="width: 100px; height: 120px; object-fit: contain; margin: 0 auto; display: block;"
                                         onerror="this.src='assets/images/placeholder.png'">
                                    <div class="text-center mt-2">
                                        <div class="fs-5 fw-bold text-<?= $arenaWinRate >= 50 ? 'success' : 'danger' ?>">
                                            <?= $arenaWinRate ?>% <small class="text-muted" style="font-size: 0.7rem;">Win Rate</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-center">
                                    <div class="fs-3 fw-bold text-danger"><?= $arena['losses'] ?></div>
                                    <small class="text-muted">Derrotas</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
.arena-stat-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border: 1px solid rgba(255,255,255,0.1);
}

.arena-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.2);
}

.arena-stat-card .card-body {
    padding: 1.5rem;
}
</style>
<?php endif; ?>

<div class="row g-4 mb-4">
    <!-- Membros Ativos -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-people me-2 text-info"></i>Membros Ativos na Arena
                </h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($activeMembers)): ?>
                    <p class="text-center text-muted py-4">Nenhum membro participou de partidas ainda.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Jogador</th>
                                    <th class="text-center">V/D</th>
                                    <th class="text-center">K/D</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activeMembers as $member): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= classImage($member['class'] ?? 0) ?>" 
                                                     alt="" class="rounded" style="width: 32px; height: 32px;">
                                                <div>
                                                    <a href="<?= playerUrl($member['char_name']) ?>" class="text-decoration-none fw-bold">
                                                        <?= e($member['char_name']) ?>
                                                    </a>
                                                    <div class="small text-muted">
                                                        <?= e(getClassName($member['class'])) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-success"><?= $member['wins'] ?></span>
                                            <span class="text-muted">/</span>
                                            <span class="text-secondary"><?= $member['matches_played'] - $member['wins'] ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-kills"><?= $member['kills'] ?></span>
                                            <span class="badge badge-deaths"><?= $member['deaths'] ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    
    <!-- Partidas Recentes -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-clock-history me-2 text-primary"></i>Partidas Recentes
                </h5>
                <a href="matches.php?guild_id=<?= $guildId ?>" class="btn btn-sm btn-outline-primary">
                    Ver todas
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recentMatches)): ?>
                    <p class="text-center text-secondary py-4">Nenhuma partida encontrada.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($recentMatches as $match): ?>
                            <div class="col-md-6">
                                <a href="<?= matchUrl($match['match_id']) ?>" class="text-decoration-none">
                                    <div class="card match-card h-100">
                                        <div class="match-header" style="margin-bottom: 8px;">
                                            <span class="match-id">Partida #<?= $match['match_id'] ?><?php if (!empty($match['map_name'])): ?> - <?= getArenaName($match['map_name']) ?><?php endif; ?></span>
                                            <span class="match-date">
                                                <i class="bi bi-calendar me-1"></i>
                                                <?= formatDateTime($match['start_time']) ?>
                                            </span>
                                        </div>
                                        <div class="match-score" style="margin-bottom: 0;">
                                            <div class="team-score team-blue d-flex flex-column align-items-center gap-1">
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php if (!empty($match['blue_guild_id'])): ?>
                                                        <img src="<?= guildEmblem($match['blue_guild_id']) ?>" 
                                                             alt="Emblema" 
                                                             class="guild-emblem"
                                                             style="width: 24px; height: 24px;"
                                                             onerror="this.style.display='none'">
                                                    <?php endif; ?>
                                                    <span class="fw-bold" style="font-size: 1.5rem;"><?= $match['blue_score'] ?></span>
                                                </div>
                                                <span class="text-truncate" style="max-width: 100px; font-size: 0.75rem;" title="<?= e($match['blue_guild_name']) ?>">
                                                    &nbsp;<?= e($match['blue_guild_name']) ?>
                                                </span>
                                            </div>
                                            <div class="vs">
                                                <?php 
                                                $arenaImage = 'assets/images/arenas/ros1.bmp';
                                                if (!empty($match['map_name'])) {
                                                    if (strpos($match['map_name'], 'ros2024') !== false) {
                                                        $arenaImage = 'assets/images/arenas/ros1.bmp';
                                                    } elseif (strpos($match['map_name'], 'ros2025_1') !== false) {
                                                        $arenaImage = 'assets/images/arenas/ros2.bmp';
                                                    } elseif (strpos($match['map_name'], 'ros2025_2') !== false) {
                                                        $arenaImage = 'assets/images/arenas/ros3.bmp';
                                                    } elseif (strpos($match['map_name'], 'ros2025_3') !== false) {
                                                        $arenaImage = 'assets/images/arenas/ros4.bmp';
                                                    } elseif (strpos($match['map_name'], 'ros2025_4') !== false) {
                                                        $arenaImage = 'assets/images/arenas/ros5.bmp';
                                                    } elseif (strpos($match['map_name'], 'ros2025_5') !== false) {
                                                        $arenaImage = 'assets/images/arenas/ros6.bmp';
                                                    } elseif (strpos($match['map_name'], 'ros2025_6') !== false) {
                                                        $arenaImage = 'assets/images/arenas/ros7.bmp';
                                                    }
                                                }
                                                ?>
                                                <img src="<?= $arenaImage ?>" 
                                                     alt="Arena" 
                                                     style="width: 80px; height: 100px; object-fit: contain;"
                                                     onerror="this.parentElement.innerHTML='VS'">
                                            </div>
                                            <div class="team-score team-red d-flex flex-column align-items-center gap-1">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="fw-bold" style="font-size: 1.5rem;"><?= $match['red_score'] ?></span>
                                                    <?php if (!empty($match['red_guild_id'])): ?>
                                                        <img src="<?= guildEmblem($match['red_guild_id']) ?>" 
                                                             alt="Emblema" 
                                                             class="guild-emblem"
                                                             style="width: 24px; height: 24px;"
                                                             onerror="this.style.display='none'">
                                                    <?php endif; ?>
                                                </div>
                                                <span class="text-truncate" style="max-width: 100px; font-size: 0.75rem;" title="<?= e($match['red_guild_name']) ?>">
                                                    &nbsp;<?= e($match['red_guild_name']) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-around mt-2">
                                            <?php if ($match['winner_team'] == 1): ?>
                                                <div style="flex: 1; text-align: center;">
                                                    <span class="team-badge team-badge-blue" style="font-size: 0.75rem;">Vitória</span>
                                                </div>
                                                <div style="flex: 1;"></div>
                                                <div style="flex: 1;"></div>
                                            <?php elseif ($match['winner_team'] == 2): ?>
                                                <div style="flex: 1;"></div>
                                                <div style="flex: 1;"></div>
                                                <div style="flex: 1; text-align: center;">
                                                    <span class="team-badge team-badge-red" style="font-size: 0.75rem;">Vitória</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($match['winner_team'] == 0): ?>
                                            <div class="text-center mt-2">
                                                <span class="badge bg-secondary">Empate</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/kafra_mascot.php'; ?>
<?php include 'includes/footer.php'; ?>
