<?php

session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}

$cipherResult = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'encrypt') {
    $cipher = $_POST['cipher'] ?? '';
    $plaintext = $_POST['plaintext'] ?? '';
    $key = trim($_POST['key'] ?? '');

    $cipherArg = escapeshellarg($cipher);
    $textArg = escapeshellarg($plaintext);
    $keyArg = escapeshellarg($key);

    if ($cipher === 'CAESAR') {
        // Ensure key is an integer; default to 3 if invalid
        if ($key === '' || !preg_match('/^-?\d+$/', $key)) {
            $key = '3';
        }
        $keyArg = escapeshellarg($key);
        $cmd = "python dashboard.py $cipherArg $textArg $keyArg 2>&1";
    } elseif ($cipher === 'VIGENERE') {
        $cmd = "python dashboard.py $cipherArg $textArg $keyArg 2>&1";
    } else {
        $cmd = "python dashboard.py $cipherArg $textArg 2>&1";
    }
    $cipherResult = shell_exec($cmd);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
    </style>
    </head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4 text-center">
                        <h3 class="card-title mb-3">Welcome</h3>
                        <p class="lead mb-4"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                        <p class="text-muted">You are logged in.</p>

                        <hr class="my-4">
                        <h5 class="mb-3">Text Encryption</h5>
                        <form method="post" class="text-start" id="cipher_form">
                            <input type="hidden" name="action" value="encrypt">
                            <div class="mb-3">
                                <label class="form-label">Cipher</label>
                                <select name="cipher" id="cipher_select" class="form-select" required>
                                    <option value="CAESAR" <?php echo (($_POST['cipher'] ?? '') === 'CAESAR') ? 'selected' : ''; ?>>Caesar</option>
                                    <option value="ATBASH" <?php echo (($_POST['cipher'] ?? '') === 'ATBASH') ? 'selected' : ''; ?>>Atbash</option>
                                    <option value="VIGENERE" <?php echo (($_POST['cipher'] ?? '') === 'VIGENERE') ? 'selected' : ''; ?>>Vigenère</option>
                                </select>
                            </div>
                            <div class="mb-3" id="key_wrapper" style="display: none;">
                                <label class="form-label" id="key_label">Key</label>
                                <input type="text" name="key" id="key_input" class="form-control" value="<?php echo htmlspecialchars($_POST['key'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Plain text</label>
                                <input type="text" name="plaintext" class="form-control" value="<?php echo htmlspecialchars($_POST['plaintext'] ?? ''); ?>" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Encrypt</button>
                            </div>
                            
                        </form>

                        <?php if ($cipherResult !== ''): ?>
                            <div class="alert alert-secondary mt-3 text-start">
                                <div class="fw-bold mb-1">Result</div>
                                <div class="text-monospace"><?php echo nl2br(htmlspecialchars(trim($cipherResult))); ?></div>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="logout.php" class="d-grid mt-4">
                            <button type="submit" class="btn btn-outline-danger">Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function(){
        function updateKeyVisibility(){
            var select = document.getElementById('cipher_select');
            var wrap = document.getElementById('key_wrapper');
            var label = document.getElementById('key_label');
            var input = document.getElementById('key_input');
            if (!select || !wrap || !label || !input) return;
            var val = select.value;
            if (val === 'CAESAR') {
                wrap.style.display = '';
                label.textContent = 'Key (number)';
                input.type = 'number';
                input.placeholder = 'Enter shift (e.g., 3)';
                input.required = true;
                input.value = input.value || '3';
            } else if (val === 'VIGENERE') {
                wrap.style.display = '';
                label.textContent = 'Key (text)';
                input.type = 'text';
                input.placeholder = 'Enter key (letters)';
                input.required = true;
            } else {
                wrap.style.display = 'none';
                input.required = false;
            }
        }
        document.addEventListener('DOMContentLoaded', function(){
            var select = document.getElementById('cipher_select');
            if (select) {
                select.addEventListener('change', updateKeyVisibility);
                updateKeyVisibility();
            }
        });
    })();
    </script>
</body>
</html>