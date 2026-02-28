<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();
$pageTitle = 'Estratto Conto Bancario';
$af = getAnnoFiscaleCorrente();
$db = getDB();

// Gestione import CSV
$importMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_csv'])) {
    $file = $_FILES['file_csv'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
            $importMsg = '<div class="alert alert-danger">Formato non supportato. Usa CSV o Excel.</div>';
        } else {
            // Lettura CSV semplice
            $handle = fopen($file['tmp_name'], 'r');
            $inserted = 0;
            $skipped = 0;
            $firstRow = true;
            $stmt = $db->prepare("
                INSERT IGNORE INTO movimenti_bancari
                  (anno_fiscale_id, data_contabile, data_valuta, tipo_operazione, descrizione, importo, saldo_progressivo, hash_univoco)
                VALUES (:anno, :dc, :dv, :tipo, :desc, :imp, :saldo, :hash)
            ");
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                if ($firstRow) {
                    $firstRow = false;
                    continue;
                } // salta header
                if (count($row) < 5)
                    continue;
                // Formato atteso: DataContabile | DataValuta | TipoOp | Descrizione | Importo | Saldo
                $dc = parseDataIT($row[0] ?? '');
                $dv = parseDataIT($row[1] ?? '');
                $tipo = trim($row[2] ?? '');
                $desc = trim($row[3] ?? '');
                $imp = parseImporto($row[4] ?? '0');
                $saldo = parseImporto($row[5] ?? '0');
                if (!$dc) {
                    $skipped++;
                    continue;
                }
                $hash = md5($dc . $desc . $imp);
                try {
                    $stmt->execute([':anno' => $af['id'], ':dc' => $dc, ':dv' => $dv, ':tipo' => $tipo, ':desc' => $desc, ':imp' => $imp, ':saldo' => $saldo, ':hash' => $hash]);
                    $inserted += $stmt->rowCount();
                    if (!$stmt->rowCount())
                        $skipped++;
                } catch (Exception $e) {
                    $skipped++;
                }
            }
            fclose($handle);
            $importMsg = '<div class="alert alert-success">Import completato: <strong>' . $inserted . '</strong> movimenti importati, <strong>' . $skipped . '</strong> ignorati (duplicati).</div>';
        }
    }
}

function parseDataIT(string $d): string
{
    $d = trim($d);
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $d, $m))
        return $m[3] . '-' . $m[2] . '-' . $m[1];
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d))
        return $d;
    return '';
}
function parseImporto(string $v): float
{
    $v = str_replace([' ', '€', '.'], ['', '', ''], trim($v));
    $v = str_replace(',', '.', $v);
    return (float) $v;
}

// Lista movimenti bancari
$search = $_GET['cerca'] ?? '';
$perPag = 50;
$pag = max(1, (int) ($_GET['p'] ?? 1));
$offset = ($pag - 1) * $perPag;

$wSearch = $search ? "AND (descrizione LIKE :cerca OR tipo_operazione LIKE :cerca)" : '';
$totSql = "SELECT COUNT(*) FROM movimenti_bancari WHERE anno_fiscale_id = :anno $wSearch";
$listSql = "SELECT * FROM movimenti_bancari WHERE anno_fiscale_id = :anno $wSearch ORDER BY data_contabile DESC, id DESC LIMIT $perPag OFFSET $offset";

$stmtTot = $db->prepare($totSql);
$stmtTot->bindValue(':anno', $af['id']);
if ($search)
    $stmtTot->bindValue(':cerca', '%' . $search . '%');
$stmtTot->execute();
$totBanca = (int) $stmtTot->fetchColumn();

$stmtList = $db->prepare($listSql);
$stmtList->bindValue(':anno', $af['id']);
if ($search)
    $stmtList->bindValue(':cerca', '%' . $search . '%');
$stmtList->execute();
$movBanca = $stmtList->fetchAll();
$pagine = ceil($totBanca / $perPag);

