<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();
$pageTitle = 'Dashboard';
$af = getAnnoFiscaleCorrente();
$saldi = getSaldoCorrente($af['id']);

// Ultimi 10 movimenti
$ultimiMovimenti = getMovimenti($af['id'], [], 10);

// Movimenti per mese (grafico)
$db = getDB();
$stmtMensile = $db->prepare("
    SELECT
        MONTH(data_movimento) AS mese,
        SUM(importo_banca_entrata + importo_qss + importo_paypal_entrata + GREATEST(importo_cassa, 0)) AS entrate,
        SUM(importo_banca_uscita + importo_paypal_uscita + ABS(LEAST(importo_cassa, 0))) AS uscite
    FROM movimenti
    WHERE anno_fiscale_id = ? AND stato != 'annullato'
    GROUP BY MONTH(data_movimento)
    ORDER BY mese
");
$stmtMensile->execute([$af['id']]);
$datiMensili = $stmtMensile->fetchAll();

$mesiLabels = array_fill(1, 12, 0);
$entrateData = array_fill(1, 12, 0);
$usciteData = array_fill(1, 12, 0);
foreach ($datiMensili as $r) {
    $entrateData[$r['mese']] = round((float) $r['entrate'], 2);
    $usciteData[$r['mese']] = round((float) $r['uscite'], 2);
}
$mesiNomi = ['', 'Gen', 'Feb', 'Mar', 'Apr', 'Mag', 'Giu', 'Lug', 'Ago', 'Set', 'Ott', 'Nov', 'Dic'];

// Movimenti non riconciliati banca
$nonRiconc = (int) $db->prepare("SELECT COUNT(*) FROM movimenti_bancari WHERE anno_fiscale_id = ? AND riconciliato = 0")->execute([$af['id']]) ?
    $db->query("SELECT COUNT(*) FROM movimenti_bancari WHERE anno_fiscale_id = {$af['id']} AND riconciliato = 0")->fetchColumn() : 0;

include __DIR__ . '/../includes/header.php';
?>

<!-- KPI CARDS -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2-4">
        <div class="kpi-card kpi-cassa">
            <div class="kpi-icon"><i class="bi bi-cash-stack"></i></div>
            <div class="kpi-label">Cassa</div>
            <div class="kpi-value">
                <?= formatEuro($saldi['cassa']) ?>
            </div>
            <div class="kpi-sub">Contanti</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2-4">
        <div class="kpi-card kpi-banca">
            <div class="kpi-icon"><i class="bi bi-bank2"></i></div>
            <div class="kpi-label">Banca</div>
            <div class="kpi-value">
                <?= formatEuro($saldi['banca']) ?>
            </div>
            <div class="kpi-sub">Conto corrente</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2-4">
        <div class="kpi-card kpi-paypal">
            <div class="kpi-icon"><i class="bi bi-paypal"></i></div>
            <div class="kpi-label">PayPal</div>
            <div class="kpi-value">
                <?= formatEuro($saldi['paypal']) ?>
            </div>
            <div class="kpi-sub">Saldo PayPal</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2-4">
        <div class="kpi-card kpi-qss">
            <div class="kpi-icon"><i class="bi bi-people-fill"></i></div>
            <div class="kpi-label">Quote Soc.</div>
            <div class="kpi-value">
                <?= formatEuro($saldi['qss']) ?>
            </div>
            <div class="kpi-sub">QSS raccolti</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2-4">
        <div class="kpi-card kpi-totale">
            <div class="kpi-icon"><i class="bi bi-pie-chart-fill"></i></div>
            <div class="kpi-label">Totale</div>
            <div class="kpi-value">
                <?= formatEuro($saldi['totale']) ?>
            </div>
            <div class="kpi-sub">Tutti i conti</div>
        </div>
    </div>
</div>

<?php if ($nonRiconc > 0): ?>
    <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
        <div>
            <strong>
                <?= $nonRiconc ?> movimenti bancari
            </strong> non ancora riconciliati.
            <a href="<?= BASE_URL ?>/pages/banca/riconcilia.php" class="alert-link ms-2">Riconcilia ora →</a>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Grafico mensile -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Entrate / Uscite
                    <?= $af['anno'] ?>
                </span>
            </div>
            <div class="card-body">
                <canvas id="chartMensile" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Riepilogo saldi -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-wallet2 me-2 text-success"></i>Riepilogo Conti</div>
            <div class="card-body p-0">
                <table class="table table-asd mb-0">
                    <thead>
                        <tr>
                            <th>Conto</th>
                            <th class="text-end">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><i class="bi bi-cash-stack text-success me-1"></i> Cassa fisica</td>
                            <td
                                class="text-end fw-semibold <?= $saldi['cassa'] >= 0 ? 'importo-positivo' : 'importo-negativo' ?>">
                                <?= formatEuro($saldi['cassa']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-bank2 text-primary me-1"></i> Conto bancario</td>
                            <td
                                class="text-end fw-semibold <?= $saldi['banca'] >= 0 ? 'importo-positivo' : 'importo-negativo' ?>">
                                <?= formatEuro($saldi['banca']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-paypal text-purple me-1" style="color:#6f42c1"></i> PayPal</td>
                            <td
                                class="text-end fw-semibold <?= $saldi['paypal'] >= 0 ? 'importo-positivo' : 'importo-negativo' ?>">
                                <?= formatEuro($saldi['paypal']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-people-fill text-warning me-1"></i> Quote Scuola (QSS)</td>
                            <td class="text-end fw-semibold">
                                <?= formatEuro($saldi['qss']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-arrow-return-left text-info me-1"></i> Crediti/Rimborsi</td>
                            <td class="text-end fw-semibold">
                                <?= formatEuro($saldi['crediti']) ?>
                            </td>
                        </tr>
                        <tr class="table-light fw-bold">
                            <td>TOTALE GENERALE</td>
                            <td class="text-end <?= $saldi['totale'] >= 0 ? 'importo-positivo' : 'importo-negativo' ?>">
                                <?= formatEuro($saldi['totale']) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div class="p-3 border-top">
                    <div class="row text-center g-2">
                        <div class="col-6">
                            <div class="text-muted small">Totale Entrate</div>
                            <div class="importo-positivo fw-bold">
                                <?= formatEuro($saldi['totale_entrate'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Totale Uscite</div>
                            <div class="importo-negativo fw-bold">
                                <?= formatEuro($saldi['totale_uscite'] ?? 0) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ultimi movimenti -->
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-2 text-primary"></i>Ultimi Movimenti</span>
                <a href="<?= BASE_URL ?>/pages/movimenti/lista.php" class="btn btn-sm btn-outline-primary">
                    Vedi tutti <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-asd table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Intestazione</th>
                                <th>Categoria</th>
                                <th class="text-end">Cassa</th>
                                <th class="text-end">Banca Entr.</th>
                                <th class="text-end">Banca Usc.</th>
                                <th class="text-end">PayPal</th>
                                <th>Stato</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimiMovimenti)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Nessun movimento registrato</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ultimiMovimenti as $m): ?>
                                    <tr>
                                        <td class="text-nowrap">
                                            <?= formatDate($m['data_movimento']) ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold small">
                                                <?= esc($m['intestazione']) ?>
                                            </div>
                                            <?php if ($m['ambito']): ?>
                                                <span class="badge bg-light text-secondary border" style="font-size:.65rem">
                                                    <?= esc($m['ambito']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($m['categoria_colore']): ?>
                                                <span class="badge"
                                                    style="background:<?= esc($m['categoria_colore']) ?>20;color:<?= esc($m['categoria_colore']) ?>;font-size:.75rem">
                                                    <?= esc($m['categoria_nome']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td
                                            class="text-end small <?= $m['importo_cassa'] != 0 ? ($m['importo_cassa'] > 0 ? 'importo-positivo' : 'importo-negativo') : 'importo-zero' ?>">
                                            <?= $m['importo_cassa'] != 0 ? formatEuro($m['importo_cassa']) : '—' ?>
                                        </td>
                                        <td class="text-end small importo-positivo">
                                            <?= $m['importo_banca_entrata'] > 0 ? formatEuro($m['importo_banca_entrata']) : '—' ?>
                                        </td>
                                        <td class="text-end small importo-negativo">
                                            <?= $m['importo_banca_uscita'] > 0 ? formatEuro($m['importo_banca_uscita']) : '—' ?>
                                        </td>
                                        <td class="text-end small importo-positivo">
                                            <?= $m['importo_paypal_entrata'] + $m['importo_paypal_uscita'] != 0
                                                ? formatEuro($m['importo_paypal_entrata'] - $m['importo_paypal_uscita']) : '—' ?>
                                        </td>
                                        <td>
                                            <span class="stato-<?= $m['stato'] ?> small">
                                                <?php
                                                $st = $m['stato'];
                                                if ($st === 'confermato')
                                                    echo '✓ Conf.';
                                                elseif ($st === 'in_attesa')
                                                    echo '⏳ Attesa';
                                                elseif ($st === 'annullato')
                                                    echo '✗ Ann.';
                                                else
                                                    echo $st;
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Grafico mensile
    const ctxMensile = document.getElementById('chartMensile');
    if (ctxMensile) {
        new Chart(ctxMensile, {
            type: 'bar',
            data: {
                labels: ['Gen', 'Feb', 'Mar', 'Apr', 'Mag', 'Giu', 'Lug', 'Ago', 'Set', 'Ott', 'Nov', 'Dic'],
                datasets: [
                    {
                        label: 'Entrate',
                        data: <?= json_encode(array_values($entrateData)) ?>,
                        backgroundColor: 'rgba(22, 163, 74, 0.75)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Uscite',
                        data: <?= json_encode(array_values($usciteData)) ?>,
                        backgroundColor: 'rgba(220, 38, 38, 0.75)',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: ctx => '€ ' + ctx.parsed.y.toLocaleString('it-IT', { minimumFractionDigits: 2 })
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: {
                            callback: val => '€ ' + val.toLocaleString('it-IT')
                        }
                    }
                }
            }
        });
    }
</script>

<style>
    /* 5 col layout per KPI */
    .col-xl-2-4 {
        width: 20%;
    }

    @media (max-width: 1200px) {
        .col-xl-2-4 {
            width: 33.333%;
        }
    }

    @media (max-width: 768px) {
        .col-xl-2-4 {
            width: 50%;
        }
    }

    @media (max-width: 480px) {
        .col-xl-2-4 {
            width: 100%;
        }
    }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>