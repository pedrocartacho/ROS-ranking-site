<?php
/**
 * Arena 7x7 - Verificacao de Login do Site
 * Middleware que verifica se usuario esta logado no site (primeiro nivel)
 * Incluir este arquivo no inicio de todas as paginas que requerem login do site
 */

if (!defined('ARENA7X7')) {
    die('Acesso negado.');
}

// Verificar se o sistema de login do site esta ativado
if (!SiteAuth::isSiteLoginEnabled()) {
    // Sistema desativado, nao requer login
    return;
}

// Verificar se usuario esta logado no site
SiteAuth::requireSiteLogin();

// Verificar timeout da sessao do site
SiteAuth::checkSiteSessionTimeout();
