<!DOCTYPE html>
<html class="light" lang="en">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Admin Console | Monolith</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
    rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: { primary: "#006c49", "primary-container": "#10b981", "on-surface": "#161d19", secondary: "#575e70", error: "#ba1a1a", "surface": "#f4fbf4", "outline-variant": "#bbcabf" },
          fontFamily: {
            sans: ["Inter", "sans-serif"]
          }
        }
      }
    }
  </script>
  <style>
    body {
      background-color: #F9FAFB;
      font-family: 'Inter', sans-serif;
    }

    .material-symbols-outlined {
      font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }

    body.preload * {
      transition: none !important;
    }
  </style>
</head>

<body class="text-[#161d19] antialiased flex h-screen overflow-hidden preload">

  <?php
  $site_name_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
  $admin_site_name = $site_name_stmt->fetchColumn() ?: 'Monolith';

  $header_avatar_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'admin_avatar'");
  $global_avatar = $header_avatar_stmt->fetchColumn();

  $unread_stmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");
  $unread_count = $unread_stmt->fetchColumn();

  $latest_msgs_stmt = $pdo->query("SELECT id, name, submitted_at FROM contact_messages WHERE is_read = 0 ORDER BY submitted_at DESC LIMIT 5");
  $latest_messages = $latest_msgs_stmt->fetchAll(PDO::FETCH_ASSOC);
  ?>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      setTimeout(function () { document.body.classList.remove('preload'); }, 50);

      const avatarBtn = document.getElementById('avatar-btn');
      const avatarDropdown = document.getElementById('avatar-dropdown');

      const notifBtn = document.getElementById('notif-btn');
      const notifDropdown = document.getElementById('notif-dropdown');

      avatarBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        avatarDropdown.classList.toggle('hidden');
        notifDropdown.classList.add('hidden');
      });

      notifBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        notifDropdown.classList.toggle('hidden');
        avatarDropdown.classList.add('hidden');
      });

      document.addEventListener('click', function (e) {
        if (!avatarDropdown.contains(e.target) && !avatarBtn.contains(e.target)) {
          avatarDropdown.classList.add('hidden');
        }
        if (!notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) {
          notifDropdown.classList.add('hidden');
        }
      });
    });
  </script>

  <style>
    @keyframes spin3D {
      from {
        transform: rotateY(0deg);
      }

      to {
        transform: rotateY(360deg);
      }
    }

    .animate-spin-3d {
      animation: spin3D 4s linear infinite;
    }
  </style>

  <div id="monolith-splash"
    class="fixed inset-0 z-[9999] bg-[#F9FAFB] flex flex-col items-center justify-center transition-opacity duration-700 hidden">

    <div class="relative w-64 h-64 flex items-center justify-center overflow-hidden border-b-2 border-[#161d19]"
      style="perspective: 800px;">

      <div id="splash-pyramid-wrapper"
        class="absolute w-24 h-24 bottom-12 translate-y-[250%] transition-transform duration-[1500ms] ease-out z-10">

        <div class="w-full h-full animate-spin-3d" style="transform-style: preserve-3d;">
          <div class="absolute inset-0 bg-[#006c49]"
            style="clip-path: polygon(50% 0%, 0% 100%, 100% 100%); transform-origin: bottom; transform: rotateY(0deg) translateZ(48px) rotateX(30deg);">
          </div>
          <div class="absolute inset-0 bg-[#0a4d36]"
            style="clip-path: polygon(50% 0%, 0% 100%, 100% 100%); transform-origin: bottom; transform: rotateY(90deg) translateZ(48px) rotateX(30deg);">
          </div>
          <div class="absolute inset-0 bg-[#006c49]"
            style="clip-path: polygon(50% 0%, 0% 100%, 100% 100%); transform-origin: bottom; transform: rotateY(180deg) translateZ(48px) rotateX(30deg);">
          </div>
          <div class="absolute inset-0 bg-[#10b981]"
            style="clip-path: polygon(50% 0%, 0% 100%, 100% 100%); transform-origin: bottom; transform: rotateY(-90deg) translateZ(48px) rotateX(30deg);">
          </div>
        </div>

      </div>

      <div id="splash-shadow"
        class="absolute w-24 h-4 bg-[#161d19] bottom-0 opacity-0 transition-opacity duration-[1500ms] blur-sm scale-x-0 transition-transform z-0">
      </div>

      <div
        class="absolute inset-0 bg-[linear-gradient(rgba(187,202,191,0.2)_1px,transparent_1px),linear-gradient(90deg,rgba(187,202,191,0.2)_1px,transparent_1px)] bg-[size:10px_10px] [mask-image:radial-gradient(ellipse_50%_50%_at_50%_50%,#000_10%,transparent_100%)] z-0">
      </div>
    </div>

    <div id="splash-text" class="mt-8 flex flex-col items-center opacity-0 transition-opacity duration-300">
      <div class="text-[#161d19] font-bold text-[18px] tracking-tight uppercase flex items-center gap-2">
        <span class="material-symbols-outlined text-[#10b981] text-[20px]">admin_panel_settings</span>
        Administration <span class="text-[#bbcabf]">//</span> Console
      </div>
      <div class="text-[#575e70] font-mono text-[10px] uppercase tracking-[0.2em] font-bold mt-2">
        Verifying Root Credentials...
      </div>
    </div>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const splash = document.getElementById('monolith-splash');
      const pyramidWrapper = document.getElementById('splash-pyramid-wrapper');
      const shadow = document.getElementById('splash-shadow');
      const text = document.getElementById('splash-text');

      const hasSeenSplash = sessionStorage.getItem('monolith_ascended');

      if (!hasSeenSplash) {
        splash.classList.remove('hidden');

        setTimeout(() => {
          pyramidWrapper.classList.remove('translate-y-[250%]');
          shadow.classList.remove('opacity-0', 'scale-x-0');
          shadow.classList.add('opacity-40', 'scale-x-100');
        }, 100);

        setTimeout(() => {
          text.classList.remove('opacity-0');
        }, 1600);

        setTimeout(() => {
          splash.classList.add('opacity-0');
          sessionStorage.setItem('monolith_ascended', 'true');

          setTimeout(() => {
            splash.remove();
          }, 700);
        }, 3200);
      } else {
        splash.remove();
      }
    });
  </script>

  <nav
    class="fixed left-0 top-0 h-screen w-64 bg-white border-r border-[#bbcabf] flex flex-col z-50 overflow-hidden shadow-sm">

    <div class="h-16 px-6 border-b border-[#e5e7eb] flex items-center gap-3 shrink-0">
      <div
        class="w-8 h-8 shrink-0 bg-[#eef6ee] text-[#006c49] rounded-md flex items-center justify-center border border-[#bbcabf]">
        <span class="material-symbols-outlined text-lg">admin_panel_settings</span>
      </div>
      <div class="flex flex-col justify-center">
        <h1 class="text-[15px] font-bold text-[#161d19] tracking-tight leading-tight">
          <?php echo htmlspecialchars($admin_site_name); ?></h1>
        <p class="text-[11px] text-[#575e70] font-medium">Administration</p>
      </div>
    </div>

    <div class="flex-1 py-6 flex flex-col gap-1.5 px-4 overflow-y-auto">

      <p class="text-[11px] text-[#575e70] font-bold uppercase tracking-wider mb-2 pl-2">Overview</p>

      <a href="dashboard.php"
        class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?php echo $admin_page === 'dashboard' ? 'bg-[#eef6ee] text-[#006c49] font-semibold' : 'text-[#575e70] hover:bg-[#F9FAFB] hover:text-[#161d19] font-medium'; ?>">
        <span
          class="material-symbols-outlined text-[20px] <?php echo $admin_page === 'dashboard' ? 'text-[#006c49]' : 'text-[#6c7a71]'; ?>">dashboard</span>
        <span class="text-[14px]">Dashboard</span>
      </a>

      <a href="analytics.php"
        class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?php echo $admin_page === 'analytics' ? 'bg-[#eef6ee] text-[#006c49] font-semibold' : 'text-[#575e70] hover:bg-[#F9FAFB] hover:text-[#161d19] font-medium'; ?>">
        <span
          class="material-symbols-outlined text-[20px] <?php echo $admin_page === 'analytics' ? 'text-[#006c49]' : 'text-[#6c7a71]'; ?>">analytics</span>
        <span class="text-[14px]">Analytics</span>
      </a>

      <p class="text-[11px] text-[#575e70] font-bold uppercase tracking-wider mt-4 mb-2 pl-2">Content</p>

      <a href="pages.php"
        class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?php echo $admin_page === 'pages' ? 'bg-[#eef6ee] text-[#006c49] font-semibold' : 'text-[#575e70] hover:bg-[#F9FAFB] hover:text-[#161d19] font-medium'; ?>">
        <span
          class="material-symbols-outlined text-[20px] <?php echo $admin_page === 'pages' ? 'text-[#006c49]' : 'text-[#6c7a71]'; ?>">description</span>
        <span class="text-[14px]">Pages</span>
      </a>

      <a href="articles.php"
        class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?php echo $admin_page === 'articles' ? 'bg-[#eef6ee] text-[#006c49] font-semibold' : 'text-[#575e70] hover:bg-[#F9FAFB] hover:text-[#161d19] font-medium'; ?>">
        <span
          class="material-symbols-outlined text-[20px] <?php echo $admin_page === 'articles' ? 'text-[#006c49]' : 'text-[#6c7a71]'; ?>">article</span>
        <span class="text-[14px]">Blog Database</span>
      </a>

      <p class="text-[11px] text-[#575e70] font-bold uppercase tracking-wider mt-4 mb-2 pl-2">System</p>

      <a href="settings.php"
        class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors <?php echo $admin_page === 'settings' ? 'bg-[#eef6ee] text-[#006c49] font-semibold' : 'text-[#575e70] hover:bg-[#F9FAFB] hover:text-[#161d19] font-medium'; ?>">
        <span
          class="material-symbols-outlined text-[20px] <?php echo $admin_page === 'settings' ? 'text-[#006c49]' : 'text-[#6c7a71]'; ?>">settings</span>
        <span class="text-[14px]">Settings</span>
      </a>
    </div>

    <div class="border-t border-[#e5e7eb] p-4 flex flex-col gap-1 shrink-0 bg-[#F9FAFB]">
      <a href="../index.php" target="_blank"
        class="flex items-center gap-3 px-3 py-2 rounded-lg text-[#575e70] hover:text-[#006c49] hover:bg-[#eef6ee] transition-colors font-medium">
        <span class="material-symbols-outlined text-[18px]">open_in_new</span>
        <span class="text-[13px]">View Live Site</span>
      </a>
      <a href="../logout.php"
        class="flex items-center gap-3 px-3 py-2 rounded-lg text-[#575e70] hover:text-[#ba1a1a] hover:bg-[#ffdad6] transition-colors font-medium">
        <span class="material-symbols-outlined text-[18px]">logout</span>
        <span class="text-[13px]">Sign Out</span>
      </a>
    </div>
  </nav>

  <div class="flex-1 flex flex-col ml-64 min-h-screen bg-[#F9FAFB]">

    <header
      class="h-16 border-b border-[#bbcabf] bg-white/80 backdrop-blur-sm flex items-center justify-between px-8 sticky top-0 z-40 shrink-0">

      <div class="font-semibold text-[16px] text-[#161d19]">
        Control Panel
      </div>

      <div class="flex items-center gap-6">

        <div class="relative">
          <button id="notif-btn"
            class="relative text-[#6c7a71] hover:text-[#006c49] transition-colors focus:outline-none flex items-center justify-center p-1 rounded-full hover:bg-[#eef6ee]">
            <span class="material-symbols-outlined text-[22px]">notifications</span>
            <?php if ($unread_count > 0): ?>
              <span class="absolute top-1 right-1 w-2.5 h-2.5 bg-[#ba1a1a] rounded-full border-2 border-white"></span>
            <?php endif; ?>
          </button>

          <div id="notif-dropdown"
            class="hidden absolute right-0 z-50 mt-2 w-80 bg-white border border-[#bbcabf] rounded-xl shadow-lg origin-top-right transition-all overflow-hidden">
            <div class="px-4 py-3 border-b border-[#e5e7eb] bg-[#F9FAFB] flex justify-between items-center">
              <p class="text-[13px] font-bold text-[#161d19]">Inbox</p>
              <?php if ($unread_count > 0): ?>
                <span
                  class="bg-[#ffdad6] text-[#93000a] text-[10px] font-bold px-2 py-0.5 rounded-full"><?php echo $unread_count; ?>
                  New</span>
              <?php endif; ?>
            </div>

            <div class="max-h-72 overflow-y-auto">
              <?php if (count($latest_messages) > 0): ?>
                <?php foreach ($latest_messages as $msg): ?>
                  <a href="inbox.php?id=<?php echo $msg['id']; ?>"
                    class="block px-4 py-3 border-b border-[#e5e7eb] hover:bg-[#f4fbf4] transition-all">
                    <p class="text-[13px] font-bold text-[#161d19] truncate"><?php echo htmlspecialchars($msg['name']); ?>
                    </p>
                    <p class="text-[12px] text-[#575e70] mt-0.5 truncate">Submitted a new inquiry.</p>
                    <p class="text-[11px] text-[#6c7a71] mt-1.5 font-medium">
                      <?php echo date("M j, Y - g:i a", strtotime($msg['submitted_at'])); ?></p>
                  </a>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="px-4 py-8 text-center text-[#575e70] text-[13px]">
                  No pending messages.
                </div>
              <?php endif; ?>
            </div>

            <div class="p-2 border-t border-[#e5e7eb] bg-[#F9FAFB] text-center">
              <a href="inbox.php" class="text-[12px] font-bold text-[#006c49] hover:underline">View All Messages</a>
            </div>
          </div>
        </div>

        <div class="relative pl-6 border-l border-[#e5e7eb]">
          <button id="avatar-btn"
            class="h-9 w-9 rounded-full bg-[#e8f0e9] border border-[#bbcabf] overflow-hidden flex items-center justify-center hover:ring-2 hover:ring-[#10b981] hover:ring-offset-2 transition-all focus:outline-none shadow-sm">
            <?php if ($global_avatar && file_exists($global_avatar)): ?>
              <img src="<?php echo htmlspecialchars($global_avatar); ?>"
                class="w-full h-full object-cover pointer-events-none">
            <?php else: ?>
              <span class="material-symbols-outlined text-[#6c7a71] pointer-events-none text-[20px]">person</span>
            <?php endif; ?>
          </button>

          <div id="avatar-dropdown"
            class="hidden absolute right-0 z-50 mt-3 w-56 bg-white border border-[#bbcabf] rounded-xl shadow-lg origin-top-right transition-all overflow-hidden">
            <div class="px-4 py-4 border-b border-[#e5e7eb] bg-[#F9FAFB]">
              <p class="text-[14px] text-[#161d19] font-bold truncate">Administrator</p>
              <p class="text-[12px] text-[#575e70] truncate mt-1">System Account</p>
            </div>
            <div class="py-1.5">
              <a href="profile.php"
                class="flex items-center gap-3 px-4 py-2.5 text-[13px] font-medium text-[#161d19] hover:bg-[#f4fbf4] hover:text-[#006c49] transition-colors">
                <span class="material-symbols-outlined text-[18px] text-[#6c7a71]">manage_accounts</span>
                My Profile
              </a>
              <a href="../logout.php"
                class="flex items-center gap-3 px-4 py-2.5 text-[13px] font-medium text-[#ba1a1a] hover:bg-[#ffdad6] transition-colors">
                <span class="material-symbols-outlined text-[18px] text-[#ba1a1a]">logout</span>
                Sign Out
              </a>
            </div>
          </div>
        </div>

      </div>
    </header>