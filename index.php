<?php
/**
 * Arena 7x7 - Pagina Inicial
 * Dashboard com estatisticas e top players
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/site_auth.php';
require_once 'includes/functions.php';

Auth::startSession();

// Verificar se usuario esta logado no site (primeiro nivel)
require_once 'includes/require_site_login.php';

// Processar filtro-mestre ANTES de qualquer output
if (file_exists('includes/date_filter.php')) {
    require_once 'includes/date_filter.php';
    DateFilter::processFilter();
}

// Obter informações do filtro-mestre
// $filterInfo = DateFilter::getFilterInfo(); // Método não existe - usando direto da sessão
$filterActive = isset($_SESSION['date_filter_period']);

/**
 * Gera link de ordenacao para colunas Top 5
 */
function sortLinkTop5($column, $label, $currentSort, $currentOrder) {
    $newOrder = ($currentSort == $column && $currentOrder == 'desc') ? 'asc' : 'desc';
    $icon = '';
    
    if ($currentSort == $column) {
        $icon = $currentOrder == 'desc' ? ' <i class="bi bi-arrow-down"></i>' : ' <i class="bi bi-arrow-up"></i>';
    }
    
    // Manter filtro-mestre na URL
    $url = 'index.php?sort=' . urlencode($column) . '&order=' . $newOrder . '#top5';
    // Não precisa manter filtro na URL pois está na sessão
    
    $class = $currentSort == $column ? 'text-warning' : '';
    
    return '<a href="' . $url . '" class="text-decoration-none ' . $class . '">' . $label . $icon . '</a>';
}

$pageTitle = 'Inicio';

// Parametros de ordenacao para Top 5
$sortBy = getParam('sort', 'rating_points');
$sortOrder = getParam('order', 'desc');

// Validar campo de ordenacao
$validSorts = ['rating_points', 'wins', 'kd_ratio'];
if (!in_array($sortBy, $validSorts)) {
    $sortBy = 'rating_points';
}

// Validar direcao
if (!in_array($sortOrder, ['asc', 'desc'])) {
    $sortOrder = 'desc';
}

// Buscar estatisticas gerais (COM FILTRO-MESTRE)
$stats = getDashboardStats();
$totalMatches = $stats['total_matches'];
$totalPlayers = $stats['total_players'];
$avgKillsPerMatch = $stats['avg_kills'];
$globalAPM = $stats['avg_apm'];

// Top 5 jogadores com ordenacao (COM FILTRO-MESTRE)
$topPlayers = getTopPlayers(5, 0, $sortBy, $sortOrder);

// Partidas recentes (COM FILTRO-MESTRE)
$recentMatches = getRecentMatches(5);

include 'includes/header.php';
?>

<!-- Alerta sobre filtro ativo -->
<?php if ($filterActive): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="bi bi-funnel-fill me-2"></i>
        <strong>Filtro Ativo:</strong> Mostrando dados de <strong><?= $_SESSION['date_filter_start'] ?> até <?= $_SESSION['date_filter_end'] ?></strong>
        <a href="?clear_filter=1" class="alert-link ms-2">Ver todos os tempos</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Hero Section -->
