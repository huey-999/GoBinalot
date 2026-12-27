<?php
include 'includes/config.php';
include 'includes/auth.php';

if (empty($_SESSION['pending_verification_user_id'])) {
    $_SESSION['toast'] = [
        'type' => 'danger',
        'message' => 'Please log in first to verify your account.'
    ];
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['pending_verification_user_id'];
$userEmail = '';
$userName = '';
try {
    $stmt = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = :uid");
    $stmt->execute([':uid' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $userEmail = $user['email'];
        $userName = trim($user['first_name'] . ' ' . $user['last_name']);
    }
} catch (\PDOException $e) {
    $userEmail = '';
    $userName = '';
}

if (empty($userEmail)) {
    $_SESSION['toast'] = [
        'type' => 'danger',
        'message' => 'User not found. Please log in again.'
    ];
    unset($_SESSION['pending_verification_user_id']);
    header('Location: login.php');
    exit;
}

$pageTitle = 'Verify Account';
include 'includes/header.php';
?>

<!-- ==========================================================================
   ========================= VERIFY CODE SECTION ==============================
   ========================================================================== -->
<main class="login-container">
    <div class="container d-flex justify-content-center">
      <div class="login-card login-card-compact">
        
        <!-- Header -->
        <div class="text-center mb-4">
          <h2 class="fw-bold text-success mt-1">Verify Your Account</h2>
          <p class="text-muted small mb-0">Enter the 6-digit code sent to <strong><?= htmlspecialchars($userEmail) ?></strong>.</p>
        </div>

        <!-- Alert Notification Box -->
        <div id="verifyAlert" class="alert alert-danger d-none py-2 small" role="alert">
          Please fix the errors below before submitting.
        </div>

        <!-- Verify Code Form -->
        <form action="includes/actions.php" method="post" id="verifyCodeForm" class="needs-validation" novalidate>
          <input type="hidden" name="form_type" value="verify_code">
          <?= csrfField() ?>

          <!-- Code Input -->
          <div class="mb-3">
            <label for="verify_code" class="form-label fw-semibold small">Verification Code</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
              <input type="text" class="form-control text-center" id="verify_code" name="verify_code" placeholder="000000" maxlength="6" inputmode="numeric" required>
            </div>
            <div class="invalid-feedback">Please enter the 6-digit code sent to your email.</div>
          </div>

          <!-- Submit Button -->
          <button type="submit" name="verify" class="btn btn-primary-custom w-100 py-2.5 text-uppercase fw-bold">
            <i class="fa-solid fa-check me-2"></i>Verify Code
          </button>
        </form>

        <!-- Divider -->
        <div class="text-center my-3">
          <span class="small text-muted">Or</span>
        </div>

        <!-- Resend Code Form -->
        <form action="includes/actions.php" method="post" id="resendCodeForm" class="needs-validation" novalidate>
          <input type="hidden" name="form_type" value="resend_code">
          <?= csrfField() ?>

          <!-- Resend Button -->
          <button type="submit" name="resend" class="btn btn-outline-secondary w-100 py-2.5 text-uppercase fw-bold">
            <i class="fa-solid fa-rotate-right me-2"></i>Resend Code
          </button>
        </form>

        <!-- Back to Login Link Footer -->
        <div class="text-center mt-4">
          <p class="small text-muted mb-0">
            Already verified? 
            <a href="login.php" class="fw-bold text-success text-decoration-none">Log in here</a>
          </p>
        </div>

      </div>
    </div>
  </main>

<?php include 'includes/footer.php'; ?>
