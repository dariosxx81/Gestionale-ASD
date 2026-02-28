<?php
// includes/header.php
if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'));
}
// La pagina corrente per il menu attivo
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$af = getAnnoFiscaleCorrente();
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= esc($pageTitle ?? APP_NAME) ?> —
        <?= APP_NAME ?>
    </title>

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body>

    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <i class="bi bi-bicycle"></i>
            </div>
            <div class="sidebar-brand">
                <span class="brand-name">Etnabikeland</span>
                <span class="brand-sub">Gestionale ASD</span>
            </div>
        </div>

        <!-- Anno fiscale switcher -->
        <div class="anno-switcher">
            <form method="POST" action="<?= BASE_URL ?>/index.php" class="d-flex align-items-center gap-2">
                <input type="hidden" name="action" value="set_anno">
                <label class="text-white-50 small mb-0">Anno:</label>
                <select name="anno" class="form-select form-select-sm bg-dark text-white border-secondary"
                    onchange="this.form.submit()">
                    <?php foreach (getAllAnniFiscali() as $a): ?>
                        <option value="<?= $a['anno'] ?>" <?= $a['anno'] == $af['anno'] ? 'selected' : '' ?>>
                            <?= $a['anno'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">Principale</div>
            <a href="<?= BASE_URL ?>/pages/dashboard.php"
                class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            <div class="nav-section-label">Contabilità</div>
            <a href="<?= BASE_URL ?>/pages/movimenti/lista.php"
                class="nav-link <?= in_array($currentPage, ['lista', 'modifica']) && strpos($_SERVER['PHP_SELF'], 'movimenti') !== false ? 'active' : '' ?>">
                <i class="bi bi-journal-text"></i> Libro Cassa
            </a>
            <a href="<?= BASE_URL ?>/pages/movimenti/inserisci.php"
                class="nav-link <?= $currentPage === 'inserisci' && strpos($_SERVER['PHP_SELF'], 'movimenti') !== false ? 'active' : '' ?>">
                <i class="bi bi-plus-circle"></i> Nuovo Movimento
            </a>
            <a href="<?= BASE_URL ?>/pages/banca/lista.php"
                class="nav-link <?= in_array($currentPage, ['lista', 'modifica']) && strpos($_SERVER['PHP_SELF'], 'banca') !== false ? 'active' : '' ?>">
                <i class="bi bi-bank2"></i> Estratto Conto
            </a>
            <a href="<?= BASE_URL ?>/pages/banca/riconcilia.php"
                class="nav-link <?= $currentPage === 'riconcilia' ? 'active' : '' ?>">
                <i class="bi bi-arrow-left-right"></i> Riconciliazione
            </a>

            <div class="nav-section-label">Anagrafica</div>
            <a href="<?= BASE_URL ?>/pages/soci/lista.php"
                class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'soci') !== false ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i> Soci
            </a>

            <div class="nav-section-label">Report</div>
            <a href="<?= BASE_URL ?>/pages/report/annuale.php"
                class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'report') !== false ? 'active' : '' ?>">
                <i class="bi bi-bar-chart-fill"></i> Report Annuale
            </a>

            <?php if (isAdmin()): ?>
                <div class="nav-section-label">Admin</div>
                <a href="<?= BASE_URL ?>/pages/impostazioni/anni_fiscali.php"
                    class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'anni_fiscali') !== false ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check-fill"></i> Anni Fiscali
                </a>
                <a href="<?= BASE_URL ?>/pages/impostazioni/categorie.php"
                    class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'categorie') !== false ? 'active' : '' ?>">
                    <i class="bi bi-tags-fill"></i> Categorie
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <i class="bi bi-person-circle fs-5"></i>
                <div>
                    <div class="fw-semibold small">
                        <?= esc($user['nome']) ?>
                    </div>
                    <div class="text-white-50" style="font-size:0.7rem;">
                        <?= esc($user['ruolo']) ?>
                    </div>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline-light mt-2 w-100">
                <i class="bi bi-box-arrow-right"></i> Esci
            </a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content" id="mainContent">
        <!-- Top bar -->
        <div class="topbar">
            <button class="btn btn-link btn-sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div class="topbar-title">
                <h5 class="mb-0">
                    <?= esc($pageTitle ?? 'Dashboard') ?>
                </h5>
            </div>
            <div class="topbar-right">
                <span class="badge bg-primary">Anno
                    <?= $af['anno'] ?>
                </span>
            </div>
        </div>

        <!-- Flash messages -->
        <div class="container-fluid content-wrapper px-3 pt-3">
            <?php renderFlash(); ?>
        </div>

        <!-- Page content -->
        <div class="container-fluid content-wrapper px-3 pb-4">