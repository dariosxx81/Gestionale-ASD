<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();
$pageTitle = 'Anagrafica Soci';
$af = getAnnoFiscaleCorrente();
$db = getDB();

// CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'salva') {
        $d = $_POST;
        $id = (int) ($d['id'] ?? 0);
        $fields = [
            'nome' => trim($d['nome'] ?? ''),
            'cognome' => trim($d['cognome'] ?? ''),
            'email' => trim($d['email'] ?? ''),
            'telefono' => trim($d['telefono'] ?? ''),
            'data_nascita' => $d['data_nascita'] ?: null,
            'codice_fiscale' => strtoupper(trim($d['codice_fiscale'] ?? '')),
            'numero_tessera_fci' => trim($d['numero_tessera_fci'] ?? ''),
            'categoria_agonistica' => trim($d['categoria_agonistica'] ?? ''),
            'note' => trim($d['note'] ?? ''),
            'attivo' => (int) ($d['attivo'] ?? 1),
        ];
        if ($id) {
            $set = implode(',', array_map(fn($k) => "$k=:$k", array_keys($fields)));
            $stmt = $db->prepare("UPDATE soci SET $set WHERE id=:id");
            $fields['id'] = $id;
        } else {
            $cols = implode(',', array_keys($fields));
            $vals = ':' . implode(',:', array_keys($fields));
            $stmt = $db->prepare("INSERT INTO soci ($cols) VALUES ($vals)");
        }
        $stmt->execute($fields);
        setFlash('success', $id ? 'Socio aggiornato.' : 'Socio inserito con successo.');
        header('Location: ' . BASE_URL . '/pages/soci/lista.php');
        exit;
    }
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $db->prepare("UPDATE soci SET attivo=0 WHERE id=?")->execute([$id]);
        setFlash('success', 'Socio disattivato.');
        header('Location: ' . BASE_URL . '/pages/soci/lista.php');
        exit;
    }
}

// Carica socio per modifica
$editSocio = null;
if (!empty($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM soci WHERE id=?");
    $stmt->execute([(int) $_GET['edit']]);
    $editSocio = $stmt->fetch();
}

$cerca = trim($_GET['cerca'] ?? '');
$soloAttivi = ($_GET['attivi'] ?? '1') === '1';

$sql = "SELECT s.*,
    (SELECT COUNT(*) FROM movimenti m WHERE m.socio_id=s.id AND m.anno_fiscale_id=:anno) AS n_movimenti,
    (SELECT SUM(m.importo_banca_entrata+m.importo_qss) FROM movimenti m WHERE m.socio_id=s.id AND m.anno_fiscale_id=:anno2) AS tot_pagato
    FROM soci s WHERE 1=1";
$params = [':anno' => $af['id'], ':anno2' => $af['id']];
if ($cerca) {
    $sql .= " AND (s.nome LIKE :cerca OR s.cognome LIKE :cerca OR s.email LIKE :cerca OR s.numero_tessera_fci LIKE :cerca)";
    $params[':cerca'] = '%' . $cerca . '%';
}
if ($soloAttivi) {
    $sql .= " AND s.attivo=1";
}
$sql .= " ORDER BY s.cognome, s.nome";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$soci = $stmt->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-people-fill me-2"></i>Anagrafica Soci (
        <?= count($soci) ?>)
    </h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSocio" onclick="nuovoSocio()">
        <i class="bi bi-person-plus me-1"></i> Nuovo Socio
    </button>
</div>

