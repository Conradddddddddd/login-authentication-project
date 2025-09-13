<?php

session_start();

$message = '';

// Initialize email verification session state
if (!isset($_SESSION['email_verification'])) {
    $_SESSION['email_verification'] = [
        'email' => null,
        'code' => null,
        'expires_at' => null,
        'verified' => false
    ];
}

// Preserve in-progress registration fields across verification submits
if (!isset($_SESSION['pending_registration'])) {
    $_SESSION['pending_registration'] = [
        'username' => '',
        'password' => ''
    ];
}

function generate_verification_code($length = 6) {
    $digits = '0123456789';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $digits[random_int(0, strlen($digits) - 1)];
    }
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'register';

    // Capture fields from any submit to keep them sticky
    if (isset($_POST['username'])) {
        $_SESSION['pending_registration']['username'] = (string)$_POST['username'];
    }
    if (isset($_POST['password'])) {
        $_SESSION['pending_registration']['password'] = (string)$_POST['password'];
    }

    if ($action === 'send_code') {
        $rawEmail = trim($_POST['email'] ?? '');
        if (!filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
        } else {
            $code = generate_verification_code();
            $_SESSION['email_verification']['email'] = $rawEmail;
            $_SESSION['email_verification']['code'] = $code;
            $_SESSION['email_verification']['expires_at'] = time() + 600; // 10 minutes
            $_SESSION['email_verification']['verified'] = false;

            // Load SMTP config and pass to Python mailer
            $smtp = @include __DIR__ . '/smtp_config.php';
            if (!is_array($smtp)) { $smtp = []; }
            $host = escapeshellarg($smtp['SMTP_HOST'] ?? 'smtp.gmail.com');
            $port = escapeshellarg((string)($smtp['SMTP_PORT'] ?? '587'));
            $user = escapeshellarg($smtp['SMTP_USER'] ?? '');
            $pass = escapeshellarg($smtp['SMTP_PASS'] ?? '');
            $fromEmail = escapeshellarg($smtp['FROM_EMAIL'] ?? '');
            $fromName = escapeshellarg($smtp['FROM_NAME'] ?? 'Account Verification');

            $emailArg = escapeshellarg($rawEmail);
            $codeArg = escapeshellarg($code);
            $cmd = "python send_code.py $emailArg $codeArg --smtp-host $host --smtp-port $port --smtp-user $user --smtp-pass $pass --from-email $fromEmail --from-name $fromName 2>&1";
            $sendOutput = shell_exec($cmd);

            if (strpos($sendOutput, 'sent') !== false) {
                $message = 'Verification code sent. Please check your email.';
            } else {
                $message = 'Failed to send email. Check SMTP settings in smtp_config.php.';
            }
        }
    } elseif ($action === 'verify_code') {
        $inputCode = trim($_POST['verify_code'] ?? '');
        $state = $_SESSION['email_verification'];
        if (!$state['code'] || !$state['expires_at'] || time() > $state['expires_at']) {
            $message = 'Verification code expired. Please resend.';
        } elseif ($inputCode !== $state['code']) {
            $message = 'Invalid verification code.';
        } else {
            $_SESSION['email_verification']['verified'] = true;
            $message = 'Email verified. You can now complete registration.';
        }
    } else { // register
        $rawUsername = trim($_POST['username'] ?? '');
        $rawPassword = trim((string)($_POST['password'] ?? ''));
        $rawEmail = trim($_POST['email'] ?? '');

        if (strlen($rawUsername) < 6) {
            $message = 'Username must be at least 6 characters.';
        } elseif (strlen($rawPassword) < 8) {
        $message = 'Password must be at least 8 characters.';
        } elseif (!preg_match('/\d/', $rawPassword) || !preg_match('/[^A-Za-z0-9]/', $rawPassword)) {
        $message = 'Password must include at least one number and one special character (min 8).';
        } elseif (!$_SESSION['email_verification']['verified'] || $_SESSION['email_verification']['email'] !== $rawEmail) {
            $message = 'Please verify your email first.';
        } else {
            $username = escapeshellarg($rawUsername);
            $password = escapeshellarg($rawPassword);
            $email = escapeshellarg($rawEmail);

            // Call the Python script
            $output = shell_exec("python register.py $username $password $email 2>&1");
            $message = nl2br(htmlspecialchars($output));

            if (strpos($output, "registered successfully") !== false) {
                // Clear verification state and redirect
                $_SESSION['email_verification'] = [
                    'email' => null,
                    'code' => null,
                    'expires_at' => null,
                    'verified' => false
                ];
                // Clear pending fields on success
                $_SESSION['pending_registration'] = [
                    'username' => '',
                    'password' => ''
                ];
                header('Location: login.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
    </style>
    <script>
    // Keep hidden fields in sync for the verification forms
    function syncHidden(formId, userIdSrc, passIdSrc, userIdDst, passIdDst) {
        var f = document.getElementById(formId);
        if (!f) return;
        f.addEventListener('submit', function() {
            var u = document.getElementById(userIdSrc);
            var p = document.getElementById(passIdSrc);
            var hu = document.getElementById(userIdDst);
            var hp = document.getElementById(passIdDst);
            if (u && hu) hu.value = u.value;
            if (p && hp) hp.value = p.value;
        });
    }
    window.addEventListener('DOMContentLoaded', function() {
        syncHidden('send_code_form', 'reg_username', 'reg_password', 'send_code_username', 'send_code_password');
        syncHidden('verify_code_form', 'reg_username', 'reg_password', 'verify_code_username', 'verify_code_password');
    });
    </script>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="card-title text-center mb-4">Create your account</h3>
                        <?php if ($message): ?>
                            <div class="alert alert-info" role="alert"><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>

                        <form method="post" class="mb-3">
                            <input type="hidden" name="action" value="register">
                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" id="reg_username" name="username" class="form-control" minlength="6" value="<?php echo htmlspecialchars($_SESSION['pending_registration']['username'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
    <label class="form-label">Password</label>
    <input type="password" id="reg_password" name="password" class="form-control"
           minlength="8"
           pattern="(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}"
           title="At least 8 characters, including a number and a special character"
           value="<?php echo htmlspecialchars($_SESSION['pending_registration']['password'] ?? ''); ?>" required>
    <div class="form-check mt-1">
        <input class="form-check-input" type="checkbox" id="toggle_reg_password"
               onclick="(function(cb){var i=document.getElementById('reg_password'); if(i){ i.type = cb.checked ? 'text' : 'password'; }})(this)">
        <label class="form-check-label" for="toggle_reg_password">Show password</label>
    </div>
</div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_SESSION['email_verification']['email'] ?? ''); ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Register</button>
                        </form>

                        <hr class="my-4">
                        <h5 class="text-center mb-3">Email Verification</h5>
                        <form method="post" id="send_code_form" class="mb-2">
                            <input type="hidden" name="action" value="send_code">
                            <input type="hidden" name="username" id="send_code_username" value="<?php echo htmlspecialchars($_SESSION['pending_registration']['username'] ?? ''); ?>">
                            <input type="hidden" name="password" id="send_code_password" value="<?php echo htmlspecialchars($_SESSION['pending_registration']['password'] ?? ''); ?>">
                            <div class="input-group">
                                <input type="email" name="email" class="form-control" placeholder="Email" value="<?php echo htmlspecialchars($_SESSION['email_verification']['email'] ?? ''); ?>" required>
                                <button type="submit" class="btn btn-outline-primary">Send Code</button>
                            </div>
                        </form>

                        <form method="post" id="verify_code_form">
                            <input type="hidden" name="action" value="verify_code">
                            <input type="hidden" name="username" id="verify_code_username" value="<?php echo htmlspecialchars($_SESSION['pending_registration']['username'] ?? ''); ?>">
                            <input type="hidden" name="password" id="verify_code_password" value="<?php echo htmlspecialchars($_SESSION['pending_registration']['password'] ?? ''); ?>">
                            <div class="input-group">
                                <input type="text" name="verify_code" class="form-control" placeholder="Enter verification code" required>
                                <button type="submit" class="btn btn-outline-success">Verify</button>
                            </div>
                        </form>

                        <p class="text-center mt-3 mb-0">Already have an Account?<a href="login.php" class="ms-1">Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>