<?php
session_start();
require '../src/db.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
  header("Location: login.php");
  exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  if (isset($_POST['action']) && $_POST['action'] === 'upload_avatar' && isset($_FILES['avatar_file'])) {
    $file = $_FILES['avatar_file'];

    if ($file['error'] === UPLOAD_ERR_OK) {
      $upload_dir = '../uploads/';
      if (!is_dir($upload_dir))
        mkdir($upload_dir, 0777, true);

      $finfo = finfo_open(FILEINFO_MIME_TYPE);
      $mime_type = finfo_file($finfo, $file['tmp_name']);

      $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];

      if (in_array($mime_type, $allowed_types)) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = 'avatar_' . time() . '.' . $ext;
        $destination = $upload_dir . $new_filename;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
          // We are saving this to the global settings table for now
          $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('admin_avatar', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
          $stmt->execute([$destination, $destination]);
          $message = "Avatar successfully updated.";
        } else {
          $error = "Failed to save the image to the server.";
        }
      } else {
        $error = "Security Error: Only JPG, PNG, and WEBP files are allowed.";
      }
    }
  }

  if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $new_pass = $_POST['newPassword'] ?? '';
    $confirm_pass = $_POST['confirmPassword'] ?? '';

    if ($new_pass !== '' || $confirm_pass !== '') {
        if ($new_pass !== $confirm_pass) {
            $error = "New passwords do not match.";
        } else {
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('admin_password', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            if ($stmt->execute([$hashed_pass, $hashed_pass])) {
                $message = "Password successfully updated.";
            } else {
                $error = "Database error: Could not save password.";
            }
        }
    } else {
        $message = "Profile information successfully updated.";
    }
  }
}

$avatar_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'admin_avatar'");
$current_avatar = $avatar_stmt->fetchColumn();

$admin_page = 'profile';
include '../views/admin/admin-header.php';
?>

