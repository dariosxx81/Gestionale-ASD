<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();
$pageTitle = 'Riconciliazione Banca';
$af = getAnnoFiscaleCorrente();
$db = getDB();

// Abbina movimento bancario a libro cassa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'abbina') {
        $mbId = (int) $_POST['mb_id'];
        $movId = (int) $_POST['mov_id'];
        $db->prepare("UPDATE movimenti_bancari SET movimento_id=?, riconciliato=1 WHERE id=?")->execute([$movId, $mbId]);
        $db->prepare("UPDATE movimenti SET riconciliato=1 WHERE id=?")->execute([$movId]);
        setFlash('success', 'Abbinamento effettuato con successo.');
        header('Location: ' . BASE_URL . '/pages/banca/riconcilia.php');
        exit;
    }
    if ($_POST['action'] === 'deabbina') {
        $mbId = (int) $_POST['mb_id'];
        $stmt = $db->prepare("SELECT movimento_id FROM movimenti_bancari WHERE id=?");
        $stmt->execute([$mbId]);
        $r = $stmt->fetch();
        if ($r && $r['movimento_id']) {
            $db->prepare("UPDATE movimenti SET riconciliato=0 WHERE id=?")->execute([$r['movimento_id']]);
        }
        $db->prepare("UPDATE movimenti_bancari SET movimento_id=NULL, riconciliato=0 WHERE id=?")->execute([$mbId]);
        setFlash('success', 'Abbinamento rimosso.');
        header('Location: ' . BASE_URL . '/pages/banca/riconcilia.php');
        exit;
    }
}

// Movimenti bancari non riconciliati
$stmtMB = $db->prepare("
    SELECT * FROM movimenti_bancari
    WHERE anno_fiscale_id=? AND riconciliato=0
    ORDER BY data_contabile DESC
");
$stmtMB->execute([$af['id']]);
$mbNonRic = $stmtMB->fetchAll();

// Movimenti libro cassa non riconciliati (banca)
$stmtLC = $db->prepare("
    SELECT m.*, c.nome AS cat
    FROM movimenti m
    LEFT JOIN categorie_movimento c ON m.categoria_id=c.id
    WHERE m.anno_fiscale_id=? AND m.riconciliato=0
      AND (m.importo_banca_entrata>0 OR m.importo_banca_uscita>0)
    ORDER BY m.data_movimento DESC
");
$stmtLC->execute([$af['id']]);
$lcNonRic = $stmtLC->fetchAll();

$totMbNonRic = count($mbNonRic);
$totLcNonRic = count($lcNonRic);

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-arrow-left-right me-2"></i>Riconciliazione Banca</h4>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card p-3 <?= $totMbNonRic > 0 ? 'border-warning' : 'border-success' ?>">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-bank2 fs-3 <?= $totMbNonRic > 0 ? 'text-warning' : 'text-success' ?>"></i>
                <div>
                    <div class="small text-muted">Estratto conto non riconciliati</div>
                    <div class="fs-4 fw-bold">
                        <?= $totMbNonRic ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3 <?= $totLcNonRic > 0 ? 'border-warning' : 'border-success' ?>">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-journal-text fs-3 <?= $totLcNonRic > 0 ? 'text-warning' : 'text-success' ?>"></i>
                <div>
                    <div class="small text-muted">Libro cassa (banca) non riconciliati</div>
                    <div class="fs-4 fw-bold">
                        <?= $totLcNonRic ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($totMbNonRic === 0 && $totLcNonRic === 0): ?>
    <div class="alert alert-success d-flex align-items-center">
        <i class="bi bi-check-circle-fill me-2 fs-4"></i>
        <strong>Tutto riconciliato!</strong>&nbsp; Tutti i movimenti bancari coincidono con il libro cassa.
    </div>
<?php else: ?>

    <div class="row g-4">
        <!-- Estratto conto non riconciliato -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-bank2 me-2 text-warning"></i>Da riconciliare (Estratto Conto)</div>
                <div class="card-body p-0">
                    <?php if (empty($mbNonRic)): ?>
                        <p class="text-center text-muted py-4">Nessun mov. bancario da riconciliare 🎉</p>
                    <?php else: ?>
                        <div class="table-responsive" style="max-height:500px;overflow-y:auto">
                            <table class="table table-asd table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Descrizione</th>
                                        <th class="text-end">Importo</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mbNonRic as $mb): ?>
                                        <tr>
                                            <td class="text-nowrap small">
                                                <?= formatDate($mb['data_contabile']) ?>
                                            </td>
                                            <td class="small" style="max-width:180px">
                                                <span title="<?= esc($mb['descrizione']) ?>">
                                                    <?= esc(mb_strimwidth($mb['descrizione'], 0, 50, '…')) ?>
                                                </span>
                                            </td>
                                            <td
                                                class="text-end fw-bold small <?= $mb['importo'] >= 0 ? 'importo-positivo' : 'importo-negativo' ?>">
                                                <?= ($mb['importo'] >= 0 ? '+' : '') . formatEuro($mb['importo']) ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-xs btn-outline-primary"
                                                    onclick="mostraAbbina(<?= $mb['id'] ?>, <?= $mb['importo'] ?>)">
                                                    <i class="bi bi-link-45deg"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Libro cassa non riconciliato -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-journal-text me-2 text-warning"></i>Da riconciliare (Libro Cassa)
                </div>
                <div class="card-body p-0">
                    <?php if (empty($lcNonRic)): ?>
                        <p class="text-center text-muted py-4">Nessun mov. cassa da riconciliare 🎉</p>
                    <?php else: ?>
                        <div class="table-responsive" style="max-height:500px;overflow-y:auto">
                            <table class="table table-asd table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Intestazione</th>
                                        <th>Categoria</th>
                                        <th class="text-end">Banca+</th>
                                        <th class="text-end">Banca-</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lcNonRic as $lc): ?>
                                        <tr id="lc-<?= $lc['id'] ?>">
                                            <td class="text-nowrap small">
                                                <?= formatDate($lc['data_movimento']) ?>
                                            </td>
                                            <td class="small">
                                                <?= esc(mb_strimwidth($lc['intestazione'], 0, 30, '…')) ?>
                                            </td>
                                            <td><span class="badge bg-light border text-secondary" style="font-size:.65rem">
                                                    <?= esc($lc['cat']) ?>
                                                </span></td>
                                            <td class="text-end importo-positivo small">
                                                <?= $lc['importo_banca_entrata'] > 0 ? formatEuro($lc['importo_banca_entrata']) : '—' ?>
                                            </td>
                                            <td class="text-end importo-negativo small">
                                                <?= $lc['importo_banca_uscita'] > 0 ? formatEuro($lc['importo_banca_uscita']) : '—' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>

