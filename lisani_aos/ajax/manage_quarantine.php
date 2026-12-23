<?php
// lisani_aos/ajax/manage_quarantine.php
// Quarantine Stock: qty pulled out of Remaining Primary Qty right after
// goods arrive (incoming_date), kept physically in the warehouse but not
// available for sale. logistics.remaining_primary_qty is the authoritative
// "available for sale" figure (same column everything else already reads),
// so every action here adjusts it directly in the SAME transaction as the
// logistic_quarantine_entries row change -- never computed on the fly from
// a separate total.
//
// GET  action=list&logistic_id=..                                            -> no reverify
// POST action=add    (logistic_id, qty, quarantine_date, status, notes)      -> no reverify
// POST action=update (id, logistic_id, qty, quarantine_date, status, notes)  -> reverify-gated
// POST action=delete (id, logistic_id)                                       -> reverify-gated
//
// `status` is 'in_storage' (default -- still physically on the shelf, just
// segregated) or 'taken_out' (never actually sits in storage at all, e.g.
// seized by customs/karantina on arrival -- added 22 Des 2026, see
// migration_quarantine.sql). Chosen once at creation, but still editable
// afterwards via action=update (user decision, 22 Des 2026). It changes
// what the entry counts toward elsewhere (list_logistics.php's "Actual
// Remaining Qty on Storage", storage_cost_helper.php's derived batch) but
// NOT what it does here -- either status still subtracts the SAME qty from
// remaining_primary_qty, because either way the stock is not available for
// sale.
//
// Edit/Delete are reverify-gated the same way as Edit/Delete Logistic
// (aos_require_recent_reverify(), 120s window) per user decision, 22 Des
// 2026 -- both change a committed stock number. Add is NOT gated, same
// spirit as recording a normal pickup (no password either).
//
// On delete, any storage_cost_period_overrides row saved against this
// entry's derived 'quarantine' batch (see storage_cost_helper.php) is
// wiped too -- the batch itself is never stored, it's derived live from
// this table every time get_storage_cost.php reads it, so once the row is
// gone the batch is gone and its saved period-start overrides would
// otherwise be orphaned forever.

ini_set('display_errors', '0'); // stray warning/notice would print before
ob_start();                     // the JSON below and break res.json() on
                                 // the frontend -- same guard as
                                 // list_logistics.php / get_storage_cost.php.

session_start();

