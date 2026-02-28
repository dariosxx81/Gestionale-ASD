<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!defined('BASE_URL')) {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    define('BASE_URL', $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
}

requireAuth();
header('Content-Type: application/json; charset=utf-8');

$db = getDB();
$af = getAnnoFiscaleCorrente();
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

// Leggi body JSON se presente
$body = [];
$raw = file_get_contents('php://input');
if ($raw)
    $body = json_decode($raw, true) ?? [];
$action = $action ?: ($body['action'] ?? '');

try {
    switch ($action) {

        // ---- Elimina movimento ----
        case 'delete':
            $id = (int) ($body['id'] ?? $_POST['id'] ?? 0);
            if (!$id)
                throw new Exception('ID non valido');
            $stmt = $db->prepare("DELETE FROM movimenti WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            break;

        // ---- Export CSV ----
        case 'export':
            $annoId = (int) ($_GET['anno'] ?? $af['id']);
            $movs = getMovimenti($annoId, [], 9999, 0);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="libro_cassa_' . date('Ymd') . '.csv"');

            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8 per Excel
            fputcsv($out, ['Data', 'Intestazione', 'Categoria', 'Ambito', 'N.Ricevuta', 'Cassa', 'QSS', 'Banca+', 'Banca-', 'PayPal+', 'PayPal-', 'Credito', 'Note', 'Stato'], ';');
            foreach ($movs as $m) {
                fputcsv($out, [
                    formatDate($m['data_movimento']),
                    $m['intestazione'],
                    $m['categoria_nome'],
                    $m['ambito'],
                    $m['numero_ricevuta'],
                    number_format($m['importo_cassa'], 2, ',', '.'),
                    number_format($m['importo_qss'], 2, ',', '.'),
                    number_format($m['importo_banca_entrata'], 2, ',', '.'),
                    number_format($m['importo_banca_uscita'], 2, ',', '.'),
                    number_format($m['importo_paypal_entrata'], 2, ',', '.'),
                    number_format($m['importo_paypal_uscita'], 2, ',', '.'),
                    number_format($m['importo_credito'], 2, ',', '.'),
                    $m['note'],
                    $m['stato'],
                ], ';');
            }
            fclose($out);
            exit;

        // ---- Aggiorna stato ----
        case 'set_stato':
            $id = (int) ($body['id'] ?? 0);
            $stato = $body['stato'] ?? '';
            if (!$id || !in_array($stato, ['confermato', 'in_attesa', 'annullato']))
                throw new Exception('Dati non validi');
            $db->prepare("UPDATE movimenti SET stato=? WHERE id=?")->execute([$stato, $id]);
            echo json_encode(['success' => true]);
            break;

        // ---- Aggiorna intestazione ----
        case 'update_intestazione':
            $id = (int) ($body['id'] ?? 0);
            $intestazione = trim($body['intestazione'] ?? '');
            if (!$id || $intestazione === '')
                throw new Exception('Dati non validi');
            $db->prepare("UPDATE movimenti SET intestazione=? WHERE id=?")->execute([$intestazione, $id]);
            echo json_encode(['success' => true]);
            break;

        // ---- Saldo corrente (per AJAX Dashboard) ----
        case 'saldo':
            $annoId = (int) ($_GET['anno'] ?? $af['id']);
            echo json_encode(getSaldoCorrente($annoId));
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Azione non valida: ' . $action]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
