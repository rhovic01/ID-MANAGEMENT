<?php
// ============================================================
// API: Submit ID Request
// ============================================================
ini_set('display_errors', 0);
set_exception_handler(function($e) {
    if (!headers_sent()) header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
});
set_error_handler(function($errno, $errstr) {
    if (!headers_sent()) header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => "PHP Error: $errstr"]);
    exit;
});
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

require_once '../includes/db.php';

// ── Input Validation ──────────────────────────────────────────
$required = ['request_type','first_name','last_name','course','year_level','section',
             'address','email','mobile_number','emergency_contact_person','emergency_contact_number'];

foreach ($required as $field) {
    if (empty(trim($_POST[$field] ?? ''))) {
        echo json_encode(['success' => false, 'message' => "Field '$field' is required."]);
        exit;
    }
}

$type     = trim($_POST['request_type']);
$validTypes = ['Normal','Scholar','Rush','Lost'];
if (!in_array($type, $validTypes, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request type.']);
    exit;
}

$email  = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
$mobile = preg_replace('/\D/', '', trim($_POST['mobile_number']));

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}
if (!preg_match('/^(9\d{9}|09\d{9})$/', $mobile)) {
    echo json_encode(['success' => false, 'message' => 'Invalid mobile number format (09XXXXXXXXX).']);
    exit;
}

// Normalize mobile
if (strlen($mobile) === 10) $mobile = '0'.$mobile;

// Signature is required
$sigData = trim($_POST['signature_data'] ?? '');
if (empty($sigData) || strpos($sigData, 'data:image/') !== 0) {
    echo json_encode(['success' => false, 'message' => 'Digital signature is required.']);
    exit;
}

// Affidavit required for Lost
if ($type === 'Lost' && empty($_FILES['affidavit_file']['tmp_name'])) {
    echo json_encode(['success' => false, 'message' => 'Affidavit of Loss is required for Lost ID requests.']);
    exit;
}

// Profile picture required
if (empty($_FILES['profile_picture']['tmp_name'])) {
    echo json_encode(['success' => false, 'message' => 'Profile picture is required.']);
    exit;
}

// ── Upload Helper ─────────────────────────────────────────────
function ensureDir(string $path): bool {
    if (is_dir($path)) return true;
    // Try to create recursively; suppress warning and check result
    return @mkdir($path, 0777, true);
}

function gcUpload(array $file, string $dir, array $allowedTypes, int $maxBytes = 5242880): array {
    $uploadDir = __DIR__ . '/../uploads/' . $dir . '/';
    if (!ensureDir($uploadDir)) {
        return ['ok' => false, 'msg' => "Cannot create upload directory: $uploadDir — check folder permissions."];
    }

    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = mime_content_type($file['tmp_name']);

    foreach ($allowedTypes as [$allowedMime, $allowedExt]) {
        if (strpos($mime, $allowedMime) !== false && $ext === $allowedExt) {
            if ($file['size'] > $maxBytes) return ['ok' => false, 'msg' => 'File too large (max 5MB).'];
            $fname = uniqid('', true) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . $fname))
                return ['ok' => false, 'msg' => 'File upload failed.'];
            return ['ok' => true, 'name' => $fname];
        }
    }
    return ['ok' => false, 'msg' => 'Invalid file type.'];
}

function saveBase64Image(string $data, string $dir): array {
    $uploadDir = __DIR__ . '/../uploads/' . $dir . '/';
    if (!ensureDir($uploadDir)) {
        return ['ok' => false, 'msg' => "Cannot create upload directory: $uploadDir — check folder permissions."];
    }

    $data = preg_replace('/^data:image\/\w+;base64,/', '', $data);
    $raw  = base64_decode($data, true);
    if (!$raw || strlen($raw) < 100) return ['ok' => false, 'msg' => 'Invalid image data.'];
    if (strlen($raw) > 2097152) return ['ok' => false, 'msg' => 'Signature image too large.'];

    $fname = uniqid('sig_', true) . '.png';
    file_put_contents($uploadDir . $fname, $raw);
    return ['ok' => true, 'name' => $fname];
}

