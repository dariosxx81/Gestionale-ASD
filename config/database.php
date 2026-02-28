<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
// ============================================================
// Configurazione Database
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'wpgest');
define('DB_USER', 'adriano');         // Cambia con le tue credenziali
define('DB_PASS', '123Adriano?!');             // Cambia con le tue credenziali
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Gestionale ASD Etnabikeland');

// Indirizzo base del gestionale (se non carica i CSS o si rompono i link, controlla che questa sia l'URL corretta dal browser)
$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . '/gestionale-asd');
define('APP_VERSION', '1.0');
define('APP_YEAR_DEFAULT', date('Y'));

// Connessione PDO singleton
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Connessione DB fallita: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
