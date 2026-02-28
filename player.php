<?php
/**
 * Arena 7x7 - Perfil do Jogador
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

Auth::startSession();

// Processar filtro-mestre ANTES de qualquer output
if (file_exists('includes/date_filter.php')) {
    require_once 'includes/date_filter.php';
    DateFilter::processFilter();
}

// Aceitar nome ou ID (prioriza nome)
$charName = getParam('name');
$charId = getInt('id');

if ($charName) {
    // Buscar por nome
    $charId = getCharIdByName($charName);
}

if (!$charId) {
    setFlash('error', 'Jogador nao encontrado.');
    redirect('ranking.php');
}

// Montar subquery de filtro de data para uso nas queries abaixo
$filterDate = DateFilter::getWhereCondition("m.end_time");
$matchIdSubquery = $filterDate !== null
    ? "SELECT match_id FROM arena7x7_matches m WHERE m.status = 2 AND $filterDate"
    : "SELECT match_id FROM arena7x7_matches WHERE status = 2";

// Buscar estatisticas do jogador (já respeita filtro internamente)
$player = getPlayerStats($charId);

if (!$player) {
    if ($filterDate !== null) {
        // Jogador existe mas não tem partidas no período filtrado
        // Buscar nome para exibir mensagem mais amigável
        $playerName = db()->fetchColumn(
            "SELECT char_name FROM arena7x7_ranking WHERE char_id = :id LIMIT 1",
            ['id' => $charId]
        );
        if (!$playerName) {
            $playerName = db()->fetchColumn(
                "SELECT char_name FROM arena7x7_match_players WHERE char_id = :id LIMIT 1",
                ['id' => $charId]
            );
        }
        setFlash('warning', 'Jogador ' . e($playerName ?: '#' . $charId) . ' não possui partidas no período filtrado. <a href="?clear_filter=1" class="alert-link">Limpar filtro</a>');
        redirect('ranking.php');
    }
    setFlash('error', 'Jogador nao encontrado ou nao possui partidas.');
    redirect('ranking.php');
}

$pageTitle = $player['char_name'];

// Calcular estatisticas
$kda = calculateKDA($player['total_kills'], $player['total_deaths'], $player['total_assists']);
$winRate = calculateWinRate($player['wins'], $player['matches_played']);
$avgDamage = $player['matches_played'] > 0 ? round($player['total_damage'] / $player['matches_played']) : 0;
$avgHealing = $player['matches_played'] > 0 ? round($player['total_healing'] / $player['matches_played']) : 0;
$avgKills = $player['matches_played'] > 0 ? round($player['total_kills'] / $player['matches_played'], 1) : 0;

// Calcular APM do jogador (respeitando filtro de data)
$playerAPMData = db()->fetchOne(
    "SELECT 
        COALESCE(SUM(ms.skills_used), 0) as total_skills,
        COALESCE(SUM(ms.items_used), 0) as total_items,
        COALESCE(SUM(ms.time_alive), 0) as total_time_alive
     FROM arena7x7_match_stats ms
     WHERE ms.char_id = :char_id
       AND ms.match_id IN ($matchIdSubquery)",
    ['char_id' => $charId]
);
$playerAPM = 0;
if ($playerAPMData && $playerAPMData['total_time_alive'] > 0) {
    $playerAPM = calculateAPM(
        $playerAPMData['total_skills'],
        $playerAPMData['total_items'],
        $playerAPMData['total_time_alive']
    );
}

// Buscar posicao no ranking (apenas quando sem filtro, ranking reflete dados acumulados)
if ($filterDate === null) {
    $rankSql = "SELECT COUNT(*) + 1 FROM arena7x7_ranking 
                WHERE points > :rating OR (points = :rating2 AND wins > :wins)";
    $rankPosition = db()->fetchColumn($rankSql, [
        'rating' => $player['rating_points'],
        'rating2' => $player['rating_points'],
        'wins' => $player['wins']
    ]);
} else {
    $rankPosition = null; // Não exibir posição quando filtro ativo (seria imprecisa)
}

// Buscar partidas recentes do jogador
$recentMatches = getRecentMatches(5, 0, ['char_id' => $charId]);

// Buscar kills mais frequentes (vitimas) - respeitando filtro de data
$topVictims = db()->fetchAll(
    "SELECT c.name as victim_name, c.class as job_class, COUNT(*) as kill_count 
     FROM arena7x7_kills k
     JOIN `" . TABLE_CHAR . "` c ON c.char_id = k.victim_id
     WHERE k.killer_id = :char_id
       AND k.match_id IN ($matchIdSubquery)
     GROUP BY k.victim_id, c.class
     ORDER BY kill_count DESC
     LIMIT 5",
    ['char_id' => $charId]
);

// Buscar quem mais matou este jogador - respeitando filtro de data
$topKillers = db()->fetchAll(
    "SELECT c.name as killer_name, c.class as job_class, COUNT(*) as death_count 
     FROM arena7x7_kills k
     JOIN `" . TABLE_CHAR . "` c ON c.char_id = k.killer_id
     WHERE k.victim_id = :char_id
       AND k.match_id IN ($matchIdSubquery)
     GROUP BY k.killer_id, c.class
     ORDER BY death_count DESC
     LIMIT 5",
    ['char_id' => $charId]
);

// Buscar skills mais usadas - respeitando filtro de data
// Retorna total_uses para depois dividir por matches_played → média por partida
$topSkills = db()->fetchAll(
    "SELECT ss.skill_id, ss.skill_name, SUM(ss.use_count) as total_uses, SUM(ss.total_damage) as total_damage, SUM(ss.kills_with_skill) as total_kills
     FROM arena7x7_skill_summary ss
     WHERE ss.char_id = :char_id
       AND ss.match_id IN ($matchIdSubquery)
     GROUP BY ss.skill_id, ss.skill_name
     ORDER BY total_uses DESC, total_damage DESC
     LIMIT 15",
    ['char_id' => $charId]
);

// Se não houver dados na nova tabela, tentar a antiga
if (empty($topSkills)) {
    $topSkills = db()->fetchAll(
        "SELECT dbs.skill_id, dbs.skill_name, SUM(dbs.hit_count) as total_uses, SUM(dbs.total_damage) as total_damage
         FROM arena7x7_damage_by_skill dbs
         WHERE dbs.char_id = :char_id
           AND dbs.match_id IN ($matchIdSubquery)
         GROUP BY dbs.skill_id, dbs.skill_name
         ORDER BY total_damage DESC
         LIMIT 10",
        ['char_id' => $charId]
    );
}

// Converter total_uses → média por partida do player
$playerMatches = max(1, (int)$player['matches_played']);
foreach ($topSkills as &$skill) {
    $skill['avg_uses'] = round($skill['total_uses'] / $playerMatches, 1);
}
unset($skill);

// Média de uso POR PARTIDA de cada skill pela mesma classe no servidor (histórico completo — referência global)
// Fórmula: SUM(use_count de todos os jogadores da classe) / SUM(partidas distintas jogadas por cada jogador da classe)
// Isso equivale à média de usos por partida de um jogador típico da classe
$skillServerAvg = [];
if (!empty($topSkills) && !empty($player['class'])) {
    $skillIds = array_filter(array_column($topSkills, 'skill_id'), function($id) { return $id !== null && $id !== ''; });
    if (!empty($skillIds)) {
        $placeholders = implode(',', array_map('intval', $skillIds));
        $playerClass = intval($player['class']);
        $avgRows = db()->fetchAll(
            "SELECT
                ss.skill_id,
                ROUND(
                    SUM(ss.use_count) /
                    NULLIF(
                        -- Soma das partidas jogadas por cada jogador da classe que usou essa skill
                        (SELECT COUNT(DISTINCT mp2.match_id)
                         FROM arena7x7_match_players mp2
                         LEFT JOIN `" . TABLE_CHAR . "` c2 ON c2.char_id = mp2.char_id
                         WHERE mp2.char_id IN (
                             SELECT DISTINCT ss2.char_id
                             FROM arena7x7_skill_summary ss2
                             JOIN arena7x7_match_players mp3 ON mp3.char_id = ss2.char_id AND mp3.match_id = ss2.match_id
                             LEFT JOIN `" . TABLE_CHAR . "` c3 ON c3.char_id = ss2.char_id
                             WHERE ss2.skill_id = ss.skill_id
                               AND COALESCE(c3.class, mp3.job_class) = :player_class
                         )
                         AND COALESCE(c2.class, mp2.job_class) = :player_class2
                        )
                    , 0)
                , 1) as server_avg_per_match
             FROM arena7x7_skill_summary ss
             JOIN arena7x7_match_players mp ON mp.char_id = ss.char_id AND mp.match_id = ss.match_id
             LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = ss.char_id
             WHERE ss.skill_id IN ($placeholders)
               AND COALESCE(c.class, mp.job_class) = :player_class3
             GROUP BY ss.skill_id",
            [
                'player_class'  => $playerClass,
                'player_class2' => $playerClass,
                'player_class3' => $playerClass,
            ]
        );
        foreach ($avgRows as $row) {
            $skillServerAvg[$row['skill_id']] = $row['server_avg_per_match'];
        }
    }
}

// Buscar dano causado por alvo - respeitando filtro de data
$topDamageTargets = db()->fetchAll(
    "SELECT 
        COALESCE(NULLIF(dt.target_name, ''), c.name) as target_name,
        SUM(dt.total_damage) as total_damage, 
        SUM(dt.skill_damage) as skill_damage, 
        SUM(dt.normal_damage) as normal_damage
     FROM arena7x7_damage_by_target dt
     LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = dt.target_id
     WHERE dt.attacker_id = :char_id
       AND dt.match_id IN ($matchIdSubquery)
     GROUP BY dt.target_id, target_name
     ORDER BY total_damage DESC
     LIMIT 5",
    ['char_id' => $charId]
);

// Buscar dano recebido por atacante - respeitando filtro de data
$topDamageReceivedFrom = db()->fetchAll(
    "SELECT 
        COALESCE(NULLIF(dt.attacker_name, ''), c.name) as attacker_name,
        c.class as job_class,
        SUM(dt.total_damage) as total_damage
     FROM arena7x7_damage_by_target dt
     LEFT JOIN `" . TABLE_CHAR . "` c ON c.char_id = dt.attacker_id
     WHERE dt.target_id = :char_id
       AND dt.match_id IN ($matchIdSubquery)
     GROUP BY dt.attacker_id, attacker_name, c.class
     ORDER BY total_damage DESC
     LIMIT 5",
    ['char_id' => $charId]
);

include 'includes/header.php';
?>

<?php if ($filterDate !== null): ?>
<!-- Badge de filtro ativo -->
<div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
    <i class="bi bi-funnel-fill me-2"></i>
    <strong>Filtro Ativo:</strong> Mostrando estatísticas de
    <strong><?= $_SESSION['date_filter_start'] ?> até <?= $_SESSION['date_filter_end'] ?></strong>
    — estas são as estatísticas do jogador <em>apenas neste período</em>.
    <a href="?<?= isset($_GET['id']) ? 'id=' . intval($_GET['id']) : 'name=' . urlencode($charName ?? '') ?>&clear_filter=1" class="alert-link ms-2">Ver histórico completo</a>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Cabecalho do Perfil -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-md-2 text-center">
                <div class="player-avatar mx-auto" style="width: 100px; height: 100px;">
                    <img src="<?= classImage($player['class']) ?>" 
                         alt="<?= e(getClassName($player['class'])) ?>"
                         style="width: 100%; height: 100%;"
                         onerror="this.src='assets/images/placeholder.png'">
                </div>
            </div>
            <div class="col-md-6">
                <h1 class="mb-1"><?= e($player['char_name']) ?></h1>
                <p class="text-muted mb-2">
                    <?= e(getClassName($player['class'])) ?> - Nivel <?= $player['base_level'] ?>
                </p>
                <div class="d-flex gap-3">
                    <?php if ($rankPosition !== null): ?>
                    <span class="badge bg-warning fs-6">
                        <i class="bi bi-trophy me-1"></i>Rank #<?= $rankPosition ?>
                    </span>
                    <?php endif; ?>
                    <span class="badge bg-primary fs-6">
                        <i class="bi bi-star me-1"></i><?= formatNumber($player['rating_points']) ?> pts
                        <?php if ($filterDate !== null): ?>
                            <span class="badge bg-info ms-1" style="font-size: 0.7rem;">período</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="ranking.php" class="btn btn-outline-secondary">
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
            <div class="stat-value"><?= $player['matches_played'] ?></div>
            <div class="stat-label">Partidas</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card stat-card stat-wins">
            <i class="bi bi-trophy stat-icon"></i>
            <div class="stat-value"><?= $player['wins'] ?></div>
            <div class="stat-label">Vitorias</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card stat-card stat-deaths">
            <i class="bi bi-x-circle stat-icon"></i>
            <div class="stat-value"><?= $player['losses'] ?></div>
            <div class="stat-label">Derrotas</div>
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
        <div class="card stat-card">
            <i class="bi bi-graph-up stat-icon text-success"></i>
            <div class="stat-value <?= getKdaClass($kda) ?>"><?= number_format($kda, 2) ?></div>
            <div class="stat-label">KDA</div>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card stat-card stat-kills">
            <i class="bi bi-lightning stat-icon"></i>
            <div class="stat-value"><?= number_format($avgKills, 1) ?></div>
            <div class="stat-label">Kills Média</div>
        </div>
    </div>
</div>

<!-- Estatisticas Detalhadas -->
<div class="row g-4 mb-4">
    <div class="col-md-4 col-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="bi bi-trophy fs-1 text-warning mb-2"></i>
                <h3 class="mb-1">#<?= $rankPosition ?></h3>
                <p class="text-muted mb-0">Ranking</p>
                <small class="text-muted">Posição Global</small>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="bi bi-crosshair fs-1 text-danger mb-2"></i>
                <h3 class="mb-1"><?= formatNumber($avgDamage) ?></h3>
                <p class="text-muted mb-0">Dano Médio</p>
                <small class="text-muted">Por Partida</small>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <img src="assets/images/flash.png" alt="APM" style="width: 75px; height: 75px; object-fit: contain; margin-bottom: 8px;">
                <h3 class="mb-1 <?= getApmClass($playerAPM) ?>"><?= $playerAPM ?></h3>
                <p class="text-muted mb-0">APM</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Skills Mais Usadas -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-magic me-2 text-primary"></i>Skills Mais Usadas
                </h5>
                <?php if (!empty($topSkills)): ?>
                <select id="skillFilter" class="form-select form-select-sm" style="width: auto; min-width: 180px;">
                    <option value="">Todas as Skills</option>
                    <?php foreach ($topSkills as $skill): ?>
                        <option value="<?= e($skill['skill_name'] ?? 'Skill #' . $skill['skill_id']) ?>">
                            <?= e($skill['skill_name'] ?? 'Skill #' . $skill['skill_id']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($topSkills)): ?>
                    <p class="text-center text-muted py-4">Nenhuma skill registrada ainda.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" id="skillsTable">
                            <thead>
                                <tr>
                                    <th>Skill</th>
                                    <th class="text-center">Usos/Partida</th>
                                    <th class="text-center" title="Média de usos totais desta skill por jogador da mesma classe no servidor">
                                        Média <?= e(getClassName($player['class'])) ?>
                                        <i class="bi bi-globe2 ms-1 text-muted" style="font-size:0.7rem;"></i>
                                    </th>
                                    <th class="text-center">Kills</th>
                                    <th class="text-end">Dano</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topSkills as $skill): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= skillImage($skill['skill_id']) ?>" 
                                                     alt="<?= e($skill['skill_name'] ?? 'Skill') ?>"
                                                     class="skill-icon"
                                                     onerror="this.style.display='none'">
                                                <span><?= e($skill['skill_name'] ?? 'Skill #' . $skill['skill_id']) ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center"><?= $skill['avg_uses'] ?></td>
                                        <td class="text-center">
                                            <?php
                                                $avg = $skillServerAvg[$skill['skill_id']] ?? null;
                                                if ($avg !== null) {
                                                    $playerAvg = (float)$skill['avg_uses'];
                                                    if ($playerAvg > $avg) {
                                                        $avgClass = 'text-success';
                                                        $avgIcon  = '<i class="bi bi-arrow-up-short"></i>';
                                                    } elseif ($playerAvg < $avg) {
                                                        $avgClass = 'text-danger';
                                                        $avgIcon  = '<i class="bi bi-arrow-down-short"></i>';
                                                    } else {
                                                        $avgClass = 'text-muted';
                                                        $avgIcon  = '';
                                                    }
                                                    echo '<span class="' . $avgClass . '">' . $avgIcon . $avg . '</span>';
                                                } else {
                                                    echo '<span class="text-muted">—</span>';
                                                }
                                            ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if (!empty($skill['total_kills'])): ?>
                                                <span class="badge bg-danger"><?= $skill['total_kills'] ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-danger"><?= formatNumber($skill['total_damage']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Damage Log -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-crosshair me-2 text-danger"></i>Damage Log
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($topDamageTargets)): ?>
                    <p class="text-center text-muted py-4">Nenhum dano registrado ainda.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Alvo</th>
                                    <th class="text-end">Skills</th>
                                    <th class="text-end">Normal</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topDamageTargets as $target): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= playerUrl($target['target_name']) ?>" class="player-name">
                                                <?= e($target['target_name']) ?>
                                            </a>
                                        </td>
                                        <td class="text-end text-info"><?= formatNumber($target['skill_damage']) ?></td>
                                        <td class="text-end text-warning"><?= formatNumber($target['normal_damage']) ?></td>
                                        <td class="text-end text-danger fw-bold"><?= formatNumber($target['total_damage']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Rivalidades -->
<div class="row g-4 mt-2">
    <!-- Dano Recebido de -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-shield-exclamation me-2 text-warning"></i>Mais Dano Recebido De
                </h5>
            </div>
            <div class="card-body py-2">
                <?php if (empty($topDamageReceivedFrom)): ?>
                    <p class="text-center text-muted py-3">Nenhum dano recebido registrado.</p>
                <?php else: ?>
                    <?php foreach ($topDamageReceivedFrom as $attacker): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= classImage($attacker['job_class'] ?? 0) ?>" 
                                     alt="" class="rounded" style="width: 24px; height: 24px;">
                                <a href="<?= playerUrl($attacker['attacker_name']) ?>" class="player-name">
                                    <?= e($attacker['attacker_name']) ?>
                                </a>
                            </div>
                            <span class="text-danger fw-bold"><?= formatNumber($attacker['total_damage']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Top Vitimas -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-crosshair me-2 text-danger"></i>Vitimas Favoritas
                </h5>
            </div>
            <div class="card-body py-2">
                <?php if (empty($topVictims)): ?>
                    <p class="text-center text-muted py-3">Nenhuma kill ainda.</p>
                <?php else: ?>
                    <?php foreach ($topVictims as $victim): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= classImage($victim['job_class'] ?? 0) ?>" 
                                     alt="" class="rounded" style="width: 24px; height: 24px;">
                                <a href="<?= playerUrl($victim['victim_name']) ?>" class="text-decoration-none"><?= e($victim['victim_name']) ?></a>
                            </div>
                            <span class="badge bg-danger"><?= $victim['kill_count'] ?> kills</span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Top Killers -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-emoji-angry me-2 text-secondary"></i>Maiores Nemesis
                </h5>
            </div>
            <div class="card-body py-2">
                <?php if (empty($topKillers)): ?>
                    <p class="text-center text-muted py-3">Nenhuma morte ainda.</p>
                <?php else: ?>
                    <?php foreach ($topKillers as $killer): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= classImage($killer['job_class'] ?? 0) ?>" 
                                     alt="" class="rounded" style="width: 24px; height: 24px;">
                                <a href="<?= playerUrl($killer['killer_name']) ?>" class="text-decoration-none"><?= e($killer['killer_name']) ?></a>
                            </div>
                            <span class="badge bg-secondary"><?= $killer['death_count'] ?> mortes</span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Partidas Recentes -->
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="bi bi-clock-history me-2"></i>Partidas Recentes
        </h5>
        <a href="matches.php?player=<?= urlencode($player['char_name']) ?>" class="btn btn-sm btn-outline-primary">
            Ver todas
        </a>
    </div>
    <div class="card-body">
        <?php if (empty($recentMatches)): ?>
            <p class="text-center text-secondary py-4">Nenhuma partida encontrada.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($recentMatches as $match): ?>
                    <?php 
                        // Verificar se o jogador ganhou ou perdeu
                        $playerTeam = db()->fetchColumn(
                            "SELECT team FROM arena7x7_match_players WHERE match_id = :match_id AND char_id = :char_id",
                            ['match_id' => $match['match_id'], 'char_id' => $charId]
                        );
                        $won = ($playerTeam == $match['winner_team']);
                    ?>
                    <div class="col-md-4">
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
                                            <span class="fw-bold" style="font-size: 1.5rem;"><?= $match['team_blue_score'] ?></span>
                                        </div>
                                        <span class="text-truncate" style="max-width: 120px; font-size: 0.75rem;" title="<?= e($match['blue_guild_name']) ?>">
                                            &nbsp;<?= e($match['blue_guild_name']) ?>
                                        </span>
                                    </div>
                                    <div class="vs">
                                        <?php 
                                        // Determinar qual imagem da arena usar baseado no map_name
                                        $arenaImage = 'assets/images/arenas/ros1.bmp'; // padrão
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
                                             style="width: 100px; height: 120px; object-fit: contain;"
                                             onerror="this.parentElement.innerHTML='VS'">
                                    </div>
                                    <div class="team-score team-red d-flex flex-column align-items-center gap-1">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold" style="font-size: 1.5rem;"><?= $match['team_red_score'] ?></span>
                                            <?php if (!empty($match['red_guild_id'])): ?>
                                                <img src="<?= guildEmblem($match['red_guild_id']) ?>" 
                                                     alt="Emblema" 
                                                     class="guild-emblem"
                                                     style="width: 24px; height: 24px;"
                                                     onerror="this.style.display='none'">
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-truncate" style="max-width: 120px; font-size: 0.75rem;" title="<?= e($match['red_guild_name']) ?>">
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

<script>
// Filtro de Skills
document.addEventListener('DOMContentLoaded', function() {
    const skillFilter = document.getElementById('skillFilter');
    const skillsTable = document.getElementById('skillsTable');
    
    if (skillFilter && skillsTable) {
        skillFilter.addEventListener('change', function() {
            const selectedSkill = this.value.toLowerCase();
            const rows = skillsTable.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const skillName = row.querySelector('td:first-child span')?.textContent.toLowerCase() || '';
                
                if (!selectedSkill || skillName.includes(selectedSkill) || skillName === selectedSkill) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
</script>

<?php include 'includes/kafra_mascot.php'; ?>
<?php include 'includes/footer.php'; ?>
