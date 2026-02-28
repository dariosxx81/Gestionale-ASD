<?php
// ============================================================
// Autenticazione e gestione sessione
// ============================================================

require_once __DIR__ . '/../config/database.php';

session_name('gestionale_asd');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Controlla se l'utente è autenticato, altrimenti reindirizza al login
 */
function requireAuth(?string $ruolo = null): void
{
    if (empty($_SESSION['utente_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    if ($ruolo && ($_SESSION['utente_ruolo'] ?? '') !== $ruolo && $_SESSION['utente_ruolo'] !== 'admin') {
        http_response_code(403);
        die('<h1>Accesso negato</h1>');
    }
}

/**
 * Effettua il login
 */
function login(string $username, string $password): bool
{
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, password, nome, ruolo FROM utenti WHERE username = ? AND attivo = 1");
    $stmt->execute([$username]);
    $utente = $stmt->fetch();

    if ($utente && password_verify($password, $utente['password'])) {
        $_SESSION['utente_id'] = $utente['id'];
        $_SESSION['utente_nome'] = $utente['nome'];
        $_SESSION['utente_ruolo'] = $utente['ruolo'];
        $_SESSION['utente_login'] = $utente['username'];

        // Aggiorna ultimo accesso
        $db->prepare("UPDATE utenti SET ultimo_accesso = NOW() WHERE id = ?")
            ->execute([$utente['id']]);
        return true;
    }
    return false;
}

/**
 * Effettua il logout
 */
function logout(): void
{
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

/**
 * Restituisce i dati dell'utente corrente
 */
function currentUser(): array
{
    return [
        'id' => $_SESSION['utente_id'] ?? null,
        'nome' => $_SESSION['utente_nome'] ?? '',
        'ruolo' => $_SESSION['utente_ruolo'] ?? '',
        'login' => $_SESSION['utente_login'] ?? '',
    ];
}

/**
 * Verifica se l'utente ha un certo ruolo
 */
function isAdmin(): bool
{
    return ($_SESSION['utente_ruolo'] ?? '') === 'admin';
}
