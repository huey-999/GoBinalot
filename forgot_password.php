<?php
include 'includes/config.php';
include 'includes/auth.php';
redirectIfAuthenticated('gb/dashboard.php');

// Set title and meta
$pageTitle = 'Forgot Password';
include 'includes/header.php';
?>

<!-- ==========================================================================
   ========================= FORGOT PASSWORD SECTION ==========================
   ========================================================================== -->
<main class="login-container">
    <div class="container d-flex justify-content-center">
      <div class="login-card">
        
        <!-- Header -->
        <div class="text-center mb-4">
          <h2 class="fw-bold text-success mt-1">Forgot Password</h2>
          <p class="text-muted small mb-0">Enter your email address to receive a password reset link.</p>
        </div>

        <!-- Alert Notification Box -->
        <div id="loginAlert" class="alert alert-danger d-none py-2 small" role="alert">
          Invalid email address. Please try again.
        </div>

        <!-- Forgot Password Form -->
        <form action="includes/actions.php" method="post" id="forgotForm" class="needs-validation">
          <input type="hidden" name="form_type" value="forgot_password">
          
          <!-- Email Input -->
          <div class="mb-3">
            <label for="forgotEmail" class="form-label fw-semibold small">Email Address</label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
              <input type="email" class="form-control" id="forgotEmail" name="forgotEmail" placeholder="juan@example.com" required>
            </div>
            <div class="invalid-feedback">Please enter a valid email address.</div>
          </div>

          <!-- Captcha / Rate Limit Notice -->
          <p class="text-muted small mt-3">
            If you have requested a reset recently, please wait before trying again.
          </p>

          <!-- Submit Button -->
          <button type="submit" name="login" class="btn btn-primary-custom w-100 py-2.5 text-uppercase fw-bold mt-3">
            <i class="fa-solid fa-right-to-bracket me-2"></i>Send Reset Link
          </button>
        </form>

        <!-- Register Link Footer -->
        <div class="text-center mt-4">
          <p class="small text-muted mb-0">
            Don't have an account yet? 
            <a href="register.php" class="fw-bold text-success text-decoration-none">Create Account</a>
          </p>
        </div>
      </div>
    </div>
  </main>

<?php include 'includes/footer.php'; ?>