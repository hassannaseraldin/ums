<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['system_administrator']);
if (isset($_POST['save_settings'])) {
    foreach (['site_name','maintenance_mode','support_email'] as $key) {
        $value = post($key);
        $stmt = $conn->prepare('UPDATE settings SET setting_value=? WHERE setting_key=?');
        $stmt->bind_param('ss', $value, $key);
        $stmt->execute();
        $stmt->close();
    }
    log_action($conn, current_user()['id'], 'Updated settings', 'settings', null);
    set_flash('success', 'Settings saved successfully.');
    redirect_to('admin/settings.php');
}
$settingsRaw = db_all($conn, 'SELECT * FROM settings');
$settings = [];
foreach ($settingsRaw as $row) { $settings[$row['setting_key']] = $row['setting_value']; }
$pageTitle = 'System Settings';
include __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h3>Global settings</h3>
    <form method="post" class="grid">
        <div class="form-grid">
            <div class="form-group"><label>Site name</label><input name="site_name" value="<?= e($settings['site_name'] ?? '') ?>"></div>
            <div class="form-group"><label>Support email</label><input name="support_email" value="<?= e($settings['support_email'] ?? '') ?>"></div>
            <div class="form-group"><label>Maintenance mode</label><select name="maintenance_mode"><option value="off" <?= (($settings['maintenance_mode'] ?? '')==='off')?'selected':'' ?>>Off</option><option value="on" <?= (($settings['maintenance_mode'] ?? '')==='on')?'selected':'' ?>>On</option></select></div>
        </div>
        <button class="btn btn-primary" name="save_settings" type="submit">Save settings</button>
    </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
