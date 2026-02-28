<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();
$db = getDB();
$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/pages/movimenti/lista.php');
    exit;
}

$af = getAnnoFiscaleCorrente();
$soci = getSoci();
$categorie = getCategorieMovimento();

// Carica il movimento
$stmt = $db->prepare("SELECT * FROM movimenti WHERE id = ?");
$stmt->execute([$id]);
$m = $stmt->fetch();
if (!$m) {
    setFlash('error', 'Movimento non trovato.');
    header('Location: ' . BASE_URL . '/pages/movimenti/lista.php');
    exit;
}

$errors = [];
$pageTitle = 'Modifica Movimento';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = $_POST;
    if (empty($d['data_movimento']))
        $errors[] = 'La data è obbligatoria.';
    if (empty($d['intestazione']))
        $errors[] = 'L\'intestazione è obbligatoria.';
    if (empty($d['categoria_id']))
        $errors[] = 'La categoria è obbligatoria.';

    if (empty($errors)) {
        $upd = $db->prepare("
            UPDATE movimenti SET
              data_movimento=:data, intestazione=:intest, socio_id=:socio, categoria_id=:cat,
              riferimento=:rif, numero_ricevuta=:ric, ambito=:amb,
              importo_cassa=:cassa, importo_qss=:qss,
              importo_banca_entrata=:banka_in, importo_banca_uscita=:banka_out,
              importo_paypal_entrata=:pp_in, importo_paypal_uscita=:pp_out,
              importo_credito=:credito, importo_extra=:extra,
              note=:note, stato=:stato
            WHERE id=:id
        ");
        $upd->execute([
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
            ':id' => $id,
        ]);
        setFlash('success', 'Movimento aggiornato con successo!');
        header('Location: ' . BASE_URL . '/pages/movimenti/lista.php');
        exit;
    }
    // Se ci sono errori, usa i dati postati
    $m = array_merge($m, $_POST);
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-pencil-square me-2"></i>Modifica Movimento #
        <?= $id ?>
    </h4>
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

<form method="POST">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><i class="bi bi-info-circle me-2"></i>Dati Principali</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Data *</label>
                            <input type="date" name="data_movimento" class="form-control" required
                                value="<?= esc($m['data_movimento']) ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Intestazione *</label>
                            <input type="text" name="intestazione" class="form-control" required
                                value="<?= esc($m['intestazione']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Categoria *</label>
                            <select name="categoria_id" class="form-select" required>
                                <option value="">Seleziona...</option>
                                <?php foreach ($categorie as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $m['categoria_id'] == $c['id'] ? 'selected' : '' ?>>
                                        <?= esc($c['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Socio collegato</label>
                            <select name="socio_id" class="form-select">
                                <option value="">— Nessuno —</option>
                                <?php foreach ($soci as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= $m['socio_id'] == $s['id'] ? 'selected' : '' ?>>
                                        <?= esc(($s['cognome'] ?? '') . ' ' . $s['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Riferimento</label>
                            <input type="text" name="riferimento" class="form-control"
                                value="<?= esc($m['riferimento']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">N° Ricevuta</label>
                            <input type="number" name="numero_ricevuta" class="form-control"
                                value="<?= esc($m['numero_ricevuta']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ambito</label>
                            <select name="ambito" class="form-select">
                                <option value="">—</option>
                                <?php foreach (['scuola', 'rimborso', 'uscite', 'gare', 'altro'] as $a): ?>
                                    <option value="<?= $a ?>" <?= $m['ambito'] === $a ? 'selected' : '' ?>>
                                        <?= ucfirst($a) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="2"><?= esc($m['note']) ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Stato</label>
                            <select name="stato" class="form-select">
                                <?php foreach (['confermato', 'in_attesa', 'annullato'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $m['stato'] === $s ? 'selected' : '' ?>>
                                        <?= ucfirst(str_replace('_', ' ', $s)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><i class="bi bi-currency-euro me-2"></i>Importi</div>
                <div class="card-body">
                    <?php
                    $campi = [
                        ['importo_cassa', 'Cassa (+ entrata, − uscita)', 'bg-success', '€'],
                        ['importo_qss', 'Quota Sociale Scuola (QSS)', 'bg-warning', '€'],
                        ['importo_banca_entrata', 'Entrata banca', 'bg-primary', '+'],
                        ['importo_banca_uscita', 'Uscita banca', 'bg-danger', '−'],
                        ['importo_paypal_entrata', 'Entrata PayPal', 'bg-purple', '+'],
                        ['importo_paypal_uscita', 'Uscita PayPal', 'bg-purple', '−'],
                        ['importo_credito', 'Crediti / Rimborsi', 'bg-info', '€'],
                    ];
                    foreach ($campi as [$n, $label, $cls, $icon]): ?>
                        <div class="mb-2">
                            <label class="form-label mb-1 small fw-semibold">
                                <?= $label ?>
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <?= $icon ?>
                                </span>
                                <input type="number" name="<?= $n ?>" class="form-control" step="0.01"
                                    value="<?= number_format((float) ($m[$n] ?? 0), 2, '.', '') ?>">
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="mt-3 d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Aggiorna Movimento
                        </button>
                        <a href="<?= BASE_URL ?>/pages/movimenti/lista.php" class="btn btn-outline-secondary">
                            Annulla
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>