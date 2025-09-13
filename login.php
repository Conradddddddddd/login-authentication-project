<?php
session_start();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawUsername = trim($_POST['username'] ?? '');
    $rawPassword = (string)($_POST['password'] ?? '');
    $rawOtp = (string)($_POST['otp'] ?? '');

    if (strlen($rawUsername) < 6) {
        $message = 'Username must be at least 6 characters.';
   } elseif (strlen($rawPassword) < 8) {
    $message = 'Password must be at least 8 characters.';
} elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $rawPassword)) {
    $message = 'Password must include letters, numbers, and special characters (min 8).';
} else {
    $username = escapeshellarg($rawUsername);
    $password = escapeshellarg($rawPassword);
    $otp = escapeshellarg($rawOtp);

    $output = shell_exec("python login.py $username $password $otp 2>&1");
    $output = trim($output);

    if ($output === "success") {
        $_SESSION['logged_in'] = true;
        $_SESSION['username'] = $_POST['username'];
        header('Location: dashboard.php');
        exit;
    } else {
        $message = $output;
    }
}

}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-body">
                    <h3 class="card-title mb-4 text-center">Login</h3>
                    <?php if ($message): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" minlength="6" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                         <input type="password" id="login_password" name="password" class="form-control"
       minlength="8"
       pattern="(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}"
       title="At least 8 characters, including letters, numbers, and a special character"
       required>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="toggle_login_password" onclick="(function(cb){var i=document.getElementById('login_password'); if(i){ i.type = cb.checked ? 'text' : 'password'; }})(this)">
                                <label class="form-check-label" for="toggle_login_password">Show password</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">OTP Code</label>
                            <input type="text" name="otp" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                    <p class="mt-3 text-center">
                        <a href="register.php">Register here</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>