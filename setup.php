<?php
session_start();
require 'src/db.php';

$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'admin_password'");
$existing_hash = $stmt->fetchColumn();

if (!empty($existing_hash)) {
    http_response_code(403);
    die("<h1>403 Forbidden</h1><p>The Monolith has already been initialized. Setup is locked.</p>");
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Hash and save the initial password
        $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
        $insert_stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('admin_password', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        
        if ($insert_stmt->execute([$hashed_pass, $hashed_pass])) {
            $success = true;
        } else {
            $error = "Database error. Could not initialize system.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>System Initialization - The Monolith</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <style>body { font-family: 'Inter', sans-serif; background-color: #f4fbf4; }</style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 text-[#161d19]">
    <div class="w-full max-w-md bg-white border border-[#bbcabf] rounded-xl shadow-lg overflow-hidden p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-[#006c49]">Initialize Monolith</h1>
            <p class="text-[13px] text-[#575e70] mt-1">Create your master root password.</p>
        </div>

        <?php if ($success): ?>
            <div class="p-4 bg-green-100 border border-green-200 text-green-800 rounded text-[13px] font-bold text-center mb-4">
                System initialized. The vault is locked.
            </div>
            <a href="login.php" class="block w-full bg-[#161d19] text-white text-center font-bold text-[14px] py-3 rounded hover:bg-[#10b981] transition-colors">
                Proceed to Login
            </a>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="mb-6 p-3 bg-[#ffdad6] border border-[#ba1a1a] text-[#93000a] text-[13px] font-bold rounded shadow-sm">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="setup.php" class="space-y-4">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider mb-2">Master Username</label>
                    <input type="text" value="<?php echo htmlspecialchars(defined('ADMIN_USER') ? ADMIN_USER : 'admin'); ?>" disabled
                        class="w-full bg-gray-100 border border-[#bbcabf] rounded px-4 py-3 text-[14px] text-gray-500 cursor-not-allowed">
                    <p class="text-[10px] text-gray-400 mt-1">Username is locked in configuration.</p>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider mb-2">New Password</label>
                    <input type="password" name="password" required
                        class="w-full bg-[#f9fafb] border border-[#bbcabf] rounded px-4 py-3 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981]">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider mb-2">Confirm Password</label>
                    <input type="password" name="confirm" required
                        class="w-full bg-[#f9fafb] border border-[#bbcabf] rounded px-4 py-3 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981]">
                </div>
                <button type="submit" class="w-full bg-[#10b981] text-white font-bold text-[14px] py-3 rounded hover:bg-[#0e9f6e] transition-colors mt-4">
                    Initialize System
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>