<?php
/**
 * Arena 7x7 - Ranking Completo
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

// CRÍTICO: Processar filtro-mestre ANTES de qualquer output
if (isset($_GET['filter_date'])) {
    if ($_GET['filter_date'] === 'all') {
        DateFilter::clearFilter();
    } else {
        DateFilter::setFilter($_GET['filter_date']);
        
        if (isset($_GET['filter_date_end']) && !empty($_GET['filter_date_end'])) {
            DateFilter::setFilterEnd($_GET['filter_date_end']);
        }
    }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// Obter informações do filtro-mestre
// $filterInfo = DateFilter::getFilterInfo(); // MÃ©todo nÃ£o existe
$filterActive = DateFilter::isActive();

/**
 * Gera link de ordenacao para colunas
 */
function sortLink($column, $label, $currentSort, $currentOrder) {
    $newOrder = ($currentSort == $column && $currentOrder == 'desc') ? 'asc' : 'desc';
    $icon = '';
    
    if ($currentSort == $column) {
        $icon = $currentOrder == 'desc' ? ' <i class="bi bi-arrow-down"></i>' : ' <i class="bi bi-arrow-up"></i>';
    }
    
    // Manter filtro-mestre na URL
    $url = 'ranking.php?sort=' . urlencode($column) . '&order=' . $newOrder;
    // Filtro está na sessão, não precisa estar na URL
    
    $class = $currentSort == $column ? 'text-warning' : '';
    
    return '<a href="' . $url . '" class="text-decoration-none ' . $class . '">' . $label . $icon . '</a>';
}

$pageTitle = 'Ranking';

// Parametros de ordenacao
$sortBy = getParam('sort', 'rating_points'); // campo padrÃ£o
$sortOrder = getParam('order', 'desc'); // direÃ§Ã£o padrÃ£o

// Validar campo de ordenacao
$validSorts = ['rating_points', 'matches_played', 'wins', 'total_kills', 'total_deaths', 'avg_damage', 'total_skills', 'total_items', 'win_rate', 'kd_ratio', 'apm'];
if (!in_array($sortBy, $validSorts)) {
    $sortBy = 'rating_points';
}

// Validar direcao
if (!in_array($sortOrder, ['asc', 'desc'])) {
    $sortOrder = 'desc';
}

// Paginacao
$page = max(1, getInt('page', 1));
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Total de jogadores
$totalPlayers = countPlayersWithMatches();
$totalPages = ceil($totalPlayers / $perPage);

// Buscar jogadores com ordenacao
$players = getTopPlayers($perPage, $offset, $sortBy, $sortOrder);

include 'includes/header.php';
?>

<!-- Alerta sobre filtro ativo -->
<?php if ($filterActive): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="bi bi-funnel-fill me-2"></i>
        <strong>Filtro Ativo:</strong> Mostrando jogadores que jogaram em <strong><?= $_SESSION['date_filter_start'] ?> atÃ© <?= $_SESSION['date_filter_end'] ?></strong>
        <a href="?clear_filter=1" class="alert-link ms-2">Ver todos os tempos</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="mb-1"><i class="bi bi-bar-chart me-2 text-primary"></i>Ranking</h1>
        <p class="text-muted mb-0">Onde os horriveis sem pudor sao desmascarados,</p>
        <p class="text-muted mb-0">e os horriveis com pudor se mascaram.</p>
    </div>
    <div>
        <span class="badge bg-primary fs-6">
            <i class="bi bi-people me-1"></i><?= formatNumber($totalPlayers) ?> jogadores
        </span>
    </div>
</div>

<!-- Filtros -->
<div class="card mb-4">
    <div class="card-body py-3">
        <div class="input-group">
            <span class="input-group-text bg-transparent">
                <i class="bi bi-search"></i>
            </span>
            <input type="text" 
                   class="form-control" 
                   id="tableSearch" 
                   data-table="#rankingTable"
                   placeholder="Buscar jogador...">
        </div>
    </div>
</div>

