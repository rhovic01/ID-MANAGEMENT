<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Request School ID – Granby Colleges</title>
<meta name="description" content="Submit your School ID request online. Fast, secure, and fully automated.">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
.step-indicator { display:flex; gap:0; margin-bottom:28px; }
.step-item { flex:1; text-align:center; position:relative; }
.step-item::before { content:''; position:absolute; top:18px; left:50%; right:-50%; height:2px; background:var(--border-color); z-index:0; }
.step-item:last-child::before { display:none; }
.step-num { width:36px; height:36px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:13px; font-weight:700; margin:0 auto 6px; position:relative; z-index:1; background:var(--bg-body); border:2px solid var(--border-color); color:var(--text-muted); transition:all .3s; }
.step-item.done .step-num { background:#198754; border-color:#198754; color:#fff; }
.step-item.active .step-num { background:var(--gc-blue); border-color:var(--gc-blue); color:#fff; }
.step-item.active::before { background:var(--gc-blue); }
.step-item.done::before { background:#198754; }
.step-label { font-size:11px; color:var(--text-muted); font-weight:600; }
.step-item.active .step-label { color:var(--gc-blue); }
.step-item.done .step-label { color:#198754; }
.form-step { display:none; }
.form-step.active { display:block; animation:fadeUp .35s ease; }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="public-navbar">
  <div class="container d-flex justify-content-between align-items-center">
    <a href="index.php" class="text-decoration-none d-flex align-items-center gap-2">
      <span style="font-size:24px">🎓</span>
      <div>
        <div class="fw-black" style="font-size:15px;color:var(--gc-blue)">Granby Colleges</div>
        <div class="text-muted" style="font-size:10px;letter-spacing:1.2px;text-transform:uppercase">ID Request System</div>
      </div>
    </a>
    <div class="d-flex gap-2 align-items-center">
      <a href="track.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-search me-1"></i>Track Status</a>
      <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-house me-1"></i>Home</a>
      <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
    </div>
  </div>
</nav>

<main class="container py-4">
  <div class="row justify-content-center">
    <div class="col-lg-8">

      <!-- Success Banner (shown after submission) -->
      <div id="successBanner" class="card glass-card p-4 mb-4 text-center" style="display:none!important;border-top:4px solid #198754" id="successPanel">
        <div style="font-size:52px;margin-bottom:10px">🎉</div>
        <h2 class="fw-black text-success mb-2">Request Submitted!</h2>
        <p class="text-muted mb-3">Save your Reference Number and Student ID — you'll need them to track and claim your ID.</p>
        <div class="row justify-content-center g-3 mb-3">
          <div class="col-md-5">
            <div class="card p-3">
              <div class="text-muted small fw-bold text-uppercase mb-1">Student ID</div>
              <div class="fw-black" id="resStudentId" style="font-size:22px;color:var(--gc-blue);letter-spacing:2px">—</div>
            </div>
          </div>
          <div class="col-md-5">
            <div class="card p-3">
              <div class="text-muted small fw-bold text-uppercase mb-1">Reference Number</div>
              <div class="fw-black" id="resRefNum" style="font-size:22px;color:#198754;letter-spacing:2px">—</div>
            </div>
          </div>
        </div>
        <div id="paymentNotice"></div>
        <div class="d-flex gap-2 justify-content-center flex-wrap mt-3">
          <a href="track.php" class="btn btn-gc-primary" id="trackBtn"><i class="bi bi-search me-2"></i>Track My Request</a>
          <button class="btn btn-outline-secondary" onclick="copyText(document.getElementById('resRefNum').textContent, this)"><i class="bi bi-clipboard me-1"></i>Copy Ref #</button>
          <a href="request.php" class="btn btn-outline-secondary"><i class="bi bi-plus-circle me-1"></i>Submit Another</a>
        </div>
      </div>

      <!-- Request Form -->
      <div id="requestFormWrap">
        <div class="mb-3 d-flex align-items-center justify-content-between">
          <div>
            <h1 class="page-title"><i class="bi bi-clipboard-plus me-2"></i>ID Request Form</h1>
            <p class="text-muted small mb-0">All fields marked * are required. Your Student ID will be auto-generated.</p>
          </div>
          <button class="dark-toggle" onclick="toggleDark()"><i class="bi bi-moon-fill"></i></button>
        </div>

        <!-- Step Indicator -->
        <div class="step-indicator mb-4">
          <div class="step-item active" id="stepInd1"><div class="step-num">1</div><div class="step-label">Type</div></div>
          <div class="step-item" id="stepInd2"><div class="step-num">2</div><div class="step-label">Personal</div></div>
          <div class="step-item" id="stepInd3"><div class="step-num">3</div><div class="step-label">Contact</div></div>
          <div class="step-item" id="stepInd4"><div class="step-num">4</div><div class="step-label">Documents</div></div>
          <div class="step-item" id="stepInd5"><div class="step-num">5</div><div class="step-label">Confirm</div></div>
        </div>

        <form id="requestForm" enctype="multipart/form-data" novalidate>

          <!-- ─── STEP 1: Request Type ─── -->
          <div class="form-step active card glass-card p-4" id="step1">
            <div class="section-title"><i class="bi bi-grid-fill me-2"></i>Select Request Type</div>
            <div class="row g-3 mb-3" id="typeCards">
              <?php
              $types = [
                ['Normal',  '📄','Normal Request',  'Free — Direct to Admin',         'success','No payment required. Standard processing time.'],
                ['Scholar', '🎓','Scholar Request', 'Free — Priority Processing',      'primary','Higher priority than Normal. For scholarship students.'],
                ['Rush',    '⚡','Rush Request',    '₱250 — Requires Payment',         'danger', 'Fastest processing. Must pay at cashier before Admin processes.'],
                ['Lost',    '🔍','Lost ID',         '₱300 — Affidavit Required',       'warning','Replacement for lost/stolen ID. Requires Affidavit of Loss.'],
              ];
              foreach ($types as [$val,$icon,$title,$sub,$color,$desc]):
              ?>
              <div class="col-6 col-md-3">
                <label class="req-type-card d-block h-100 cursor-pointer" for="type_<?= $val ?>">
                  <input type="radio" name="request_type" value="<?= $val ?>" id="type_<?= $val ?>" class="d-none" required>
                  <div class="req-icon"><span style="font-size:22px"><?= $icon ?></span></div>
                  <div class="fw-bold mb-1" style="font-size:13.5px"><?= $title ?></div>
                  <span class="badge bg-<?= $color ?> <?= $color==='warning'?'text-dark':'' ?> mb-2"><?= $sub ?></span>
                  <p class="text-muted mb-0" style="font-size:11.5px"><?= $desc ?></p>
                </label>
              </div>
              <?php endforeach; ?>
            </div>
            <div id="affidavitHint" class="alert alert-warning d-none d-flex align-items-start gap-2">
              <i class="bi bi-exclamation-triangle-fill mt-1"></i>
              <div><strong>Affidavit of Loss required.</strong> You must upload a scanned copy of your Affidavit of Loss document to proceed.</div>
            </div>
            <div class="d-flex justify-content-end mt-3">
              <button type="button" class="btn btn-gc-primary px-4" onclick="goStep(2)">Next <i class="bi bi-arrow-right ms-1"></i></button>
            </div>
          </div>

          <!-- ─── STEP 2: Personal Info ─── -->
          <div class="form-step card glass-card p-4" id="step2">
            <div class="section-title"><i class="bi bi-person-fill me-2"></i>Personal Information</div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label">First Name *</label>
                <input type="text" name="first_name" id="first_name" class="form-control" placeholder="Juan" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Middle Name</label>
                <input type="text" name="middle_name" class="form-control" placeholder="Reyes (optional)">
              </div>
              <div class="col-md-4">
                <label class="form-label">Last Name *</label>
                <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Dela Cruz" required>
              </div>
              <div class="col-md-12">
                <label class="form-label">Course *</label>
                <select name="course" id="courseSelect" class="form-select" required onchange="loadSections()">
                  <option value="">-- Select Your Course --</option>
                  <?php
                  $courses = [
                    'Bachelor in Elementary Education',
                    'Bachelor of Science in Accountancy',
                    'Bachelor of Science in Business Administration',
                    'Bachelor of Science in Criminology',
                    'Bachelor of Science in Computer Science',
                    'Bachelor in Secondary Education',
                    'Bachelor of Science in Information Technology',
                    'Bachelor of Science in Tourism Management',
                  ];
                  foreach ($courses as $c): ?>
                  <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Year Level *</label>
                <select name="year_level" id="yearSelect" class="form-select" required onchange="loadSections()">
                  <option value="">-- Year --</option>
                  <option>1st Year</option>
                  <option>2nd Year</option>
                  <option>3rd Year</option>
                  <option>4th Year</option>
                  <option>5th Year</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Section *</label>
                <select name="section" id="sectionSelect" class="form-select" required>
                  <option value="">-- Select Section --</option>
                </select>
                <div class="text-muted" id="sectionHint" style="font-size:11px;margin-top:4px">Select course & year first</div>
              </div>
            </div>
            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-secondary" onclick="goStep(1)"><i class="bi bi-arrow-left me-1"></i>Back</button>
              <button type="button" class="btn btn-gc-primary px-4" onclick="goStep(3)">Next <i class="bi bi-arrow-right ms-1"></i></button>
            </div>
          </div>

          <!-- ─── STEP 3: Contact Info ─── -->
          <div class="form-step card glass-card p-4" id="step3">
            <div class="section-title"><i class="bi bi-telephone-fill me-2"></i>Contact Information</div>
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label">Complete Address *</label>
                <textarea name="address" class="form-control" rows="2" placeholder="Barangay, City/Municipality, Province" required></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" class="form-control" placeholder="juan@email.com" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Mobile Number *</label>
                <div class="input-group">
                  <span class="input-group-text">+63</span>
                  <input type="tel" name="mobile_number" class="form-control" placeholder="9XXXXXXXXX" pattern="9[0-9]{9}" maxlength="10" required>
                </div>
              </div>
              <div class="col-12"><hr class="my-1"><div class="section-title mt-2"><i class="bi bi-person-exclamation me-2"></i>Emergency Contact</div></div>
              <div class="col-md-6">
                <label class="form-label">Contact Person *</label>
                <input type="text" name="emergency_contact_person" class="form-control" placeholder="Full name" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Contact Number *</label>
                <div class="input-group">
                  <span class="input-group-text">+63</span>
                  <input type="tel" name="emergency_contact_number" class="form-control" placeholder="9XXXXXXXXX" required>
                </div>
              </div>
            </div>
            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-secondary" onclick="goStep(2)"><i class="bi bi-arrow-left me-1"></i>Back</button>
              <button type="button" class="btn btn-gc-primary px-4" onclick="goStep(4)">Next <i class="bi bi-arrow-right ms-1"></i></button>
            </div>
          </div>

          <!-- ─── STEP 4: Documents ─── -->
          <div class="form-step card glass-card p-4" id="step4">
            <div class="section-title"><i class="bi bi-camera-fill me-2"></i>Photo & Signature</div>
            <div class="row g-4">
              <div class="col-md-5">
                <label class="form-label fw-semibold">Profile Photo *<br><small class="text-muted fw-normal">White background, face centered, clear</small></label>
                <input type="file" name="profile_picture" id="photoInput" class="form-control mb-2" accept="image/*" required>
                <div class="photo-preview-wrap" id="photoWrap" onclick="document.getElementById('photoInput').click()">
                  <img id="photoPreview" src="" alt="Preview">
                  <div id="photoPlaceholder" class="text-center p-2">
                    <i class="bi bi-person-bounding-box text-muted fs-2 d-block mb-1"></i>
                    <span class="text-muted" style="font-size:11px">Click to preview</span>
                  </div>
                </div>
              </div>
              <div class="col-md-7">
                <label class="form-label fw-semibold">Digital Signature *<br><small class="text-muted fw-normal">Draw using mouse or touch only</small></label>
                <canvas id="signaturePad" width="400" height="160" style="width:100%;height:160px;border-radius:8px;border:2px dashed var(--border-color);background:#fff;display:block"></canvas>
                <div class="d-flex gap-2 mt-2">
                  <button type="button" class="btn btn-sm btn-outline-danger" id="clearSig">
                    <i class="bi bi-eraser me-1"></i>Clear
                  </button>
                  <span class="text-muted" style="font-size:11px;align-self:center">Draw your signature in the box above</span>
                </div>
                <input type="hidden" name="signature_data" id="signature_data">
              </div>
            </div>

            <div id="affidavitSection" class="mt-4 d-none">
              <hr>
              <div class="section-title"><i class="bi bi-file-earmark-text me-2"></i>Affidavit of Loss</div>
              <label class="form-label">Upload Affidavit of Loss * <small class="text-muted">(PDF or image)</small></label>
              <input type="file" name="affidavit_file" id="affidavitFile" class="form-control" accept=".pdf,image/*">
            </div>

            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-secondary" onclick="goStep(3)"><i class="bi bi-arrow-left me-1"></i>Back</button>
              <button type="button" class="btn btn-gc-primary px-4" onclick="goStep(5)">Review <i class="bi bi-arrow-right ms-1"></i></button>
            </div>
          </div>

          <!-- ─── STEP 5: Review & Submit ─── -->
          <div class="form-step card glass-card p-4" id="step5">
            <div class="section-title"><i class="bi bi-check-circle-fill me-2"></i>Review & Submit</div>
            <div id="reviewContent" class="mb-3"></div>
            <div id="submitError" class="alert alert-danger d-none"></div>
            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-secondary" onclick="goStep(4)"><i class="bi bi-arrow-left me-1"></i>Back</button>
              <button type="submit" class="btn btn-gc-primary px-5 fw-bold" id="submitBtn">
                <i class="bi bi-rocket-takeoff me-2"></i>Submit Request
              </button>
            </div>
          </div>

        </form>
      </div><!-- /requestFormWrap -->

    </div>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.5/dist/signature_pad.umd.min.js"></script>
<script src="assets/js/main.js"></script>
<script>
// ── Signature Pad ──────────────────────────────────────────────
const canvas = document.getElementById('signaturePad');
let sp = null;
let sigSized = false;

function initSignaturePad() {
  // Always re-initialize when navigating to step 4 so drawing works
  requestAnimationFrame(() => {
    if (!canvas.offsetWidth || !canvas.offsetHeight) return;

    // Save existing signature data before resizing
    let savedData = null;
    if (sp && !sp.isEmpty()) {
      savedData = sp.toDataURL('image/png');
    }

    const r = Math.max(window.devicePixelRatio || 1, 1);

    // Only resize the physical pixels once (or on window resize)
    if (!sigSized) {
      canvas.width  = canvas.offsetWidth  * r;
      canvas.height = canvas.offsetHeight * r;
      sigSized = true;
    }

    // Create / re-create SignaturePad so event listeners are fresh
    if (sp) sp.off();
    sp = new SignaturePad(canvas, { backgroundColor:'rgb(255,255,255)', penColor:'#0b3d91' });
    const ctx = canvas.getContext('2d');
    ctx.scale(1, 1); // no additional scaling — canvas px already match physical px

    // Restore previous signature if any
    if (savedData) {
      sp.fromDataURL(savedData, { width: canvas.offsetWidth, height: canvas.offsetHeight });
    }

    // Keep hidden input in sync as the user draws
    sp.addEventListener('endStroke', () => {
      document.getElementById('signature_data').value = sp.toDataURL('image/png');
    });
  });
}

// Resize handler — re-size physical canvas on window resize
window.addEventListener('resize', () => {
  if (!sp || !canvas.offsetWidth) return;
  const savedData = !sp.isEmpty() ? sp.toDataURL('image/png') : null;
  const r = Math.max(window.devicePixelRatio || 1, 1);
  canvas.width  = canvas.offsetWidth  * r;
  canvas.height = canvas.offsetHeight * r;
  sp.off();
  sp = new SignaturePad(canvas, { backgroundColor:'rgb(255,255,255)', penColor:'#0b3d91' });
  if (savedData) sp.fromDataURL(savedData, { width: canvas.offsetWidth, height: canvas.offsetHeight });
  sp.addEventListener('endStroke', () => {
    document.getElementById('signature_data').value = sp.toDataURL('image/png');
  });
});

document.getElementById('clearSig').onclick = () => {
  if (sp) sp.clear();
  document.getElementById('signature_data').value = '';
};

// ── Photo Preview ──────────────────────────────────────────────
document.getElementById('photoInput').addEventListener('change', function() {
  const f = this.files[0]; if (!f) return;
  const r = new FileReader();
  r.onload = e => {
    const img = document.getElementById('photoPreview');
    img.src = e.target.result; img.style.display = 'block';
    document.getElementById('photoPlaceholder').style.display = 'none';
  };
  r.readAsDataURL(f);
});

// ── Request Type Cards ─────────────────────────────────────────
document.querySelectorAll('input[name=request_type]').forEach(r => {
  r.addEventListener('change', function() {
    document.querySelectorAll('.req-type-card').forEach(c => c.classList.remove('selected'));
    this.closest('.req-type-card').classList.add('selected');
    const isLost = this.value === 'Lost';
    document.getElementById('affidavitHint').classList.toggle('d-none', !isLost);
    document.getElementById('affidavitSection')?.classList.toggle('d-none', !isLost);
    if (isLost) {
      document.getElementById('affidavitFile').setAttribute('required','');
    } else {
      document.getElementById('affidavitFile').removeAttribute('required');
    }
  });
});

// ── AJAX Sections ──────────────────────────────────────────────
function loadSections() {
  const course = document.getElementById('courseSelect').value;
  const year   = document.getElementById('yearSelect').value;
  const sel    = document.getElementById('sectionSelect');
  const hint   = document.getElementById('sectionHint');
  if (!course || !year) { sel.innerHTML = '<option value="">-- Select Section --</option>'; hint.textContent='Select course & year first'; return; }
  hint.textContent = 'Loading…';
  fetch(`api/get_sections.php?course=${encodeURIComponent(course)}&year=${encodeURIComponent(year)}`)
    .then(r => r.json()).then(data => {
      sel.innerHTML = '<option value="">-- Select Section --</option>';
      if (data.sections?.length) {
        data.sections.forEach(s => sel.innerHTML += `<option value="${s}">${s}</option>`);
        hint.textContent = `${data.sections.length} section(s) available`;
      } else {
        // Fallback: standard sections
        ['A','B','C','D'].forEach(s => sel.innerHTML += `<option value="${s}">${s}</option>`);
        hint.textContent = 'Using standard sections';
      }
    }).catch(() => {
      ['A','B','C','D'].forEach(s => sel.innerHTML += `<option value="${s}">${s}</option>`);
      hint.textContent = '';
    });
}

// ── Multi-step Form ────────────────────────────────────────────
let currentStep = 1;
const totalSteps = 5;

function goStep(n) {
  if (n > currentStep && !validateStep(currentStep)) return;
  document.getElementById('step' + currentStep).classList.remove('active');
  document.getElementById('stepInd' + currentStep).classList.remove('active');
  document.getElementById('stepInd' + currentStep).classList.add('done');
  if (n < currentStep) {
    document.getElementById('stepInd' + currentStep).classList.remove('done');
    document.getElementById('stepInd' + n).classList.remove('done');
  }
  currentStep = n;
  document.getElementById('step' + n).classList.add('active');
  document.getElementById('stepInd' + n).classList.add('active');
  if (n > 1) document.getElementById('stepInd' + (n-1)).classList.add('done');
  window.scrollTo({ top: 0, behavior: 'smooth' });
  if (n === 4) initSignaturePad();
  if (n === 5) buildReview();
}

function validateStep(s) {
  const step = document.getElementById('step' + s);
  const required = step.querySelectorAll('[required]');
  for (const el of required) {
    if (!el.value.trim()) {
      el.focus(); el.classList.add('is-invalid');
      showToast('Please fill in all required fields.', 'warning');
      setTimeout(() => el.classList.remove('is-invalid'), 2000);
      return false;
    }
    el.classList.remove('is-invalid');
  }
  if (s === 4 && (!sp || sp.isEmpty())) {
    showToast('Please draw your signature.', 'warning');
    return false;
  }
  return true;
}

function buildReview() {
  const fd = new FormData(document.getElementById('requestForm'));
  const get = k => fd.get(k) || '—';
  document.getElementById('reviewContent').innerHTML = `
    <div class="row g-3">
      <div class="col-md-6"><div class="card p-3"><div class="text-muted small fw-bold text-uppercase mb-2">Request Type</div>
        <span class="badge bg-${get('request_type')==='Rush'?'danger':get('request_type')==='Lost'?'warning text-dark':get('request_type')==='Scholar'?'primary':'success'} fs-6">${get('request_type')}</span></div></div>
      <div class="col-md-6"><div class="card p-3"><div class="text-muted small fw-bold text-uppercase mb-2">Full Name</div>
        <strong>${get('first_name')} ${get('middle_name')} ${get('last_name')}</strong></div></div>
      <div class="col-12"><div class="card p-3"><div class="text-muted small fw-bold text-uppercase mb-2">Academic Info</div>
        <strong>${get('course')}</strong> — ${get('year_level')}, Section ${get('section')}</div></div>
      <div class="col-md-6"><div class="card p-3"><div class="text-muted small fw-bold text-uppercase mb-2">Email</div>${get('email')}</div></div>
      <div class="col-md-6"><div class="card p-3"><div class="text-muted small fw-bold text-uppercase mb-2">Mobile</div>+63${get('mobile_number')}</div></div>
    </div>
    <div class="alert alert-info mt-3 d-flex gap-2"><i class="bi bi-info-circle-fill"></i>
      Your Student ID and Reference Number will be automatically generated upon submission.
    </div>`;
}

// ── Form Submit ────────────────────────────────────────────────
document.getElementById('requestForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  // Ensure latest signature is stored (endStroke listener may have missed final stroke)
  if (sp && !sp.isEmpty()) {
    document.getElementById('signature_data').value = sp.toDataURL('image/png');
  }
  if (!validateStep(5)) return;

  const btn = document.getElementById('submitBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting…';

  const errEl = document.getElementById('submitError');
  errEl.classList.add('d-none');

  try {
    const fd = new FormData(this);
    const res = await fetch('api/submit_request.php', { method:'POST', body:fd });
    const data = await res.json();

    if (data.success) {
      document.getElementById('requestFormWrap').style.display = 'none';
      const sb = document.getElementById('successBanner');
      sb.style.removeProperty('display');
      sb.classList.add('fade-up');
      document.getElementById('resStudentId').textContent = data.student_id;
      document.getElementById('resRefNum').textContent    = data.reference_number;
      document.getElementById('trackBtn').href = `track.php?ref=${encodeURIComponent(data.reference_number)}`;
      if (['Rush','Lost'].includes(data.request_type)) {
        document.getElementById('paymentNotice').innerHTML = `
          <div class="alert alert-warning d-flex align-items-start gap-2 text-start">
            <i class="bi bi-cash-coin fs-5 mt-1"></i>
            <div><strong>Payment Required!</strong> Please proceed to the Cashier and present your Reference Number 
            <code>${data.reference_number}</code> to complete your payment.</div>
          </div>`;
      }
      window.scrollTo({ top: 0, behavior:'smooth' });
    } else {
      errEl.textContent = data.message || 'Submission failed. Please try again.';
      errEl.classList.remove('d-none');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-rocket-takeoff me-2"></i>Submit Request';
    }
  } catch (err) {
    errEl.textContent = 'Network error. Please check your connection and try again.';
    errEl.classList.remove('d-none');
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-rocket-takeoff me-2"></i>Submit Request';
  }
});
</script>
</body>
</html>
