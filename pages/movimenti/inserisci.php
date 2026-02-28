<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();
$pageTitle = 'Nuovo Movimento';
$af = getAnnoFiscaleCorrente();
$soci = getSoci();
$categorie = getCategorieMovimento();

$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = $_POST;

    // Validazione
    if (empty($d['data_movimento']))
        $errors[] = 'La data è obbligatoria.';
    if (empty($d['intestazione']))
        $errors[] = 'L\'intestazione è obbligatoria.';
    if (empty($d['categoria_id']))
        $errors[] = 'La categoria è obbligatoria.';

    if (empty($errors)) {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO movimenti
              (anno_fiscale_id, data_movimento, intestazione, socio_id, categoria_id,
               riferimento, numero_ricevuta, ambito,
               importo_cassa, importo_qss, importo_banca_entrata, importo_banca_uscita,
               importo_paypal_entrata, importo_paypal_uscita, importo_credito, importo_extra,
               note, stato)
            VALUES
              (:anno, :data, :intest, :socio, :cat,
               :rif, :ric, :amb,
               :cassa, :qss, :banka_in, :banka_out,
               :pp_in, :pp_out, :credito, :extra,
               :note, :stato)
        ");
        $stmt->execute([
            ':anno' => $af['id'],
            ':data' => $d['data_movimento'],
            ':intest' => trim($d['intestazione']),
            ':socio' => !empty($d['socio_id']) ? (int) $d['socio_id'] : null,
            ':cat' => (int) $d['categoria_id'],
            ':rif' => trim($d['riferimento'] ?? ''),
            ':ric' => !empty($d['numero_ricevuta']) ? (int) $d['numero_ricevuta'] : null,
            ':amb' => trim($d['ambito'] ?? ''),
            ':cassa' => (float) str_replace(',', '.', $d['importo_cassa'] ?? 0),
            ':qss' => (float) str_replace(',', '.', $d['importo_qss'] ?? 0),
            ':banka_in' => (float) str_replace(',', '.', $d['importo_banca_entrata'] ?? 0),
            ':banka_out' => (float) str_replace(',', '.', $d['importo_banca_uscita'] ?? 0),
            ':pp_in' => (float) str_replace(',', '.', $d['importo_paypal_entrata'] ?? 0),
            ':pp_out' => (float) str_replace(',', '.', $d['importo_paypal_uscita'] ?? 0),
            ':credito' => (float) str_replace(',', '.', $d['importo_credito'] ?? 0),
            ':extra' => (float) str_replace(',', '.', $d['importo_extra'] ?? 0),
            ':note' => trim($d['note'] ?? ''),
            ':stato' => $d['stato'] ?? 'confermato',
        ]);

        setFlash('success', 'Movimento inserito con successo!');
        header('Location: ' . BASE_URL . '/pages/movimenti/lista.php');
        exit;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-plus-circle me-2"></i>Nuovo Movimento</h4>
    <a href="<?= BASE_URL ?>/pages/movimenti/lista.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Torna alla lista
    </a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
                <li>
                    <?= esc($e) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" id="formMovimento">
    <div class="row g-4">

        <!-- Colonna sinistra: dati principali -->
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><i class="bi bi-info-circle me-2"></i>Dati Principali</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Data *</label>
                            <input type="date" name="data_movimento" class="form-control" required
                                value="<?= esc($_POST['data_movimento'] ?? date('Y-m-d')) ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Intestazione / Descrizione *</label>
                            <input type="text" name="intestazione" class="form-control" required
                                placeholder="Es. Mario Rossi, Gasolio furgone..."
                                value="<?= esc($_POST['intestazione'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Categoria *</label>
                            <select name="categoria_id" id="categoriaSelect" class="form-select" required>
                                <option value="">Seleziona...</option>
                                <?php foreach ($categorie as $c): ?>
                                    <option value="<?= $c['id'] ?>" data-tipo="<?= $c['tipo'] ?>"
                                        data-conto="<?= $c['conto_default'] ?>" <?= ($_POST['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                        <?= esc($c['nome']) ?> (
                                        <?= $c['tipo'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Socio collegato</label>
                            <select name="socio_id" class="form-select">
                                <option value="">— Nessun socio —</option>
                                <?php foreach ($soci as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= ($_POST['socio_id'] ?? '') == $s['id'] ? 'selected' : '' ?>>
                                        <?= esc(($s['cognome'] ?? '') . ' ' . $s['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Riferimento</label>
                            <input type="text" name="riferimento" class="form-control" placeholder="es. qss, banca..."
                                value="<?= esc($_POST['riferimento'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">N° Ricevuta</label>
                            <input type="number" name="numero_ricevuta" class="form-control" placeholder="Progressivo"
                                min="1" value="<?= esc($_POST['numero_ricevuta'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ambito</label>
                            <select name="ambito" class="form-select">
                                <option value="">—</option>
                                <option value="scuola">Scuola</option>
                                <option value="rimborso">Rimborso</option>
                                <option value="uscite">Uscite</option>
                                <option value="gare">Gare</option>
                                <option value="altro">Altro</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2"
                                placeholder="Note aggiuntive..."><?= esc($_POST['note'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Stato</label>
                            <select name="stato" class="form-select">
                                <option value="confermato">✓ Confermato</option>
                                <option value="in_attesa">⏳ In attesa</option>
                                <option value="annullato">✗ Annullato</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Colonna destra: importi -->
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><i class="bi bi-currency-euro me-2"></i>Importi per Conto</div>
                <div class="card-body">
                    <div class="alert alert-info py-2 small mb-3" id="tipoInfo">
                        Seleziona una categoria per vedere i conti suggeriti.
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <span class="badge bg-success me-1">Cassa</span> Importo cassa
                            <small class="text-muted">(+ entrata, − uscita)</small>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">€</span>
                            <input type="number" name="importo_cassa" id="importo_cassa" class="form-control"
                                step="0.01" value="<?= esc($_POST['importo_cassa'] ?? '0.00') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <span class="badge bg-warning text-dark me-1">QSS</span> Quota Sociale Scuola
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">€</span>
                            <input type="number" name="importo_qss" id="importo_qss" class="form-control" step="0.01"
                                value="<?= esc($_POST['importo_qss'] ?? '0.00') ?>">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">
                                <span class="badge bg-primary me-1">Banca</span> Entrata banca
                            </label>
                            <div class="input-group">
                                <span class="input-group-text text-success">+</span>
                                <input type="number" name="importo_banca_entrata" id="importo_banca_entrata"
                                    class="form-control" step="0.01"
                                    value="<?= esc($_POST['importo_banca_entrata'] ?? '0.00') ?>">
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label">
                                <span class="badge bg-danger me-1">Banca</span> Uscita banca
                            </label>
                            <div class="input-group">
                                <span class="input-group-text text-danger">−</span>
                                <input type="number" name="importo_banca_uscita" id="importo_banca_uscita"
                                    class="form-control" step="0.01"
                                    value="<?= esc($_POST['importo_banca_uscita'] ?? '0.00') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">
                                <span class="badge" style="background:#6f42c1">PP</span> Entrata PayPal
                            </label>
                            <div class="input-group">
                                <span class="input-group-text text-success">+</span>
                                <input type="number" name="importo_paypal_entrata" class="form-control" step="0.01"
                                    value="<?= esc($_POST['importo_paypal_entrata'] ?? '0.00') ?>">
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label">
                                <span class="badge" style="background:#6f42c1">PP</span> Uscita PayPal
                            </label>
                            <div class="input-group">
                                <span class="input-group-text text-danger">−</span>
                                <input type="number" name="importo_paypal_uscita" class="form-control" step="0.01"
                                    value="<?= esc($_POST['importo_paypal_uscita'] ?? '0.00') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <span class="badge bg-info me-1">Credito</span> Crediti / Rimborsi a debito
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">€</span>
                            <input type="number" name="importo_credito" class="form-control" step="0.01"
                                value="<?= esc($_POST['importo_credito'] ?? '0.00') ?>">
                        </div>
                    </div>

                    <div class="border-top pt-3">
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-check-lg me-1"></i> Salva Movimento
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
    const categoriaSelect = document.getElementById('categoriaSelect');
    const tipoInfo = document.getElementById('tipoInfo');

    categoriaSelect.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const tipo = opt.dataset.tipo;
        const conto = opt.dataset.conto;
        if (!tipo) return;

        const colori = { entrata: 'alert-success', uscita: 'alert-danger', neutro: 'alert-secondary' };
        const emoji = { entrata: '📈', uscita: '📉', neutro: '↔️' };
        tipoInfo.className = 'alert py-2 small mb-3 ' + (colori[tipo] || 'alert-info');
        tipoInfo.innerHTML = emoji[tipo] + ' <strong>' + opt.text + '</strong> — Conto suggerito: <strong>' + conto + '</strong>';

        // Reset importi
        document.querySelectorAll('[name^="importo_"]').forEach(el => el.value = '0.00');

        // Precompila il campo corretto
        if (tipo === 'entrata') {
            if (conto === 'banca') document.getElementById('importo_banca_entrata').value = '';
            if (conto === 'cassa') document.getElementById('importo_cassa').value = '';
            if (conto === 'qss') document.getElementById('importo_qss').value = '';
        } else if (tipo === 'uscita') {
            if (conto === 'banca') document.getElementById('importo_banca_uscita').value = '';
            if (conto === 'cassa') document.getElementById('importo_cassa').value = '';
        }
    });
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>