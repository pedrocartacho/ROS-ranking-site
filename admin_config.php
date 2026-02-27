<?php
/**
 * Arena 7x7 - Configuracoes do Sistema
 * Painel de controle para ativar/desativar funcionalidades
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/site_auth.php';
require_once 'includes/functions.php';

Auth::startSession();

// Se o sistema de login estiver ativo, verificar se esta logado
if (SiteAuth::isSiteLoginEnabled()) {
    require_once 'includes/require_site_login.php';
    SiteAuth::requireSiteAdmin();
}

$error = '';
$success = '';

// Processar acoes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::validateCsrfToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Sessao expirada. Tente novamente.';
    } else {
        $action = postParam('action');
        
        switch ($action) {
            case 'toggle_site_login':
                $enabled = postParam('site_login_enabled') === '1';
                $userId = SiteAuth::getSiteUserId();
                $result = SiteAuth::setSiteLoginEnabled($enabled, $userId);
                
                if ($result['success']) {
                    $success = 'Sistema de login ' . ($enabled ? 'ativado' : 'desativado') . ' com sucesso!';
                } else {
                    $error = $result['message'];
                }
                break;
                
            case 'update_site_name':
                $siteName = postParam('site_name');
                $userId = SiteAuth::getSiteUserId();
                $result = SiteAuth::setConfig('site_name', $siteName, $userId);
                
                if ($result['success']) {
                    $success = 'Nome do site atualizado com sucesso!';
                } else {
                    $error = $result['message'];
                }
                break;
        }
    }
}

// Obter configuracoes atuais
$siteLoginEnabled = SiteAuth::isSiteLoginEnabled();
$siteName = SiteAuth::getConfig('site_name') ?? 'Arena 7x7';

include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="display-4 mb-0">
                <i class="bi bi-gear-fill text-primary"></i>
                Configuracoes do Sistema
            </h1>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Sistema de Login -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <i class="bi bi-shield-lock-fill me-2"></i>
                Sistema de Login do Site
            </h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="action" value="toggle_site_login">
                
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h6>Ativar Sistema de Login</h6>
                        <p class="text-muted mb-0">
                            Quando ativo, os usuarios precisam fazer login no site antes de acessar qualquer pagina.
                            Quando desativado, o site funciona normalmente sem exigir login.
                        </p>
                        
                        <?php if ($siteLoginEnabled): ?>
                            <div class="alert alert-warning mt-3 mb-0">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <strong>Atencao:</strong> Ao desativar, certifique-se de estar logado em outra aba ou anote suas credenciais!
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="form-check form-switch d-inline-block">
                            <input 
                                class="form-check-input" 
                                type="checkbox" 
                                role="switch" 
                                id="site_login_enabled" 
                                name="site_login_enabled"
                                value="1"
                                <?= $siteLoginEnabled ? 'checked' : '' ?>
                                onchange="this.form.submit()"
                                style="width: 60px; height: 30px; cursor: pointer;"
                            >
                            <label class="form-check-label ms-2" for="site_login_enabled">
                                <strong><?= $siteLoginEnabled ? 'Ativo' : 'Inativo' ?></strong>
                            </label>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Informacoes do Sistema -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0">
                <i class="bi bi-info-circle-fill me-2"></i>
                Informacoes do Sistema
            </h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="action" value="update_site_name">
                
                <div class="mb-3">
                    <label for="site_name" class="form-label">Nome do Site</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="site_name" 
                        name="site_name" 
                        value="<?= e($siteName) ?>"
                        required
                    >
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i>Salvar
                </button>
            </form>
        </div>
    </div>

    <!-- Status Atual -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">
                <i class="bi bi-clipboard-data-fill me-2"></i>
                Status do Sistema
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6>Sistema de Login:</h6>
                    <p class="mb-3">
                        <span class="badge <?= $siteLoginEnabled ? 'bg-success' : 'bg-secondary' ?> fs-6">
                            <?= $siteLoginEnabled ? 'Ativado' : 'Desativado' ?>
                        </span>
                    </p>
                </div>
                <div class="col-md-6">
                    <h6>Usuario Logado:</h6>
                    <p class="mb-3">
                        <?php if (SiteAuth::isSiteLoggedIn()): ?>
                            <i class="bi bi-person-check-fill text-success me-1"></i>
                            <?= e(SiteAuth::getSiteUsername()) ?>
                            <?php if (SiteAuth::isSiteAdmin()): ?>
                                <span class="badge bg-danger">Admin</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <i class="bi bi-person-x-fill text-muted me-1"></i>
                            <span class="text-muted">Nao autenticado</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Botoes de Acao -->
    <div class="d-grid gap-2 d-md-flex justify-content-md-start mb-4">
        <?php if (SiteAuth::isSiteLoginEnabled()): ?>
            <a href="admin_users.php" class="btn btn-primary">
                <i class="bi bi-people-fill me-2"></i>Gerenciar Usuarios
            </a>
            <a href="create_first_user.php" class="btn btn-success">
                <i class="bi bi-person-plus-fill me-2"></i>Criar Usuario
            </a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-secondary">
            <i class="bi bi-house-fill me-2"></i>Voltar ao Inicio
        </a>
    </div>
</div>

<style>
    .form-switch .form-check-input:checked {
        background-color: #198754;
        border-color: #198754;
    }
    
    .card {
        border: none;
    }
    
    .card-header {
        border-bottom: none;
    }
</style>

<?php include 'includes/footer.php'; ?>
