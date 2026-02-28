<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();

if (!isAdmin()) {
    setFlash('danger', 'Accesso negato.');
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$pageTitle = 'Gestione Anni Fiscali';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Aggiungi nuovo anno
    if ($action === 'add') {
        $anno = (int) ($_POST['anno'] ?? 0);

        $check = $db->prepare("SELECT id FROM anni_fiscali WHERE anno = ?");
        $check->execute([$anno]);
        if ($check->fetch()) {
            setFlash('warning', "L'anno fiscale $anno esiste già.");
        } elseif ($anno > 2000 && $anno < 2100) {
            $stmt = $db->prepare("
                INSERT INTO anni_fiscali 
                (anno, saldo_iniziale_cassa, saldo_iniziale_banca, saldo_iniziale_paypal, saldo_iniziale_qss, saldo_iniziale_scuola, saldo_iniziale_crediti) 
                VALUES (?, 0, 0, 0, 0, 0, 0)
            ");
            $stmt->execute([$anno]);
            setFlash('success', "Anno $anno creato con saldi iniziali a zero.");
        } else {
            setFlash('danger', "Anno non valido.");
        }
    }
    // Modifica saldi
    elseif ($action === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id) {
            $cassa = (float) str_replace(',', '.', $_POST['cassa'] ?? '0');
            $banca = (float) str_replace(',', '.', $_POST['banca'] ?? '0');
            $paypal = (float) str_replace(',', '.', $_POST['paypal'] ?? '0');
            $qss = (float) str_replace(',', '.', $_POST['qss'] ?? '0');
            $crediti = (float) str_replace(',', '.', $_POST['crediti'] ?? '0');

            $stmt = $db->prepare("
                UPDATE anni_fiscali SET 
                saldo_iniziale_cassa = ?, 
                saldo_iniziale_banca = ?, 
                saldo_iniziale_paypal = ?, 
                saldo_iniziale_qss = ?, 
                saldo_iniziale_crediti = ? 
                WHERE id = ?
            ");
            $stmt->execute([$cassa, $banca, $paypal, $qss, $crediti, $id]);
            setFlash('success', 'Saldi iniziali aggiornati.');
        }
    }
    // Azzera tutti i saldi
    elseif ($action === 'reset_all') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id) {
            $db->prepare("
                UPDATE anni_fiscali SET 
                saldo_iniziale_cassa = 0, saldo_iniziale_banca = 0, 
                saldo_iniziale_paypal = 0, saldo_iniziale_qss = 0, 
                saldo_iniziale_scuola = 0, saldo_iniziale_crediti = 0 
                WHERE id = ?
            ")->execute([$id]);
            setFlash('success', 'Tutti i saldi inziali riportati a € 0,00.');
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$anni = getAllAnniFiscali();

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-calendar-check-fill me-2"></i>Gestione Anni Fiscali</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i> Nuovo Anno Fiscale
    </button>
</div>

<div class="card mb-4">
    <div class="card-body">
        <p class="mb-0 text-muted small">
            I <strong class="text-dark">Saldi Iniziali</strong> rappresentano la giacenza di partenza dell'anno.
            Ad esempio, il saldo del 1° Gennaio. I totali della dashboard di un anno vengono calcolati sommando il Saldo
            Iniziale ai movimenti.
            Se non hai continuità con anni precedenti, puoi tranquillamente impostare tutto a <strong>0,00 €</strong>.
        </p>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-asd table-hover mb-0">
                <thead>
                    <tr>
                        <th>Anno</th>
                        <th class="text-end">Cassa</th>
                        <th class="text-end">Banca</th>
                        <th class="text-end">PayPal</th>
                        <th class="text-end">QSS</th>
                        <th class="text-end">Crediti</th>
                        <th class="text-center" style="width:160px">Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($anni as $a): ?>
                        <tr
                            class="align-middle <?= $a['anno'] == getAnnoFiscaleCorrente()['anno'] ? 'table-primary bg-opacity-10' : '' ?>">
                            <td class="fw-bold fs-6">
                                <?= $a['anno'] ?>
                                <?php if ($a['anno'] == getAnnoFiscaleCorrente()['anno']): ?>
                                    <span class="badge bg-primary ms-1" style="font-size:0.6rem">Attuale</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end <?= $a['saldo_iniziale_cassa'] != 0 ? 'fw-semibold' : 'text-muted' ?>">
                                <?= formatEuro($a['saldo_iniziale_cassa']) ?>
                            </td>
                            <td class="text-end <?= $a['saldo_iniziale_banca'] != 0 ? 'fw-semibold' : 'text-muted' ?>">
                                <?= formatEuro($a['saldo_iniziale_banca']) ?>
                            </td>
                            <td class="text-end <?= $a['saldo_iniziale_paypal'] != 0 ? 'fw-semibold' : 'text-muted' ?>">
                                <?= formatEuro($a['saldo_iniziale_paypal']) ?>
                            </td>
                            <td class="text-end <?= $a['saldo_iniziale_qss'] != 0 ? 'fw-semibold' : 'text-muted' ?>">
                                <?= formatEuro($a['saldo_iniziale_qss']) ?>
                            </td>
                            <td class="text-end <?= $a['saldo_iniziale_crediti'] != 0 ? 'fw-semibold' : 'text-muted' ?>">
                                <?= formatEuro($a['saldo_iniziale_crediti']) ?>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2"
                                    onclick="editSaldi(<?= htmlspecialchars(json_encode($a)) ?>)" title="Modifica Saldi">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" class="d-inline"
                                    onsubmit="return confirm('Sicuro di voler azzerare tutti i saldi iniziali del <?= $a['anno'] ?>?');">
                                    <input type="hidden" name="action" value="reset_all">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2"
                                        title="Azzera a Zero">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Aggiungi Anno -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Nuovo Anno</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Anno (Es. 2027)</label>
                        <input type="number" name="anno" class="form-control text-center fs-4"
                            value="<?= date('Y') + 1 ?>" min="2000" max="2100" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                    <button type="submit" class="btn btn-primary">Crea</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Modifica Saldi -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title">Saldi Iniziali <span id="edit_anno" class="text-primary"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Cassa</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">€</span>
                                <input type="number" step="0.01" name="cassa" id="edit_cassa"
                                    class="form-control text-end">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Banca</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">€</span>
                                <input type="number" step="0.01" name="banca" id="edit_banca"
                                    class="form-control text-end">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">PayPal</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">€</span>
                                <input type="number" step="0.01" name="paypal" id="edit_paypal"
                                    class="form-control text-end">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Quote Sociali (QSS)</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">€</span>
                                <input type="number" step="0.01" name="qss" id="edit_qss" class="form-control text-end">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Crediti / Rimborsi</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">€</span>
                                <input type="number" step="0.01" name="crediti" id="edit_crediti"
                                    class="form-control text-end">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                    <button type="submit" class="btn btn-success">Salva Modifiche</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function editSaldi(a) {
        document.getElementById('edit_id').value = a.id;
        document.getElementById('edit_anno').innerText = a.anno;
        document.getElementById('edit_cassa').value = parseFloat(a.saldo_iniziale_cassa).toFixed(2);
        document.getElementById('edit_banca').value = parseFloat(a.saldo_iniziale_banca).toFixed(2);
        document.getElementById('edit_paypal').value = parseFloat(a.saldo_iniziale_paypal).toFixed(2);
        document.getElementById('edit_qss').value = parseFloat(a.saldo_iniziale_qss).toFixed(2);
        document.getElementById('edit_crediti').value = parseFloat(a.saldo_iniziale_crediti).toFixed(2);

        new bootstrap.Modal(document.getElementById('editModal')).show();
    }
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>