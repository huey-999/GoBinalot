<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once __DIR__ . '/mail.php';

function ensureAccountVerificationTables(PDO $conn): void
{
    $col = $conn->query("SHOW COLUMNS FROM account_verifications LIKE 'code'")->fetch(PDO::FETCH_ASSOC);
    if (!$col) {
        $conn->exec("ALTER TABLE account_verifications ADD COLUMN code VARCHAR(6) DEFAULT NULL");
    }
}

function redirectIfAuthenticated(string $to = 'gb/dashboard.php'): void
{
    if (isset($_SESSION['user_data']['id'])) {
        header('Location: ' . $to);
        exit;
    }
}

function autoResendVerificationForUser(PDO $conn, int $userId): string
{
    ensureAccountVerificationTables($conn);

    // Check if there's already an unused, unexpired code for this user
    $activeStmt = $conn->prepare("SELECT id FROM account_verifications WHERE user_id = :uid AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
    $activeStmt->execute([':uid' => $userId]);
    if ($activeStmt->fetchColumn()) {
        return 'already_sent';
    }

    // Rate limit: max 3 requests per hour
    $rateStmt = $conn->prepare("SELECT COUNT(*) FROM account_verifications WHERE user_id = :uid AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $rateStmt->execute([':uid' => $userId]);
    $recentCount = (int) $rateStmt->fetchColumn();

    if ($recentCount >= 3) {
        return 'rate_limited';
    }

    // Invalidate existing unused tokens
    $conn->prepare("UPDATE account_verifications SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL")
        ->execute([':uid' => $userId]);

    $token = bin2hex(random_bytes(32));
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $insertStmt = $conn->prepare("INSERT INTO account_verifications (user_id, token, code, expires_at, created_at) VALUES (:uid, :token, :code, DATE_ADD(NOW(), INTERVAL :hours HOUR), NOW())");
    $insertStmt->execute([
        ':uid' => $userId,
        ':token' => $token,
        ':code' => $code,
        ':hours' => ACCOUNT_VERIFY_EXPIRE_HOURS,
    ]);

    // Fetch user for full name and email
    $userStmt = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = :uid");
    $userStmt->execute([':uid' => $userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $fullName = trim($user['first_name'] . ' ' . $user['last_name']);
        @sendVerificationEmail($user['email'], $fullName, $code);
    }
    logActivity($conn, $userId, 'account_resend_verification', 'user', $userId);

    return 'sent';
}

function requireLogin(string $to = 'login.php'): void
{
    if (!isset($_SESSION['user_data']['id'])) {
        header('Location: ' . $to);
        exit;
    }
}