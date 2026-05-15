<?php
/**
 * ============================================================================
 * GRANBY COLLEGES OF SCIENCE & TECHNOLOGY - ELITE PRINT ENGINE (V5.0)
 * ============================================================================
 * Professional High-Fidelity ID Generation System
 * ----------------------------------------------------------------------------
 * This engine replicates the official school ID with millimetric precision.
 * 
 * FEATURES:
 *  - Advanced Typography (Anton, Inter, Times New Roman)
 *  - Real-time CSS Stroke/Outline Simulation
 *  - Smart Signature Contrast & Transparency Filters
 *  - Duplex A4 Alignment Logic (Millimeter-Perfect)
 *  - Premium Glassmorphism Sidebar Controls
 *  - Automated Font Scaling for Dynamic Data
 * ============================================================================
 */

require_once '../includes/auth.php';
checkAuth(['Super Admin','Admin']);
require_once '../includes/db.php';

// --- BATCH DATA ORCHESTRATOR ---
$requests = [];
$batchInfo = null;
$configJson = getSetting($pdo, 'id_template_config', '{}');
$config = json_decode($configJson, true) ?: [];

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM requests WHERE id=?");
    $stmt->execute([(int)$_GET['id']]);
    $r = $stmt->fetch(); if ($r) $requests[] = $r;
} elseif (isset($_GET['ids'])) {
    $ids = implode(',', array_map('intval', explode(',', $_GET['ids'])));
    if ($ids) $requests = $pdo->query("SELECT * FROM requests WHERE id IN ($ids) ORDER BY " . requestPrioritySQL() . ", submitted_at ASC")->fetchAll();
} elseif (isset($_GET['batch'])) {
    $bid = (int)$_GET['batch'];
    $stmt = $pdo->prepare("SELECT * FROM batches WHERE id=?");
    $stmt->execute([$bid]);
    $batchInfo = $stmt->fetch();
    $requests = $pdo->query("SELECT * FROM requests WHERE batch_id=$bid ORDER BY " . requestPrioritySQL() . ", submitted_at ASC")->fetchAll();
}

