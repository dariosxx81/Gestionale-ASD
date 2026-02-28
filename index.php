<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));
}

// Gestione selezione anno fiscale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'set_anno') {
    $_SESSION['anno_fiscale'] = (int) $_POST['anno'];
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

// Se già loggato → dashboard
if (!empty($_SESSION['utente_id'])) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

// Altrimenti → login
header('Location: ' . BASE_URL . '/login.php');
exit;
