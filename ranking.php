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

$filterActive = DateFilter::isActive();

/**
 * Gera link de ordenacao para colunas (preserva filtros de classe na URL)
 */
function sortLink($column, $label, $currentSort, $currentOrder, $classParam = '') {
    $newOrder = ($currentSort == $column && $currentOrder == 'desc') ? 'asc' : 'desc';
    $icon = '';
    if ($currentSort == $column) {
        $icon = $currentOrder == 'desc' ? ' <i class="bi bi-arrow-down"></i>' : ' <i class="bi bi-arrow-up"></i>';
    }
    $url = 'ranking.php?sort=' . urlencode($column) . '&order=' . $newOrder;
    if ($classParam) $url .= '&' . $classParam;
    $class = $currentSort == $column ? 'text-warning' : '';
    return '<a href="' . $url . '" class="text-decoration-none ' . $class . '">' . $label . $icon . '</a>';
}

// Definicao das 13 classes jogaveis
$ARENA_CLASSES = [
    'ab'     => ['name' => 'Arch Bishop',     'label' => 'AB'],
    'bio'    => ['name' => 'Genetic',          'label' => 'Bio'],
    'gx'     => ['name' => 'Guillotine Cross', 'label' => 'GX'],
    'mecha'  => ['name' => 'Mechanic',         'label' => 'Mecha'],
    'musa'   => ['name' => 'Wanderer',         'label' => 'Musa'],
    'ranger' => ['name' => 'Ranger',           'label' => 'Ranger'],
    'rg'     => ['name' => 'Royal Guard',      'label' => 'RG'],
    'rk'     => ['name' => 'Rune Knight',      'label' => 'RK'],
    'sc'     => ['name' => 'Shadow Chaser',    'label' => 'SC'],
    'shura'  => ['name' => 'Sura',             'label' => 'Shura'],
    'sorc'   => ['name' => 'Sorcerer',         'label' => 'Sorc'],
    'trova'  => ['name' => 'Minstrel',         'label' => 'Trova'],
    'wl'     => ['name' => 'Warlock',          'label' => 'WL'],
];

// Processar filtro de classes (via GET: classes[]=ab&classes[]=rk...)
$selectedClasses = [];
if (!empty($_GET['classes']) && is_array($_GET['classes'])) {
    $validSlugs = array_keys($ARENA_CLASSES);
    foreach ($_GET['classes'] as $slug) {
        if (in_array($slug, $validSlugs)) {
            $selectedClasses[] = $slug;
        }
    }
}
$classFilterActive = !empty($selectedClasses);
$classQueryParam = !empty($selectedClasses)
    ? implode('&', array_map(function($s) { return 'classes[]=' . urlencode($s); }, $selectedClasses))
    : '';

$pageTitle = 'Ranking';

// Parametros de ordenacao
$sortBy = getParam('sort', 'rating_points');
$sortOrder = getParam('order', 'desc');

$validSorts = ['rating_points', 'matches_played', 'wins', 'total_kills', 'total_deaths', 'avg_damage', 'total_skills', 'total_items', 'win_rate', 'kd_ratio', 'apm'];
if (!in_array($sortBy, $validSorts)) $sortBy = 'rating_points';
if (!in_array($sortOrder, ['asc', 'desc'])) $sortOrder = 'desc';

