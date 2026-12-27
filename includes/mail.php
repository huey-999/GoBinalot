<?php
/**
 * Send password reset email via PHPMailer.
 *
 * @param string $toEmail Recipient email address
 * @param string $toName Recipient display name
 * @param string $token Password reset token
 * @return bool True on success, false on failure
 */
function sendResetEmail(string $toEmail, string $toName, string $token): bool
{
    $mail = null;
    try {
        require_once __DIR__ . '/phpmailer/PHPMailer-master/src/PHPMailer.php';
        require_once __DIR__ . '/phpmailer/PHPMailer-master/src/SMTP.php';
        require_once __DIR__ . '/phpmailer/PHPMailer-master/src/Exception.php';

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        if (defined('DEBUG_SMTP') && DEBUG_SMTP) {
            $mail->SMTPDebug = 2;
        }

        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->Port = SMTP_PORT;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);

        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/GoBinalot';
        $resetUrl = $baseUrl . '/reset_password.php?token=' . urlencode($token);

        $mail->Subject = 'Password Reset Request';
        $mail->Body = '
            <html><body style="font-family:Arial,sans-serif;color:#333;">
            <div style="max-width:600px;margin:0 auto;padding:20px;">
                <h2 style="color:#2e6f40;">Password Reset Request</h2>
                <p>Hi ' . htmlspecialchars($toName) . ',</p>
                <p>We received a request to reset your password. Click the button below to set a new password:</p>
                <p style="text-align:center;margin:30px 0;">
                    <a href="' . $resetUrl . '" style="background:#2e6f40;color:#fff;padding:12px 24px;text-decoration:none;border-radius:6px;font-weight:bold;">Reset Password</a>
                </p>
                <p>Or copy and paste this link into your browser:</p>
                <p style="word-break:break-all;font-size:12px;color:#666;">' . $resetUrl . '</p>
                <p style="color:#999;font-size:12px;">This link will expire in 1 hour. If you did not request this, please ignore this email.</p>
                <p style="color:#999;font-size:12px;">— GoBinalot</p>
            </div>
            </body></html>';
        $mail->AltBody = 'Password reset requested. Visit ' . $resetUrl . ' to reset your password. This link expires in 1 hour.';

        $mail->send();
        return true;
    } catch (\Throwable $e) {
        $errorInfo = $mail ? $mail->ErrorInfo : '(PHPMailer not initialized)';
        error_log('Password reset email failed: [' . $e->getMessage() . '] ErrorInfo: ' . $errorInfo);
        return false;
    }
}

/**
 * Send account verification email via PHPMailer.
 *
 * @param string $toEmail Recipient email address
 * @param string $toName Recipient display name
 * @param string $code 6-digit verification code
 * @return bool True on success, false on failure
 */
function sendVerificationEmail(string $toEmail, string $toName, string $code): bool
{
    $mail = null;
    try {
        require_once __DIR__ . '/phpmailer/PHPMailer-master/src/PHPMailer.php';
        require_once __DIR__ . '/phpmailer/PHPMailer-master/src/SMTP.php';
        require_once __DIR__ . '/phpmailer/PHPMailer-master/src/Exception.php';

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        if (defined('DEBUG_SMTP') && DEBUG_SMTP) {
            $mail->SMTPDebug = 2;
        }

        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->Port = SMTP_PORT;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);

        $mail->Subject = 'Verify Your Account';
        $mail->Body = '
            <html><body style="font-family:Arial,sans-serif;color:#333;">
            <div style="max-width:600px;margin:0 auto;padding:20px;">
                <h2 style="color:#2e6f40;">Verify Your Account</h2>
                <p>Hi ' . htmlspecialchars($toName) . ',</p>
                <p>Thank you for creating an account with GoBinalot. Enter this 6-digit code on the verification page to verify your account:</p>
                <p style="text-align:center;font-size:24px;font-weight:bold;letter-spacing:4px;background:#f4f4f4;padding:12px;border-radius:8px;color:#2e6f40;">' . htmlspecialchars($code) . '</p>
                <p style="color:#999;font-size:12px;">This code will expire in 24 hours. If you did not create an account, please ignore this email.</p>
                <p style="color:#999;font-size:12px;">— GoBinalot</p>
            </div>
            </body></html>';
        $mail->AltBody = 'Verify your account. Enter this code on the verification page: ' . $code . '. This code expires in 24 hours.';

        $mail->send();
        return true;
    } catch (\Throwable $e) {
        $errorInfo = $mail ? $mail->ErrorInfo : '(PHPMailer not initialized)';
        error_log('Account verification email failed: [' . $e->getMessage() . '] ErrorInfo: ' . $errorInfo);
        return false;
    }
}