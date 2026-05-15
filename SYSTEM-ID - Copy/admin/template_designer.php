<?php
require_once '../includes/auth.php';
checkAuth(['Super Admin', 'Admin']);
require_once '../includes/db.php';

$configJson = getSetting($pdo, 'id_template_config', '{}');
$school = $pdo->query("SELECT setting_key,setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$schoolName = $school['school_name'] ?? 'Granby Colleges';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ID Template Designer – <?= htmlspecialchars($schoolName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Roboto:wght@400;700&family=Outfit:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>
  body { background: #f0f2f5; font-family: 'Inter', sans-serif; display: flex; height: 100vh; overflow: hidden; margin: 0; }
  .sidebar { width: 320px; background: #fff; border-right: 1px solid #ddd; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 15px; }
  .canvas-area { flex: 1; display: flex; justify-content: center; align-items: center; background: #e0e4e8; position: relative; overflow: auto; padding: 40px; }
  
  .id-card { width: 54mm; height: 85.6mm; position: relative; border-radius: 3.5mm; box-shadow: 0 4px 15px rgba(0,0,0,0.2); background: #fff; margin: 0 15px; flex-shrink: 0; transform-origin: top center; }
  .id-front { background: url('../assets/img/ID-FRONT2.jpg?v=<?= time() ?>') center/cover no-repeat; }
  .id-back { background: url('../assets/img/ID-BACK.jpg?v=<?= time() ?>') center/cover no-repeat; }
  
  .field-element { position: absolute; border: 1px dashed transparent; cursor: grab; display: flex; align-items: center; justify-content: center; overflow: hidden; }
  .field-element:hover { border: 1px dashed rgba(0,123,255,0.5); }
  /* Signature Transparency in Designer */
  .field-sig { background: transparent !important; border: 1px dashed #0b3d91 !important; overflow: visible !important; }
  .field-sig img { mix-blend-mode: multiply; filter: contrast(1.5) brightness(1.1); pointer-events: none; }
  
  .field-element.active { border: 2px dashed #0d6efd; z-index: 10; }
  .field-element.active::after { content: ''; position: absolute; bottom: -5px; right: -5px; width: 10px; height: 10px; background: #0d6efd; border-radius: 50%; cursor: se-resize; }
  
  /* Mock data for visuals */
  .field-element img { width: 100%; height: 100%; object-fit: cover; }
  
  .form-label { font-size: 12px; font-weight: 600; color: #555; margin-bottom: 2px; }
  .form-control-sm { font-size: 13px; }
  .btn-save { background: #0b3d91; color: white; width: 100%; font-weight: bold; }
  .btn-save:hover { background: #082d6b; color: white; }
  
  .toolbar { background: #f8f9fa; padding: 10px; border-radius: 8px; border: 1px solid #ddd; margin-bottom: 10px; }
  
  /* Auto fit text logic will be handled via CSS max-height or JS */
</style>
</head>
<body>

<div class="sidebar shadow-sm">
  <h5 class="fw-bold text-primary mb-0">🎨 ID Template Designer</h5>
  <p class="text-muted small">Select an element on the card to edit its properties.</p>
  
  <div id="no-selection" class="alert alert-secondary p-2 text-center small">No field selected. Click on a text or image on the ID.</div>
  
  <div id="properties-panel" style="display:none;">
    <h6 class="fw-bold border-bottom pb-2 mb-3" id="prop-title">Element Name</h6>
    
    <div class="row g-2 mb-2">
      <div class="col-6">
        <label class="form-label">X (mm)</label>
        <input type="number" class="form-control form-control-sm" id="prop-x" step="0.1">
      </div>
      <div class="col-6">
        <label class="form-label">Y (mm)</label>
        <input type="number" class="form-control form-control-sm" id="prop-y" step="0.1">
      </div>
    </div>
    
    <div class="row g-2 mb-2">
      <div class="col-6">
        <label class="form-label">Width (mm)</label>
        <input type="number" class="form-control form-control-sm" id="prop-w" step="0.1">
      </div>
      <div class="col-6">
        <label class="form-label">Height (mm)</label>
        <input type="number" class="form-control form-control-sm" id="prop-h" step="0.1">
      </div>
    </div>
    
    <div id="text-props">
      <div class="row g-2 mb-2">
        <div class="col-6">
          <label class="form-label">Font Size (pt)</label>
          <input type="number" class="form-control form-control-sm" id="prop-size" step="0.5">
        </div>
        <div class="col-6">
          <label class="form-label">Color</label>
          <input type="color" class="form-control form-control-sm p-1" id="prop-color">
        </div>
      </div>
      
      <div class="row g-2 mb-2">
        <div class="col-12">
          <label class="form-label">Font Family</label>
          <select class="form-select form-select-sm" id="prop-font">
            <option value="Inter">Inter</option>
            <option value="Roboto">Roboto</option>
            <option value="Outfit">Outfit</option>
            <option value="Arial">Arial</option>
          </select>
        </div>
      </div>
      
      <div class="row g-2 mb-2">
        <div class="col-6">
          <label class="form-label">Font Weight</label>
          <select class="form-select form-select-sm" id="prop-weight">
            <option value="400">Regular</option>
            <option value="600">Semi-Bold</option>
            <option value="700">Bold</option>
            <option value="800">Extra Bold</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label">Alignment</label>
          <select class="form-select form-select-sm" id="prop-align">
            <option value="left">Left</option>
            <option value="center">Center</option>
            <option value="right">Right</option>
          </select>
        </div>
      </div>
    </div>
    
    <div id="image-props" style="display:none;">
      <div class="row g-2 mb-2">
        <div class="col-12">
          <label class="form-label">Border Radius (%)</label>
          <input type="range" class="form-range" id="prop-radius" min="0" max="50" step="1">
        </div>
      </div>
    </div>
    
    <div class="mt-4">
      <button class="btn btn-save" onclick="saveConfiguration()">💾 Save Template Layout</button>
    </div>
  </div>
  
  <div class="mt-auto pt-3 border-top text-center">
    <a href="print_id.php" class="text-decoration-none small text-muted">← Back to Print Page</a>
  </div>
</div>

<div class="canvas-area">
  <!-- Front ID -->
  <div>
    <h6 class="text-center fw-bold mb-3 text-muted">FRONT</h6>
    <div class="id-card id-front" id="card-front"></div>
  </div>
  
  <!-- Back ID -->
  <div>
    <h6 class="text-center fw-bold mb-3 text-muted">BACK</h6>
    <div class="id-card id-back" id="card-back"></div>
  </div>
</div>

<script>
const mmToPx = 3.7795275591;
const pxToMm = 1 / mmToPx;

// Default config if DB is empty
let config = <?= $configJson ?: '{}' ?>;
if (Object.keys(config).length === 0) {
  config = {
    fields: {
      photo: { side: 'front', type: 'image', x: 26, y: 26, w: 24, h: 28, radius: 50 },
      name: { side: 'front', type: 'text', x: 0, y: 81, w: 54, h: 5, fontSize: 8, fontFamily: 'Inter', fontWeight: '800', color: '#1a1a1a', align: 'center', sample: 'CHOLLO H. ASAHAN' },
      course: { side: 'front', type: 'text', x: 2, y: 64, w: 50, h: 6, fontSize: 5.5, fontFamily: 'Inter', fontWeight: '800', color: '#ffffff', align: 'center', sample: 'BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY' },
      courseabbr: { side: 'front', type: 'text', x: 0, y: 70, w: 54, h: 10, fontSize: 16, fontFamily: 'Inter', fontWeight: '900', color: '#0b3d91', align: 'center', sample: 'BSIT' },
      idnum: { side: 'front', type: 'text', x: 3, y: 48, w: 30, h: 5, fontSize: 6.5, fontFamily: 'Inter', fontWeight: '800', color: '#1a1a1a', align: 'left', sample: 'GC-230202' },
      sy: { side: 'front', type: 'text', x: 3, y: 56, w: 30, h: 5, fontSize: 6.5, fontFamily: 'Inter', fontWeight: '800', color: '#1a1a1a', align: 'left', sample: 'S.Y. 2025–2026' },
      sig: { side: 'front', type: 'image', x: 12, y: 76, w: 30, h: 10, radius: 0 },
      
      address: { side: 'back', type: 'text', x: 12, y: 14, w: 38, h: 10, fontSize: 7, fontFamily: 'Inter', fontWeight: '600', color: '#000000', align: 'center', sample: 'Esteban Caridad, Cavite City' },
      emergency: { side: 'back', type: 'text', x: 12, y: 24, w: 38, h: 10, fontSize: 7, fontFamily: 'Inter', fontWeight: '800', color: '#1a1a1a', align: 'center', sample: 'Melanie Q. Hilom\n09300828443' }
    }
  };
}

const panels = { front: document.getElementById('card-front'), back: document.getElementById('card-back') };
let activeField = null;

// Render elements
function renderElements() {
  panels.front.innerHTML = ''; panels.back.innerHTML = '';
  
  for (const [key, f] of Object.entries(config.fields)) {
    const el = document.createElement('div');
    el.className = 'field-element';
    el.dataset.key = key;
    el.style.left = f.x + 'mm';
    el.style.top = f.y + 'mm';
    el.style.width = f.w + 'mm';
    el.style.height = f.h + 'mm';
    
    if (f.type === 'text') {
      el.innerText = f.sample;
      el.style.fontSize = f.fontSize + 'pt';
      el.style.fontFamily = f.fontFamily;
      el.style.fontWeight = f.fontWeight;
      el.style.color = f.color;
      el.style.textAlign = f.align;
      // Auto fit basic setup: line-height constraints
      el.style.lineHeight = '1.2';
      el.style.whiteSpace = 'pre-wrap';
      el.style.wordBreak = 'break-word';
    } else if (f.type === 'image') {
      const img = document.createElement('img');
      img.src = key === 'photo' ? 'https://ui-avatars.com/api/?name=J+D&background=f0f4f8&color=0b3d91&size=200' : '../assets/img/sig-sample.png'; 
      if(key === 'sig' && !img.src.includes('http')) img.src = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="30"><path d="M10,20 Q40,5 60,20 T90,10" stroke="black" fill="transparent" stroke-width="2"/></svg>';
      img.style.borderRadius = f.radius + '%';
      el.style.borderRadius = f.radius + '%';
      el.appendChild(img);
    }
    
    el.addEventListener('mousedown', startDrag);
    panels[f.side].appendChild(el);
  }
}

// Drag & Drop Logic
let isDragging = false, startX, startY, origX, origY;
function startDrag(e) {
  if (e.target.tagName.toLowerCase() === 'img') e.preventDefault(); // prevent native drag
  isDragging = true;
  selectField(e.currentTarget);
  startX = e.clientX; startY = e.clientY;
  origX = config.fields[activeField].x * mmToPx;
  origY = config.fields[activeField].y * mmToPx;
  document.addEventListener('mousemove', onDrag);
  document.addEventListener('mouseup', stopDrag);
}
function onDrag(e) {
  if (!isDragging || !activeField) return;
  const dx = e.clientX - startX; const dy = e.clientY - startY;
  let newX = origX + dx; let newY = origY + dy;
  
  // Snap to grid (1mm)
  let snapX = Math.round(newX * pxToMm);
  let snapY = Math.round(newY * pxToMm);
  
  config.fields[activeField].x = snapX;
  config.fields[activeField].y = snapY;
  
  const el = document.querySelector(`.field-element[data-key="${activeField}"]`);
  el.style.left = snapX + 'mm'; el.style.top = snapY + 'mm';
  
  document.getElementById('prop-x').value = snapX;
  document.getElementById('prop-y').value = snapY;
}
function stopDrag() { isDragging = false; document.removeEventListener('mousemove', onDrag); document.removeEventListener('mouseup', stopDrag); }

// UI Binding
function selectField(el) {
  document.querySelectorAll('.field-element').forEach(e => e.classList.remove('active'));
  el.classList.add('active');
  activeField = el.dataset.key;
  
  document.getElementById('no-selection').style.display = 'none';
  document.getElementById('properties-panel').style.display = 'block';
  document.getElementById('prop-title').innerText = activeField.toUpperCase();
  
  const f = config.fields[activeField];
  document.getElementById('prop-x').value = f.x;
  document.getElementById('prop-y').value = f.y;
  document.getElementById('prop-w').value = f.w;
  document.getElementById('prop-h').value = f.h;
  
  if (f.type === 'text') {
    document.getElementById('text-props').style.display = 'block';
    document.getElementById('image-props').style.display = 'none';
    document.getElementById('prop-size').value = f.fontSize;
    document.getElementById('prop-font').value = f.fontFamily;
    document.getElementById('prop-weight').value = f.fontWeight;
    document.getElementById('prop-color').value = f.color;
    document.getElementById('prop-align').value = f.align;
  } else {
    document.getElementById('text-props').style.display = 'none';
    document.getElementById('image-props').style.display = 'block';
    document.getElementById('prop-radius').value = f.radius;
  }
}

// Property updates
document.getElementById('properties-panel').addEventListener('input', (e) => {
  if (!activeField) return;
  const f = config.fields[activeField];
  const el = document.querySelector(`.field-element[data-key="${activeField}"]`);
  
  f.x = parseFloat(document.getElementById('prop-x').value) || 0; el.style.left = f.x + 'mm';
  f.y = parseFloat(document.getElementById('prop-y').value) || 0; el.style.top = f.y + 'mm';
  f.w = parseFloat(document.getElementById('prop-w').value) || 10; el.style.width = f.w + 'mm';
  f.h = parseFloat(document.getElementById('prop-h').value) || 5; el.style.height = f.h + 'mm';
  
  if (f.type === 'text') {
    f.fontSize = parseFloat(document.getElementById('prop-size').value) || 8; el.style.fontSize = f.fontSize + 'pt';
    f.fontFamily = document.getElementById('prop-font').value; el.style.fontFamily = f.fontFamily;
    f.fontWeight = document.getElementById('prop-weight').value; el.style.fontWeight = f.fontWeight;
    f.color = document.getElementById('prop-color').value; el.style.color = f.color;
    f.align = document.getElementById('prop-align').value; el.style.textAlign = f.align;
  } else {
    f.radius = parseInt(document.getElementById('prop-radius').value) || 0; 
    el.style.borderRadius = f.radius + '%';
    el.querySelector('img').style.borderRadius = f.radius + '%';
  }
});

function saveConfiguration() {
  const btn = document.querySelector('.btn-save');
  btn.innerText = 'Saving...';
  
  fetch('../api/save_template.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(config)
  })
  .then(r => r.json())
  .then(d => {
    if(d.success) {
      btn.innerText = '✅ Saved Successfully!';
      setTimeout(() => btn.innerText = '💾 Save Template Layout', 2000);
    } else {
      alert('Error saving: ' + d.error);
      btn.innerText = '💾 Save Template Layout';
    }
  });
}

// Initialize
renderElements();

// Deselect on background click
document.querySelector('.canvas-area').addEventListener('mousedown', (e) => {
  if (e.target === e.currentTarget || e.target.classList.contains('id-card')) {
    activeField = null;
    document.querySelectorAll('.field-element').forEach(el => el.classList.remove('active'));
    document.getElementById('no-selection').style.display = 'block';
    document.getElementById('properties-panel').style.display = 'none';
  }
});
</script>
</body>
</html>
