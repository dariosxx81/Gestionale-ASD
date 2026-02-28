<?php
// ============================================================
// Funzioni comuni dell'applicazione
// ============================================================

require_once __DIR__ . '/../config/database.php';

// ----------------------------
// Formattazione
// ----------------------------

function formatEuro(float $val): string
{
    return '€ ' . number_format($val, 2, ',', '.');
}

function formatDate(?string $date): string
{
    if (!$date)
        return '—';
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('d/m/Y') : $date;
}

function esc(mixed $val): string
{
    return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');
}

// ----------------------------
// Anno Fiscale
// ----------------------------

function getAnnoFiscaleCorrente(): array
{
    $db = getDB();
    $anno = $_SESSION['anno_fiscale'] ?? date('Y');
    $stmt = $db->prepare("SELECT * FROM anni_fiscali WHERE anno = ?");
    $stmt->execute([$anno]);
    $af = $stmt->fetch();
    if (!$af) {
        $stmt = $db->prepare("SELECT * FROM anni_fiscali ORDER BY anno DESC LIMIT 1");
        $stmt->execute();
        $af = $stmt->fetch();
    }
    return $af ?: ['id' => 0, 'anno' => date('Y')];
}

function getAllAnniFiscali(): array
{
    return getDB()->query("SELECT * FROM anni_fiscali ORDER BY anno DESC")->fetchAll();
}

// ----------------------------
// Saldi
// ----------------------------

