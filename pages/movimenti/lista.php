<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();
$pageTitle = 'Libro Cassa';
$af = getAnnoFiscaleCorrente();

// Filtri
$filtri = [
    'data_da' => $_GET['data_da'] ?? '',
    'data_a' => $_GET['data_a'] ?? '',
    'categoria_id' => $_GET['categoria_id'] ?? '',
    'cerca' => $_GET['cerca'] ?? '',
    'stato' => $_GET['stato'] ?? '',
];

$perPagina = 50;
$pagina = max(1, (int) ($_GET['p'] ?? 1));
$offset = ($pagina - 1) * $perPagina;

$movimenti = getMovimenti($af['id'], $filtri, $perPagina, $offset);
$totale = countMovimenti($af['id'], $filtri);
$pagine = ceil($totale / $perPagina);
$categorie = getCategorieMovimento();

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-journal-text me-2"></i>Libro Cassa
        <?= $af['anno'] ?>
    </h4>
    <a href="<?= BASE_URL ?>/pages/movimenti/inserisci.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nuovo Movimento
    </a>
</div>

<!-- Filtri -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label mb-1 small fw-semibold">Dal</label>
                <input type="date" name="data_da" class="form-control form-control-sm"
                    value="<?= esc($filtri['data_da']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1 small fw-semibold">Al</label>
                <input type="date" name="data_a" class="form-control form-control-sm"
                    value="<?= esc($filtri['data_a']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1 small fw-semibold">Categoria</label>
                <select name="categoria_id" class="form-select form-select-sm">
                    <option value="">Tutte le categorie</option>
                    <?php foreach ($categorie as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $filtri['categoria_id'] == $c['id'] ? 'selected' : '' ?>>
                            <?= esc($c['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1 small fw-semibold">Cerca</label>
                <input type="text" name="cerca" class="form-control form-control-sm" placeholder="Nome, descrizione..."
                    value="<?= esc($filtri['cerca']) ?>">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-fill">
                    <i class="bi bi-search"></i> Filtra
                </button>
                <a href="?" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Conteggio risultati -->
<div class="d-flex justify-content-between align-items-center mb-2">
    <small class="text-muted">
        <?= number_format($totale) ?> movimenti trovati
        (pagina
        <?= $pagina ?> di
        <?= max(1, $pagine) ?>)
    </small>
    <a href="<?= BASE_URL ?>/api/movimenti.php?action=export&anno=<?= $af['id'] ?>"
        class="btn btn-sm btn-outline-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Esporta CSV
    </a>
</div>

<!-- Tabella movimenti -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-asd table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:85px">Data</th>
                        <th>Intestazione</th>
                        <th class="d-none d-sm-table-cell">Categoria</th>
                        <th class="d-none d-lg-table-cell">Amb.</th>
                        <th class="text-center d-none d-md-table-cell">Ric.</th>
                        <th class="text-end">Cassa</th>
                        <th class="text-end d-none d-lg-table-cell">QSS</th>
                        <th class="text-end">Banca +</th>
                        <th class="text-end">Banca −</th>
                        <th class="text-end d-none d-lg-table-cell">PP</th>
                        <th class="d-none d-lg-table-cell">Note</th>
                        <th class="text-center" style="width:70px">Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movimenti)): ?>
                        <tr>
                            <td colspan="12" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                Nessun movimento trovato
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movimenti as $m): ?>
                            <tr class="<?= $m['stato'] === 'annullato' ? 'opacity-50' : '' ?> align-middle">
                                <td class="text-nowrap small">
                                    <?= formatDate($m['data_movimento']) ?>
                                </td>
                                <td>
                                    <div class="fw-semibold d-flex align-items-center justify-content-between"
                                        style="font-size:.80rem; line-height:1.1;">
                                        <span><?= esc($m['intestazione']) ?></span>
                                        <a href="#"
                                            onclick="editaIntestazione(<?= $m['id'] ?>, this.previousElementSibling.textContent); return false;"
                                            class="text-muted px-1" title="Modifica rapida"><i class="bi bi-pencil"></i></a>
                                    </div>
                                    <?php if ($m['socio_nome']): ?>
                                        <div class="text-muted" style="font-size:.68rem; margin-top:2px;">👤
                                            <?= esc($m['socio_cognome'] . ' ' . $m['socio_nome']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-sm-table-cell">
                                    <span class="badge"
                                        style="background:<?= esc($m['categoria_colore'] ?? '#6c757d') ?>18;color:<?= esc($m['categoria_colore'] ?? '#6c757d') ?>;font-size:.65rem;white-space:nowrap">
                                        <?= esc($m['categoria_nome'] ?? '—') ?>
                                    </span>
                                </td>
                                <td class="small text-muted d-none d-lg-table-cell">
                                    <?= esc($m['ambito'] ?? '') ?>
                                </td>
                                <td class="text-center small d-none d-md-table-cell">
                                    <?= $m['numero_ricevuta'] ? '#' . $m['numero_ricevuta'] : '' ?>
                                </td>
                                <td
                                    class="text-end small text-nowrap <?= $m['importo_cassa'] > 0 ? 'importo-positivo' : ($m['importo_cassa'] < 0 ? 'importo-negativo' : 'importo-zero') ?>">
                                    <?= $m['importo_cassa'] != 0 ? formatEuro($m['importo_cassa']) : '—' ?>
                                </td>
                                <td
                                    class="text-end small text-nowrap d-none d-lg-table-cell <?= $m['importo_qss'] > 0 ? 'importo-positivo' : 'importo-zero' ?>">
                                    <?= $m['importo_qss'] > 0 ? formatEuro($m['importo_qss']) : '—' ?>
                                </td>
                                <td class="text-end small text-nowrap importo-positivo">
                                    <?= $m['importo_banca_entrata'] > 0 ? formatEuro($m['importo_banca_entrata']) : '—' ?>
                                </td>
                                <td class="text-end small text-nowrap importo-negativo">
                                    <?= $m['importo_banca_uscita'] > 0 ? formatEuro($m['importo_banca_uscita']) : '—' ?>
                                </td>
                                <td
                                    class="text-end small text-nowrap d-none d-lg-table-cell <?= ($m['importo_paypal_entrata'] - $m['importo_paypal_uscita']) > 0 ? 'importo-positivo' : 'importo-zero' ?>">
                                    <?= ($m['importo_paypal_entrata'] + $m['importo_paypal_uscita']) > 0
                                        ? formatEuro($m['importo_paypal_entrata'] - $m['importo_paypal_uscita']) : '—' ?>
                                </td>
                                <td class="text-muted small d-none d-lg-table-cell"
                                    style="max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"
                                    title="<?= esc($m['note']) ?>">
                                    <?= esc(mb_strimwidth($m['note'] ?? '', 0, 30, '…')) ?>
                                </td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/pages/movimenti/modifica.php?id=<?= $m['id'] ?>"
                                        class="btn btn-xs btn-outline-primary me-1" title="Modifica">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="#" onclick="elimina(<?= $m['id'] ?>)" class="btn btn-xs btn-outline-danger"
                                        title="Elimina">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Paginazione -->
<?php if ($pagine > 1): ?>
    <nav class="mt-3">
        <ul class="pagination pagination-sm justify-content-center">
            <?php if ($pagina > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?= http_build_query(array_merge($filtri, ['p' => $pagina - 1])) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
            <?php endif; ?>
            <?php for ($i = max(1, $pagina - 2); $i <= min($pagine, $pagina + 2); $i++): ?>
                <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($filtri, ['p' => $i])) ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>
            <?php if ($pagina < $pagine): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?= http_build_query(array_merge($filtri, ['p' => $pagina + 1])) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

<!-- Modal Modifica Intestazione -->
<div class="modal fade" id="modalModificaIntestazione" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title m-0">Modifica Intestazione</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-2">
                <input type="hidden" id="edit-intestazione-id">
                <div class="mb-2">
                    <label class="form-label small mb-1">Intestazione</label>
                    <input type="text" class="form-control form-control-sm" id="edit-intestazione-text" required>
                </div>
            </div>
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Annulla</button>
                <button type="button" class="btn btn-sm btn-primary" onclick="salvaIntestazione()">Salva</button>
            </div>
        </div>
    </div>
</div>

<style>
    .table-asd td,
    .table-asd th {
        font-size: 0.82rem;
    }

    .btn-xs {
        padding: 2px 7px;
        font-size: .70rem;
    }
</style>

<script>
    function editaIntestazione(id, intestazione) {
        document.getElementById('edit-intestazione-id').value = id;
        document.getElementById('edit-intestazione-text').value = intestazione;
        const el = document.getElementById('modalModificaIntestazione');
        const modal = bootstrap.Modal.getOrCreateInstance(el);
        modal.show();
        setTimeout(() => document.getElementById('edit-intestazione-text').focus(), 500);
    }

    function salvaIntestazione() {
        const id = document.getElementById('edit-intestazione-id').value;
        const intestazione = document.getElementById('edit-intestazione-text').value.trim();
        if (!intestazione) return alert("Inserisci l'intestazione");

        fetch('<?= BASE_URL ?>/api/movimenti.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'update_intestazione', id: id, intestazione: intestazione })
        }).then(r => r.json()).then(d => {
            if (d.success) location.reload();
            else alert('Errore: ' + (d.error || 'sconosciuto'));
        });
    }

    function elimina(id) {
        if (!confirm('Eliminare questo movimento?')) return;
        fetch('<?= BASE_URL ?>/api/movimenti.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', id: id })
        }).then(r => r.json()).then(d => {
            if (d.success) location.reload();
            else alert('Errore: ' + (d.error || 'sconosciuto'));
        });
    }
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>