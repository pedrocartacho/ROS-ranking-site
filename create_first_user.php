<?php
/**
 * Arena 7x7 - Criacao do Primeiro Usuario
 * Esta pagina permite criar o primeiro usuario do sistema
 * Apos o primeiro usuario ser criado, apenas administradores podem acessar
 */

define('ARENA7X7', true);

// Habilitar erros para debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$error = '';
$success = '';
$hasUsers = false;
$isAdmin = false;

try {
    require_once 'includes/config.php';
    require_once 'includes/db.php';
    require_once 'includes/auth.php';
    require_once 'includes/site_auth.php';
    require_once 'includes/functions.php';

    Auth::startSession();

    // Verificar se a tabela existe
    try {
        $checkTable = db()->fetchOne("SHOW TABLES LIKE '" . TABLE_SITE_USERS . "'");
        if (!$checkTable) {
            throw new Exception('Tabela de usuarios nao encontrada. Execute sql/create_site_users.sql primeiro.');
        }
    } catch (Exception $tableException) {
        throw new Exception('Erro ao verificar tabela: ' . $tableException->getMessage());
    }

    // Verificar se ja existem usuarios
    try {
        $countQuery = "SELECT COUNT(*) as count FROM " . TABLE_SITE_USERS;
        $countResult = db()->fetchOne($countQuery);
        $userCount = 0;
        
        if ($countResult && isset($countResult['count'])) {
            $userCount = intval($countResult['count']);
        }
        
        $hasUsers = $userCount > 0;
        
        error_log("create_first_user.php - User count: " . $userCount);
        error_log("create_first_user.php - Has users: " . ($hasUsers ? 'YES' : 'NO'));
    } catch (Exception $countException) {
        error_log("create_first_user.php - Erro ao contar usuarios: " . $countException->getMessage());
        $hasUsers = false;
        $userCount = 0;
    }

    // Se ja tem usuarios, exigir que seja admin
    if ($hasUsers) {
        error_log("create_first_user.php - Verificando login...");
        
        if (!SiteAuth::isSiteLoggedIn()) {
            error_log("create_first_user.php - Usuario nao logado, redirecionando...");
            redirect('site_login.php');
            exit;
        }
        
        $currentUser = SiteAuth::getSiteUser();
        $isAdmin = $currentUser && isset($currentUser['is_admin']) && $currentUser['is_admin'] == 1;
        
        error_log("create_first_user.php - Is admin: " . ($isAdmin ? 'YES' : 'NO'));
        
        if (!$isAdmin) {
            throw new Exception('Acesso negado. Apenas administradores podem criar usuarios.');
        }
    } else {
        error_log("create_first_user.php - Nenhum usuario encontrado, permitindo criacao do primeiro usuario");
    }

    // Processar criacao de usuario
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!Auth::validateCsrfToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
            $error = 'Sessao expirada. Tente novamente.';
        } else {
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
            $makeAdmin = isset($_POST['is_admin']) && $_POST['is_admin'] === '1';

            // Validacoes
            if (empty($username) || empty($password)) {
                $error = 'Username e senha sao obrigatorios.';
            } elseif (strlen($username) < 3) {
                $error = 'Username deve ter pelo menos 3 caracteres.';
            } elseif (strlen($password) < 6) {
                $error = 'Senha deve ter pelo menos 6 caracteres.';
            } elseif ($password !== $confirmPassword) {
                $error = 'As senhas nao coincidem.';
            } else {
                // Verificar se username ja existe
                $existing = db()->fetchOne(
                    "SELECT id FROM " . TABLE_SITE_USERS . " WHERE username = ?",
                    [$username]
                );

                if ($existing) {
                    $error = 'Este username ja esta em uso.';
                } else {
                    // Criar usuario
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                    
                    db()->execute(
                        "INSERT INTO " . TABLE_SITE_USERS . " (username, password, is_admin, is_active, created_at) 
                         VALUES (?, ?, ?, 1, NOW())",
                        [$username, $passwordHash, $makeAdmin ? 1 : 0]
                    );

                    $success = 'Usuario criado com sucesso!';
                    
                    // Se for o primeiro usuario, mostrar mensagem especial
                    if (!$hasUsers) {
                        $success .= ' Agora voce pode fazer login com as credenciais criadas.';
                    }
                    
                    // Limpar formulario
                    $_POST = [];
                }
            }
        }
    }

} catch (Exception $e) {
    $error = 'Erro: ' . $e->getMessage();
}