<main class="flex-1 overflow-y-auto p-8 max-w-[1440px] w-full mx-auto">

  <header class="mb-8">
    <h1 class="text-3xl font-bold text-[#161d19] mb-1">My Profile</h1>
    <p class="text-[14px] text-[#575e70]">Manage your account settings and security.</p>
  </header>

  <?php if ($message): ?>
    <div class="mb-6 p-4 bg-green-100 text-green-800 rounded border border-green-200 font-medium shadow-sm">
      <?php echo htmlspecialchars($message); ?>
    </div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div
      class="mb-6 p-4 bg-[#ffdad6] text-[#93000a] rounded border border-[#ba1a1a] font-medium shadow-sm flex items-center gap-2">
      <span class="material-symbols-outlined text-[18px]">error</span>
      <?php echo htmlspecialchars($error); ?>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 md:grid-cols-12 gap-8">

    <div class="md:col-span-8 flex flex-col gap-8">
      <form method="POST" action="profile.php" class="flex flex-col gap-8">
        <input type="hidden" name="action" value="update_profile">

        <section class="bg-white border border-[#E5E7EB] rounded shadow-sm">
          <div class="px-6 py-4 border-b border-[#E5E7EB] bg-[#F9FAFB]">
            <h2 class="text-[18px] font-bold text-[#161d19]">Profile Information</h2>
          </div>
          <div class="p-6">
            <div class="flex items-center gap-4 mb-8">
              <div
                class="w-16 h-16 rounded-full overflow-hidden border border-[#E5E7EB] bg-[#e8f0e9] flex items-center justify-center flex-shrink-0">
                <?php if ($current_avatar && file_exists($current_avatar)): ?>
                  <img src="<?php echo htmlspecialchars($current_avatar); ?>" class="w-full h-full object-cover">
                <?php else: ?>
                  <span class="material-symbols-outlined text-3xl text-[#6c7a71]">person</span>
                <?php endif; ?>
              </div>

              <button type="button" onclick="document.getElementById('avatar-upload').click();"
                class="px-4 py-2 bg-white border border-[#E5E7EB] rounded text-[13px] font-bold text-[#161d19] hover:bg-gray-50 transition-colors shadow-sm">
                Change Photo
              </button>
            </div>

            <div class="space-y-4">
              <div>
                <label class="block text-[13px] font-bold text-[#161d19] mb-1" for="fullName">Full Name</label>
                <input id="fullName" name="fullName" type="text" value="Admin User" required
                  class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-all" />
              </div>
              <div>
                <label class="block text-[13px] font-bold text-[#161d19] mb-1" for="emailAddress">Email Address</label>
                <input id="emailAddress" name="emailAddress" type="email" value="admin@example.com" required
                  class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-all" />
              </div>
            </div>
          </div>
        </section>

        <section class="bg-white border border-[#E5E7EB] rounded shadow-sm">
          <div class="px-6 py-4 border-b border-[#E5E7EB] bg-[#F9FAFB]">
            <h2 class="text-[18px] font-bold text-[#161d19]">Security</h2>
          </div>
          <div class="p-6 space-y-4">

            <div>
              <label class="block text-[13px] font-bold text-[#161d19] mb-1" for="currentPassword">Current Password</label>
              <div class="relative">
                  <input id="currentPassword" name="currentPassword" type="password"
                    class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 pr-10 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-all" />
                  <button type="button" onclick="toggleVisibility('currentPassword', 'eye-current')" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#9CA3AF] hover:text-[#10b981] transition-colors focus:outline-none flex items-center justify-center">
                      <span id="eye-current" class="material-symbols-outlined text-[20px]">visibility</span>
                  </button>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-[13px] font-bold text-[#161d19] mb-1" for="newPassword">New Password</label>
                <div class="relative">
                    <input id="newPassword" name="newPassword" type="password"
                      class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 pr-10 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-all" />
                    <button type="button" onclick="toggleVisibility('newPassword', 'eye-new')" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#9CA3AF] hover:text-[#10b981] transition-colors focus:outline-none flex items-center justify-center">
                        <span id="eye-new" class="material-symbols-outlined text-[20px]">visibility</span>
                    </button>
                </div>
              </div>

              <div>
                <label class="block text-[13px] font-bold text-[#161d19] mb-1" for="confirmPassword">Confirm New Password</label>
                <div class="relative">
                    <input id="confirmPassword" name="confirmPassword" type="password"
                      class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 pr-10 text-[14px] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] transition-all" />
                    <button type="button" onclick="toggleVisibility('confirmPassword', 'eye-confirm')" class="absolute right-3 top-1/2 -translate-y-1/2 text-[#9CA3AF] hover:text-[#10b981] transition-colors focus:outline-none flex items-center justify-center">
                        <span id="eye-confirm" class="material-symbols-outlined text-[20px]">visibility</span>
                    </button>
                </div>
              </div>
            </div>

          </div>
        </section>

        <div class="flex justify-end">
          <button type="submit"
            class="px-6 py-2 bg-[#10b981] text-white rounded text-[13px] font-bold hover:bg-[#0E9F6E] transition-colors shadow-sm">
            Save Changes
          </button>
        </div>
      </form>
    </div>

    <div class="md:col-span-4 hidden md:block">
      <div class="bg-white border border-[#E5E7EB] rounded p-6 sticky top-6 shadow-sm">
        <h3 class="text-[18px] font-bold text-[#161d19] mb-4">Account Status</h3>

        <div class="flex items-center gap-3 mb-6 pb-6 border-b border-[#E5E7EB]">
          <span
            class="inline-flex items-center px-2 py-1 bg-[#D1FAE5] text-[#065F46] rounded-sm text-[11px] font-bold uppercase tracking-wider">Active</span>
          <span class="text-[13px] text-[#575e70]">Since Oct 2023</span>
        </div>

        <ul class="space-y-4">
          <li class="flex items-start gap-3">
            <span class="material-symbols-outlined text-[#9CA3AF] text-[20px]">verified_user</span>
            <div>
              <p class="text-[13px] font-bold text-[#161d19]">2FA Enabled</p>
              <p class="text-[12px] text-[#575e70] mt-0.5">Authenticator App</p>
            </div>
          </li>
          <li class="flex items-start gap-3">
            <span class="material-symbols-outlined text-[#9CA3AF] text-[20px]">history</span>
            <div>
              <p class="text-[13px] font-bold text-[#161d19]">Last Login</p>
              <p class="text-[12px] text-[#575e70] mt-0.5">Today, 09:42 AM</p>
              <p class="text-[11px] text-gray-400 mt-0.5 font-mono">IP: 192.168.1.1</p>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </div>

  <form method="POST" action="profile.php" enctype="multipart/form-data" id="avatar-form" class="hidden">
    <input type="hidden" name="action" value="upload_avatar">
    <input type="file" id="avatar-upload" name="avatar_file" accept="image/jpeg, image/png, image/webp"
      onchange="document.getElementById('avatar-form').submit();">
  </form>

</main>

<script>
    function toggleVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);

        if (input.type === 'password') {
            input.type = 'text';
            icon.textContent = 'visibility_off'; 
            icon.classList.add('text-[#10b981]'); 
        } else {
            input.type = 'password';
            icon.textContent = 'visibility';
            icon.classList.remove('text-[#10b981]');
        }
    }
</script>

<?php include '../views/admin/admin-footer.php'; ?>