function getSaldoCorrente(int $annoFiscaleId): array
{
    $db = getDB();
    $af = $db->prepare("SELECT * FROM anni_fiscali WHERE id = ?");
    $af->execute([$annoFiscaleId]);
    $anno = $af->fetch();
    if (!$anno)
        return [];

    $totali = $db->prepare("
        SELECT
            COALESCE(SUM(importo_cassa), 0)           AS tot_cassa,
            COALESCE(SUM(importo_qss), 0)             AS tot_qss,
            COALESCE(SUM(importo_banca_entrata), 0)   AS tot_banca_in,
            COALESCE(SUM(importo_banca_uscita), 0)    AS tot_banca_out,
            COALESCE(SUM(importo_paypal_entrata), 0)  AS tot_paypal_in,
            COALESCE(SUM(importo_paypal_uscita), 0)   AS tot_paypal_out,
            COALESCE(SUM(importo_credito), 0)         AS tot_crediti,
            COALESCE(SUM(importo_banca_entrata + importo_qss + importo_paypal_entrata + GREATEST(importo_cassa, 0)), 0) AS totale_entrate,
            COALESCE(SUM(importo_banca_uscita + importo_paypal_uscita + ABS(LEAST(importo_cassa, 0))), 0) AS totale_uscite
        FROM movimenti
        WHERE anno_fiscale_id = ? AND stato != 'annullato'
    ");
    $totali->execute([$annoFiscaleId]);
    $t = $totali->fetch();

    return [
        'cassa' => $anno['saldo_iniziale_cassa'] + $t['tot_cassa'],
        'banca' => $anno['saldo_iniziale_banca'] + ($t['tot_banca_in'] - $t['tot_banca_out']),
        'paypal' => $anno['saldo_iniziale_paypal'] + ($t['tot_paypal_in'] - $t['tot_paypal_out']),
        'qss' => $anno['saldo_iniziale_qss'] + $t['tot_qss'],
        'scuola' => $anno['saldo_iniziale_scuola'],
        'crediti' => $anno['saldo_iniziale_crediti'] + $t['tot_crediti'],
        'totale' => $anno['saldo_iniziale_cassa'] + $t['tot_cassa']
            + $anno['saldo_iniziale_banca'] + ($t['tot_banca_in'] - $t['tot_banca_out'])
            + $anno['saldo_iniziale_paypal'] + ($t['tot_paypal_in'] - $t['tot_paypal_out'])
            + $anno['saldo_iniziale_qss'] + $t['tot_qss'],
        'totale_entrate' => $t['totale_entrate'],
        'totale_uscite' => $t['totale_uscite'],
    ];
}

// ----------------------------
// Categorie Movimento
// ----------------------------

function getCategorieMovimento(?string $tipo = null): array
{
    $db = getDB();
    if ($tipo) {
        $stmt = $db->prepare("SELECT * FROM categorie_movimento WHERE tipo = ? AND attiva = 1 ORDER BY ordinamento");
        $stmt->execute([$tipo]);
    } else {
        $stmt = $db->query("SELECT * FROM categorie_movimento WHERE attiva = 1 ORDER BY tipo, ordinamento");
    }
    return $stmt->fetchAll();
}

// ----------------------------
// Movimenti
// ----------------------------

function getMovimenti(int $annoId, array $filtri = [], int $limit = 50, int $offset = 0): array
{
    $db = getDB();
    $where = ["m.anno_fiscale_id = :anno"];
    $params = [':anno' => $annoId];

    if (!empty($filtri['data_da'])) {
        $where[] = "m.data_movimento >= :data_da";
        $params[':data_da'] = $filtri['data_da'];
    }
    if (!empty($filtri['data_a'])) {
        $where[] = "m.data_movimento <= :data_a";
        $params[':data_a'] = $filtri['data_a'];
    }
    if (!empty($filtri['categoria_id'])) {
        $where[] = "m.categoria_id = :cat";
        $params[':cat'] = $filtri['categoria_id'];
    }
    if (!empty($filtri['socio_id'])) {
        $where[] = "m.socio_id = :socio";
        $params[':socio'] = $filtri['socio_id'];
    }
    if (!empty($filtri['cerca'])) {
        $where[] = "(m.intestazione LIKE :cerca OR m.note LIKE :cerca)";
        $params[':cerca'] = '%' . $filtri['cerca'] . '%';
    }
    if (!empty($filtri['stato'])) {
        $where[] = "m.stato = :stato";
        $params[':stato'] = $filtri['stato'];
    }

    $sql = "
        SELECT m.*, c.nome AS categoria_nome, c.tipo AS categoria_tipo, c.colore AS categoria_colore,
               s.nome AS socio_nome, s.cognome AS socio_cognome
        FROM movimenti m
        LEFT JOIN categorie_movimento c ON m.categoria_id = c.id
        LEFT JOIN soci s ON m.socio_id = s.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY m.data_movimento DESC, m.id DESC
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $db->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function countMovimenti(int $annoId, array $filtri = []): int
{
    $db = getDB();
    $where = ["m.anno_fiscale_id = :anno"];
    $params = [':anno' => $annoId];
    if (!empty($filtri['cerca'])) {
        $where[] = "(m.intestazione LIKE :cerca OR m.note LIKE :cerca)";
        $params[':cerca'] = '%' . $filtri['cerca'] . '%';
    }
    $sql = "SELECT COUNT(*) FROM movimenti m WHERE " . implode(' AND ', $where);
    $stmt = $db->prepare($sql);
    foreach ($params as $k => $v)
        $stmt->bindValue($k, $v);
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

// ----------------------------
// Soci
// ----------------------------

function getSoci(bool $soloAttivi = true): array
{
    $db = getDB();
    if ($soloAttivi) {
        return $db->query("SELECT * FROM soci WHERE attivo = 1 ORDER BY cognome, nome")->fetchAll();
    }
    return $db->query("SELECT * FROM soci ORDER BY cognome, nome")->fetchAll();
}

// ----------------------------
// Messaggi flash
// ----------------------------

function setFlash(string $tipo, string $msg): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'msg' => $msg];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function renderFlash(): void
{
    $f = getFlash();
    if ($f) {
        $cls = 'alert-info';
        if ($f['tipo'] === 'success') {
            $cls = 'alert-success';
        } elseif ($f['tipo'] === 'error' || $f['tipo'] === 'danger') {
            $cls = 'alert-danger';
        } elseif ($f['tipo'] === 'warning') {
            $cls = 'alert-warning';
        }
        echo '<div class="alert ' . $cls . ' alert-dismissible fade show" role="alert">'
            . esc($f['msg'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}