$pageTitle = $hasUsers ? 'Criar Usuario' : 'Criar Primeiro Usuario';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Arena 7x7</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .create-user-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
        }
        
        .create-user-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .create-user-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .create-user-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        
        .create-user-header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        
        .create-user-body {
            padding: 30px;
        }
        
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            padding: 12px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-create {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: transform 0.2s;
        }
        
        .btn-create:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-back {
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        
        .password-strength {
            height: 5px;
            border-radius: 3px;
            background: #e0e0e0;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            transition: width 0.3s, background-color 0.3s;
        }
        
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="create-user-container">
        <div class="create-user-card">
            <div class="create-user-header">
                <i class="bi bi-person-plus-fill" style="font-size: 48px;"></i>
                <h1><?= e($pageTitle) ?></h1>
                <p><?= $hasUsers ? 'Painel de Administrador' : 'Configure o acesso inicial ao sistema' ?></p>
            </div>
            
            <div class="create-user-body">
                <?php if (!$hasUsers): ?>
                    <div class="info-box">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <strong>Primeiro Acesso:</strong><br>
                        Crie o primeiro usuario administrador do sistema. Esta conta tera acesso total.
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?= e($success) ?>
                    </div>
                    
                    <?php if (!$hasUsers): ?>
                        <div class="d-grid gap-2 mt-3">
                            <a href="site_login.php" class="btn btn-primary btn-create">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Ir para Login
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="d-grid gap-2 mt-3">
                            <a href="admin_users.php" class="btn btn-secondary btn-back">
                                <i class="bi bi-arrow-left me-2"></i>Voltar ao Painel
                            </a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <form method="POST" action="" id="createUserForm">
                        <?= Auth::csrfField() ?>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">
                                <i class="bi bi-person-fill me-1"></i>Username
                            </label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="username" 
                                name="username" 
                                required
                                minlength="3"
                                value="<?= e($_POST['username'] ?? '') ?>"
                                placeholder="Digite o username"
                            >
                            <small class="text-muted">Minimo 3 caracteres</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="bi bi-lock-fill me-1"></i>Senha
                            </label>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="password" 
                                name="password" 
                                required
                                minlength="6"
                                placeholder="Digite a senha"
                            >
                            <div class="password-strength">
                                <div class="password-strength-bar" id="strengthBar"></div>
                            </div>
                            <small class="text-muted">Minimo 6 caracteres</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">
                                <i class="bi bi-lock-fill me-1"></i>Confirmar Senha
                            </label>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="confirm_password" 
                                name="confirm_password" 
                                required
                                minlength="6"
                                placeholder="Digite a senha novamente"
                            >
                        </div>
                        
                        <div class="mb-4">
                            <div class="form-check">
                                <input 
                                    class="form-check-input" 
                                    type="checkbox" 
                                    id="is_admin" 
                                    name="is_admin" 
                                    value="1"
                                    <?= !$hasUsers || (isset($_POST['is_admin']) && $_POST['is_admin'] === '1') ? 'checked' : '' ?>
                                    <?= !$hasUsers ? 'disabled' : '' ?>
                                >
                                <label class="form-check-label" for="is_admin">
                                    <i class="bi bi-shield-fill me-1"></i>Administrador
                                </label>
                                <?php if (!$hasUsers): ?>
                                    <input type="hidden" name="is_admin" value="1">
                                    <br><small class="text-muted">O primeiro usuario sempre sera administrador</small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-create">
                                <i class="bi bi-check-circle-fill me-2"></i>Criar Usuario
                            </button>
                            
                            <?php if ($hasUsers): ?>
                                <a href="admin_users.php" class="btn btn-outline-secondary btn-back">
                                    <i class="bi bi-arrow-left me-2"></i>Cancelar
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="text-center mt-3">
            <small class="text-white">
                <i class="bi bi-shield-lock-fill me-1"></i>
                Senhas sao criptografadas com bcrypt
            </small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validacao de senha em tempo real
        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('confirm_password');
        const strengthBar = document.getElementById('strengthBar');
        
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                if (password.length >= 6) strength += 25;
                if (password.length >= 10) strength += 25;
                if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 25;
                if (/[0-9]/.test(password)) strength += 15;
                if (/[^a-zA-Z0-9]/.test(password)) strength += 10;
                
                strengthBar.style.width = strength + '%';
                
                if (strength < 25) {
                    strengthBar.style.backgroundColor = '#dc3545';
                } else if (strength < 50) {
                    strengthBar.style.backgroundColor = '#ffc107';
                } else if (strength < 75) {
                    strengthBar.style.backgroundColor = '#0dcaf0';
                } else {
                    strengthBar.style.backgroundColor = '#198754';
                }
            });
        }
        
        // Validacao ao enviar
        const form = document.getElementById('createUserForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (password !== confirm) {
                    e.preventDefault();
                    alert('As senhas nao coincidem!');
                    confirmInput.focus();
                    return false;
                }
                
                if (password.length < 6) {
                    e.preventDefault();
                    alert('A senha deve ter pelo menos 6 caracteres!');
                    passwordInput.focus();
                    return false;
                }
            });
        }
    </script>
</body>
</html>
