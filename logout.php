<?php
/**
 * Arena 7x7 - Logout
 */

define('ARENA7X7', true);
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

Auth::startSession();
Auth::logout();

setFlash('info', 'Voce saiu com sucesso.');
redirect('index.php');