<!-- Filtri -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="cerca" class="form-control form-control-sm"
                    placeholder="Cerca per nome, email, tessera..." value="<?= esc($cerca) ?>">
            </div>
            <div class="col-md-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="attivi" id="soloAttivi" value="0"
                        <?= !$soloAttivi ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="form-check-label small" for="soloAttivi">Mostra anche disattivati</label>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search"></i></button>
                <a href="?" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Tabella soci -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-asd table-hover mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Telefono</th>
                        <th>Tessera FCI</th>
                        <th class="text-center">Mov.
                            <?= $af['anno'] ?>
                        </th>
                        <th class="text-end">Pagato
                            <?= $af['anno'] ?>
                        </th>
                        <th class="text-center">Stato</th>
                        <th class="text-center">Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($soci)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-1 d-block mb-2"></i>
                                Nessun socio trovato.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($soci as $s): ?>
                            <tr class="<?= !$s['attivo'] ? 'opacity-50' : '' ?>">
                                <td>
                                    <div class="fw-semibold">
                                        <?= esc($s['cognome'] . ' ' . $s['nome']) ?>
                                    </div>
                                    <?php if ($s['categoria_agonistica']): ?>
                                        <div class="text-muted small">
                                            <?= esc($s['categoria_agonistica']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted">
                                    <?= esc($s['email']) ?>
                                </td>
                                <td class="small">
                                    <?= esc($s['telefono']) ?>
                                </td>
                                <td class="small"><code><?= esc($s['numero_tessera_fci']) ?></code></td>
                                <td class="text-center">
                                    <span class="badge bg-light border text-secondary">
                                        <?= (int) $s['n_movimenti'] ?>
                                    </span>
                                </td>
                                <td class="text-end importo-positivo fw-semibold small">
                                    <?= $s['tot_pagato'] > 0 ? formatEuro((float) $s['tot_pagato']) : '—' ?>
                                </td>
                                <td class="text-center">
                                    <?= $s['attivo']
                                        ? '<span class="badge bg-success-subtle text-success border border-success">Attivo</span>'
                                        : '<span class="badge bg-danger-subtle text-danger border border-danger">Disattivo</span>' ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-xs btn-outline-primary me-1" title="Modifica"
                                        onclick="modificaSocio(<?= htmlspecialchars(json_encode($s), ENT_QUOTES) ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if ($s['attivo']): ?>
                                        <form method="POST" style="display:inline"
                                            onsubmit="return confirm('Disattivare questo socio?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Disattiva">
                                                <i class="bi bi-person-x"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Socio -->
<div class="modal fade" id="modalSocio" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalSocioTitle"><i class="bi bi-person-plus me-2"></i>Nuovo Socio</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="salva">
                    <input type="hidden" name="id" id="socioId" value="">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nome *</label>
                            <input type="text" name="nome" id="socioNome" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cognome</label>
                            <input type="text" name="cognome" id="socioCognome" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="socioEmail" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telefono</label>
                            <input type="text" name="telefono" id="socioTelefono" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Data di nascita</label>
                            <input type="date" name="data_nascita" id="socioNascita" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Codice Fiscale</label>
                            <input type="text" name="codice_fiscale" id="socioCF" class="form-control" maxlength="16"
                                style="text-transform:uppercase">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tessera FCI</label>
                            <input type="text" name="numero_tessera_fci" id="socioTessera" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Categoria agonistica</label>
                            <select name="categoria_agonistica" id="socioCategoria" class="form-select">
                                <option value="">—</option>
                                <option>Giovanissimi (7-12)</option>
                                <option>Allievi (13-16)</option>
                                <option>Junior (17-18)</option>
                                <option>U23 (19-22)</option>
                                <option>Elite / Senior</option>
                                <option>Master</option>
                                <option>Amatore</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Stato</label>
                            <select name="attivo" id="socioAttivo" class="form-select">
                                <option value="1">Attivo</option>
                                <option value="0">Disattivo</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Note</label>
                            <textarea name="note" id="socioNote" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annulla</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Salva</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .btn-xs {
        padding: 2px 7px;
        font-size: .75rem;
    }
</style>

<script>
    function nuovoSocio() {
        document.getElementById('modalSocioTitle').innerHTML = '<i class="bi bi-person-plus me-2"></i>Nuovo Socio';
        document.getElementById('socioId').value = '';
        ['Nome', 'Cognome', 'Email', 'Telefono', 'Nascita', 'CF', 'Tessera', 'Categoria', 'Note'].forEach(f => {
            const el = document.getElementById('socio' + f);
            if (el) el.value = '';
        });
        document.getElementById('socioAttivo').value = '1';
    }

    function modificaSocio(s) {
        document.getElementById('modalSocioTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Modifica Socio';
        document.getElementById('socioId').value = s.id;
        document.getElementById('socioNome').value = s.nome || '';
        document.getElementById('socioCognome').value = s.cognome || '';
        document.getElementById('socioEmail').value = s.email || '';
        document.getElementById('socioTelefono').value = s.telefono || '';
        document.getElementById('socioNascita').value = s.data_nascita || '';
        document.getElementById('socioCF').value = s.codice_fiscale || '';
        document.getElementById('socioTessera').value = s.numero_tessera_fci || '';
        document.getElementById('socioCategoria').value = s.categoria_agonistica || '';
        document.getElementById('socioNote').value = s.note || '';
        document.getElementById('socioAttivo').value = s.attivo;
        new bootstrap.Modal(document.getElementById('modalSocio')).show();
    }
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>