// ── Upload Files ──────────────────────────────────────────────
$imageTypes = [['image/jpeg','jpg'],['image/jpeg','jpeg'],['image/png','png'],['image/webp','webp']];

$photoRes = gcUpload($_FILES['profile_picture'], 'profiles', $imageTypes);
if (!$photoRes['ok']) {
    echo json_encode(['success' => false, 'message' => 'Profile photo: ' . $photoRes['msg']]);
    exit;
}

$sigRes = saveBase64Image($sigData, 'signatures');
if (!$sigRes['ok']) {
    echo json_encode(['success' => false, 'message' => 'Signature: ' . $sigRes['msg']]);
    exit;
}

$affidavitName = null;
if ($type === 'Lost' && !empty($_FILES['affidavit_file']['tmp_name'])) {
    $affTypes = [['image/jpeg','jpg'],['image/jpeg','jpeg'],['image/png','png'],['application/pdf','pdf']];
    $affRes   = gcUpload($_FILES['affidavit_file'], 'affidavits', $affTypes, 10485760);
    if (!$affRes['ok']) {
        echo json_encode(['success' => false, 'message' => 'Affidavit: ' . $affRes['msg']]);
        exit;
    }
    $affidavitName = $affRes['name'];
}

// ── Determine initial status & payment ───────────────────────
$needsPayment = in_array($type, ['Rush','Lost'], true);
$initStatus   = $needsPayment ? 'Waiting for Payment' : 'Waiting for Admin Approval';
$payStatus    = $needsPayment ? 'Pending' : 'Not Required';

// ── Generate IDs & Insert ─────────────────────────────────────
try {
    $pdo->beginTransaction();

    $refNum  = generateReferenceNumber($pdo);
    $studId  = generateStudentId($pdo);

    $stmt = $pdo->prepare("INSERT INTO requests
        (reference_number, student_id, request_type,
         first_name, middle_name, last_name, course, year_level, section,
         address, email, mobile_number,
         emergency_contact_person, emergency_contact_number,
         profile_picture, signature, affidavit_file,
         status, payment_status)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

    $stmt->execute([
        $refNum, $studId, $type,
        trim($_POST['first_name']), trim($_POST['middle_name'] ?? ''), trim($_POST['last_name']),
        trim($_POST['course']), trim($_POST['year_level']), trim($_POST['section']),
        trim($_POST['address']), $email, $mobile,
        trim($_POST['emergency_contact_person']), trim($_POST['emergency_contact_number']),
        $photoRes['name'], $sigRes['name'], $affidavitName,
        $initStatus, $payStatus
    ]);

    $requestId = (int)$pdo->lastInsertId();

    if ($initStatus === 'Waiting for Admin Approval') {
        assignRequestQueueNumber($pdo, $requestId);
    }

    // Queue welcome notification
    $notif = "Hello " . trim($_POST['first_name']) . ", your ID request has been submitted!\n" .
             "Reference Number: $refNum\nStudent ID: $studId\nType: $type\n" .
             ($needsPayment ? "Please proceed to the Cashier to complete payment." : "Your request is now pending Admin review.");
    queueNotification($pdo, $requestId, 'System', 'Request Submitted', $notif, $email, $mobile);

    $pdo->commit();

    echo json_encode([
        'success'          => true,
        'reference_number' => $refNum,
        'student_id'       => $studId,
        'request_type'     => $type,
        'message'          => 'Request submitted successfully!',
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Clean up uploaded files on DB error
    if (!empty($photoRes['name']))    @unlink(__DIR__.'/../uploads/profiles/'.$photoRes['name']);
    if (!empty($sigRes['name']))      @unlink(__DIR__.'/../uploads/signatures/'.$sigRes['name']);
    if (!empty($affidavitName))       @unlink(__DIR__.'/../uploads/affidavits/'.$affidavitName);

    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        echo json_encode(['success' => false, 'message' => 'A duplicate request was detected. Please try again.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Submission failed: ' . $e->getMessage()]);
    }
}
