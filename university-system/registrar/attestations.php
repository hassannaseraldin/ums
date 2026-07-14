<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['registrar']);

$validStatuses = ['pending', 'under_review', 'approved', 'rejected', 'issued'];

if (isset($_POST['update_attestation'])) {
    $id = (int) post('attestation_id');
    $status = post('status');
    $registrarNote = post('registrar_note');
    $referenceCode = strtoupper(post('reference_code'));
    $processorId = (int) current_user()['id'];

    $stmt = $conn->prepare('SELECT * FROM attestations WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    if (!$existing) {
        set_flash('error', 'The selected attestation request could not be found.');
    } elseif (!in_array($status, $validStatuses, true)) {
        set_flash('error', 'Please choose a valid attestation status.');
    } else {
        if ($referenceCode === '' && in_array($status, ['approved', 'issued'], true)) {
            $referenceCode = $existing['reference_code'] ?: generate_attestation_reference();
        } elseif ($referenceCode === '') {
            $referenceCode = $existing['reference_code'] ?: null;
        }

        if ($status === 'issued') {
            $issuedAt = $existing['issued_at'] ?: date('Y-m-d H:i:s');
            $stmt = $conn->prepare('UPDATE attestations SET status = ?, registrar_note = ?, reference_code = ?, processed_by = ?, issued_at = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmt->bind_param('sssisi', $status, $registrarNote, $referenceCode, $processorId, $issuedAt, $id);
        } else {
            $stmt = $conn->prepare('UPDATE attestations SET status = ?, registrar_note = ?, reference_code = ?, processed_by = ?, issued_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmt->bind_param('sssii', $status, $registrarNote, $referenceCode, $processorId, $id);
        }

        $stmt->execute();
        $stmt->close();

        log_action($conn, $processorId, 'Updated attestation request', 'attestations', $id);
        set_flash('success', 'Attestation request updated successfully.');
    }

    redirect_to('registrar/attestations.php?edit=' . $id);
}

$statusFilter = get('status');
if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = '';
}

$where = $statusFilter ? "WHERE attestations.status = '" . $conn->real_escape_string($statusFilter) . "'" : '';

$stats = [
    'Pending' => db_one($conn, "SELECT COUNT(*) AS total FROM attestations WHERE status = 'pending'")['total'] ?? 0,
    'Under Review' => db_one($conn, "SELECT COUNT(*) AS total FROM attestations WHERE status = 'under_review'")['total'] ?? 0,
    'Approved' => db_one($conn, "SELECT COUNT(*) AS total FROM attestations WHERE status = 'approved'")['total'] ?? 0,
    'Issued' => db_one($conn, "SELECT COUNT(*) AS total FROM attestations WHERE status = 'issued'")['total'] ?? 0,
];

$rows = db_all($conn, "SELECT attestations.*, students.full_name AS student_name, students.email AS student_email,
    attestation_types.label AS type_label, processors.full_name AS processor_name
    FROM attestations
    JOIN users AS students ON students.id = attestations.student_user_id
    JOIN attestation_types ON attestation_types.id = attestations.attestation_type_id
    LEFT JOIN users AS processors ON processors.id = attestations.processed_by
    {$where}
    ORDER BY FIELD(attestations.status, 'pending', 'under_review', 'approved', 'issued', 'rejected'), attestations.created_at DESC, attestations.id DESC");

$editingId = (int) get('edit', '0');
$editing = null;
if ($editingId > 0) {
    $stmt = $conn->prepare("SELECT attestations.*, students.full_name AS student_name, students.email AS student_email,
        attestation_types.label AS type_label, attestation_types.description AS type_description
        FROM attestations
        JOIN users AS students ON students.id = attestations.student_user_id
        JOIN attestation_types ON attestation_types.id = attestations.attestation_type_id
        WHERE attestations.id = ? LIMIT 1");
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $editing = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
} elseif ($rows) {
    $editingId = (int) $rows[0]['id'];
    $stmt = $conn->prepare("SELECT attestations.*, students.full_name AS student_name, students.email AS student_email,
        attestation_types.label AS type_label, attestation_types.description AS type_description
        FROM attestations
        JOIN users AS students ON students.id = attestations.student_user_id
        JOIN attestation_types ON attestation_types.id = attestations.attestation_type_id
        WHERE attestations.id = ? LIMIT 1");
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $editing = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
}

$pageTitle = 'Attestation Requests';
include __DIR__ . '/../includes/header.php';
?>
<div class="hero-strip">
    Review student attestation requests, assign reference numbers, and move each request through the university-style workflow from pending to issued.
</div>

<div class="grid grid-4">
    <?php foreach ($stats as $label => $value): ?>
        <section class="card stat-card"><div class="label"><?= e($label) ?></div><div class="value"><?= e($value) ?></div><div class="muted">Registrar attestation queue</div></section>
    <?php endforeach; ?>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <section class="card">
        <div class="flex space-between">
            <h3>Queue filters</h3>
            <a class="btn btn-outline btn-sm" href="<?= e(base_url('registrar/attestations.php')) ?>">Clear filter</a>
        </div>
        <div class="actions">
            <a class="btn <?= $statusFilter === '' ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('registrar/attestations.php')) ?>">All</a>
            <?php foreach ($validStatuses as $status): ?>
                <a class="btn <?= $statusFilter === $status ? 'btn-primary' : 'btn-outline' ?>" href="<?= e(base_url('registrar/attestations.php?status=' . urlencode($status))) ?>"><?= e(attestation_status_label($status)) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="kpi-list" style="margin-top:18px;">
            <div class="kpi-row"><span>Total requests in view</span><strong><?= e(count($rows)) ?></strong></div>
            <div class="kpi-row"><span>Service handled by</span><strong>Registrar Office</strong></div>
            <div class="kpi-row"><span>Workflow</span><strong>Pending → Review → Approved/Rejected → Issued</strong></div>
        </div>
    </section>

    <section class="card">
        <?php if ($editing): ?>
            <h3>Manage selected request</h3>
            <div class="kpi-list" style="margin-bottom:16px;">
                <div class="kpi-row"><div><strong><?= e($editing['student_name']) ?></strong><div class="small muted"><?= e($editing['student_email']) ?></div></div><span class="pill <?= e(attestation_status_badge($editing['status'])) ?>"><?= e(attestation_status_label($editing['status'])) ?></span></div>
                <div class="kpi-row"><span>Type</span><strong><?= e($editing['type_label']) ?></strong></div>
                <div class="kpi-row"><span>Purpose</span><strong><?= e($editing['purpose']) ?></strong></div>
                <div class="kpi-row"><span>Request options</span><strong><?= e($editing['language']) ?> · <?= e($editing['delivery_method']) ?> · <?= e($editing['copies']) ?> copies<?= $editing['is_urgent'] ? ' · Urgent' : '' ?></strong></div>
                <div class="kpi-row"><span>Fee / ETA</span><strong><?= e(money($editing['fee_amount'])) ?> · <?= e($editing['estimated_days']) ?> day(s)</strong></div>
            </div>
            <?php if (!empty($editing['request_note'])): ?>
                <div class="hero-strip" style="margin-bottom:16px;"><?= e($editing['request_note']) ?></div>
            <?php endif; ?>
            <form method="post" class="grid">
                <input type="hidden" name="attestation_id" value="<?= e($editing['id']) ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <?php foreach ($validStatuses as $status): ?>
                                <option value="<?= e($status) ?>" <?= $editing['status'] === $status ? 'selected' : '' ?>><?= e(attestation_status_label($status)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Reference code</label>
                        <input name="reference_code" value="<?= e($editing['reference_code']) ?>" placeholder="Filled on approval or issue">
                    </div>
                </div>
                <div class="form-group">
                    <label>Registrar note</label>
                    <textarea name="registrar_note" placeholder="Add internal or student-facing notes"><?= e($editing['registrar_note']) ?></textarea>
                </div>
                <div class="actions">
                    <button class="btn btn-primary" name="update_attestation">Save update</button>
                    <a class="btn btn-outline" href="<?= e(base_url('registrar/attestations.php')) ?>">Reset selection</a>
                </div>
            </form>
        <?php else: ?>
            <h3>No requests available</h3>
            <div class="empty">There are no attestation requests matching the current filter.</div>
        <?php endif; ?>
    </section>
</div>

<section class="card table-wrap" style="margin-top:18px;">
    <div class="flex space-between">
        <h3>Attestation request list</h3>
        <input placeholder="Filter request list" data-filter-target="registrarAttestationTable">
    </div>
    <div id="registrarAttestationTable">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Type</th>
                    <th>Requested</th>
                    <th>Copies / Delivery</th>
                    <th>Fee</th>
                    <th>Status</th>
                    <th>Last handled by</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['student_name']) ?><div class="small muted"><?= e($row['student_email']) ?></div></td>
                        <td><?= e($row['type_label']) ?><div class="small muted"><?= e($row['purpose']) ?></div></td>
                        <td><?= e($row['created_at']) ?><div class="small muted"><?= e($row['reference_code'] ?: 'No reference yet') ?></div></td>
                        <td><?= e($row['copies']) ?> copies<div class="small muted"><?= e($row['delivery_method']) ?> · <?= e($row['language']) ?><?= $row['is_urgent'] ? ' · Urgent' : '' ?></div></td>
                        <td><?= e(money($row['fee_amount'])) ?></td>
                        <td><span class="pill <?= e(attestation_status_badge($row['status'])) ?>"><?= e(attestation_status_label($row['status'])) ?></span></td>
                        <td><?= e($row['processor_name'] ?: 'Not assigned yet') ?><div class="small muted"><?= !empty($row['issued_at']) ? 'Issued ' . e($row['issued_at']) : 'Awaiting final issue' ?></div></td>
                        <td><a class="btn btn-outline btn-sm" href="<?= e(base_url('registrar/attestations.php?edit=' . $row['id'] . ($statusFilter ? '&status=' . urlencode($statusFilter) : ''))) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="8" class="empty">No attestation requests found for the selected filter.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
