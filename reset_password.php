<?php
include 'includes/config.php';
include 'includes/auth.php';
redirectIfAuthenticated('gb/dashboard.php');

// Validate token
$token = trim($_GET['token'] ?? '');
if (empty($token)) {
    setToast('danger', 'Invalid or missing reset token.');
    header('Location: login.php');
    exit;
}

// Check token validity
$tokenValid = false;
try {
    $stmt = $conn->prepare("SELECT id, expires_at FROM password_resets WHERE token = :token AND used_at IS NULL AND expires_at > NOW()");
    $stmt->execute([':token' => $token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $tokenValid = $row !== false;
} catch (\PDOException $e) {
    $tokenValid = false;
}

if (!$tokenValid) {
    setToast('danger', 'This reset link has expired or is invalid.');
    header('Location: login.php');
    exit;
}

// Verify token belongs to an active user
$userId = null;
try {
    $stmt = $conn->prepare("SELECT u.id, u.first_name, u.last_name FROM users u JOIN password_resets pr ON pr.user_id = u.id WHERE pr.token = :token AND pr.used_at IS NULL AND pr.expires_at > NOW()");
    $stmt->execute([':token' => $token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && (int) $row['id'] > 0) {
        // Check user is active
        $stmt2 = $conn->prepare("SELECT id FROM users WHERE id = :id AND is_active = 1 AND deleted_at IS NULL");
        $stmt2->execute([':id' => $row['id']]);
        if ($stmt2->fetch(PDO::FETCH_ASSOC)) {
            $userId = (int) $row['id'];
        }
    }
} catch (\PDOException $e) {
    $userId = null;
}

// If no valid user, redirect back
if (!$userId) {
    setToast('danger', 'This reset link has expired or is invalid.');
    header('Location: login.php');
    exit;
}

$pageTitle = 'Reset Password';
include 'includes/header.php';
?>

<!-- ==========================================================================
   ========================= RESET PASSWORD SECTION =========================
   ========================================================================== -->
<main class="login-container">
    <div class="container d-flex justify-content-center">
      <div class="login-card">
        
        <!-- Header -->
        <div class="text-center mb-4">
          <h2 class="fw-bold text-success mt-1">Reset Password</h2>
          <p class="text-muted small mb-0">Choose a new password for your account.</p>
        </div>

        <!-- Alert Notification Box -->
        <div id="resetAlert" class="alert alert-danger d-none py-2 small" role="alert">
          Please fix the errors below before submitting.
        </div>

        <!-- Reset Password Form -->
        <form action="includes/actions.php" method="post" id="resetForm" class="needs-validation" novalidate>
          <input type="hidden" name="form_type" value="reset_password">
          <input type="hidden" name="reset_token" value="<?= htmlspecialchars($token) ?>">

          <!-- New Password -->
          <div class="mb-3">
            <label for="newPassword" class="form-label fw-semibold small">New Password</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
              <input type="password" class="form-control" id="newPassword" name="newPassword" placeholder="At least 8 characters" minlength="8" required>
              <button class="btn btn-outline-secondary" type="button" id="toggleNewPasswordBtn">
                <i class="fa-solid fa-eye" id="toggleNewPasswordIcon"></i>
              </button>
            </div>
            <div class="invalid-feedback">Password must be at least 8 characters long.</div>
            <div id="resetPasswordStrength" class="password-strength-bar bg-secondary-subtle"></div>
          </div>

          <!-- Confirm New Password -->
          <div class="mb-3">
            <label for="confirmNewPassword" class="form-label fw-semibold small">Confirm New Password</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa-solid fa-shield-halved"></i></span>
              <input type="password" class="form-control" id="confirmNewPassword" name="confirmNewPassword" placeholder="Re-enter password" required>
              <button class="btn btn-outline-secondary" type="button" id="toggleConfirmNewPasswordBtn">
                <i class="fa-solid fa-eye" id="toggleConfirmNewPasswordIcon"></i>
              </button>
            </div>
            <div class="invalid-feedback" id="confirmNewPasswordFeedback">Please confirm your new password.</div>
          </div>

          <!-- Submit Button -->
          <button type="submit" name="reset" class="btn btn-primary-custom w-100 py-2.5 text-uppercase fw-bold">
            <i class="fa-solid fa-right-to-bracket me-2"></i>Reset Password
          </button>
        </form>

      </div>
    </div>
  </main>

<?php include 'includes/footer.php'; ?>