// Global System Configuration
$school = $pdo->query("SELECT setting_key,setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$schoolName = $school['school_name'] ?? 'Granby Colleges';

// Fetch Centralized School Year Configuration (Global Setting)
$activeSY = $school['current_school_year'] ?? '2024-2025';

/**
 * COURSE INTELLIGENCE UNIT
 * Standardizes course descriptions for branding consistency.
 */
function getCourseDetails($courseStr) {
    $courseStr = strtoupper(trim($courseStr));
    $map = [
        'BSIT' => 'BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY',
        'BSBA' => 'BACHELOR OF SCIENCE IN BUSINESS ADMINISTRATION',
        'BSED' => 'BACHELOR OF SECONDARY EDUCATION',
        'BEED' => 'BACHELOR OF ELEMENTARY EDUCATION',
        'BSCRIM' => 'BACHELOR OF SCIENCE IN CRIMINOLOGY',
        'BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY' => 'BSIT',
        'BACHELOR OF SCIENCE IN BUSINESS ADMINISTRATION' => 'BSBA',
        'BACHELOR OF SECONDARY EDUCATION' => 'BSED',
        'BACHELOR OF ELEMENTARY EDUCATION' => 'BEED',
        'BACHELOR OF SCIENCE IN CRIMINOLOGY' => 'BSCRIM',
        'BACHELOR OF SCIENCE IN ACCOUNTANCY' => 'BSA',
        'BACHELOR OF SCIENCE IN COMPUTER SCIENCE' => 'BSCS',
        'BACHELOR OF SCIENCE IN TOURISM MANAGEMENT' => 'BSTM',
        'BACHELOR OF SCIENCE IN HOSPITALITY MANAGEMENT' => 'BSHM'
    ];
    $full = $courseStr;
    $abbr = $courseStr;
    if (isset($map[$courseStr])) {
        if (strlen($map[$courseStr]) > 10) { $full = $map[$courseStr]; $abbr = $courseStr; }
        else { $abbr = $map[$courseStr]; $full = $courseStr; }
    } else {
        $words = explode(' ', $courseStr); $abbr = '';
        foreach ($words as $word) {
            if (!empty($word) && !in_array(strtolower($word), ['of', 'in', 'and', 'the'])) {
                $abbr .= strtoupper($word[0]);
            }
        }
    }
    return ['full' => $full, 'abbr' => $abbr];
}

if (empty($requests)) {
    die('<div style="text-align:center;padding:150px;font-family:Inter,sans-serif;color:#888;background:#f8f9fa;height:100vh">
        <i class="bi bi-printer-fill" style="font-size:72px;display:block;margin-bottom:24px;color:#cbd5e1"></i>
        <h2 style="font-weight:700;color:#334155">Print Buffer Empty</h2>
        <p>Select student records to initialize high-fidelity ID generation.</p>
        <button onclick="window.close()" style="margin-top:40px;padding:14px 28px;background:#0b3d91;color:#fff;border:none;border-radius:12px;font-weight:700;cursor:pointer;box-shadow:0 10px 20px rgba(11,61,145,0.2)">Return to Control Center</button>
    </div>');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Master Grade Print Engine - <?= htmlspecialchars($schoolName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Anton&family=Libre+Barcode+39&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
    :root {
        --primary: #0b3d91;
        --secondary: #052c65;
        --gold: #ffc107;
        --dark: #0f172a;
        --sidebar-w: 340px;
        --card-w: 54mm;
        --card-h: 85.6mm;
        /* Ultimate White Stroke Token */
        --stroke-fx: 1.2px 1.2px 0 #fff, -1.2px -1.2px 0 #fff, 1.2px -1.2px 0 #fff, -1.2px 1.2px 0 #fff;
    }

    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; margin: 0; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body { font-family: 'Inter', sans-serif; background: #f8fafc; display: flex; min-height: 100vh; overflow-x: hidden; color: var(--dark); }

    /* ELITE SIDEBAR INTERFACE */
    .sidebar {
        width: var(--sidebar-w);
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border-right: 1px solid rgba(0,0,0,0.05);
        height: 100vh; position: fixed; left: 0; top: 0;
        display: flex; flex-direction: column; z-index: 1000;
        box-shadow: 20px 0 50px rgba(0,0,0,0.02);
    }
    .sidebar-header {
        padding: 40px 30px;
        background: linear-gradient(145deg, var(--primary) 0%, var(--secondary) 100%);
        color: #fff;
    }
    .sidebar-header h1 { font-size: 22px; font-weight: 800; letter-spacing: -0.5px; margin-bottom: 5px; }
    .sidebar-header p { font-size: 13px; opacity: 0.8; font-weight: 500; }
    .batch-status { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; background: rgba(255,255,255,0.1); border-radius: 8px; margin-top: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }

    .sidebar-body { padding: 30px; flex: 1; overflow-y: auto; }
    .control-block { margin-bottom: 35px; }
    .block-title { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 15px; display: block; }

    /* Elite Components */
    .mode-selector { display: grid; grid-template-columns: repeat(3, 1fr); background: #f1f5f9; padding: 6px; border-radius: 14px; gap: 5px; }
    .mode-btn { border: none; background: transparent; padding: 12px 5px; border-radius: 10px; font-size: 12px; font-weight: 700; color: #64748b; cursor: pointer; transition: all 0.3s; }
    .mode-btn.active { background: #fff; color: var(--primary); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }

    .btn-main { width: 100%; padding: 18px; border-radius: 16px; border: none; font-weight: 800; font-size: 15px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 12px; transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
    .btn-print { background: var(--primary); color: #fff; box-shadow: 0 10px 25px rgba(11,61,145,0.2); }
    .btn-print:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(11,61,145,0.3); }
    .btn-release { background: #10b981; color: #fff; margin-top: 15px; }
    .btn-exit { background: #f1f5f9; color: #64748b; margin-top: 15px; font-size: 13px; }

    /* MASTER CANVAS SYSTEM */
    .canvas-area { margin-left: var(--sidebar-w); flex: 1; padding: 60px; display: flex; justify-content: center; align-items: flex-start; }
    .a4-sheet { 
        width: 210mm; min-height: 297mm; background: #fff; padding: 10mm;
        display: grid; grid-template-columns: repeat(auto-fill, var(--card-w)); gap: 10mm;
        justify-content: center; align-content: start; box-shadow: 0 40px 100px rgba(0,0,0,0.08);
    }

    /* ID CARD REPLICATION ENGINE */
    .id-card {
        width: var(--card-w); height: var(--card-h); position: relative; overflow: hidden;
        border-radius: 3.5mm; background: #fff; border: 0.1mm solid #e2e8f0;
        page-break-inside: avoid; contain: content;
    }
    .id-front { background: url('../assets/img/ID-FRONT2.jpg?v=<?= time() ?>') center/cover no-repeat !important; }
    .id-back { background: url('../assets/img/ID-BACK.jpg?v=<?= time() ?>') center/cover no-repeat !important; }

    /* High-Fidelity Text Effects */
    .fx-stroke { text-shadow: var(--stroke-fx); }
    .anton { font-family: 'Anton', sans-serif; text-transform: uppercase; }
    .serif-bold { font-family: 'Times New Roman', serif; font-weight: 900; }
    
    /* Student Imagery Units */
    .profile-oval { 
        position: absolute; right: 4.5mm; top: 27.5mm; width: 22.5mm; height: 28.5mm; 
        border-radius: 50%; overflow: hidden; border: 0.8mm solid #fff; z-index: 5;
        box-shadow: 0 0 15px rgba(0,0,0,0.1); background: #f1f5f9;
    }
    .profile-oval img { width: 100%; height: 100%; object-fit: cover; }

    /* Signature Transparency Matrix */
    .sig-overlay { position: absolute; z-index: 50; pointer-events: none; }
    .sig-overlay img { 
        width: 100%; height: 100%; object-fit: contain; 
        mix-blend-mode: multiply; /* Immediate fallback */
        filter: contrast(1.5) brightness(1.1);
    }

    /* Print Logic Controllers */
    @media print {
        .sidebar, .no-print { display: none !important; }
        body { background: #fff; margin: 0; padding: 0; }
        .canvas-area { margin: 0; padding: 0; display: block; }
        .a4-sheet { box-shadow: none; border: none; margin: 0 auto; width: 210mm; page-break-after: always; }
    }

    /* Notifications */
    #notifier {
        position: fixed; bottom: 40px; left: calc(var(--sidebar-w) + (100% - var(--sidebar-w))/2); transform: translateX(-50%) translateY(100px);
        background: #0f172a; color: #fff; padding: 18px 36px; border-radius: 20px;
        font-size: 14px; font-weight: 700; z-index: 3000; box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    #notifier.active { transform: translateX(-50%) translateY(0); }

    /* DYNAMIC PRINT MODES */
    body.mode-fronts .id-back { display: none !important; }
    body.mode-backs .id-front { display: none !important; }
    body.mode-pairs .id-wrapper { display: contents; }
    </style>
</head>
<body class="mode-pairs">

<!-- Global Transparency Filter -->
<svg width="0" height="0" style="position:absolute; visibility:hidden;">
  <filter id="remove-bg" color-interpolation-filters="sRGB">
    <feColorMatrix type="matrix" values="1 0 0 0 0 0 1 0 0 0 0 0 1 0 0 -1 -1 -1 3 -1.8" />
  </filter>
</svg>

<aside class="sidebar no-print">
    <div class="sidebar-header">
        <h1>Master Print Engine</h1>
        <p>Granby Colleges ID Protocol v5.0</p>
        <div class="batch-status">
            <i class="bi bi-shield-lock-fill"></i> Precision Printing Active
        </div>
    </div>

    <div class="sidebar-body">
        <div class="control-block">
            <span class="block-title">Printer Configuration</span>
            <div class="mode-selector">
                <button class="mode-btn active" onclick="updateMode('pairs', this)">Duplex</button>
                <button class="mode-btn" onclick="updateMode('fronts', this)">Front</button>
                <button class="mode-btn" onclick="updateMode('backs', this)">Back</button>
            </div>
        </div>

        <div class="control-block">
            <span class="block-title">A4 Calibration</span>
            <select class="mode-btn" style="width:100%; background:#f1f5f9; text-align:left; padding-left:15px;" onchange="setCalibration(this.value)">
                <option value="10mm">Optimal Offset (10mm)</option>
                <option value="5mm">Narrow Fit (5mm)</option>
                <option value="0mm">Edge-to-Edge (0mm)</option>
            </select>
        </div>

        <div class="control-block" style="margin-top: 50px;">
            <button class="btn-main btn-print" onclick="window.print()">
                <i class="bi bi-printer-fill"></i> EXECUTE BATCH
            </button>
            
            <?php if ($batchInfo && $batchInfo['status'] !== 'Completed'): ?>
                <button class="btn-main btn-release" id="relBtn" onclick="finalizeBatch(<?= $batchInfo['id'] ?>)">
                    <i class="bi bi-send-check-fill"></i> RELEASE TO STUDENTS
                </button>
            <?php endif; ?>

            <button class="btn-main btn-exit" onclick="window.close()">
                <i class="bi bi-box-arrow-left"></i> EXIT PRINT ENGINE
            </button>
        </div>
        
        <div style="margin-top: 60px; opacity: 0.5; font-size: 10px; text-align: center; font-weight: 700; letter-spacing: 1px;">
            SECURE PRINT CHANNEL ID: <?= strtoupper(uniqid()) ?>
        </div>
    </div>
</aside>

<main class="canvas-area">
    <div class="a4-sheet" id="canvasSheet">
        <?php foreach ($requests as $index => $req):
            // Dynamic Data Binding
            $pPath = !empty($req['profile_picture']) ? '../uploads/profiles/'.$req['profile_picture'] : '';
            $sPath = !empty($req['signature'])        ? '../uploads/signatures/'.$req['signature']    : '';
            $middleInitial = !empty($req['middle_name']) ? $req['middle_name'][0] . '. ' : '';
            $studentFullName = strtoupper(trim($req['first_name'].' '.$middleInitial.$req['last_name']));
            
            // Course Branding Matrix
            $courseInfo = getCourseDetails($req['course']);
            $abbr = $courseInfo['abbr'];
            $full = $courseInfo['full'];
        ?>

        <div class="id-wrapper">
            <!-- [FRONT SIDE] -->
            <article class="id-card id-front">
                <!-- ID Number Display (White with Black Border) -->
                <section style="position:absolute; top:45.5mm; left:1.5mm; z-index:100;">
                    <div style="font-family:Arial, sans-serif; font-weight:900; font-style:italic; font-size:6pt; color:#fff; text-shadow: 0.5px 0.5px 0 #000, -0.5px -0.5px 0 #000, 0.5px -0.5px 0 #000, -0.5px 0.5px 0 #000;">
                        <?= htmlspecialchars($req['student_id'] ?? 'N/A') ?>
                    </div>
                </section>

                <!-- School Year / Validity Unit (Front Side) -->
                <section style="position:absolute; top:53.0mm; left:4.0mm; z-index:100;">
                    <div class="sy-text" style="font-family:'Times New Roman', serif; font-weight:900; font-style:italic; font-size:6.5pt; color:#fff; text-shadow: 0.5px 0.5px 0 #000, -0.5px -0.5px 0 #000, 0.5px -0.5px 0 #000, -0.5px 0.5px 0 #000;">
                        S.Y <?= htmlspecialchars($activeSY) ?>
                    </div>
                </section>
                <!-- Student Portrait Unit (Perfect SVG Oval Fit) -->
                <section style="position:absolute; top:23mm; right:2.5mm; width:27mm; height:33mm; z-index:100;">
                    <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none" style="display:block;">
                        <defs>
                            <clipPath id="oval-mask-<?= $index ?>" clipPathUnits="objectBoundingBox">
                                <ellipse cx="0.5" cy="0.5" rx="0.5" ry="0.5" />
                            </clipPath>
                        </defs>
                        <image href="<?= !empty($req['profile_picture']) ? '../uploads/profiles/'.htmlspecialchars($req['profile_picture']) : '../assets/img/default-photo.png' ?>" 
                               width="100%" height="100%" 
                               class="auto-clean-portrait"
                               preserveAspectRatio="xMidYMid slice" 
                               clip-path="url(#oval-mask-<?= $index ?>)" />
                    </svg>
                </section>
                <?php 
                    $parts = explode(' IN ', $full);
                    $line1 = count($parts) > 1 ? $parts[0] . ' IN' : $full;
                    $line2 = count($parts) > 1 ? $parts[1] : '';
                ?>
                <section style="position:absolute; bottom:21.5mm; width:100%; text-align:center; padding:0 2mm; z-index:100; line-height:1.2;">
                    <div class="serif-bold" style="font-size:5.5pt; color:#fff; letter-spacing:0.8mm; text-transform:uppercase; -webkit-text-stroke: 0.35pt var(--primary); paint-order: stroke fill; transform: scaleY(1.3);">
                        <?= htmlspecialchars($line1) ?>
                    </div>
                    <?php if ($line2): ?>
                        <div class="serif-bold" style="font-size:5.5pt; color:#fff; letter-spacing:0.6mm; margin-top:0.2mm; text-transform:uppercase; -webkit-text-stroke: 0.35pt var(--primary); paint-order: stroke fill; transform: scaleY(1.3);">
                            <?= htmlspecialchars($line2) ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Major Course Abbreviation (Line 3 - White with Blue Outline) -->
                <section style="position:absolute; bottom:14mm; width:100%; text-align:center; z-index:100;">
                    <div class="serif-bold" style="font-size:19pt; color:#fff; opacity:1; letter-spacing:1.5mm; text-transform:uppercase; -webkit-text-stroke: 0.8pt var(--primary); paint-order: stroke fill; text-shadow: none;">
                        <?= htmlspecialchars($abbr) ?>
                    </div>
                </section>

                <footer style="position:absolute; bottom:1.0mm; width:100%; height:10mm; display:flex; align-items:center; justify-content:center; z-index:50; overflow:hidden;">
                    <div class="serif-bold auto-scale" data-max-fs="8.5" style="text-transform:uppercase; font-size:8.5pt; color:#000; letter-spacing:0.2mm; width:100%; text-align:center; white-space:nowrap;">
                        <?= htmlspecialchars($studentFullName) ?>
                    </div>
                </footer>

                <!-- Dynamic Signature Overlay Unit (Shifted Right & Lowered Further) -->
                <div class="sig-overlay" style="bottom:7.0mm; left:50%; transform:translateX(-50%); width:16mm; height:6mm; z-index:200;">
                    <?php if ($sPath): ?>
                        <img src="<?= htmlspecialchars($sPath) ?>" 
                             class="auto-clean-sig"
                             style="width:100%; height:100%; object-fit:contain; opacity:0; transition:opacity 0.2s;">
                    <?php endif; ?>
                </div>
             </article>

            <!-- [BACK SIDE] -->
            <article class="id-card id-back">
                <div style="padding: 2mm 6mm 6mm 6mm; display: flex; flex-direction: column; height: 100%; position: relative;">
                    <!-- Permanent Residence Metadata -->
                    <section style="margin-top: 3.0mm; text-align: center; height: 12mm; overflow: hidden; display: flex; align-items: center; justify-content: center;">
                        <?php 
                            $addrParts = explode(',', $req['address']);
                            $cleanAddr = '';
                            if (count($addrParts) >= 2) {
                                // Try to get the two most relevant parts (usually Brgy and City)
                                // If there are many parts (House, Street, Brgy, City, Province), 
                                // we usually want the 3rd and 4th or last few.
                                // For now, let's take the middle parts if long, or just the first two if short.
                                $trimmed = array_map('trim', $addrParts);
                                // Heuristic: Filter out house numbers (numeric) if possible, but let's keep it simple:
                                // Just take Barangay and City (often the 2nd and 3rd parts in PH addresses)
                                if (count($trimmed) > 3) {
                                    $cleanAddr = $trimmed[count($trimmed)-3] . ', ' . $trimmed[count($trimmed)-2];
                                } else {
                                    $cleanAddr = $trimmed[0] . (isset($trimmed[1]) ? ', '.$trimmed[1] : '');
                                }
                            } else {
                                $cleanAddr = trim($req['address']);
                            }
                            $baseFs = (strlen($cleanAddr) > 10) ? '5' : '8';
                        ?>
                        <div class="auto-scale" data-max-fs="<?= $baseFs ?>" style="font-family:'Times New Roman', serif; font-size:<?= $baseFs ?>pt; font-weight:800; color: #000; line-height:1.2; padding: 0 4mm; width: 100%; text-transform: uppercase;">
                            <?= htmlspecialchars($cleanAddr) ?>
                        </div>
                    </section>

                    <!-- Crisis Notification Protocol -->
                    <section style="margin-top: -2.0mm; text-align: center; height: 12mm; overflow: hidden; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <?php 
                            $ePerson = $req['emergency_contact_person'];
                            $eFs = (strlen($ePerson) > 10) ? '5' : '9.5';
                        ?>
                        <div class="auto-scale" data-max-fs="<?= $eFs ?>" style="font-family:'Times New Roman', serif; font-size:<?= $eFs ?>pt; font-weight:900; color: #000; margin-bottom: 0.1mm; width: 100%; text-transform: uppercase;">
                            <?= htmlspecialchars($ePerson) ?>
                        </div>
                        <div style="font-family:'Times New Roman', serif; font-size:8.5pt; font-weight:800; color:#000; margin-top: 1.0mm;">
                            <?= htmlspecialchars($req['emergency_contact_number']) ?>
                        </div>
                    </section>
                </div>
            </article>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<!-- SYSTEM FEEDBACK UNIT -->
<div id="notifier"></div>

<script>
/**
 * CALIBRATION & MODE ENGINE
 */
function updateMode(m, el) {
    document.body.className = 'mode-' + m;
    document.querySelectorAll('.mode-btn').forEach(btn => btn.classList.remove('active'));
    el.classList.add('active');
    triggerNotification('Printing Mode: ' + m.toUpperCase());
}

function setCalibration(val) {
    document.getElementById('canvasSheet').style.padding = val;
    triggerNotification('A4 Offset Adjusted: ' + val);
}

function runAutoScale() {
    document.querySelectorAll('.auto-scale').forEach(el => {
        let fontSize = parseFloat(el.getAttribute('data-max-fs'));
        const parent = el.parentElement;
        
        // Loop until it fits the parent container's height/width
        while ((el.scrollHeight > parent.offsetHeight || el.scrollWidth > parent.offsetWidth) && fontSize > 4) {
            fontSize -= 0.1;
            el.style.fontSize = fontSize + 'pt';
        }
    });
}

// Execute on load and after updates
window.addEventListener('load', runAutoScale);

function updateGlobalSY(val) {
    document.querySelectorAll('.sy-text').forEach(el => {
        el.innerText = val;
    });
}

function triggerNotification(msg) {
    const n = document.getElementById('notifier');
    n.innerText = msg;
    n.classList.add('active');
    setTimeout(() => { n.classList.remove('active'); }, 3000);
}

/**
 * BATCH FINALIZATION PROTOCOL
 */
function finalizeBatch(bid) {
    if (!confirm('Finalize this batch for distribution? This action is recorded.')) return;
    
    const rb = document.getElementById('relBtn');
    rb.disabled = true;
    rb.innerHTML = '<i class="bi bi-shield-check me-2"></i> SEALING BATCH...';

    const params = new URLSearchParams();
    params.append('batch_id', bid);

    fetch('../api/batch_complete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            triggerNotification('Batch Officially Released');
            rb.style.display = 'none';
        } else {
            alert('Security Alert: ' + data.message);
            rb.disabled = false;
            rb.innerHTML = '<i class="bi bi-send-check-fill"></i> RELEASE TO STUDENTS';
        }
    })
    .catch(ex => {
        console.error(ex);
        triggerNotification('Channel Communication Error');
        rb.disabled = false;
    });
}

/**
 * NUCLEAR SIGNATURE TRANSPARENCY PROCESSOR (V2)
 */
window.addEventListener('load', function() {
    document.querySelectorAll('.auto-clean-sig').forEach(img => {
        if (img.complete) cleanSignature(img);
        else img.onload = () => cleanSignature(img);
    });

    // Portrait Background Removal Logic
    document.querySelectorAll('.auto-clean-portrait').forEach(img => {
        // SVG images need special handling or we convert to data URL
        // For simplicity in this environment, we target the src/href
        const href = img.getAttribute('href');
        if (!href || href.includes('default-photo')) return;
        
        const tempImg = new Image();
        tempImg.crossOrigin = "Anonymous";
        tempImg.src = href;
        tempImg.onload = () => {
            const cleanedDataUrl = cleanPortraitData(tempImg);
            if (cleanedDataUrl) img.setAttribute('href', cleanedDataUrl);
        };
    });
});

function cleanPortraitData(img) {
    try {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        canvas.width = img.naturalWidth;
        canvas.height = img.naturalHeight;
        ctx.drawImage(img, 0, 0);
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const data = imageData.data;
        
        // Sample color from top-left corner for background detection
        const r0 = data[0], g0 = data[1], b0 = data[2];
        
        // If it's already white or very light, we skip to avoid ruining the photo
        if (r0 > 235 && g0 > 235 && b0 > 235) return null;

        const threshold = 45; // Similarity threshold
        for (let i = 0; i < data.length; i += 4) {
            const r = data[i], g = data[i+1], b = data[i+2];
            const distance = Math.sqrt(
                Math.pow(r - r0, 2) + 
                Math.pow(g - g0, 2) + 
                Math.pow(b - b0, 2)
            );
            if (distance < threshold) {
                data[i+3] = 0; // Make transparent
            }
        }
        ctx.putImageData(imageData, 0, 0);
        return canvas.toDataURL();
    } catch (e) {
        console.error("Portrait Clean Error:", e);
        return null;
    }
}

function cleanSignature(img) {
    if (img.dataset.cleaned) return;
    try {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        canvas.width = img.naturalWidth;
        canvas.height = img.naturalHeight;
        
        ctx.drawImage(img, 0, 0);
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const data = imageData.data;
        
        let minX = canvas.width, minY = canvas.height, maxX = 0, maxY = 0;
        let hasInk = false;

        for (let i = 0; i < data.length; i += 4) {
            const r = data[i], g = data[i+1], b = data[i+2];
            const avg = (r + g + b) / 3;
            if (avg > 180) {
                data[i+3] = 0;
            } else {
                data[i] = 0; data[i+1] = 0; data[i+2] = 0;
                const x = (i / 4) % canvas.width;
                const y = Math.floor((i / 4) / canvas.width);
                hasInk = true;
                if (x < minX) minX = x;
                if (x > maxX) maxX = x;
                if (y < minY) minY = y;
                if (y > maxY) maxY = y;
            }
        }
        
        if (hasInk) {
            const cropW = maxX - minX + 1;
            const cropH = maxY - minY + 1;
            const croppedCanvas = document.createElement('canvas');
            croppedCanvas.width = cropW;
            croppedCanvas.height = cropH;
            const croppedCtx = croppedCanvas.getContext('2d');
            ctx.putImageData(imageData, 0, 0);
            croppedCtx.drawImage(canvas, minX, minY, cropW, cropH, 0, 0, cropW, cropH);
            img.src = croppedCanvas.toDataURL();
        } else {
            ctx.putImageData(imageData, 0, 0);
            img.src = canvas.toDataURL();
        }
        img.dataset.cleaned = "true";
        img.style.opacity = "1"; // Show only when clean
    } catch (e) {
        console.error("Transparency Error:", e);
        img.style.opacity = "1"; // Fallback show
        img.style.mixBlendMode = "multiply";
    }
}
</script>
</body>
</html>
