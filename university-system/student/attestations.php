<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$uid = (int) current_user()['id'];

if (isset($_POST['submit_attestation'])) {
    $typeId = (int) post('attestation_type_id');
    $purpose = post('purpose');
    $language = post('language', 'English');
    $delivery = post('delivery_method', 'Digital Copy');
    $copies = max(1, min(10, (int) post('copies', '1')));
    $isUrgent = isset($_POST['is_urgent']) ? 1 : 0;
    $requestNote = post('request_note');

    $allowedLanguages = ['English', 'Arabic', 'Bilingual'];
    $allowedDelivery = ['Digital Copy', 'Printed Copy', 'Digital + Printed'];

    $stmt = $conn->prepare('SELECT id, label, fee, processing_days FROM attestation_types WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->bind_param('i', $typeId);
    $stmt->execute();
    $type = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    if (!$type) {
        set_flash('error', 'Please choose a valid attestation type.');
    } elseif ($purpose === '') {
        set_flash('error', 'Please enter the purpose of the attestation request.');
    } elseif (!in_array($language, $allowedLanguages, true) || !in_array($delivery, $allowedDelivery, true)) {
        set_flash('error', 'Please select valid request options.');
    } else {
        $fee = (float) $type['fee'];
        $estimatedDays = (int) $type['processing_days'];

        $stmt = $conn->prepare('INSERT INTO attestations (student_user_id, attestation_type_id, purpose, language, delivery_method, copies, is_urgent, request_note, fee_amount, estimated_days, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")');
        $stmt->bind_param('iisssiisdi', $uid, $typeId, $purpose, $language, $delivery, $copies, $isUrgent, $requestNote, $fee, $estimatedDays);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        log_action($conn, $uid, 'Submitted attestation request', 'attestations', $newId);
        set_flash('success', 'Your attestation request has been submitted to the registrar.');
    }

    redirect_to('student/attestations.php');
}

$types = db_all($conn, 'SELECT * FROM attestation_types WHERE is_active = 1 ORDER BY label');
$stats = [
    'Available Types' => count($types),
    'My Requests' => db_one($conn, "SELECT COUNT(*) AS total FROM attestations WHERE student_user_id = {$uid}")['total'] ?? 0,
    'Pending / Review' => db_one($conn, "SELECT COUNT(*) AS total FROM attestations WHERE student_user_id = {$uid} AND status IN ('pending','under_review')")['total'] ?? 0,
    'Issued' => db_one($conn, "SELECT COUNT(*) AS total FROM attestations WHERE student_user_id = {$uid} AND status = 'issued'")['total'] ?? 0,
];

$requests = db_all($conn, "SELECT attestations.*, attestation_types.label AS type_label, attestation_types.description AS type_description,
    processors.full_name AS processor_name
    FROM attestations
    JOIN attestation_types ON attestation_types.id = attestations.attestation_type_id
    LEFT JOIN users AS processors ON processors.id = attestations.processed_by
    WHERE attestations.student_user_id = {$uid}
    ORDER BY attestations.created_at DESC, attestations.id DESC");

$pageTitle = 'My Attestations';
include __DIR__ . '/../includes/header.php';
?>
<div class="hero-strip">
    Submit official attestation requests the same way many universities handle student services: choose the attestation type, language, delivery method, and purpose, then track the registrar status from one page.
</div>

<div class="grid grid-4">
    <?php foreach ($stats as $label => $value): ?>
        <section class="card stat-card"><div class="label"><?= e($label) ?></div><div class="value"><?= e($value) ?></div><div class="muted">Live attestation service snapshot</div></section>
    <?php endforeach; ?>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <section class="card">
        <h3>Submit a new attestation request</h3>
        <form method="post" class="grid">
            <div class="form-grid">
                <div class="form-group">
                    <label>Attestation type</label>
                    <select name="attestation_type_id" required>
                        <option value="">Select attestation type</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= e($type['id']) ?>"><?= e($type['label']) ?> — <?= e(money($type['fee'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Purpose</label>
                    <input name="purpose" required placeholder="Visa, scholarship, transfer, employer, embassy...">
                </div>
                <div class="form-group">
                    <label>Language</label>
                    <select name="language">
                        <option value="English">English</option>
                        <option value="Arabic">Arabic</option>
                        <option value="Bilingual">Bilingual</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Delivery method</label>
                    <select name="delivery_method">
                        <option value="Digital Copy">Digital Copy</option>
                        <option value="Printed Copy">Printed Copy</option>
                        <option value="Digital + Printed">Digital + Printed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Copies</label>
                    <input type="number" min="1" max="10" name="copies" value="1" required>
                </div>
                <div class="form-group">
                    <label>Additional note</label>
                    <input name="request_note" placeholder="Any special information for the registrar">
                </div>
            </div>
            <label class="check-row">
                <input type="checkbox" name="is_urgent" value="1">
                <span>Mark as urgent request</span>
            </label>
            <div class="actions">
                <button class="btn btn-primary" name="submit_attestation">Submit request</button>
                <a class="btn btn-outline" href="<?= e(base_url('student/dashboard.php')) ?>">Back to dashboard</a>
            </div>
        </form>
    </section>

    <section class="card">
        <h3>Available attestation types</h3>
        <div class="kpi-list">
            <?php foreach ($types as $type): ?>
                <div class="kpi-row">
                    <div>
                        <strong><?= e($type['label']) ?></strong>
                        <div class="small muted"><?= e($type['description']) ?></div>
                    </div>
                    <div class="small muted">
                        <?= e(money($type['fee'])) ?><br>
                        <?= e($type['processing_days']) ?> day(s)
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="card table-wrap" style="margin-top:18px;">
    <div class="flex space-between">
        <h3>My attestation request history</h3>
        <input placeholder="Filter requests" data-filter-target="studentAttestationTable">
    </div>
    <div id="studentAttestationTable">
        <table>
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Requested</th>
                    <th>Request details</th>
                    <th>Fee</th>
                    <th>Status</th>
                    <th>Registrar update</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $row): ?>
                    <tr>
                        <td><?= e($row['reference_code'] ?: 'Pending assignment') ?></td>
                        <td><?= e($row['type_label']) ?><div class="small muted"><?= e($row['type_description']) ?></div></td>
                        <td><?= e($row['created_at']) ?><div class="small muted"><?= e($row['language']) ?> · <?= e($row['delivery_method']) ?></div></td>
                        <td>
                            <?= e($row['purpose']) ?>
                            <div class="small muted">Copies: <?= e($row['copies']) ?><?= $row['is_urgent'] ? ' · Urgent' : '' ?></div>
                            <?php if (!empty($row['request_note'])): ?><div class="small muted"><?= e($row['request_note']) ?></div><?php endif; ?>
                        </td>
                        <td><?= e(money($row['fee_amount'])) ?><div class="small muted"><?= e($row['estimated_days']) ?> day(s)</div></td>
                        <td><span class="pill <?= e(attestation_status_badge($row['status'])) ?>"><?= e(attestation_status_label($row['status'])) ?></span></td>
                        <td>
                            <?= e($row['registrar_note'] ?: 'No registrar update yet.') ?>
                            <div class="small muted">
                                <?= e($row['processor_name'] ?: 'Registrar office') ?>
                                <?php if (!empty($row['issued_at'])): ?> · Issued <?= e($row['issued_at']) ?><?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$requests): ?>
                    <tr><td colspan="7" class="empty">You have not submitted any attestation requests yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
