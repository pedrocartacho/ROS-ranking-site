<?php
/**
 * Arena 7x7 - Proteger pasta includes
 * Este arquivo impede acesso direto aos includes
 */

header('HTTP/1.0 403 Forbidden');
die('Acesso negado.');