// Paginacao
$page = max(1, getInt('page', 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Total e lista de jogadores (passando filtro de classes)
$totalPlayers = countPlayersWithMatches($selectedClasses);
$totalPages = ceil($totalPlayers / $perPage);
$players = getTopPlayers($perPage, $offset, $sortBy, $sortOrder, $selectedClasses);

include 'includes/header.php';
?>

<!-- Alerta sobre filtro de data ativo -->
<?php if ($filterActive): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="bi bi-funnel-fill me-2"></i>
        <strong>Filtro de Data Ativo:</strong> Mostrando jogadores que jogaram em
        <strong><?= $_SESSION['date_filter_start'] ?> até <?= $_SESSION['date_filter_end'] ?></strong>
        <a href="?clear_filter=1<?= $classFilterActive ? '&' . $classQueryParam : '' ?>" class="alert-link ms-2">Limpar filtro de data</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="mb-1"><i class="bi bi-bar-chart me-2 text-primary"></i>Ranking</h1>
        <p class="text-muted mb-0">Onde os horriveis sem pudor sao desmascarados,</p>
        <p class="text-muted mb-0">e os horriveis com pudor se mascaram.</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <?php if ($classFilterActive): ?>
            <span class="badge bg-warning text-dark fs-6">
                <i class="bi bi-person-badge me-1"></i>
                <?= count($selectedClasses) ?> classe<?= count($selectedClasses) > 1 ? 's' : '' ?>
            </span>
        <?php endif; ?>
        <span class="badge bg-primary fs-6">
            <i class="bi bi-people me-1"></i><?= formatNumber($totalPlayers) ?> jogadores
        </span>
    </div>
</div>

<!-- Barra de ferramentas: busca + filtro de classe -->
<div class="card mb-4">
    <div class="card-body py-3">
        <div class="row g-3 align-items-center">
            <!-- Busca por nome -->
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-transparent">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text"
                           class="form-control"
                           id="rankingSearch"
                           placeholder="Buscar jogador em todas as páginas..."
                           autocomplete="off">
                </div>
                <div id="searchResults" class="mt-1" style="display:none;">
                    <small class="text-muted"><i class="bi bi-info-circle"></i> <span id="searchInfo"></span></small>
                </div>
            </div>

            <!-- Botao filtro de classes -->
            <div class="col-md-6 d-flex justify-content-md-end gap-2 flex-wrap">
                <?php if ($classFilterActive): ?>
                    <a href="ranking.php?sort=<?= e($sortBy) ?>&order=<?= e($sortOrder) ?>"
                       class="btn btn-sm btn-outline-danger align-self-center">
                        <i class="bi bi-x-circle me-1"></i>Limpar Classes
                    </a>
                <?php endif; ?>

                <!-- Dropdown CSS puro (sem depender do Bootstrap JS) -->
                <div class="custom-dropdown" id="classDropdownWrapper">
                    <button class="btn btn-sm <?= $classFilterActive ? 'btn-warning' : 'btn-outline-secondary' ?>"
                            type="button"
                            id="classFilterBtn"
                            onclick="toggleClassDropdown(event)">
                        <i class="bi bi-person-badge me-1"></i>
                        <?php if ($classFilterActive): ?>
                            <?= implode(', ', array_map(function($s) use ($ARENA_CLASSES) { return $ARENA_CLASSES[$s]['label']; }, $selectedClasses)) ?>
                        <?php else: ?>
                            Filtrar por Classe <i class="bi bi-chevron-down ms-1" style="font-size:0.7rem;"></i>
                        <?php endif; ?>
                    </button>

                    <div class="custom-dropdown-menu shadow p-3" id="classDropdownMenu" style="display:none;">
                        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                            <div>
                                <strong style="font-size:0.9rem;"><i class="bi bi-funnel me-1"></i>Filtrar por Classe</strong>
                                <div class="text-muted" style="font-size:0.75rem;">Clique para selecionar uma ou mais classes</div>
                            </div>
                            <span id="selectedCount" class="badge bg-primary" style="display:none;"></span>
                        </div>

                        <form method="GET" action="ranking.php" id="classFilterForm">
                            <input type="hidden" name="sort" value="<?= e($sortBy) ?>">
                            <input type="hidden" name="order" value="<?= e($sortOrder) ?>">

                            <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap: 6px;">
                                <?php foreach ($ARENA_CLASSES as $slug => $info): ?>
                                    <div class="class-filter-item <?= in_array($slug, $selectedClasses) ? 'selected' : '' ?>"
                                         onclick="toggleClassFilter(event, this)"
                                         data-slug="<?= $slug ?>">
                                        <img src="assets/images/classRos/blue_<?= $slug ?>.png"
                                             alt="<?= e($info['name']) ?>"
                                             onerror="this.style.opacity='0.3'"
                                             style="width: 24px; height: 24px; object-fit: contain; flex-shrink:0;">
                                        <span><?= e($info['name']) ?></span>
                                        <input type="checkbox"
                                               name="classes[]"
                                               value="<?= $slug ?>"
                                               <?= in_array($slug, $selectedClasses) ? 'checked' : '' ?>
                                               style="display:none;">
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="d-flex gap-2 mt-3 pt-2 border-top">
                                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">
                                    <i class="bi bi-check-lg me-1"></i>Aplicar
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        onclick="clearAllClasses()">
                                    <i class="bi bi-x me-1"></i>Limpar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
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
                    <th class="text-center"><?= sortLink('rating_points', 'Pontos', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('matches_played', 'Partidas', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('wins', 'W/L/D', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('win_rate', 'Win Rate', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('total_kills', 'K/D', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('kd_ratio', 'K/D Ratio', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('avg_damage', 'Dano Médio', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('apm', 'APM', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('total_skills', 'Skills', $sortBy, $sortOrder, $classQueryParam) ?></th>
                    <th class="text-center"><?= sortLink('total_items', 'Consumíveis', $sortBy, $sortOrder, $classQueryParam) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($players)): ?>
                    <tr>
                        <td colspan="12" class="text-center text-muted py-5">
                            <i class="bi bi-emoji-frown fs-1 d-block mb-3"></i>
                            <?php if ($classFilterActive): ?>
                                Nenhum jogador encontrado com as classes selecionadas.<br>
                                <small><a href="ranking.php">Ver ranking completo</a></small>
                            <?php else: ?>
                                Nenhum jogador encontrado ainda.<br>
                                <small>Participe de partidas para aparecer no ranking!</small>
                            <?php endif; ?>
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
                            $avgDamage = $player['matches_played'] > 0 
                                ? round($player['total_damage'] / $player['matches_played']) 
                                : 0;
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
                            <td class="text-center"><?= $player['matches_played'] ?></td>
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
                            <td class="text-center"><?= formatNumber($avgDamage) ?></td>
                            <td class="text-center">
                                <span class="<?= getApmClass($playerAPM) ?> fw-bold"><?= $playerAPM ?></span>
                            </td>
                            <td class="text-center text-info">
                                <?= $player['matches_played'] > 0 ? formatNumber(round($player['total_skills'] / $player['matches_played'])) : 0 ?>
                            </td>
                            <td class="text-center text-warning">
                                <?= $player['matches_played'] > 0 ? formatNumber(round($player['total_items'] / $player['matches_played'])) : 0 ?>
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
        <?php
        $paginateBase = 'ranking.php?sort=' . e($sortBy) . '&order=' . e($sortOrder);
        if ($classQueryParam) $paginateBase .= '&' . $classQueryParam;
        echo paginate($page, $totalPages, $paginateBase);
        ?>
    </div>
<?php endif; ?>

<?php include 'includes/kafra_mascot.php'; ?>

<style>
/* ── Dropdown classe (position:fixed para sair do overflow do card) ───── */
.custom-dropdown {
    position: relative;
    display: inline-block;
}
/* O menu usa position:fixed posicionado via JS, para escapar de qualquer overflow/stacking context */
#classDropdownMenu {
    position: fixed;
    min-width: 340px;
    background: var(--bg-card);           /* #1e293b — mesmo dos outros cards do site */
    border: 1px solid var(--border-color); /* #475569 */
    border-radius: var(--border-radius);   /* 12px */
    z-index: 99999;
    color: var(--text-primary);
    box-shadow: var(--box-shadow-lg);
}

/* ── Itens de classe ──────────────────────────────────────────────────── */
.class-filter-item {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 8px;
    padding: 9px 12px;
    border-radius: 20px;
    cursor: pointer;
    border: 2px solid transparent;
    background: rgba(255,255,255,0.05);
    transition: all 0.15s ease;
    user-select: none;
    font-size: 0.85rem;
    color: var(--text-secondary);
    white-space: nowrap;
}
.class-filter-item:hover {
    background: rgba(99, 102, 241, 0.1);   /* --primary-color #6366f1 */
    border-color: rgba(99, 102, 241, 0.35);
    color: var(--text-primary);
}
.class-filter-item.selected {
    background: rgba(99, 102, 241, 0.25);
    border-color: var(--primary-color);
    color: #fff;
    font-weight: 600;
}
.class-filter-item.selected img {
    filter: drop-shadow(0 0 3px rgba(99, 102, 241, 0.9));
}
</style>

<script>
// ── Dropdown com position:fixed posicionado pelo botão ─────────────────────
function toggleClassDropdown(e) {
    e.stopPropagation();
    const menu = document.getElementById('classDropdownMenu');
    const btn  = document.getElementById('classFilterBtn');

    if (menu.style.display === 'block') {
        menu.style.display = 'none';
        return;
    }

    // Mover menu para o body (evita ser cortado por overflow de ancestrais)
    if (menu.parentElement !== document.body) {
        document.body.appendChild(menu);
    }

    // Posicionar abaixo do botão
    const rect = btn.getBoundingClientRect();
    menu.style.top  = (rect.bottom + window.scrollY + 6) + 'px';
    // Alinhar pela direita do botão
    const menuWidth = 340;
    const left = rect.right + window.scrollX - menuWidth;
    menu.style.left = Math.max(8, left) + 'px';
    menu.style.display = 'block';
}

// Fechar ao clicar fora
document.addEventListener('click', function(e) {
    const menu = document.getElementById('classDropdownMenu');
    const btn  = document.getElementById('classFilterBtn');
    if (menu && menu.style.display === 'block') {
        if (!menu.contains(e.target) && e.target !== btn) {
            menu.style.display = 'none';
        }
    }
});

// Reposicionar no scroll/resize
window.addEventListener('scroll', function() {
    const menu = document.getElementById('classDropdownMenu');
    if (menu && menu.style.display === 'block') {
        const btn  = document.getElementById('classFilterBtn');
        const rect = btn.getBoundingClientRect();
        menu.style.top  = (rect.bottom + window.scrollY + 6) + 'px';
        const menuWidth = 340;
        menu.style.left = Math.max(8, rect.right + window.scrollX - menuWidth) + 'px';
    }
}, { passive: true });

// ── Filtro de classes ──────────────────────────────────────────────────────
function toggleClassFilter(e, el) {
    e.stopPropagation(); // impede que o document.click feche o menu
    el.classList.toggle('selected');
    el.querySelector('input[type=checkbox]').checked = el.classList.contains('selected');
    updateSelectedCount();
}

function clearAllClasses() {
    document.querySelectorAll('.class-filter-item').forEach(function(el) {
        el.classList.remove('selected');
        el.querySelector('input[type=checkbox]').checked = false;
    });
    updateSelectedCount();
}

function updateSelectedCount() {
    const count = document.querySelectorAll('.class-filter-item.selected').length;
    const badge = document.getElementById('selectedCount');
    if (count > 0) {
        badge.textContent = count + ' selecionada' + (count > 1 ? 's' : '');
        badge.style.display = 'inline-block';
    } else {
        badge.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    updateSelectedCount();

    // ── Busca por nome (AJAX) ────────────────────────────────────────────
    const searchInput  = document.getElementById('rankingSearch');
    const searchResults = document.getElementById('searchResults');
    const searchInfo   = document.getElementById('searchInfo');
    const tableBody    = document.querySelector('#rankingTable tbody');
    const originalRows = tableBody.innerHTML;
    let searchTimeout;

    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        clearTimeout(searchTimeout);

        if (query.length < 2) {
            tableBody.innerHTML = originalRows;
            searchResults.style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(function() {
            let url = 'ranking_search.php?q=' + encodeURIComponent(query)
                    + '&sort=<?= e($sortBy) ?>&order=<?= e($sortOrder) ?>';
            <?php if ($classFilterActive): ?>
            url += '&<?= addslashes($classQueryParam) ?>';
            <?php endif; ?>

            fetch(url)
                .then(r => r.json())
                .then(data => {
                    if (data.length === 0) {
                        tableBody.innerHTML = '<tr><td colspan="12" class="text-center text-muted py-4">'
                            + '<i class="bi bi-emoji-frown"></i> Nenhum jogador encontrado para "'
                            + query.replace(/</g,'&lt;') + '"</td></tr>';
                        searchInfo.textContent = '0 resultados encontrados';
                    } else {
                        let html = '';
                        data.forEach(function(p) {
                            html += '<tr>'
                                + '<td><span class="rank-position rank-default">' + p.position + '</span></td>'
                                + '<td><div class="player-info"><div>'
                                +   '<a href="' + p.url + '" class="player-name">' + p.char_name + '</a>'
                                +   '<div class="player-class text-muted small">' + p.class_name + ' Lv.' + p.base_level + '</div>'
                                + '</div></div></td>'
                                + '<td class="text-center"><span class="text-warning fw-bold fs-5">' + p.rating_points + '</span></td>'
                                + '<td class="text-center">' + p.matches_played + '</td>'
                                + '<td class="text-center"><span class="text-success fw-bold">' + p.wins + '</span>/<span class="text-danger fw-bold">' + p.losses + '</span>/<span class="text-secondary">' + p.ties + '</span></td>'
                                + '<td class="text-center"><span class="fw-bold">' + p.win_rate + '%</span></td>'
                                + '<td class="text-center"><span class="badge badge-kills">' + p.total_kills + '</span> <span class="badge badge-deaths">' + p.total_deaths + '</span></td>'
                                + '<td class="text-center"><span class="fw-bold">' + p.kd_ratio + '</span></td>'
                                + '<td class="text-center">' + p.avg_damage + '</td>'
                                + '<td class="text-center"><span class="fw-bold">' + p.apm + '</span></td>'
                                + '<td class="text-center text-info">' + p.avg_skills + '</td>'
                                + '<td class="text-center text-warning">' + p.avg_items + '</td>'
                                + '</tr>';
                        });
                        tableBody.innerHTML = html;
                        searchInfo.textContent = data.length + ' resultado(s) encontrado(s)';
                    }
                    searchResults.style.display = 'block';
                });
        }, 300);
    });
});
</script>

<?php include 'includes/footer.php'; ?>
