<?php
/**
 * Arena 7x7 - Logout do Site (Primeiro Nivel)
 * Encerra sessao do site e redireciona para login
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/site_auth.php';
require_once 'includes/functions.php';

Auth::startSession();

// Fazer logout do site e da conta de jogo
SiteAuth::siteLogout();

// Redirecionar para pagina de login do site
redirect('site_login.php');