<div class="hero-section">
    <h1><i class="bi bi-trophy-fill text-warning me-2"></i>7x7 ROS Ranking</h1>
    <p>Acompanhe as estatisticas, identifique lacunas de gameplay e jogue melhor.</p>
    <div class="mt-4">
        <a href="ranking.php" class="btn btn-primary btn-lg me-2">
            <i class="bi bi-bar-chart me-2"></i>Ver Ranking Completo
        </a>
        <?php if (!Auth::isLoggedIn()): ?>
            <a href="login.php" class="btn btn-outline-primary btn-lg">
                <i class="bi bi-box-arrow-in-right me-2"></i>Fazer Login
            </a>
        <?php else: ?>
            <a href="my_matches.php" class="btn btn-outline-primary btn-lg">
                <i class="bi bi-controller me-2"></i>Minhas Partidas
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Estatisticas Gerais -->
<div class="row g-4 mb-5">
    <div class="col-md-3">
        <div class="card stat-card stat-rating">
            <i class="bi bi-controller stat-icon"></i>
            <div class="stat-value" data-animate-counter="<?= $totalMatches ?>"><?= formatNumber($totalMatches) ?></div>
            <div class="stat-label">Partidas Jogadas</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card stat-wins">
            <i class="bi bi-people stat-icon"></i>
            <div class="stat-value" data-animate-counter="<?= $totalPlayers ?>"><?= formatNumber($totalPlayers) ?></div>
            <div class="stat-label">Jogadores</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card stat-kills">
            <i class="bi bi-lightning stat-icon"></i>
            <div class="stat-value"><?= number_format($avgKillsPerMatch, 1) ?></div>
            <div class="stat-label">Média de Kills</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card stat-apm">
            <div style="height: 76px; display: flex; align-items: center; justify-content: center;">
                <img src="assets/images/flash.png" alt="APM" style="max-width: 75px; max-height: 75px; width: auto; height: auto; object-fit: contain;">
            </div>
            <div class="stat-value <?= getApmClass($globalAPM) ?>"><?= number_format($globalAPM, 1) ?></div>
            <div class="stat-label">APM</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Top 5 Jogadores -->
    <div class="col-lg-7" id="top5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-trophy text-warning me-2"></i>Top 5 Jogadores
                </h5>
                <a href="ranking.php" class="btn btn-sm btn-outline-primary">Ver todos</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;">#</th>
                                <th>Jogador</th>
                                <th class="text-center"><?= sortLinkTop5('rating_points', 'Rating', $sortBy, $sortOrder) ?></th>
                                <th class="text-center"><?= sortLinkTop5('wins', 'Vitórias', $sortBy, $sortOrder) ?></th>
                                <th class="text-center"><?= sortLinkTop5('kd_ratio', 'KDA', $sortBy, $sortOrder) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($topPlayers)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Nenhum jogador encontrado<?= $filterActive ? ' nesta data' : '' ?>.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($topPlayers as $index => $player): ?>
                                    <?php 
                                        $position = $index + 1;
                                        $kda = calculateKDA($player['total_kills'], $player['total_deaths'], $player['total_assists']);
                                        $kdaClass = getKdaClass($kda);
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="rank-position rank-<?= $position <= 3 ? $position : 'default' ?>">
                                                <?= $position ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="player-info">
                                                <div class="player-avatar">
                                                    <img src="<?= classImage($player['class']) ?>" 
                                                         alt="<?= e(getClassName($player['class'])) ?>"
                                                         onerror="this.src='assets/images/placeholder.png'">
                                                </div>
                                                <div>
                                                    <a href="<?= playerUrl($player['char_name']) ?>" class="player-name">
                                                        <?= e($player['char_name']) ?>
                                                    </a>
                                                    <div class="player-class">
                                                        <?= e(getClassName($player['class'])) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-warning fw-bold"><?= formatNumber($player['rating_points']) ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-success fw-bold"><?= $player['wins'] ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="<?= $kdaClass ?> fw-bold"><?= number_format($kda, 2) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Partidas Recentes -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-clock-history text-info me-2"></i>Partidas Recentes
                </h5>
                <a href="matches.php" class="btn btn-sm btn-outline-primary">Ver todas</a>
            </div>
            <div class="card-body p-2">
                <?php if (empty($recentMatches)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-emoji-frown fs-1 d-block mb-3"></i>
                        Nenhuma partida encontrada<?= $filterActive ? ' nesta data' : '' ?>.
                    </div>
                <?php else: ?>
                    <?php foreach ($recentMatches as $match): ?>
                        <a href="<?= matchUrl($match['match_id']) ?>" class="text-decoration-none">
                            <div class="card match-card mb-2">
                                <div class="match-header" style="margin-bottom: 8px;">
                                    <span class="match-id">
                                        #<?= $match['match_id'] ?>
                                    </span>
                                    <span class="match-date">
                                        <i class="bi bi-calendar me-1"></i>
                                        <?= formatDateTime($match['start_time']) ?>
                                    </span>
                                </div>
                                <div class="match-score" style="margin-bottom: 0;">
                                    <div class="d-flex flex-column" style="align-items: flex-end; justify-content: center;">
                                        <div class="team-score team-blue d-flex align-items-center justify-content-end gap-2">
                                            <?php if (!empty($match['blue_guild_id'])): ?>
                                                &nbsp;<img src="<?= guildEmblem($match['blue_guild_id']) ?>" 
                                                     alt="Emblema" 
                                                     class="guild-emblem"
                                                     style="width: 24px; height: 24px;"
                                                     onerror="this.style.display='none'">
                                            <?php endif; ?>
                                            <span class="text-truncate" style="max-width: 80px; font-size: 0.85rem;" title="<?= e($match['blue_guild_name']) ?>">
                                                <?= e($match['blue_guild_name']) ?>
                                            </span>
                                            <span class="fw-bold"><?= $match['team_blue_score'] ?>&nbsp;</span>
                                        </div>
                                        <?php if ($match['winner_team'] == 1): ?>
                                        <div style="margin-top: 4px; text-align: center; width: 100%;">
                                            <span class="team-badge team-badge-blue" style="font-size: 0.75rem;">Vitória</span>
                                        </div>
                                        <?php endif; ?>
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
                                             style="width: 100px; height: 120px; object-fit: contain;"
                                             onerror="this.parentElement.innerHTML='VS'">
                                    </div>
                                    <div class="d-flex flex-column" style="align-items: flex-start; justify-content: center;">
                                        <div class="team-score team-red d-flex align-items-center justify-content-start gap-2">
                                            <span class="fw-bold">&nbsp;<?= $match['team_red_score'] ?></span>
                                            <span class="text-truncate" style="max-width: 80px; font-size: 0.85rem;" title="<?= e($match['red_guild_name']) ?>">
                                                <?= e($match['red_guild_name']) ?>
                                            </span>
                                            <?php if (!empty($match['red_guild_id'])): ?>
                                                <img src="<?= guildEmblem($match['red_guild_id']) ?>" 
                                                     alt="Emblema" 
                                                     class="guild-emblem"
                                                     style="width: 24px; height: 24px;"
                                                     onerror="this.style.display='none'">&nbsp;
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($match['winner_team'] == 2): ?>
                                        <div style="margin-top: 4px; text-align: center; width: 100%;">
                                            <span class="team-badge team-badge-red" style="font-size: 0.75rem;">Vitória</span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($match['winner_team'] == 0): ?>
                                    <div class="text-center mt-2">
                                        <span class="badge bg-secondary">Empate</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Kafra Mascot Flutuante -->
<style>
.kafra-mascot {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 200px;
    height: auto;
    z-index: 1000;
    transition: transform 0.3s ease;
    cursor: pointer;
    filter: drop-shadow(0 4px 12px rgba(0,0,0,0.4));
}

.kafra-mascot:hover {
    transform: translateY(-15px);
}

.kafra-mascot img {
    width: 100%;
    height: auto;
}

.kafra-speech {
    position: absolute;
    bottom: 105%;
    right: 10px;
    background: white;
    border: 3px solid #333;
    border-radius: 15px;
    padding: 12px 18px;
    margin-bottom: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    display: none;
    max-width: 220px;
    font-size: 13px;
    color: #333;
    font-weight: 500;
    line-height: 1.4;
}

.kafra-speech:after {
    content: '';
    position: absolute;
    bottom: -12px;
    right: 30px;
    width: 0;
    height: 0;
    border-left: 12px solid transparent;
    border-right: 12px solid transparent;
    border-top: 12px solid white;
}

.kafra-mascot:hover .kafra-speech {
    display: block;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Mobile */
@media (max-width: 768px) {
    .kafra-mascot {
        width: 120px;
        bottom: 15px;
        right: 15px;
    }
    .kafra-speech {
        max-width: 150px;
        font-size: 11px;
        padding: 8px 12px;
    }
}
</style>

<div class="kafra-mascot">
    <img src="assets/images/kafra.png" alt="Kafra ROS">
</div>

<?php include 'includes/footer.php'; ?>
