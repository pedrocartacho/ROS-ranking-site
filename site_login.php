<?php
/**
 * Arena 7x7 - Login do Site (CORRIGIDO)
 * Landing page para acesso ao site
 */

define('ARENA7X7', true);

$error = '';
$success = '';
$install_message = '';

try {
    require_once 'includes/config.php';
    require_once 'includes/db.php';
    require_once 'includes/auth.php';
    require_once 'includes/site_auth.php';
    require_once 'includes/functions.php';

    Auth::startSession();

    // Se ja estiver logado no site, redirecionar para index
    if (SiteAuth::isSiteLoggedIn()) {
        redirect('index.php');
        exit;
    }

    // Verificar se tabela existe
    try {
        $checkTable = db()->fetchOne("SHOW TABLES LIKE '" . TABLE_SITE_USERS . "'");
        if (!$checkTable) {
            $install_message = 'ATENCAO: A tabela de usuarios do site nao foi criada ainda. Execute o arquivo sql/create_site_users.sql no banco de dados antes de continuar.';
        }
    } catch (Exception $e) {
        $install_message = 'Erro ao verificar banco de dados: ' . $e->getMessage();
    }

    // Processar login
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($install_message)) {
        // Validar CSRF
        if (!Auth::validateCsrfToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
            $error = 'Sessao expirada. Tente novamente.';
        } else {
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';
            
            if (empty($username) || empty($password)) {
                $error = 'Por favor, preencha usuario e senha.';
            } else {
                try {
                    $result = SiteAuth::siteLogin($username, $password);
                    
                    if ($result['success']) {
                        // Login bem-sucedido, redirecionar para index
                        redirect('index.php');
                        exit;
                    } else {
                        $error = $result['message'];
                    }
                } catch (Exception $e) {
                    $error = 'Erro ao processar login: ' . $e->getMessage();
                }
            }
        }
    }
} catch (Exception $e) {
    $error = 'Erro critico: ' . $e->getMessage();
}

// Funcao auxiliar para escapar HTML (fallback caso functions.php nao carregue)
if (!function_exists('e')) {
    function e($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Gerar token CSRF
$csrf_token = '';
if (class_exists('Auth')) {
    try {
        $csrf_token = Auth::csrfField();
    } catch (Exception $e) {
        // Fallback
        if (isset($_SESSION)) {
            if (!isset($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
            $csrf_token = '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MoskaumRO v4 Arena 7x7</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    <link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .site-login-container {
            width: 100%;
            max-width: 450px;
        }

        .site-login-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .site-login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .site-login-logo {
            font-size: 64px;
            margin-bottom: 15px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .site-login-header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .site-login-header p {
            font-size: 14px;
            opacity: 0.9;
            margin: 0;
        }

        .site-login-body {
            padding: 40px 30px;
        }

        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
        }

        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }

        .input-group:focus-within .input-group-text {
            border-color: #667eea;
        }

        .btn-site-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .btn-site-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
            color: white;
        }

        .btn-site-login:active {
            transform: translateY(0);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 25px;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-danger {
            background: #fee;
            color: #c33;
            font-weight: 500;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .site-login-footer {
            background: #f8f9fa;
            padding: 20px 30px;
            text-align: center;
            border-top: 1px solid #e0e0e0;
        }

        .site-login-footer p {
            margin: 0;
            color: #666;
            font-size: 13px;
        }

        .site-login-footer .text-info {
            color: #17a2b8;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .site-login-header {
                padding: 30px 20px;
            }

            .site-login-header h1 {
                font-size: 24px;
            }

            .site-login-body {
                padding: 30px 20px;
            }

            .site-login-logo {
                font-size: 48px;
            }
        }
    </style>
</head>
<body>
    <div class="site-login-container">
        <div class="site-login-card">
            <div class="site-login-header">
                <div class="site-login-logo">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h1>Arena 7x7 Ranking</h1>
                <p>Faça login para acessar o painel</p>
            </div>

            <div class="site-login-body">
                <!-- MENSAGEM DE ERRO - CORRIGIDO! -->
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <strong>Erro:</strong> <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <!-- MENSAGEM DE INSTALAÇÃO -->
                <?php if (!empty($install_message)): ?>
                    <div class="alert alert-warning" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <?= e($install_message) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="site_login.php" <?= $install_message ? 'style="opacity: 0.5; pointer-events: none;"' : '' ?>>
                    <?= $csrf_token ?>

                    <div class="mb-3">
                        <label for="username" class="form-label">
                            <i class="bi bi-person-fill me-1"></i>
                            Usuário
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-person"></i>
                            </span>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="username" 
                                name="username" 
                                placeholder="Digite seu usuário"
                                required 
                                autocomplete="username"
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="bi bi-lock-fill me-1"></i>
                            Senha
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-lock"></i>
                            </span>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="password" 
                                name="password" 
                                placeholder="Digite sua senha"
                                required 
                                autocomplete="current-password"
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-site-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Entrar no Sistema
                    </button>
                </form>
                
                <div class="alert alert-info mt-3" style="background: #e7f5ff; color: #0c5ba7;">
                    <small>
                        <strong>Credenciais padrão:</strong><br>
                        <strong>Usuário:</strong> admin<br>
                        <strong>Senha:</strong> admin123
                    </small>
                </div>
            </div>

            <div class="site-login-footer">
                <p>
                    <small>Desenvolvido por <span class="text-info">Cremané</span> e <span class="text-info">Moskaum Y</span></small>
                </p>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