<!-- Modal abbinamento -->
<div class="modal fade" id="modalAbbina" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-link-45deg me-2"></i>Abbina a Movimento Cassa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Seleziona il movimento del Libro Cassa da abbinare:</p>
                <div class="table-responsive" style="max-height:400px;overflow-y:auto">
                    <table class="table table-asd table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Intestazione</th>
                                <th class="text-end">Banca+</th>
                                <th class="text-end">Banca-</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lcNonRic as $lc): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="abbina">
                                    <input type="hidden" name="mb_id" class="mb-id-input" value="">
                                    <input type="hidden" name="mov_id" value="<?= $lc['id'] ?>">
                                    <tr>
                                        <td class="small">
                                            <?= formatDate($lc['data_movimento']) ?>
                                        </td>
                                        <td class="small">
                                            <?= esc($lc['intestazione']) ?>
                                        </td>
                                        <td class="text-end importo-positivo small">
                                            <?= $lc['importo_banca_entrata'] > 0 ? formatEuro($lc['importo_banca_entrata']) : '—' ?>
                                        </td>
                                        <td class="text-end importo-negativo small">
                                            <?= $lc['importo_banca_uscita'] > 0 ? formatEuro($lc['importo_banca_uscita']) : '—' ?>
                                        </td>
                                        <td><button type="submit" class="btn btn-xs btn-success">Abbina</button></td>
                                    </tr>
                                </form>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .btn-xs {
        padding: 2px 8px;
        font-size: .75rem;
    }
</style>
<script>
    function mostraAbbina(mbId, importo) {
        document.querySelectorAll('.mb-id-input').forEach(el => el.value = mbId);
        new bootstrap.Modal(document.getElementById('modalAbbina')).show();
    }
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>