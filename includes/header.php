<?php
/**
 * Arena 7x7 - Header Template
 */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>MoskaumRO v4</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <img src="assets/images/msk.png" alt="MoskaumRO" style="height: 42px; width: auto; margin-right: 8px; vertical-align: middle;">MoskaumRO v4
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="index.php">
                            <i class="bi bi-house me-1"></i>Inicio
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'ranking.php' ? 'active' : '' ?>" href="ranking.php">
                            <i class="bi bi-bar-chart me-1"></i>Ranking
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'guilds.php' ? 'active' : '' ?>" href="guilds.php">
                            <i class="bi bi-shield me-1"></i>Guildas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'matches.php' ? 'active' : '' ?>" href="matches.php">
                            <i class="bi bi-controller me-1"></i>Partidas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'search.php' ? 'active' : '' ?>" href="search.php">
                            <i class="bi bi-search me-1"></i>Buscar
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if (Auth::isLoggedIn()): ?>
                        <?php $user = Auth::getUser(); ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i><?= e($user['userid']) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="profile.php">
                                        <i class="bi bi-person me-2"></i>Meu Perfil
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="logout.php">
                                        <i class="bi bi-box-arrow-right me-2"></i>Sair
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : '' ?>" href="login.php">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Entrar
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Filtro-Mestre de Data Global -->
    <div style="background: rgba(13, 110, 253, 0.15); padding: 12px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-top: 1px solid rgba(255,255,255,0.1);">
        <div class="container">
            <form method="POST" action="" id="dateFilterForm" class="row g-3 align-items-center">
                <!-- Campo hidden para retornar à página atual -->
                <input type="hidden" name="return_to" value="<?= $_SERVER['PHP_SELF'] ?>">
                
                <!-- Preservar ID da guild se estiver em guild.php -->
                <?php if (isset($_GET['id']) && basename($_SERVER['PHP_SELF']) === 'guild.php'): ?>
                    <input type="hidden" name="guild_id" value="<?= intval($_GET['id']) ?>">
                <?php endif; ?>
                
                <!-- Preservar ID do char se estiver em player.php -->
                <?php if (isset($_GET['id']) && basename($_SERVER['PHP_SELF']) === 'player.php'): ?>
                    <input type="hidden" name="char_id" value="<?= intval($_GET['id']) ?>">
                <?php elseif (isset($_GET['name']) && basename($_SERVER['PHP_SELF']) === 'player.php'): ?>
                    <input type="hidden" name="char_name" value="<?= e($_GET['name']) ?>">
                <?php endif; ?>
                
                <!-- Preservar ID da partida se estiver em match.php -->
                <?php if (isset($_GET['id']) && basename($_SERVER['PHP_SELF']) === 'match.php'): ?>
                    <input type="hidden" name="match_id" value="<?= intval($_GET['id']) ?>">
                <?php endif; ?>
                
                <div class="col-auto">
                    <label class="col-form-label fw-bold" style="color: rgba(255,255,255,0.9);">
                        <i class="bi bi-funnel-fill"></i> Filtro-Mestre:
                    </label>
                </div>
                
                <div class="col-auto">
                    <div class="input-group">
                        <span class="input-group-text" style="background: rgba(13, 110, 253, 0.3); border-color: rgba(255,255,255,0.2); color: rgba(255,255,255,0.9);">
                            <i class="bi bi-calendar-event"></i>
                        </span>
                        <input type="text" 
                               name="date_display" 
                               id="dateRangePicker"
                               class="form-control" 
                               placeholder="dd/mm/aaaa"
                               style="min-width: 200px; background: rgba(13, 110, 253, 0.2); border-color: rgba(255,255,255,0.2); color: #fff;"
                               value="<?= isset($_SESSION['date_filter_start']) && isset($_SESSION['date_filter_end']) ? $_SESSION['date_filter_start'] . ' até ' . $_SESSION['date_filter_end'] : '' ?>"
                               autocomplete="off">
                    </div>
                    <input type="hidden" name="period" id="periodInput" value="">
                    <input type="hidden" name="start_date" id="startDateInput" value="">
                    <input type="hidden" name="end_date" id="endDateInput" value="">
                </div>
                
                <div class="col-auto">
                    <button type="submit" name="apply_date_filter" class="btn fw-bold" style="background: rgba(13, 110, 253, 0.4); border-color: rgba(255,255,255,0.3); color: #fff;">
                        <i class="bi bi-check-lg"></i> Aplicar
                    </button>
                </div>
                
                <?php if (isset($_SESSION['date_filter_period'])): ?>
                    <div class="col-auto">
                        <?php 
                        $clearUrl = basename($_SERVER['PHP_SELF']);
                        if (isset($_GET['id'])) {
                            $clearUrl .= '?id=' . intval($_GET['id']) . '&clear_filter=1';
                        } else {
                            $clearUrl .= '?clear_filter=1';
                        }
                        ?>
                        <a href="<?= $clearUrl ?>" class="btn" style="background: rgba(220, 53, 69, 0.3); border-color: rgba(255,255,255,0.3); color: #fff;">
                            <i class="bi bi-x-lg"></i> Limpar
                        </a>
                    </div>
                    <div class="col-auto">
                        <span class="badge fs-6" style="background: rgba(25, 135, 84, 0.4); color: #fff;">
                            <i class="bi bi-clock-history"></i> 
                            Filtro ativo: <?= $_SESSION['date_filter_start'] ?> até <?= $_SESSION['date_filter_end'] ?>
                        </span>
                    </div>
                <?php else: ?>
                    <div class="col-auto">
                        <span style="color: rgba(255,255,255,0.6);">
                            <i class="bi bi-globe"></i> Todos os dados históricos
                        </span>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <!-- Main Content -->
    <main class="main-content py-4">
        <div class="container">
            <?php displayFlash(); ?>

    <!-- Flatpickr JS -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Script do Filtro de Data -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const picker = flatpickr("#dateRangePicker", {
            mode: "range",
            dateFormat: "d/m/Y",
            locale: "pt",
            allowInput: true,
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length === 2) {
                    // Formatar as datas
                    const options = { day: '2-digit', month: '2-digit', year: 'numeric' };
                    const startDate = selectedDates[0].toLocaleDateString('pt-BR', options);
                    const endDate = selectedDates[1].toLocaleDateString('pt-BR', options);
                    
                    // Atualizar campos hidden
                    document.getElementById('periodInput').value = 'custom';
                    document.getElementById('startDateInput').value = startDate;
                    document.getElementById('endDateInput').value = endDate;
                    
                    // Atualizar display
                    document.getElementById('dateRangePicker').value = startDate + ' até ' + endDate;
                }
            }
        });
    });
    </script>
</body>
</html>