<!-- Tabela de Ranking -->
<div class="card ranking-table">
    <div class="table-responsive">
        <table class="table table-striped mb-0" id="rankingTable">
            <thead>
                <tr>
                    <th style="width: 70px;">Posicao</th>
                    <th>Jogador</th>
                    <th class="text-center"><?= sortLink('rating_points', 'Pontos', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('matches_played', 'Partidas', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('wins', 'W/L/D', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('win_rate', 'Win Rate', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('total_kills', 'K/D', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('kd_ratio', 'K/D Ratio', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('avg_damage', 'Dano Médio', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('apm', 'APM', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('total_skills', 'Skills', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('total_items', 'Consumíveis', $sortBy, $sortOrder) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($players)): ?>
                    <tr>
                        <td colspan="12" class="text-center text-muted py-5">
                            <i class="bi bi-emoji-frown fs-1 d-block mb-3"></i>
                            Nenhum jogador encontrado ainda.<br>
                            <small>Participe de partidas para aparecer no ranking!</small>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($players as $index => $player): ?>
                        <?php 
                            $position = $offset + $index + 1;
                            $kda = calculateKDA($player['total_kills'], $player['total_deaths'], $player['total_assists']);
                            $kdaClass = getKdaClass($kda);
                            $winRate = calculateWinRate($player['wins'], $player['matches_played']);
                            $winRateClass = getWinRateClass($winRate);
                            
                            // Calcular dano médio por partida
                            $avgDamage = $player['matches_played'] > 0 
                                ? round($player['total_damage'] / $player['matches_played']) 
                                : 0;
                            
                            // APM já vem calculado do banco de dados
                            $playerAPM = round($player['apm'] ?? 0, 1);
                        ?>
                        <tr>
                            <td>
                                <span class="rank-position rank-<?= $position <= 3 ? $position : 'default' ?>">
                                    <?= $position ?>
                                </span>
                            </td>
                            <td>
                                <div class="player-info">
                                    <div class="player-avatar player-avatar-sm">
                                        <img src="<?= classImage($player['class']) ?>" 
                                             alt="<?= e(getClassName($player['class'])) ?>"
                                             onerror="this.src='assets/images/placeholder.png'">
                                    </div>
                                    <div>
                                        <a href="<?= playerUrl($player['char_name']) ?>" class="player-name">
                                            <?= e($player['char_name']) ?>
                                        </a>
                                        <div class="player-class text-muted small">
                                            <?= e(getClassName($player['class'])) ?> Lv.<?= $player['base_level'] ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="text-warning fw-bold fs-5"><?= formatNumber($player['rating_points']) ?></span>
                            </td>
                            <td class="text-center">
                                <?= $player['matches_played'] ?>
                            </td>
                            <td class="text-center">
                                <span class="text-success fw-bold"><?= $player['wins'] ?></span>
                                <span class="text-muted">/</span>
                                <span class="text-danger fw-bold"><?= $player['losses'] ?></span>
                                <span class="text-muted">/</span>
                                <span class="text-secondary"><?= $player['ties'] ?? 0 ?></span>
                            </td>
                            <td class="text-center">
                                <span class="<?= $winRateClass ?> fw-bold"><?= $winRate ?>%</span>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-kills"><?= $player['total_kills'] ?></span>
                                <span class="badge badge-deaths"><?= $player['total_deaths'] ?></span>
                            </td>
                            <td class="text-center">
                                <span class="<?= $kdaClass ?> fw-bold"><?= number_format($kda, 2) ?></span>
                            </td>
                            <td class="text-center">
                                <?= formatNumber($avgDamage) ?>
                            </td>
                            <td class="text-center">
                                <span class="<?= getApmClass($playerAPM) ?> fw-bold"><?= $playerAPM ?></span>
                            </td>
                            <td class="text-center text-info">
                                <?= formatNumber($player['total_skills'] ?? 0) ?>
                            </td>
                            <td class="text-center text-warning">
                                <?= formatNumber($player['total_items'] ?? 0) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Paginacao -->
<?php if ($totalPages > 1): ?>
    <div class="mt-4">
        <?= paginate($page, $totalPages, 'ranking.php?sort=' . e($sortBy) . '&order=' . e($sortOrder)) ?>
    </div>
<?php endif; ?>

<?php include 'includes/kafra_mascot.php'; ?>
<?php include 'includes/footer.php'; ?>