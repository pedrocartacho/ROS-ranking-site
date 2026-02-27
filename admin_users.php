<?php
/**
 * Arena 7x7 - Administracao de Usuarios do Site
 * Apenas administradores podem acessar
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

// Verificar se e admin
SiteAuth::requireSiteAdmin();

$error = '';
$success = '';

// Processar acoes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = postParam('action');
    
    // Validar CSRF
    if (!Auth::validateCsrfToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $error = 'Sessão expirada. Tente novamente.';
    } else {
        switch ($action) {
            case 'create':
                $username = postParam('username');
                $password = postParam('password');
                $is_admin = postParam('is_admin') == '1' ? 1 : 0;
                
                $result = SiteAuth::createSiteUser($username, $password, $is_admin);
                
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $error = $result['message'];
                }
                break;
                
            case 'toggle_status':
                $user_id = postInt('user_id');
                $result = SiteAuth::toggleSiteUserStatus($user_id);
                
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $error = $result['message'];
                }
                break;
                
            case 'delete':
                $user_id = postInt('user_id');
                $result = SiteAuth::deleteSiteUser($user_id);
                
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $error = $result['message'];
                }
                break;
                
            case 'change_password':
                $user_id = postInt('user_id');
                $new_password = postParam('new_password');
                
                $result = SiteAuth::updateSiteUserPassword($user_id, $new_password);
                
                if ($result['success']) {
                    $success = $result['message'];
                } else {
                    $error = $result['message'];
                }
                break;
        }
    }
}

// Listar usuarios
$users = SiteAuth::listSiteUsers();

$pageTitle = 'Administracao de Usuarios';
include 'includes/header.php';
?>

<style>
    .admin-card {
        border-radius: 15px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }
    
    .admin-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 15px 15px 0 0;
    }
    
    .user-table {
        background: white;
    }
    
    .user-table thead {
        background: #f8f9fa;
    }
    
    .badge-status {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
    }
    
    .badge-active {
        background: #d4edda;
        color: #155724;
    }
    
    .badge-inactive {
        background: #f8d7da;
        color: #721c24;
    }
    
    .btn-action {
        padding: 5px 10px;
        font-size: 12px;
        margin: 2px;
    }
    
    .create-user-form {
        background: white;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }
</style>

<div class="container">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">
                <i class="bi bi-people-fill text-primary"></i>
                Administra&ccedil;&atilde;o de Usu&aacute;rios do Site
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

    <!-- Bot&atilde;o para criar usu&aacute;rio -->
    <div class="mb-4">
        <a href="create_first_user.php" class="btn btn-success btn-lg">
            <i class="bi bi-person-plus-fill me-2"></i>
            Criar Novo Usu&aacute;rio
        </a>
    </div>

    <!-- Formul&aacute;rio inline de cria&ccedil;&atilde;o (alternativa) -->
    <div class="create-user-form" style="display: none;">
        <h3 class="mb-4">
            <i class="bi bi-person-plus-fill text-success"></i>
            Criar Novo Usu&aacute;rio (Inline)
        </h3>
        
        <form method="POST" action="admin_users.php">
            <?= Auth::csrfTokenField() ?>
            <input type="hidden" name="action" value="create">
            
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="username" 
                            name="username" 
                            placeholder="Digite o username"
                            required 
                            pattern="[a-zA-Z0-9_]{3,50}"
                            title="Username deve ter 3-50 caracteres (letras, n&uacute;meros e underline)"
                        >
                        <small class="text-muted">3-50 caracteres (letras, n&uacute;meros e underline)</small>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="password" class="form-label">Senha</label>
                        <input 
                            type="password" 
                            class="form-control" 
                            id="password" 
                            name="password" 
                            placeholder="Digite a senha"
                            required 
                            minlength="6"
                        >
                        <small class="text-muted">M&iacute;nimo 6 caracteres</small>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="mb-3">
                        <label for="is_admin" class="form-label">Tipo</label>
                        <select class="form-select" id="is_admin" name="is_admin">
                            <option value="0">Usu&aacute;rio</option>
                            <option value="1">Administrador</option>
                        </select>
                    </div>
                </div>
                
                <div class="col-md-2">
                    <div class="mb-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-plus-circle me-1"></i>Criar
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Lista de usuarios -->
    <div class="admin-card">
        <div class="admin-header">
            <h3 class="mb-0">
                <i class="bi bi-list-ul me-2"></i>
                Usu&aacute;rios Cadastrados
            </h3>
        </div>
        
        <div class="table-responsive">
            <table class="table user-table table-hover mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Tipo</th>
                        <th>Status</th>
                        <th>Criado em</th>
                        <th>&Uacute;ltimo Login</th>
                        <th>A&ccedil;&otilde;es</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= e($user['id']) ?></td>
                            <td>
                                <strong><?= e($user['username']) ?></strong>
                                <?php if ($user['id'] == SiteAuth::getSiteUserId()): ?>
                                    <span class="badge bg-info ms-2">Voc&ecirc;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['is_admin']): ?>
                                    <span class="badge bg-warning">
                                        <i class="bi bi-shield-fill me-1"></i>Admin
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        <i class="bi bi-person me-1"></i>Usu&aacute;rio
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge-status badge-active">
                                        <i class="bi bi-check-circle-fill me-1"></i>Ativo
                                    </span>
                                <?php else: ?>
                                    <span class="badge-status badge-inactive">
                                        <i class="bi bi-x-circle-fill me-1"></i>Inativo
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                            <td>
                                <?php if ($user['last_login']): ?>
                                    <?= date('d/m/Y H:i', strtotime($user['last_login'])) ?>
                                <?php else: ?>
                                    <span class="text-muted">Nunca</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['id'] != SiteAuth::getSiteUserId()): ?>
                                    <!-- Botao Ativar/Desativar -->
                                    <form method="POST" action="admin_users.php" style="display: inline;">
                                        <?= Auth::csrfTokenField() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                        <button 
                                            type="submit" 
                                            class="btn btn-sm btn-action <?= $user['is_active'] ? 'btn-warning' : 'btn-success' ?>"
                                            onclick="return confirm('Confirma altera&ccedil;&atilde;o de status?')"
                                        >
                                            <i class="bi bi-<?= $user['is_active'] ? 'pause' : 'play' ?>-fill"></i>
                                            <?= $user['is_active'] ? 'Desativar' : 'Ativar' ?>
                                        </button>
                                    </form>
                                    
                                    <!-- Botao Alterar Senha -->
                                    <button 
                                        type="button" 
                                        class="btn btn-sm btn-action btn-info"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#changePasswordModal<?= $user['id'] ?>"
                                    >
                                        <i class="bi bi-key-fill"></i>
                                        Senha
                                    </button>
                                    
                                    <!-- Botao Deletar -->
                                    <form method="POST" action="admin_users.php" style="display: inline;">
                                        <?= Auth::csrfTokenField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                        <button 
                                            type="submit" 
                                            class="btn btn-sm btn-action btn-danger"
                                            onclick="return confirm('ATEN&Ccedil;&Atilde;O: Confirma exclus&atilde;o do usu&aacute;rio <?= e($user['username']) ?>? Esta a&ccedil;&atilde;o n&atilde;o pode ser desfeita!')"
                                        >
                                            <i class="bi bi-trash-fill"></i>
                                            Deletar
                                        </button>
                                    </form>
                                    
                                    <!-- Modal Alterar Senha -->
                                    <div class="modal fade" id="changePasswordModal<?= $user['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Alterar Senha - <?= e($user['username']) ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="admin_users.php">
                                                    <?= Auth::csrfTokenField() ?>
                                                    <input type="hidden" name="action" value="change_password">
                                                    <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                                    
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label for="new_password<?= $user['id'] ?>" class="form-label">Nova Senha</label>
                                                            <input 
                                                                type="password" 
                                                                class="form-control" 
                                                                id="new_password<?= $user['id'] ?>" 
                                                                name="new_password" 
                                                                required 
                                                                minlength="6"
                                                                placeholder="Digite a nova senha"
                                                            >
                                                            <small class="text-muted">M&iacute;nimo 6 caracteres</small>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">
                                                            <i class="bi bi-check-circle me-1"></i>Alterar Senha
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="alert alert-info mt-4">
        <i class="bi bi-info-circle-fill me-2"></i>
        <strong>Informa&ccedil;&otilde;es:</strong>
        <ul class="mb-0 mt-2">
            <li>Apenas administradores podem acessar esta p&aacute;gina</li>
            <li>Voc&ecirc; n&atilde;o pode desativar ou deletar seu pr&oacute;prio usu&aacute;rio</li>
            <li>Usu&aacute;rios inativos n&atilde;o conseguem fazer login no sistema</li>
            <li>A senha padr&atilde;o do usu&aacute;rio "admin" &eacute; "admin123" - altere ap&oacute;s o primeiro login</li>
        </ul>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
