<?php
require_once 'includes/db.php';
$school = getSetting($pdo, 'school_name', 'Granby Colleges');
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($school) ?> – School ID Request System</title>
<meta name="description" content="Fast, secure, and fully automated School ID Request Portal for <?= htmlspecialchars($school) ?> students.">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="public-navbar">
  <div class="container d-flex justify-content-between align-items-center">
    <a href="index.php" class="text-decoration-none d-flex align-items-center gap-2">
      <span style="font-size:26px">🎓</span>
      <div>
        <div class="fw-black" style="font-size:16px;color:var(--gc-blue);line-height:1.1"><?= htmlspecialchars($school) ?></div>
        <div class="text-muted" style="font-size:10px;letter-spacing:1.2px;text-transform:uppercase">ID Request System</div>
      </div>
    </a>
    <div class="d-flex align-items-center gap-2">
      <a href="track.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-search me-1"></i>Track</a>
      <a href="request.php" class="btn btn-sm btn-gc-primary"><i class="bi bi-plus-circle me-1"></i>Request ID</a>
      <!--<a href="login.php" class="btn btn-sm btn-outline-primary"><i class="bi bi-shield-lock me-1"></i>Staff</a> -->
      <button class="dark-toggle" onclick="toggleDark()" title="Toggle Dark Mode"><i class="bi bi-moon-fill"></i></button>
    </div>
  </div>
</nav>

<!-- Hero -->
<section class="hero-section">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-6 fade-up">
        <div class="hero-badge"><i class="bi bi-shield-check-fill"></i> Secure & Automated</div>
        <h1 class="hero-title mb-3">Your Digital <span>School ID</span> Portal</h1>
        <p class="text-muted fs-6 mb-4" style="max-width:520px;line-height:1.75">
          Submit your ID request online, track real-time progress, and claim your ID fast.
          Fully automated from submission to release — no manual follow-ups needed.
        </p>
        <div class="d-flex gap-3 flex-wrap">
          <a href="request.php" class="btn btn-gc-primary btn-lg px-4">
            <i class="bi bi-clipboard-plus me-2"></i>Request My ID
          </a>
          <a href="track.php" class="btn btn-outline-primary btn-lg px-4">
            <i class="bi bi-search me-2"></i>Track Status
          </a>
        </div>
      </div>
      <div class="col-lg-6 mt-4 mt-lg-0 fade-up fade-up-2">
        <div class="row g-3">
          <?php
          $types = [
            ['📄','Normal Request','Free · Direct to Admin',    'success','No fee required. Goes directly to Admin for approval.'],
            ['🎓','Scholar Request','Free · Priority processing', 'primary','Higher processing priority. Free for scholars.'],
            ['⚡','Rush Request',   '₱250 · Fastest track',     'danger', 'Express processing. Requires cashier payment first.'],
            ['🔍','Lost ID',        '₱300 · Affidavit needed',  'warning','Replacement ID. Requires Affidavit of Loss and payment.'],
          ];
          foreach ($types as [$icon,$title,$sub,$color,$desc]):
          ?>
          <div class="col-6">
            <div class="card glass-card p-3 h-100" style="border-top:3px solid var(--bs-<?= $color ?>)">
              <div style="font-size:26px;margin-bottom:8px"><?= $icon ?></div>
              <div class="fw-bold" style="font-size:14px"><?= $title ?></div>
              <div class="badge bg-<?= $color ?> <?= $color === 'warning' ? 'text-dark' : '' ?> mt-1 mb-2" style="font-size:10px"><?= $sub ?></div>
              <p class="text-muted" style="font-size:12px;margin:0"><?= $desc ?></p>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="py-5 bg-body-secondary">
  <div class="container">
    <div class="text-center mb-5 fade-up">
      <h2 class="fw-black" style="color:var(--gc-blue)">How It Works</h2>
      <p class="text-muted">Simple, fast, and fully automated from start to finish</p>
    </div>
    <div class="row g-3 justify-content-center">
      <?php
      $steps = [
        ['bi-clipboard-plus','Submit Request','Fill the form, upload photo & draw your signature.'],
        ['bi-qr-code','Get Reference Number','System auto-generates your Student ID & Reference Number.'],
        ['bi-cash-coin','Payment (if needed)','Rush/Lost require cashier payment confirmation.'],
        ['bi-person-check','Admin Approval','Admin reviews documents and approves your request.'],
        ['bi-printer','ID Printing','ID is printed in batch for quality and speed.'],
        ['bi-bag-check','Claim Your ID','Get notified and collect your ID at the school office.'],
      ];
      foreach ($steps as $i => [$icon,$title,$desc]):
      ?>
      <div class="col-sm-6 col-md-4 col-lg-2 fade-up" style="animation-delay:<?= $i * 0.07 ?>s">
        <div class="card glass-card text-center p-3 h-100">
          <div class="stat-icon mx-auto mb-2" style="background:rgba(11,61,145,.08);color:var(--gc-blue)">
            <i class="bi <?= $icon ?> fs-4"></i>
          </div>
          <div class="text-muted" style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px">Step <?= $i+1 ?></div>
          <div class="fw-bold mt-1" style="font-size:13px;color:var(--gc-blue)"><?= $title ?></div>
          <p class="text-muted mt-1 mb-0" style="font-size:11.5px;line-height:1.55"><?= $desc ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Status Quick Lookup -->
<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6">
        <div class="card glass-card p-4 fade-up">
          <h3 class="fw-bold mb-2 text-center" style="color:var(--gc-blue)">
            <i class="bi bi-search me-2"></i>Quick Status Check
          </h3>
          <p class="text-muted text-center small mb-4">Enter your Reference Number to check your ID status</p>
          <form action="track.php" method="GET" class="d-flex gap-2">
            <input type="text" name="ref" class="form-control" placeholder="RID-2026-0001" required>
            <button type="submit" class="btn btn-gc-primary px-4 fw-bold">Check</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<footer class="py-4 border-top">
  <div class="container text-center text-muted" style="font-size:12px">
    © <?= date('Y') ?> <?= htmlspecialchars($school) ?> — School ID Management System v3.0
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
