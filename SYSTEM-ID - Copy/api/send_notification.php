<?php
// ============================================================
// API: Dispatch Queued Notifications (Email + SMS)
// Run via cron: */5 * * * * php /path/to/api/send_notification.php
// OR call manually from admin for immediate dispatch
// ============================================================
if (PHP_SAPI !== 'cli') {
    // Allow authenticated admins to trigger manually
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

require_once __DIR__ . '/../includes/db.php';

$sent = 0; $failed = 0;

// Fetch pending notifications (process max 50 at a time)
$pending = $pdo->query(
    "SELECT * FROM notifications WHERE status='Pending'
     ORDER BY created_at ASC LIMIT 50"
)->fetchAll();

foreach ($pending as $n) {
    $ok = false;

    if ($n['type'] === 'Email' && !empty($n['recipient_email'])) {
        $ok = sendEmail(
            $pdo,
            $n['recipient_email'],
            $n['subject'],
            $n['message']
        );

    } elseif ($n['type'] === 'SMS' && !empty($n['recipient_phone'])) {
        $ok = sendSMS(
            $pdo,
            $n['recipient_phone'],
            $n['message']
        );

    } elseif ($n['type'] === 'System') {
        // System notifications are informational only — mark as sent
        $ok = true;
    }

    $status = $ok ? 'Sent' : 'Failed';
    $pdo->prepare("UPDATE notifications SET status=?, sent_at=NOW() WHERE id=?")
        ->execute([$status, $n['id']]);

    $ok ? $sent++ : $failed++;
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json');
    echo json_encode(['sent' => $sent, 'failed' => $failed, 'total' => count($pending)]);
}

// ── Email Sender (PHPMailer-compatible stub) ──────────────────
function sendEmail(PDO $pdo, string $to, string $subject, string $body): bool {
    // Load SMTP settings
    $host  = getSetting($pdo, 'smtp_host', '');
    $port  = (int)getSetting($pdo, 'smtp_port', '587');
    $user  = getSetting($pdo, 'smtp_user', '');
    $pass  = getSetting($pdo, 'smtp_pass', '');
    $from  = $user ?: 'noreply@granby.edu.ph';
    $school = getSetting($pdo, 'school_name', 'Granby Colleges');

    if (!$host || !$user) return false;

    // Use PHPMailer if installed (composer), else fall back to mail()
    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $user;
            $mail->Password   = $pass;
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $port;
            $mail->setFrom($from, $school . ' ID System');
            $mail->addAddress($to);
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->send();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    // Fallback: PHP mail()
    $headers  = "From: $school ID System <$from>\r\n";
    $headers .= "Reply-To: $from\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, $subject, $body, $headers);
}

// ── SMS Sender (Semaphore API stub) ──────────────────────────
function sendSMS(PDO $pdo, string $phone, string $message): bool {
    $apiKey = getSetting($pdo, 'sms_api_key', '');
    $sender = getSetting($pdo, 'sms_sender', 'GCID');

    if (!$apiKey) return false;

    // Normalize PH phone: 09XXXXXXXXX → 639XXXXXXXXX
    $phone = preg_replace('/\D/', '', $phone);
    if (strlen($phone) === 11 && $phone[0] === '0') {
        $phone = '63' . substr($phone, 1);
    }

    // Semaphore API
    $postData = [
        'apikey'      => $apiKey,
        'number'      => $phone,
        'message'     => substr($message, 0, 160),
        'sendername'  => $sender,
    ];

    $ch = curl_init('https://api.semaphore.co/api/v4/messages');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200 && $res) {
        $data = json_decode($res, true);
        return !empty($data[0]['message_id']);
    }
    return false;
}
