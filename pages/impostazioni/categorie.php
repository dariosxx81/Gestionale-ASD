<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/'));
}

requireAuth();

// Solo admin può accedere
if (!isAdmin()) {
    setFlash('danger', 'Accesso negato. Non hai i permessi per visualizzare questa pagina.');
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$pageTitle = 'Impostazioni Categorie';
$db = getDB();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nome = trim($_POST['nome'] ?? '');
        $tipo = $_POST['tipo'] ?? '';
        $colore = $_POST['colore'] ?? '#6c757d';

        if ($nome && in_array($tipo, ['entrata', 'uscita', 'neutro'])) {
            $stmt = $db->prepare("INSERT INTO categorie_movimento (nome, tipo, colore, ordinamento) VALUES (?, ?, ?, 99)");
            $stmt->execute([$nome, $tipo, $colore]);
            setFlash('success', 'Categoria aggiunta con successo.');
        } else {
            setFlash('danger', 'Dati non validi per la nuova categoria.');
        }
    } elseif ($action === 'edit') {
        $id = (int) $_POST['id'];
        $nome = trim($_POST['nome'] ?? '');
        $colore = $_POST['colore'] ?? '#6c757d';
        $attiva = isset($_POST['attiva']) ? 1 : 0;

        if ($id && $nome) {
            $stmt = $db->prepare("UPDATE categorie_movimento SET nome = ?, colore = ?, attiva = ? WHERE id = ?");
            $stmt->execute([$nome, $colore, $attiva, $id]);
            setFlash('success', 'Categoria aggiornata con successo.');
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$categorie = $db->query("SELECT * FROM categorie_movimento ORDER BY tipo, ordinamento, nome")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <h4><i class="bi bi-tags-fill me-2"></i>Impostazioni Categorie</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i> Nuova Categoria
    </button>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-asd table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Tipo</th>
                                <th>Colore</th>
                                <th class="text-center">Stato</th>
                                <th class="text-center" style="width:100px">Azioni</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categorie as $c): ?>
                                <tr class="<?= !$c['attiva'] ? 'opacity-50' : '' ?> align-middle">
                                    <td class="fw-semibold">
                                        <span
                                            style="display:inline-block;width:12px;height:12px;border-radius:50%;background:<?= esc($c['colore']) ?>;margin-right:8px"></span>
                                        <?= esc($c['nome']) ?>
                                    </td>
                                    <td>
                                        <span
                                            class="badge <?= $c['tipo'] === 'entrata' ? 'badge-entrata' : ($c['tipo'] === 'uscita' ? 'badge-uscita' : 'badge-neutro') ?>"
                                            style="font-size:.7rem">
                                            <?= esc($c['tipo']) ?>
                                        </span>
                                    </td>
                                    <td><code class="small"><?= esc($c['colore']) ?></code></td>
                                    <td class="text-center">
                                        <?= $c['attiva'] ? '<span class="badge bg-success">Attiva</span>' : '<span class="badge bg-secondary">Disattiva</span>' ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            onclick="editCat(<?= htmlspecialchars(json_encode($c)) ?>)" title="Modifica">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Nuova Categoria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome Categoria</label>
                        <input type="text" name="nome" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipo</label>
                        <select name="tipo" class="form-select" required>
                            <option value="entrata">Entrata</option>
                            <option value="uscita">Uscita</option>
                            <option value="neutro">Neutro (Giroconto)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Colore badge</label>
                        <input type="color" name="colore" class="form-control form-control-color w-100" value="#4CAF50"
                            required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                    <button type="submit" class="btn btn-primary">Salva Categoria</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title">Modifica Categoria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome Categoria</label>
                        <input type="text" name="nome" id="edit_nome" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipo (Non modificabile)</label>
                        <input type="text" id="edit_tipo" class="form-control" readonly disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Colore badge</label>
                        <input type="color" name="colore" id="edit_colore" class="form-control form-control-color w-100"
                            required>
                    </div>
                    <div class="form-check form-switch mt-4">
                        <input class="form-check-input" type="checkbox" name="attiva" id="edit_attiva" value="1">
                        <label class="form-check-label" for="edit_attiva">Categoria attiva (visibile nei form)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                    <button type="submit" class="btn btn-primary">Aggiorna</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function editCat(cat) {
        document.getElementById('edit_id').value = cat.id;
        document.getElementById('edit_nome').value = cat.nome;
        document.getElementById('edit_tipo').value = cat.tipo.toUpperCase();
        document.getElementById('edit_colore').value = cat.colore;
        document.getElementById('edit_attiva').checked = parseInt(cat.attiva) === 1;

        new bootstrap.Modal(document.getElementById('editModal')).show();
    }
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>