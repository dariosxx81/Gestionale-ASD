<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();
$pageTitle = 'Report Annuale';
$af = getAnnoFiscaleCorrente();
$db = getDB();

// Dati per categoria
$stmtCat = $db->prepare("
    SELECT c.nome, c.tipo, c.colore,
        SUM(m.importo_banca_entrata + m.importo_qss + m.importo_paypal_entrata + GREATEST(m.importo_cassa,0)) AS tot_entrate,
        SUM(m.importo_banca_uscita + m.importo_paypal_uscita + ABS(LEAST(m.importo_cassa,0))) AS tot_uscite,
        COUNT(*) AS n_movimenti
    FROM movimenti m
    JOIN categorie_movimento c ON m.categoria_id = c.id
    WHERE m.anno_fiscale_id = ? AND m.stato != 'annullato'
    GROUP BY c.id
    ORDER BY (SUM(m.importo_banca_entrata + m.importo_qss + m.importo_paypal_entrata + GREATEST(m.importo_cassa,0)) + SUM(m.importo_banca_uscita + m.importo_paypal_uscita + ABS(LEAST(m.importo_cassa,0)))) DESC
");
$stmtCat->execute([$af['id']]);
$perCategoria = $stmtCat->fetchAll();

// Dati mensili
$stmtMens = $db->prepare("
    SELECT MONTH(data_movimento) AS mese,
        SUM(importo_banca_entrata + importo_qss + importo_paypal_entrata + GREATEST(importo_cassa,0)) AS entrate,
        SUM(importo_banca_uscita + importo_paypal_uscita + ABS(LEAST(importo_cassa,0))) AS uscite,
        COUNT(*) AS n
    FROM movimenti
    WHERE anno_fiscale_id = ? AND stato != 'annullato'
    GROUP BY MONTH(data_movimento)
    ORDER BY mese
");
$stmtMens->execute([$af['id']]);
$mensili = $stmtMens->fetchAll();

// Totali generali
$saldi = getSaldoCorrente($af['id']);
$mesiNomi = ['', 'Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno', 'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre'];

// Dati grafico donut categorie
$catLabels = array_column($perCategoria, 'nome');
$catEntrate = array_column($perCategoria, 'tot_entrate');
$catColors = array_column($perCategoria, 'colore');

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-bar-chart-fill me-2"></i>Report Annuale
        <?= $af['anno'] ?>
    </h4>
    <a href="<?= BASE_URL ?>/api/movimenti.php?action=export&anno=<?= $af['id'] ?>"
        class="btn btn-sm btn-outline-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Esporta CSV
    </a>
</div>

<!-- KPI TOTALI -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3 text-center">
            <div class="text-muted small mb-1">Totale Entrate</div>
            <div class="fs-3 fw-bold importo-positivo">
                <?= formatEuro($saldi['totale_entrate'] ?? 0) ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 text-center">
            <div class="text-muted small mb-1">Totale Uscite</div>
            <div class="fs-3 fw-bold importo-negativo">
                <?= formatEuro($saldi['totale_uscite'] ?? 0) ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 text-center">
            <div class="text-muted small mb-1">Saldo Netto</div>
            <?php $netto = ($saldi['totale_entrate'] ?? 0) - ($saldi['totale_uscite'] ?? 0); ?>
            <div class="fs-3 fw-bold <?= $netto >= 0 ? 'importo-positivo' : 'importo-negativo' ?>">
                <?= formatEuro($netto) ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 text-center">
            <div class="text-muted small mb-1">Saldo Totale</div>
            <div class="fs-3 fw-bold text-primary">
                <?= formatEuro($saldi['totale']) ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Grafico mensile -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-graph-up me-2 text-primary"></i>Andamento Mensile</div>
            <div class="card-body">
                <canvas id="chartMensile" height="220"></canvas>
            </div>
        </div>
    </div>
    <!-- Grafico categorie -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-pie-chart me-2 text-primary"></i>Per Categoria</div>
            <div class="card-body">
                <canvas id="chartCategorie" height="260"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabella mensile -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-calendar3 me-2"></i>Riepilogo Mensile</div>
            <div class="card-body p-0">
                <table class="table table-asd mb-0">
                    <thead>
                        <tr>
                            <th>Mese</th>
                            <th class="text-end">Entrate</th>
                            <th class="text-end">Uscite</th>
                            <th class="text-end">Netto</th>
                            <th class="text-center">N°</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mensili as $row):
                            $n = (int) $row['n'];
                            $netto = (float) $row['entrate'] - (float) $row['uscite'];
                            ?>
                            <tr>
                                <td class="fw-semibold small">
                                    <?= $mesiNomi[$row['mese']] ?>
                                </td>
                                <td class="text-end importo-positivo small">
                                    <?= formatEuro($row['entrate']) ?>
                                </td>
                                <td class="text-end importo-negativo small">
                                    <?= formatEuro($row['uscite']) ?>
                                </td>
                                <td class="text-end small <?= $netto >= 0 ? 'importo-positivo' : 'importo-negativo' ?>">
                                    <?= formatEuro($netto) ?>
                                </td>
                                <td class="text-center"><span class="badge bg-light border text-secondary">
                                        <?= $row['n'] ?>
                                    </span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tabella categorie -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-tags me-2"></i>Dettaglio per Categoria</div>
            <div class="card-body p-0">
                <table class="table table-asd mb-0">
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th>Tipo</th>
                            <th class="text-end">Entrate</th>
                            <th class="text-end">Uscite</th>
                            <th class="text-center">N°</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($perCategoria as $cat): ?>
                            <tr>
                                <td>
                                    <span
                                        style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= esc($cat['colore']) ?>;margin-right:6px"></span>
                                    <span class="small fw-semibold">
                                        <?= esc($cat['nome']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="badge <?= $cat['tipo'] === 'entrata' ? 'badge-entrata' : ($cat['tipo'] === 'uscita' ? 'badge-uscita' : 'badge-neutro') ?>"
                                        style="font-size:.7rem">
                                        <?= $cat['tipo'] ?>
                                    </span>
                                </td>
                                <td class="text-end importo-positivo small">
                                    <?= $cat['tot_entrate'] > 0 ? formatEuro($cat['tot_entrate']) : '—' ?>
                                </td>
                                <td class="text-end importo-negativo small">
                                    <?= $cat['tot_uscite'] > 0 ? formatEuro($cat['tot_uscite']) : '—' ?>
                                </td>
                                <td class="text-center"><span class="badge bg-light border text-secondary">
                                        <?= $cat['n_movimenti'] ?>
                                    </span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // Grafico mensile linea
    const mesiData = <?= json_encode($mensili) ?>;
    const mesiNomi = ['', 'Gen', 'Feb', 'Mar', 'Apr', 'Mag', 'Giu', 'Lug', 'Ago', 'Set', 'Ott', 'Nov', 'Dic'];
    const mesiLabels = mesiData.map(d => mesiNomi[d.mese]);
    new Chart(document.getElementById('chartMensile'), {
        type: 'line',
        data: {
            labels: mesiLabels,
            datasets: [
                { label: 'Entrate', data: mesiData.map(d => +d.entrate), borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,.1)', tension: 0.3, fill: true },
                { label: 'Uscite', data: mesiData.map(d => +d.uscite), borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,.1)', tension: 0.3, fill: true }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' }, tooltip: { callbacks: { label: c => '€ ' + c.parsed.y.toLocaleString('it-IT', { minimumFractionDigits: 2 }) } } },
            scales: { y: { ticks: { callback: v => '€ ' + v.toLocaleString('it-IT') } } }
        }
    });

    // Grafico donut categorie
    new Chart(document.getElementById('chartCategorie'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($catLabels) ?>,
            datasets: [{
                data: <?= json_encode(array_map(fn($v) => round((float) $v, 2), $catEntrate)) ?>,
                backgroundColor: <?= json_encode($catColors) ?>,
                borderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { font: { size: 11 } } },
                tooltip: { callbacks: { label: c => c.label + ': €' + c.parsed.toLocaleString('it-IT', { minimumFractionDigits: 2 }) } }
            }
        }
    });
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>