function qz_json(array $payload): void
{
    $noise = ob_get_clean();
    if ($noise !== false && trim($noise) !== '') {
        error_log('manage_quarantine.php stray output: ' . $noise);
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function qz_fail(string $message): void { qz_json(['ok' => false, 'message' => $message]); }

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    qz_fail('Invalid session.');
}

require_once __DIR__ . '/../db_config.php'; // -> $lisani_conn

function qz_clean_number($raw)
{
    if ($raw === null) return null;
    $raw = str_replace(',', '', trim((string) $raw));
    if ($raw === '' || !is_numeric($raw)) return null;
    return (float) $raw;
}
// Trims a decimal's trailing zeros for a friendlier error message ("997"
// instead of "997.00", but "997.50" stays as-is).
function qz_fmt_num(float $n): string
{
    $s = number_format($n, 2, '.', '');
    $s = rtrim(rtrim($s, '0'), '.');
    return $s === '' ? '0' : $s;
}
function qz_clean_status($raw): string
{
    $s = trim((string) $raw);
    return $s === 'taken_out' ? 'taken_out' : 'in_storage'; // anything else (including empty/missing) defaults to in_storage
}

$action = trim($_GET['action'] ?? ($_POST['action'] ?? ''));

// ---------------------------------------------------------------- list ----
if ($action === 'list' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $logisticId = (int) ($_GET['logistic_id'] ?? 0);
    if ($logisticId <= 0) qz_fail('Product is missing.');

    $st = $lisani_conn->prepare('SELECT primary_unit_label, remaining_primary_qty FROM logistics WHERE id = ? LIMIT 1');
    $st->bind_param('i', $logisticId);
    $st->execute();
    $log = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$log) qz_fail('Product was not found.');

    $st = $lisani_conn->prepare(
        'SELECT id, qty_primary_package, quarantine_date, status, notes
         FROM logistic_quarantine_entries
         WHERE logistic_id = ?
         ORDER BY quarantine_date DESC, created_at DESC, id DESC'
    );
    $st->bind_param('i', $logisticId);
    $st->execute();
    $res = $st->get_result();
    $entries = [];
    $total = 0.0;
    while ($r = $res->fetch_assoc()) {
        $entries[] = [
            'id'                  => (int) $r['id'],
            'qty_primary_package' => (float) $r['qty_primary_package'],
            'quarantine_date'     => $r['quarantine_date'],
            'status'              => $r['status'],
            'notes'               => $r['notes'],
        ];
        // Total shown here is EVERY entry regardless of status -- both
        // 'in_storage' and 'taken_out' are equally "not available for
        // sale", which is all this total means (list_logistics.php keeps a
        // SEPARATE in_storage-only total for "Actual Remaining Qty on
        // Storage").
        $total += (float) $r['qty_primary_package'];
    }
    $st->close();

    qz_json(['ok' => true, 'data' => [
        'entries'               => $entries,
        'total_qty'             => round($total, 2),
        'unit_label'            => $log['primary_unit_label'],
        'remaining_primary_qty' => $log['remaining_primary_qty'] !== null ? (float) $log['remaining_primary_qty'] : null,
    ]]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    qz_fail('Invalid request.');
}

$logisticId = (int) ($_POST['logistic_id'] ?? 0);
if ($logisticId <= 0) qz_fail('Product is missing.');

// --------------------------------------------------------------- add -----
if ($action === 'add') {
    $qty    = qz_clean_number($_POST['qty'] ?? null);
    $date   = trim($_POST['quarantine_date'] ?? '');
    $status = qz_clean_status($_POST['status'] ?? null);
    $notes  = strtoupper(trim($_POST['notes'] ?? ''));
    if ($qty === null || $qty <= 0) qz_fail('Enter a quantity above zero.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) qz_fail('Date is required.');

    $lisani_conn->begin_transaction();
    try {
        $st = $lisani_conn->prepare('SELECT remaining_primary_qty FROM logistics WHERE id = ? FOR UPDATE');
        $st->bind_param('i', $logisticId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$row) { $lisani_conn->rollback(); qz_fail('Product was not found.'); }

        $remaining = $row['remaining_primary_qty'] !== null ? (float) $row['remaining_primary_qty'] : 0.0;
        if ($qty > $remaining + 0.0001) {
            $lisani_conn->rollback();
            qz_fail('Only ' . qz_fmt_num($remaining) . ' is available for quarantine.');
        }

        $userId      = (int) $_SESSION['user_id'];
        $notesOrNull = $notes !== '' ? $notes : null;

        $i = $lisani_conn->prepare(
            'INSERT INTO logistic_quarantine_entries (logistic_id, qty_primary_package, quarantine_date, status, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $i->bind_param('idsssi', $logisticId, $qty, $date, $status, $notesOrNull, $userId);
        $i->execute();
        $i->close();

        $u = $lisani_conn->prepare('UPDATE logistics SET remaining_primary_qty = remaining_primary_qty - ? WHERE id = ?');
        $u->bind_param('di', $qty, $logisticId);
        $u->execute();
        $u->close();

        $lisani_conn->commit();
        qz_json(['ok' => true]);
    } catch (Throwable $e) {
        $lisani_conn->rollback();
        error_log('manage_quarantine.php add: ' . $e->getMessage());
        qz_fail('Failed to add quarantine entry.');
    }
}

// Edit/Delete: reverify-gated, same pattern as Edit/Delete Logistic.
if (in_array($action, ['update', 'delete'], true)) {
    require_once __DIR__ . '/_require_reverify.php';
    aos_require_recent_reverify(); // exits with ['success' => false, ...] if the 120s window expired
}

// ------------------------------------------------------------ update ----
if ($action === 'update') {
    $entryId = (int) ($_POST['id'] ?? 0);
    $qty     = qz_clean_number($_POST['qty'] ?? null);
    $date    = trim($_POST['quarantine_date'] ?? '');
    $status  = qz_clean_status($_POST['status'] ?? null);
    $notes   = strtoupper(trim($_POST['notes'] ?? ''));
    if ($entryId <= 0) qz_fail('Quarantine entry is missing.');
    if ($qty === null || $qty <= 0) qz_fail('Enter a quantity above zero.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) qz_fail('Date is required.');

    $lisani_conn->begin_transaction();
    try {
        $st = $lisani_conn->prepare('SELECT remaining_primary_qty FROM logistics WHERE id = ? FOR UPDATE');
        $st->bind_param('i', $logisticId);
        $st->execute();
        $log = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$log) { $lisani_conn->rollback(); qz_fail('Product was not found.'); }

        $st = $lisani_conn->prepare(
            'SELECT qty_primary_package FROM logistic_quarantine_entries WHERE id = ? AND logistic_id = ? FOR UPDATE'
        );
        $st->bind_param('ii', $entryId, $logisticId);
        $st->execute();
        $entry = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$entry) { $lisani_conn->rollback(); qz_fail('Quarantine entry was not found.'); }

        // Restore this entry's own qty first, THEN validate the new qty
        // against that restored figure -- otherwise editing an entry's qty
        // without changing it would always fail the "only X available"
        // check (remaining_primary_qty already has the OLD qty subtracted).
        $oldQty = (float) $entry['qty_primary_package'];
        $remainingWithoutThis = ($log['remaining_primary_qty'] !== null ? (float) $log['remaining_primary_qty'] : 0.0) + $oldQty;
        if ($qty > $remainingWithoutThis + 0.0001) {
            $lisani_conn->rollback();
            qz_fail('Only ' . qz_fmt_num($remainingWithoutThis) . ' is available for quarantine.');
        }

        $notesOrNull = $notes !== '' ? $notes : null;
        $u = $lisani_conn->prepare(
            'UPDATE logistic_quarantine_entries SET qty_primary_package = ?, quarantine_date = ?, status = ?, notes = ? WHERE id = ?'
        );
        $u->bind_param('dsssi', $qty, $date, $status, $notesOrNull, $entryId);
        $u->execute();
        $u->close();

        $newRemaining = $remainingWithoutThis - $qty;
        $u2 = $lisani_conn->prepare('UPDATE logistics SET remaining_primary_qty = ? WHERE id = ?');
        $u2->bind_param('di', $newRemaining, $logisticId);
        $u2->execute();
        $u2->close();

        // If this entry went from 'in_storage' to 'taken_out' (or vice
        // versa), its derived Storage Cost batch either vanishes or
        // reappears (storage_cost_helper.php only derives a batch for
        // 'in_storage' entries) -- any saved period-start overrides for it
        // would otherwise be orphaned on a 'taken_out' switch, so wipe them
        // the same way action=delete does. Harmless no-op if nothing was
        // ever saved for this batch, or if status didn't actually change.
        if ($status === 'taken_out') {
            $do = $lisani_conn->prepare(
                "DELETE FROM storage_cost_period_overrides WHERE logistic_id = ? AND batch_type = 'quarantine' AND batch_ref_id = ?"
            );
            $do->bind_param('ii', $logisticId, $entryId);
            $do->execute();
            $do->close();
        }

        $lisani_conn->commit();
        qz_json(['ok' => true]);
    } catch (Throwable $e) {
        $lisani_conn->rollback();
        error_log('manage_quarantine.php update: ' . $e->getMessage());
        qz_fail('Failed to update quarantine entry.');
    }
}

// ------------------------------------------------------------ delete ----
if ($action === 'delete') {
    $entryId = (int) ($_POST['id'] ?? 0);
    if ($entryId <= 0) qz_fail('Quarantine entry is missing.');

    $lisani_conn->begin_transaction();
    try {
        $st = $lisani_conn->prepare(
            'SELECT qty_primary_package FROM logistic_quarantine_entries WHERE id = ? AND logistic_id = ? FOR UPDATE'
        );
        $st->bind_param('ii', $entryId, $logisticId);
        $st->execute();
        $entry = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$entry) { $lisani_conn->rollback(); qz_fail('Quarantine entry was not found.'); }

        $qty = (float) $entry['qty_primary_package'];

        $d = $lisani_conn->prepare('DELETE FROM logistic_quarantine_entries WHERE id = ?');
        $d->bind_param('i', $entryId);
        $d->execute();
        $d->close();

        $u = $lisani_conn->prepare('UPDATE logistics SET remaining_primary_qty = remaining_primary_qty + ? WHERE id = ?');
        $u->bind_param('di', $qty, $logisticId);
        $u->execute();
        $u->close();

        $do = $lisani_conn->prepare(
            "DELETE FROM storage_cost_period_overrides WHERE logistic_id = ? AND batch_type = 'quarantine' AND batch_ref_id = ?"
        );
        $do->bind_param('ii', $logisticId, $entryId);
        $do->execute();
        $do->close();

        $lisani_conn->commit();
        qz_json(['ok' => true]);
    } catch (Throwable $e) {
        $lisani_conn->rollback();
        error_log('manage_quarantine.php delete: ' . $e->getMessage());
        qz_fail('Failed to delete quarantine entry.');
    }
}

qz_fail('Unknown action.');