// Totali
$stmtTotali = $db->prepare("
    SELECT SUM(CASE WHEN importo>0 THEN importo ELSE 0 END) AS entrate,
           SUM(CASE WHEN importo<0 THEN ABS(importo) ELSE 0 END) AS uscite
    FROM movimenti_bancari WHERE anno_fiscale_id=?
");
$stmtTotali->execute([$af['id']]);
$totali = $stmtTotali->fetch();

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-bank2 me-2"></i>Estratto Conto
        <?= $af['anno'] ?>
    </h4>
    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalImport">
        <i class="bi bi-upload me-1"></i> Importa CSV
    </button>
</div>

<?= $importMsg ?>

<!-- KPI mini banca -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card p-3 border-0"
            style="background:linear-gradient(135deg,#16a34a,#15803d);color:#fff;border-radius:12px">
            <div class="small opacity-75">Totale Entrate</div>
            <div class="fs-4 fw-bold">
                <?= formatEuro($totali['entrate'] ?? 0) ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 border-0"
            style="background:linear-gradient(135deg,#dc2626,#b91c1c);color:#fff;border-radius:12px">
            <div class="small opacity-75">Totale Uscite</div>
            <div class="fs-4 fw-bold">
                <?= formatEuro($totali['uscite'] ?? 0) ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 border-0"
            style="background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border-radius:12px">
            <div class="small opacity-75">Saldo Netto</div>
            <div class="fs-4 fw-bold">
                <?= formatEuro(($totali['entrate'] ?? 0) - ($totali['uscite'] ?? 0)) ?>
            </div>
            <div class="small opacity-75">
                <?= $totBanca ?> movimenti
            </div>
        </div>
    </div>
</div>

<!-- Ricerca -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-8">
                <input type="text" name="cerca" class="form-control form-control-sm"
                    placeholder="Cerca descrizione o tipo operazione..." value="<?= esc($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-search"></i> Cerca</button>
            </div>
            <div class="col-md-2">
                <a href="?" class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-x"></i> Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabella -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-asd table-hover mb-0">
                <thead>
                    <tr>
                        <th>Data Cont.</th>
                        <th>Data Val.</th>
                        <th>Tipo</th>
                        <th>Descrizione</th>
                        <th class="text-end">Importo</th>
                        <th class="text-end">Saldo</th>
                        <th class="text-center">Ric.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movBanca)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-bank2 fs-1 d-block mb-2"></i>
                                Nessun movimento bancario. <a href="#" data-bs-toggle="modal"
                                    data-bs-target="#modalImport">Importa il tuo estratto conto</a>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movBanca as $mb): ?>
                            <tr>
                                <td class="text-nowrap small">
                                    <?= formatDate($mb['data_contabile']) ?>
                                </td>
                                <td class="text-nowrap small text-muted">
                                    <?= formatDate($mb['data_valuta']) ?>
                                </td>
                                <td>
                                    <?php
                                    $op = $mb['tipo_operazione'] ?? '';
                                    $tipoClass = 'bg-secondary';
                                    if (strpos($op, 'BONIFICO') !== false) {
                                        $tipoClass = 'bg-primary';
                                    } elseif (strpos($op, 'POS') !== false) {
                                        $tipoClass = 'bg-warning text-dark';
                                    } elseif (strpos($op, 'COMM') !== false) {
                                        $tipoClass = 'bg-danger';
                                    }
                                    ?>
                                    <span class="badge <?= $tipoClass ?>" style="font-size:.65rem">
                                        <?= esc(mb_strimwidth($mb['tipo_operazione'] ?? '—', 0, 20)) ?>
                                    </span>
                                </td>
                                <td class="small" style="max-width:280px">
                                    <span title="<?= esc($mb['descrizione']) ?>">
                                        <?= esc(mb_strimwidth($mb['descrizione'], 0, 70, '…')) ?>
                                    </span>
                                </td>
                                <td
                                    class="text-end fw-semibold <?= $mb['importo'] >= 0 ? 'importo-positivo' : 'importo-negativo' ?>">
                                    <?= ($mb['importo'] >= 0 ? '+' : '') . formatEuro($mb['importo']) ?>
                                </td>
                                <td class="text-end small">
                                    <?= $mb['saldo_progressivo'] ? formatEuro($mb['saldo_progressivo']) : '—' ?>
                                </td>
                                <td class="text-center">
                                    <?= $mb['riconciliato']
                                        ? '<span class="badge bg-success-subtle text-success border border-success" style="font-size:.65rem">✓ Ric.</span>'
                                        : '<span class="badge bg-warning-subtle text-warning border border-warning" style="font-size:.65rem">⏳</span>' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($pagine > 1): ?>
    <nav class="mt-3">
        <ul class="pagination pagination-sm justify-content-center">
            <?php for ($i = max(1, $pag - 2); $i <= min($pagine, $pag + 2); $i++): ?>
                <li class="page-item <?= $i === $pag ? 'active' : '' ?>">
                    <a class="page-link" href="?cerca=<?= urlencode($search) ?>&p=<?= $i ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<!-- Modal Import -->
<div class="modal fade" id="modalImport" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Importa Estratto Conto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info small">
                    <strong>Formato atteso (CSV con separatore punto e virgola):</strong><br>
                    <code>Data Contabile;Data Valuta;Tipo Op.;Descrizione;Importo;Saldo</code><br><br>
                    Esempio dello stesso formato del file CAI ricevuto dalla banca.
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File CSV / Excel</label>
                        <input type="file" name="file_csv" class="form-control" accept=".csv,.xlsx,.xls" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-cloud-upload me-1"></i> Importa ora
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>