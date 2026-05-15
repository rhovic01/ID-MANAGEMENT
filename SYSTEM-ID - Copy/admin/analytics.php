<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin','Admin']);
require_once '../includes/db.php';
require_once '../includes/components.php';

// Analytics data
$data = [];

// Requests by type
$data['by_type'] = $pdo->query("SELECT request_type, COUNT(*) AS cnt FROM requests GROUP BY request_type")->fetchAll();

// Requests by status
$data['by_status'] = $pdo->query("SELECT status, COUNT(*) AS cnt FROM requests GROUP BY status ORDER BY cnt DESC")->fetchAll();

// Requests by course (top 8)
$data['by_course'] = $pdo->query("SELECT course, COUNT(*) AS cnt FROM requests GROUP BY course ORDER BY cnt DESC LIMIT 8")->fetchAll();

// Daily requests last 14 days
$data['daily'] = $pdo->query("SELECT DATE(submitted_at) AS day, COUNT(*) AS cnt FROM requests
    WHERE submitted_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
    GROUP BY DATE(submitted_at) ORDER BY day ASC")->fetchAll();

// Payment stats
$data['paid']   = $pdo->query("SELECT COUNT(*) FROM requests WHERE payment_status='Paid'")->fetchColumn();
$data['unpaid'] = $pdo->query("SELECT COUNT(*) FROM requests WHERE payment_status='Pending'")->fetchColumn();
$data['total_revenue'] = $pdo->query("SELECT SUM(amount) FROM payments")->fetchColumn();

// Staff activity (last 30 days)
$data['staff'] = $pdo->query("SELECT user_name, user_role, COUNT(*) AS cnt FROM activity_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY user_name, user_role ORDER BY cnt DESC LIMIT 10")->fetchAll();

// Monthly requests this year
$data['monthly'] = $pdo->query("SELECT MONTH(submitted_at) AS m, COUNT(*) AS cnt FROM requests
    WHERE YEAR(submitted_at)=YEAR(NOW()) GROUP BY m ORDER BY m")->fetchAll();

// Revenue Trend last 14 days
$data['revenue_trend'] = $pdo->query("SELECT DATE(payment_date) AS day, SUM(amount) AS total FROM payments
    WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
    GROUP BY DATE(payment_date) ORDER BY day ASC")->fetchAll();

// Type colors
$typeColors = ['Normal'=>'#198754','Scholar'=>'#0d6efd','Rush'=>'#dc3545','Lost'=>'#fd7e14'];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Analytics – Granby Colleges</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body>
<div id="sidebarOverlay" class="sidebar-overlay"></div>
<div class="layout-wrapper">
<?php renderSidebar('reports', $_SESSION['role']); ?>
<div class="main-content">
  <div class="topbar">
    <button class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
    <span class="fw-bold" style="color:var(--gc-blue)">Analytics</span>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div><h1 class="page-title">📊 System Analytics</h1>
    <div class="text-muted small">Overview of all ID request activities — current year</div></div>
    <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
  </div>

  <!-- Summary Stats -->
  <div class="row g-3 mb-4">
    <?php
    $total   = $pdo->query("SELECT COUNT(*) FROM requests")->fetchColumn();
    $claimed = $pdo->query("SELECT COUNT(*) FROM requests WHERE status='Claimed'")->fetchColumn();
    $pending = $pdo->query("SELECT COUNT(*) FROM requests WHERE status NOT IN ('Claimed','Rejected')")->fetchColumn();
    $rejected= $pdo->query("SELECT COUNT(*) FROM requests WHERE status='Rejected'")->fetchColumn();
    ?>
    <div class="col-6 col-md-3 fade-up fade-up-1"><?= statCard($total,'Total Requests','bi-clipboard-data','#0b3d91') ?></div>
    <div class="col-6 col-md-3 fade-up fade-up-2"><?= statCard($claimed,'Claimed','bi-bag-check-fill','#198754') ?></div>
    <div class="col-6 col-md-3 fade-up fade-up-3"><?= statCard($pending,'In Progress','bi-hourglass-split','#fd7e14') ?></div>
    <div class="col-6 col-md-3 fade-up fade-up-4"><?= statCard('₱'.number_format($data['total_revenue'],2),'Total Revenue','bi-cash-coin','#6f42c1') ?></div>
  </div>

  <div class="row g-4">

    <!-- Monthly Chart -->
    <div class="col-lg-6">
      <div class="card p-4 h-100 fade-up">
        <div class="fw-bold mb-3"><i class="bi bi-bar-chart-fill me-2" style="color:var(--gc-blue)"></i>Monthly Requests (<?= date('Y') ?>)</div>
        <canvas id="monthlyChart" height="150"></canvas>
      </div>
    </div>

    <!-- Revenue Trend Chart -->
    <div class="col-lg-6">
      <div class="card p-4 h-100 fade-up">
        <div class="fw-bold mb-3"><i class="bi bi-graph-up-arrow me-2" style="color:#198754"></i>Revenue Trend (Last 14d)</div>
        <canvas id="revenueTrendChart" height="150"></canvas>
      </div>
    </div>

    <!-- By Type -->
    <div class="col-lg-4">
      <div class="card p-4 fade-up">
        <div class="fw-bold mb-3"><i class="bi bi-pie-chart-fill me-2" style="color:var(--gc-blue)"></i>By Request Type</div>
        <canvas id="typeChart" height="200"></canvas>
        <div class="mt-3">
          <?php foreach ($data['by_type'] as $t): ?>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex align-items-center gap-2">
              <span style="width:12px;height:12px;border-radius:50%;background:<?= $typeColors[$t['request_type']] ?? '#aaa' ?>;display:inline-block"></span>
              <span style="font-size:13px"><?= $t['request_type'] ?></span>
            </div>
            <span class="fw-bold"><?= $t['cnt'] ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- By Course -->
    <div class="col-lg-6">
      <div class="card p-4 fade-up">
        <div class="fw-bold mb-3"><i class="bi bi-mortarboard-fill me-2" style="color:var(--gc-blue)"></i>Top Courses</div>
        <canvas id="courseChart" height="200"></canvas>
      </div>
    </div>

    <!-- By Status -->
    <div class="col-lg-6">
      <div class="card p-4 fade-up">
        <div class="fw-bold mb-3"><i class="bi bi-list-check me-2" style="color:var(--gc-blue)"></i>By Status</div>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Status</th><th>Count</th><th>%</th></tr></thead>
            <tbody>
            <?php foreach ($data['by_status'] as $s): $pct = $total ? round($s['cnt']/$total*100,1) : 0; ?>
            <tr>
              <td><?= statusBadge($s['status']) ?></td>
              <td class="fw-bold"><?= $s['cnt'] ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="progress flex-grow-1" style="height:6px">
                    <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--gc-blue)"></div>
                  </div>
                  <small class="text-muted"><?= $pct ?>%</small>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Staff Performance -->
    <div class="col-lg-6">
      <div class="card p-4 fade-up">
        <div class="fw-bold mb-3"><i class="bi bi-people-fill me-2" style="color:var(--gc-blue)"></i>Staff Activity (Last 30 Days)</div>
        <?php if ($data['staff']): ?>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Name</th><th>Role</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($data['staff'] as $st): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($st['user_name']) ?></td>
              <td><span class="badge bg-secondary"><?= htmlspecialchars($st['user_role']) ?></span></td>
              <td><span class="badge bg-primary"><?= $st['cnt'] ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
        <div class="text-center py-3 text-muted small">No activity data yet</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Payment Summary -->
    <div class="col-lg-6">
      <div class="card p-4 fade-up">
        <div class="fw-bold mb-3"><i class="bi bi-wallet2 me-2" style="color:var(--gc-blue)"></i>Payment Summary</div>
        <div class="row g-3">
          <div class="col-6">
            <div class="card p-3 text-center" style="border-top:3px solid #198754">
              <div class="fw-black fs-3 text-success"><?= $data['paid'] ?></div>
              <div class="text-muted small">Paid</div>
            </div>
          </div>
          <div class="col-6">
            <div class="card p-3 text-center" style="border-top:3px solid #fd7e14">
              <div class="fw-black fs-3" style="color:#fd7e14"><?= $data['unpaid'] ?></div>
              <div class="text-muted small">Pending</div>
            </div>
          </div>
          <div class="col-12">
            <div class="card p-3 text-center" style="border-top:3px solid #6f42c1">
              <div class="fw-black fs-2" style="color:#6f42c1">₱<?= number_format($data['total_revenue'] ?? 0,2) ?></div>
              <div class="text-muted small">Total Revenue Collected</div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
const isDark = () => document.documentElement.getAttribute('data-bs-theme') === 'dark';
const textColor = () => isDark() ? '#94a3b8' : '#64748b';
const gridColor = () => isDark() ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';

// Monthly Chart
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const monthlyData = <?= json_encode(array_column($data['monthly'],'cnt')) ?>;
const monthlyLabels = <?= json_encode(array_map(fn($r) => $months[$r['m']-1], $data['monthly'])) ?>;
new Chart(document.getElementById('monthlyChart'), {
  type:'bar',
  data:{
    labels:monthlyLabels,
    datasets:[{label:'Requests',data:monthlyData,
      backgroundColor:'rgba(11,61,145,0.75)',borderColor:'#0b3d91',borderRadius:6}]
  },
  options:{responsive:true,plugins:{legend:{display:false}},scales:{
    x:{grid:{color:gridColor()},ticks:{color:textColor()}},
    y:{grid:{color:gridColor()},ticks:{color:textColor(),precision:0}}
  }}
});

// Type Pie Chart
new Chart(document.getElementById('typeChart'), {
  type:'bar',
  data:{
    labels:<?= json_encode(array_column($data['by_type'],'request_type')) ?>,
    datasets:[{data:<?= json_encode(array_column($data['by_type'],'cnt')) ?>,
      backgroundColor:['#198754','#0d6efd','#dc3545','#fd7e14'],borderRadius:4}]
  },
  options:{responsive:true,plugins:{legend:{display:false}}}
});

// Course Bar Chart
new Chart(document.getElementById('courseChart'), {
  type:'bar',
  data:{
    labels:<?= json_encode(array_map(fn($c) => substr(str_replace('Bachelor of Science in ','BS ',str_replace('Bachelor in ','',$c['course'])),0,20), $data['by_course'])) ?>,
    datasets:[{label:'Requests',data:<?= json_encode(array_column($data['by_course'],'cnt')) ?>,
      backgroundColor:'rgba(13,110,253,0.7)',borderRadius:6}]
  },
  options:{indexAxis:'y',responsive:true,plugins:{legend:{display:false}},
    scales:{x:{grid:{color:gridColor()},ticks:{color:textColor(),precision:0}},y:{grid:{color:gridColor()},ticks:{color:textColor()}}}}
});

// Daily Pulse Chart
new Chart(document.getElementById('pulseChart'), {
  type:'bar',
  data:{
    labels:<?= json_encode(array_map(fn($d)=>date('M j', strtotime($d['day'])), $data['daily'])) ?>,
    datasets:[{label:'Requests',data:<?= json_encode(array_column($data['daily'],'cnt')) ?>,
      backgroundColor:'rgba(11,61,145,0.7)',borderRadius:4}]
  },
  options:{responsive:true,plugins:{legend:{display:false}},scales:{
    x:{grid:{display:false},ticks:{color:textColor()}},
    y:{beginAtZero:true,grid:{color:gridColor()},ticks:{color:textColor(),precision:0}}
  }}
});

// Payment Bar
new Chart(document.getElementById('paymentPieChart'), {
  type:'bar',
  data:{
    labels:['Paid','Pending'],
    datasets:[{data:[<?= $data['paid'] ?>,<?= $data['unpaid'] ?>],backgroundColor:['#198754','#fd7e14'],borderRadius:4}]
  },
  options:{responsive:true,plugins:{legend:{display:false}}}
});

// Revenue Trend Chart
new Chart(document.getElementById('revenueTrendChart'), {
  type:'bar',
  data:{
    labels:<?= json_encode(array_map(fn($d)=>date('M j', strtotime($d['day'])), $data['revenue_trend'])) ?>,
    datasets:[{label:'Revenue',data:<?= json_encode(array_column($data['revenue_trend'],'total')) ?>,
      backgroundColor:'rgba(25,135,84,0.7)',borderRadius:4}]
  },
  options:{responsive:true,plugins:{legend:{display:false}},scales:{
    x:{grid:{display:false}},
    y:{beginAtZero:true,grid:{color:gridColor()},ticks:{callback:v=>'₱'+v}}
  }}
});

// Status Chart
new Chart(document.getElementById('statusChart'), {
  type:'bar',
  data:{
    labels:<?= json_encode(array_column($data['by_status'],'status')) ?>,
    datasets:[{data:<?= json_encode(array_column($data['by_status'],'cnt')) ?>,
      backgroundColor:'rgba(108,117,125,0.7)',borderRadius:6}]
  },
  options:{indexAxis:'y',responsive:true,plugins:{legend:{display:false}},scales:{
    x:{grid:{display:false},ticks:{precision:0}},
    y:{grid:{display:false}}
  }}
});
</script>
</body>
</html>
