<?php
session_start();
require 'src/db.php';
require_once 'src/config.php';

$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'admin_password'");
$db_hash = $stmt->fetchColumn();

if (empty($db_hash)) {
    header("Location: setup.php");
    exit;
}

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: admin/dashboard.php");
    exit;
}

$error = '';

// 3. THE BOUNCER: Handle the login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username === ADMIN_USER) {
        if ($db_hash && password_verify($password, $db_hash)) {
            $_SESSION['logged_in'] = true;
            header("Location: admin/dashboard.php");
            exit;
        } else {
            $error = "Invalid credentials or system locked.";
        }
    } else {
        $error = "Invalid credentials or system locked.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Admin Login - The Monolith</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f4fbf4; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-6 text-[#161d19]">

    <div class="w-full max-w-md bg-white border border-[#bbcabf] rounded-xl shadow-lg overflow-hidden">

        <div class="p-8 text-center border-b border-[#e5e7eb]">
            <div class="w-12 h-12 bg-[#e8f0e9] rounded-full flex items-center justify-center mx-auto mb-4 border border-[#bbcabf]">
                <span class="material-symbols-outlined text-[#6c7a71]">lock</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight">Admin Console</h1>
            <p class="text-[13px] text-[#575e70] mt-1">Sign in to manage your content</p>
        </div>

        <div class="p-8">
            <?php if ($error): ?>
                <div class="mb-6 p-3 bg-[#ffdad6] border border-[#ba1a1a] text-[#93000a] text-[13px] font-bold rounded flex items-center gap-2 shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">error</span>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div id="recovery-notice" class="hidden mb-6 p-4 bg-[#F9FAFB] border border-[#bbcabf] rounded shadow-sm relative">
                <button type="button" onclick="document.getElementById('recovery-notice').classList.add('hidden')"
                    class="absolute top-2 right-2 text-[#6c7a71] hover:text-[#161d19]">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
                <h3 class="text-[12px] font-bold text-[#161d19] flex items-center gap-1.5 uppercase tracking-wider mb-1">
                    <span class="material-symbols-outlined text-[16px] text-[#10b981]">admin_panel_settings</span>
                    System Notice
                </h3>
                <p class="text-[12px] text-[#575e70] leading-relaxed">
                    Automated resets are disabled for security. To recover your account, access your database directly
                    and clear the <code class="bg-[#e8f0e9] text-[#006c49] px-1 rounded">admin_password</code> key in
                    the settings table.
                </p>
            </div>

            <form method="POST" action="login.php" class="space-y-5">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider mb-2">Username</label>
                    <input type="text" name="username" required
                        class="w-full bg-[#f9fafb] border border-[#bbcabf] rounded px-4 py-3 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-all"
                        placeholder="Enter your username">
                </div>

                <div>
                    <div class="flex justify-between items-center mb-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider">Password</label>
                        <button type="button"
                            onclick="document.getElementById('recovery-notice').classList.remove('hidden')"
                            class="text-[11px] font-bold text-[#10b981] hover:text-[#006c49] transition-colors focus:outline-none">
                            Forgot?
                        </button>
                    </div>

                    <div class="relative">
                        <input type="password" id="password-field" name="password" required
                            class="w-full bg-[#f9fafb] border border-[#bbcabf] rounded px-4 py-3 pr-12 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-all"
                            placeholder="••••••••">

                        <button type="button" onclick="togglePassword()"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-[#6c7a71] hover:text-[#10b981] transition-colors flex items-center justify-center focus:outline-none">
                            <span id="eye-icon" class="material-symbols-outlined text-[20px]">visibility</span>
                        </button>
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-[#10b981] text-[#00422b] font-bold text-[14px] py-3 rounded hover:bg-[#0e9f6e] transition-colors mt-4 shadow-sm flex items-center justify-center gap-2">
                    Authenticate
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
            </form>

            <div class="mt-6 text-center pt-6 border-t border-[#e5e7eb]">
                <a href="index.php"
                    class="text-[12px] text-[#575e70] hover:text-[#10b981] font-medium flex items-center justify-center gap-1.5 transition-colors">
                    <span class="material-symbols-outlined text-[14px]">public</span> Return to public site
                </a>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordField = document.getElementById('password-field');
            const eyeIcon = document.getElementById('eye-icon');

            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                eyeIcon.textContent = 'visibility_off';
                eyeIcon.classList.add('text-[#10b981]');
            } else {
                passwordField.type = 'password';
                eyeIcon.textContent = 'visibility';
                eyeIcon.classList.remove('text-[#10b981]');
            }
        }
    </script>
</body>
</html>