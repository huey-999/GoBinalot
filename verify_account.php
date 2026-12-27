<?php
include 'includes/config.php';
include 'includes/auth.php';

$token = trim($_GET['token'] ?? '');

if (empty($token)) {
    $_SESSION['toast'] = [
        'type' => 'danger',
        'message' => 'Invalid or missing verification token.'
    ];
    header('Location: login.php');
    exit;
}

try {
    // Validate token
    $stmt = $conn->prepare("SELECT av.id AS verify_id, av.user_id, u.is_active FROM account_verifications av JOIN users u ON u.id = av.user_id WHERE av.token = :token AND av.used_at IS NULL AND av.expires_at > NOW() AND u.deleted_at IS NULL");
    $stmt->execute([':token' => $token]);
    $verify = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$verify) {
        // Check if token exists but expired and user still unverified -> auto-resend
        $expiredStmt = $conn->prepare("SELECT av.user_id, u.is_active FROM account_verifications av JOIN users u ON u.id = av.user_id WHERE av.token = :token AND u.deleted_at IS NULL ORDER BY av.id DESC LIMIT 1");
        $expiredStmt->execute([':token' => $token]);
        $expiredUser = $expiredStmt->fetch(PDO::FETCH_ASSOC);

        $resendStatus = 'sent';
        if ($expiredUser && (int) $expiredUser['is_active'] === 0) {
            $resendStatus = autoResendVerificationForUser($conn, (int) $expiredUser['user_id']);
        }

        $toastMessage = 'This verification link has expired or is invalid.';
        if ($resendStatus === 'sent') {
            $toastMessage .= ' A new verification code has been sent to your email.';
        }

        $_SESSION['toast'] = [
            'type' => 'danger',
            'message' => $toastMessage
        ];
        header('Location: login.php');
        exit;
    }

    $conn->beginTransaction();

    // Mark account as active
    $conn->prepare("UPDATE users SET is_active = 1 WHERE id = :id")
        ->execute([':id' => $verify['user_id']]);

    // Mark this token as used
    $conn->prepare("UPDATE account_verifications SET used_at = NOW() WHERE id = :id")
        ->execute([':id' => $verify['verify_id']]);

    // Revoke all other unused tokens for this user
    $conn->prepare("UPDATE account_verifications SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL AND id != :id")
        ->execute([':uid' => $verify['user_id'], ':id' => $verify['verify_id']]);

    $conn->commit();

    if ((int) $verify['is_active'] === 1) {
        $_SESSION['toast'] = [
            'type' => 'info',
            'message' => 'Your account was already verified. You can log in now.'
        ];
    } else {
        $_SESSION['toast'] = [
            'type' => 'success',
            'message' => 'Your account has been verified! You can now log in.'
        ];
    }
    header('Location: login.php');
    exit;
} catch (\PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    $_SESSION['toast'] = [
        'type' => 'danger',
        'message' => 'Unable to verify account right now.'
    ];
    header('Location: login.php');
    exit;
}
