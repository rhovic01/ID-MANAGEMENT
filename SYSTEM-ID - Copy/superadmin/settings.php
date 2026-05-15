<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = currentUser();
    foreach ($_POST as $key => $val) {
        if ($key === 'action') continue;
        $key = preg_replace('/[^a-z0-9_]/', '', $key);
        $val = trim($val);
        try {
            $pdo->prepare("UPDATE system_settings SET setting_value=? WHERE setting_key=?")
                ->execute([$val, $key]);
        } catch (Exception $e) {}
    }
    logActivity($pdo,$u['id'],$u['name'],$u['role'],'Updated System Settings','Settings');
    $msg = ['success','✅ System settings saved successfully.'];
}

$settings = $pdo->query("SELECT * FROM system_settings ORDER BY id")->fetchAll();
$sMap = array_column($settings, 'setting_value', 'setting_key');
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>System Settings – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('settings','Super Admin'); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:#7c3aed">Settings</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div><h1 class="page-title">⚙️ System Settings</h1>
    <div class="text-muted small">Configure school info, fees, and notification settings</div></div>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <?php if ($msg): ?>
  <div class="alert alert-<?= $msg[0] ?> d-flex align-items-center gap-2 mb-3" data-auto-dismiss>
    <i class="bi bi-check-circle-fill"></i><?= $msg[1] ?>
  </div>
  <?php endif; ?>

  <form method="POST">
  <div class="row g-4">

    <!-- School Info -->
    <div class="col-lg-6">
      <div class="card p-4 fade-up">
        <div class="section-title"><i class="bi bi-building me-2"></i>School Information</div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">School Name</label>
            <input type="text" name="school_name" class="form-control" value="<?= htmlspecialchars($sMap['school_name']??'') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">School Address</label>
            <textarea name="school_address" class="form-control" rows="2"><?= htmlspecialchars($sMap['school_address']??'') ?></textarea>
          </div>
          <div class="col-6">
            <label class="form-label">ID Prefix <small class="text-muted">(e.g. GC)</small></label>
            <input type="text" name="id_prefix" class="form-control" maxlength="10" value="<?= htmlspecialchars($sMap['id_prefix']??'GC') ?>">
          </div>
          <div class="col-6">
            <label class="form-label">Reference Prefix <small class="text-muted">(e.g. RID)</small></label>
            <input type="text" name="ref_prefix" class="form-control" maxlength="10" value="<?= htmlspecialchars($sMap['ref_prefix']??'RID') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Current School Year <small class="text-muted">(Global Printing SY)</small></label>
            <input type="text" name="current_school_year" class="form-control" placeholder="e.g. 2024-2025" value="<?= htmlspecialchars($sMap['current_school_year']??'2024-2025') ?>">
          </div>
        </div>
      </div>
    </div>

    <!-- Fees -->
    <div class="col-lg-6">
      <div class="card p-4 fade-up">
        <div class="section-title"><i class="bi bi-cash-coin me-2"></i>Fee Configuration</div>
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label">Rush Request Fee (₱)</label>
            <div class="input-group">
              <span class="input-group-text">₱</span>
              <input type="number" name="rush_fee" class="form-control" step="0.01" min="0"
                     value="<?= htmlspecialchars($sMap['rush_fee']??'250') ?>">
            </div>
          </div>
          <div class="col-6">
            <label class="form-label">Lost ID Fee (₱)</label>
            <div class="input-group">
              <span class="input-group-text">₱</span>
              <input type="number" name="lost_fee" class="form-control" step="0.01" min="0"
                     value="<?= htmlspecialchars($sMap['lost_fee']??'300') ?>">
            </div>
          </div>
          <div class="col-6">
            <label class="form-label">Max IDs per batch</label>
            <input type="number" name="batch_max_size" class="form-control" min="1" max="200" step="1"
                   value="<?= htmlspecialchars($sMap['batch_max_size'] ?? '40') ?>">
            <small class="text-muted">Applies to manual selection and auto-batch on the print queue page.</small>
          </div>
          <div class="col-12">
            <div class="alert alert-info small d-flex gap-2 mb-0">
              <i class="bi bi-info-circle-fill mt-1"></i>
              Fee changes apply to new requests only. Existing payments are not affected.
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Email / SMTP -->
    <div class="col-lg-6">
      <div class="card p-4 fade-up">
        <div class="section-title"><i class="bi bi-envelope me-2"></i>Email (SMTP) Configuration</div>
        <div class="row g-3">
          <div class="col-8">
            <label class="form-label">SMTP Host</label>
            <input type="text" name="smtp_host" class="form-control" placeholder="smtp.gmail.com"
                   value="<?= htmlspecialchars($sMap['smtp_host']??'') ?>">
          </div>
          <div class="col-4">
            <label class="form-label">SMTP Port</label>
            <input type="number" name="smtp_port" class="form-control" placeholder="587"
                   value="<?= htmlspecialchars($sMap['smtp_port']??'587') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">SMTP Username (Email)</label>
            <input type="email" name="smtp_user" class="form-control" placeholder="noreply@school.edu.ph"
                   value="<?= htmlspecialchars($sMap['smtp_user']??'') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">SMTP Password / App Password</label>
            <input type="password" name="smtp_pass" class="form-control" placeholder="Leave blank to keep current"
                   autocomplete="new-password">
            <small class="text-muted">For Gmail: use an App Password, not your main password.</small>
          </div>
        </div>
      </div>
    </div>

    <!-- SMS -->
    <div class="col-lg-6">
      <div class="card p-4 fade-up">
        <div class="section-title"><i class="bi bi-phone me-2"></i>SMS Configuration</div>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">SMS API Key</label>
            <input type="text" name="sms_api_key" class="form-control" placeholder="Your SMS gateway API key"
                   value="<?= htmlspecialchars($sMap['sms_api_key']??'') ?>">
            <small class="text-muted">Supports: Semaphore, Vonage, Twilio (configure in api/send_sms.php)</small>
          </div>
          <div class="col-12">
            <label class="form-label">SMS Sender Name</label>
            <input type="text" name="sms_sender" class="form-control" maxlength="11" placeholder="GCID"
                   value="<?= htmlspecialchars($sMap['sms_sender']??'GCID') ?>">
            <small class="text-muted">Maximum 11 characters, no spaces.</small>
          </div>
          <div class="col-12">
            <div class="alert alert-warning small d-flex gap-2 mb-0">
              <i class="bi bi-exclamation-triangle-fill mt-1"></i>
              Notifications are queued in the database. Configure your provider to dispatch them.
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="d-flex justify-content-end gap-2">
        <a href="dashboard.php" class="btn btn-outline-secondary px-4">Cancel</a>
        <button type="submit" class="btn btn-gc-primary px-5 fw-bold">
          <i class="bi bi-save me-2"></i>Save Settings
        </button>
      </div>
    </div>
  </div>
  </form>

</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
