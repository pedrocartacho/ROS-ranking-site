<?php
/**
 * Arena 7x7 - Ranking de Guildas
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
    $url = 'guilds.php?sort=' . urlencode($column) . '&order=' . $newOrder;
    // Filtro está na sessão, não precisa estar na URL
    
    $class = $currentSort == $column ? 'text-warning' : '';
    
    return '<a href="' . $url . '" class="text-decoration-none ' . $class . '">' . $label . $icon . '</a>';
}

$pageTitle = 'Ranking de Guildas';

// Parametros de ordenacao
$sortBy = getParam('sort', 'points'); // campo padrão
$sortOrder = getParam('order', 'desc'); // direção padrão

// Validar campo de ordenacao
$validSorts = ['points', 'matches_played', 'wins', 'total_kills', 'total_deaths', 'total_damage', 'active_players', 'win_rate'];
if (!in_array($sortBy, $validSorts)) {
    $sortBy = 'points';
}

// Validar direcao
if (!in_array($sortOrder, ['asc', 'desc'])) {
    $sortOrder = 'desc';
}

// Paginacao
$page = max(1, getInt('page', 1));
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Total de guildas (já usa filtro-mestre)
$totalGuilds = countGuildsWithMatches();
$totalPages = ceil($totalGuilds / $perPage);

// Buscar guildas com ordenacao (já usa filtro-mestre)
$guilds = getTopGuilds($perPage, $offset, $sortBy, $sortOrder);

include 'includes/header.php';
?>

<!-- Alerta sobre filtro ativo -->
<?php if ($filterActive): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="bi bi-funnel-fill me-2"></i>
        <strong>Filtro Ativo:</strong> Mostrando guildas que jogaram em <strong><?= $_SESSION['date_filter_start'] ?> atÃ© <?= $_SESSION['date_filter_end'] ?></strong>
        <a href="?clear_filter=1" class="alert-link ms-2">Ver todos os tempos</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="mb-1"><i class="bi bi-shield me-2 text-warning"></i>Ranking de Guildas</h1>
        <p class="text-muted mb-0">As melhores guildas da Arena 7x7</p>
    </div>
    <div>
        <span class="badge bg-warning text-dark fs-6">
            <i class="bi bi-shield-check me-1"></i><?= formatNumber($totalGuilds) ?> guildas
        </span>
    </div>
</div>

<!-- Links de navega��o -->
<div class="card mb-4">
    <div class="card-body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-transparent">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" 
                           class="form-control" 
                           id="tableSearch" 
                           data-table="#guildRankingTable"
                           placeholder="Buscar guilda...">
                </div>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="btn-group" role="group">
                    <a href="ranking.php" class="btn btn-outline-secondary">
                        <i class="bi bi-person me-1"></i>Jogadores
                    </a>
                    <a href="guilds.php" class="btn btn-outline-secondary active">
                        <i class="bi bi-shield me-1"></i>Guildas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabela de Ranking de Guildas -->
<div class="card ranking-table">
    <div class="table-responsive">
        <table class="table table-striped mb-0" id="guildRankingTable">
            <thead>
                <tr>
                    <th style="width: 70px;">Posicao</th>
                    <th>Guilda</th>
                    <th class="text-center"><?= sortLink('points', 'Pontos', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('matches_played', 'Partidas', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('wins', 'W/L/D', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('win_rate', 'Win Rate', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('total_kills', 'K/D/A', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('total_damage', 'Dano Total', $sortBy, $sortOrder) ?></th>
                    <th class="text-center"><?= sortLink('active_players', 'Jogadores', $sortBy, $sortOrder) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($guilds)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            <i class="bi bi-emoji-frown fs-1 d-block mb-3"></i>
                            Nenhuma guilda encontrada ainda.<br>
                            <small>Guildas precisam participar de partidas para aparecer no ranking!</small>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($guilds as $index => $guild): ?>
                        <?php 
                            $position = $offset + $index + 1;
                            $kda = calculateKDA($guild['total_kills'], $guild['total_deaths'], $guild['total_assists']);
                            $kdaClass = getKdaClass($kda);
                            $winRate = calculateWinRate($guild['wins'], $guild['matches_played']);
                            $winRateClass = getWinRateClass($winRate);
                        ?>
                        <tr>
                            <td>
                                <span class="rank-position rank-<?= $position <= 3 ? $position : 'default' ?>">
                                    <?= $position ?>
                                </span>
                            </td>
                            <td>
                                <div class="guild-info d-flex align-items-center gap-2">
                                    <div class="guild-emblem">
                                        <img src="<?= guildEmblem($guild['guild_id']) ?>" 
                                             alt="<?= e($guild['guild_name']) ?>"
                                             onerror="this.src='assets/images/guild_placeholder.png'"
                                             style="width: 36px; height: 36px; object-fit: contain;">
                                    </div>
                                    <div>
                                        <a href="guild.php?id=<?= $guild['guild_id'] ?>" class="fw-bold text-warning text-decoration-none">
                                            &nbsp;&nbsp;&nbsp;<?= e($guild['guild_name']) ?>
                                        </a>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="text-warning fw-bold fs-5"><?= formatNumber($guild['points']) ?></span>
                            </td>
                            <td class="text-center">
                                <?= $guild['matches_played'] ?>
                            </td>
                            <td class="text-center">
                                <span class="text-success fw-bold"><?= $guild['wins'] ?></span>
                                <span class="text-muted">/</span>
                                <span class="text-danger fw-bold"><?= $guild['losses'] ?></span>
                                <span class="text-muted">/</span>
                                <span class="text-secondary"><?= $guild['ties'] ?? 0 ?></span>
                            </td>
                            <td class="text-center">
                                <span class="<?= $winRateClass ?> fw-bold"><?= $winRate ?>%</span>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-kills"><?= formatNumber($guild['total_kills']) ?></span>
                                <span class="badge badge-deaths"><?= formatNumber($guild['total_deaths']) ?></span>
                            </td>
                            <td class="text-center">
                                <?= formatNumber($guild['total_damage']) ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info"><?= $guild['active_players'] ?></span>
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
        <?= paginate($page, $totalPages, 'guilds.php?sort=' . e($sortBy) . '&order=' . e($sortOrder)) ?>
    </div>
<?php endif; ?>

<?php include 'includes/kafra_mascot.php'; ?>
<?php include 'includes/footer.php'; ?>
