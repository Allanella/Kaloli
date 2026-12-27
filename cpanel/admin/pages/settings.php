<?php
declare(strict_types=1);
require_roles(['headteacher']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach ($_POST['settings'] ?? [] as $key => $value) {
        $stmt->execute([(string) $key, trim((string) $value)]);
    }
    audit('settings_update');
    flash('success', 'Website settings saved on this server.');
    redirect('index.php?r=settings');
}

$keys = ['school_name','short_name','motto','vision','mission','phone','alternative_phone','email','whatsapp','location','admissions_banner','founded'];
admin_header('Website settings');
?>
<div class="panel">
  <form method="post" class="grid-2">
    <?= csrf_field() ?>
    <?php foreach ($keys as $key): ?>
      <div>
        <label><?= e(ucwords(str_replace('_', ' ', $key))) ?></label>
        <input name="settings[<?= e($key) ?>]" value="<?= e(setting($key)) ?>">
      </div>
    <?php endforeach; ?>
    <div><button type="submit">Save settings</button></div>
  </form>
</div>
<?php admin_footer(); ?>
