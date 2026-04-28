<?php
session_start();
require '../src/db.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['action']) && $_POST['action'] === 'update_settings') {
        sleep(1);
        $update_stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        $insert_stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");

        $text_fields = ['site_name', 'admin_email', 'meta_title', 'meta_description'];
        foreach ($text_fields as $field) {
            if (isset($_POST[$field])) {
                $update_stmt->execute([$_POST[$field], $field]);
            }
        }

        $maintenance_mode = isset($_POST['maintenance_mode']) ? '1' : '0';
        $index_search = isset($_POST['index_search']) ? '1' : '0';
        $update_stmt->execute([$maintenance_mode, 'maintenance_mode']);
        $update_stmt->execute([$index_search, 'index_search']);

        if (isset($_POST['social_names']) && isset($_POST['social_urls'])) {
            $social_links = [];
            for ($i = 0; $i < count($_POST['social_names']); $i++) {
                $name = trim($_POST['social_names'][$i]);
                $url = trim($_POST['social_urls'][$i]);

                if (!empty($url) && !preg_match("~^(?:f|ht)tps?://~i", $url)) {
                    $url = "https://" . $url;
                }
                if (!empty($name) && !empty($url)) {
                    $social_links[] = ['name' => $name, 'url' => $url];
                }
            }
            $json_socials = json_encode($social_links);
            $insert_stmt->execute(['social_links', $json_socials, $json_socials]);
        } else {
            $insert_stmt->execute(['social_links', '[]', '[]']);
        }

        $message = "Global settings successfully updated.";
    }

    if (isset($_POST['action']) && $_POST['action'] === 'clear_cache') {
        sleep(1);
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }
        $message = "Application cache successfully cleared. System is running fresh.";
    }

    if (isset($_POST['action']) && $_POST['action'] === 'reset_database') {
        sleep(1);
        $pdo->query("TRUNCATE TABLE articles");
        $pdo->query("TRUNCATE TABLE pages");
        $pdo->query("TRUNCATE TABLE page_views");

        $message = "CRITICAL: Database wiped. All pages, articles, and analytics have been destroyed.";
    }
}

$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$admin_page = 'settings';
include '../views/admin/admin-header.php';
?>

<main class="flex-1 overflow-y-auto p-8 w-full max-w-7xl">

    <?php if ($message): ?>
        <?php
        // Change colors if it's the nuclear warning
        $bg_color = strpos($message, 'CRITICAL') !== false ? 'bg-[#ffdad6] text-[#93000a] border-[#ba1a1a]' : 'bg-green-100 text-green-800 border-green-200';
        ?>
        <div class="mb-6 p-4 rounded border font-medium shadow-sm <?php echo $bg_color; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="settings.php">
        <input type="hidden" name="action" value="update_settings">

        <div class="mb-8 flex justify-between items-end">
            <div>
                <h2 class="text-3xl font-bold text-[#161d19] mb-1">Settings</h2>
                <p class="text-[14px] text-[#575e70]">Manage global configuration and preferences.</p>
            </div>
            <button type="submit"
                class="flex items-center justify-center gap-1.5 bg-[#10B981] hover:bg-[#0e9f6e] text-white font-bold text-[13px] px-6 py-2 rounded transition-colors shadow-sm relative">
                <span class="material-symbols-outlined text-[18px] btn-icon flex-shrink-0">save</span>
                <span class="btn-text">Save Changes</span>
            </button>
        </div>

        <div class="flex flex-col gap-8">
            <section class="bg-white border border-[#E5E7EB] rounded-lg overflow-hidden shadow-sm">
                <div class="px-6 py-4 border-b border-[#E5E7EB] bg-[#F9FAFB]">
                    <h3 class="text-[18px] font-bold text-[#161d19]">General Settings</h3>
                </div>
                <div class="p-6 flex flex-col gap-6">
                    <div class="flex flex-col gap-2 max-w-md">
                        <label class="text-[13px] font-bold text-[#161d19]" for="site-name">Site Name</label>
                        <input type="text" id="site-name" name="site_name"
                            value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>"
                            class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 text-[14px] focus:outline-none focus:border-[#10B981] focus:ring-1 focus:ring-[#10B981] transition-colors" />
                    </div>
                    <div class="flex flex-col gap-2 max-w-md">
                        <label class="text-[13px] font-bold text-[#161d19]" for="admin-email">Global Contact Email (Reply-To)</label>
                        <input type="email" id="admin-email" name="admin_email"
                            value="<?php echo htmlspecialchars($settings['admin_email'] ?? ''); ?>"
                            class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 text-[14px] focus:outline-none focus:border-[#10B981] focus:ring-1 focus:ring-[#10B981] transition-colors" />
                        <p class="text-[12px] text-[#575e70]">Public inquiries from the Contact page will be routed here.</p>
                    </div>
                    <div class="flex items-center justify-between border-t border-[#E5E7EB] pt-6 mt-2">
                        <div>
                            <span class="text-[14px] font-bold text-[#161d19] block">Maintenance Mode</span>
                            <span class="text-[13px] text-[#575e70]">Temporarily disable public access to the
                                site.</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="maintenance_mode" value="1" class="sr-only peer" <?php echo ($settings['maintenance_mode'] ?? '0') == '1' ? 'checked' : ''; ?>>
                            <div
                                class="w-11 h-6 bg-gray-200 rounded-full peer peer-focus:ring-2 peer-focus:ring-[#10B981] peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#10B981]">
                            </div>
                        </label>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-[#E5E7EB] rounded-lg overflow-hidden shadow-sm">
                <div class="px-6 py-4 border-b border-[#E5E7EB] bg-[#F9FAFB]">
                    <h3 class="text-[18px] font-bold text-[#161d19]">SEO Defaults</h3>
                </div>
                <div class="p-6 flex flex-col gap-6">
                    <div class="flex flex-col gap-2 w-full">
                        <label class="text-[13px] font-bold text-[#161d19]" for="meta-title">Default Meta Title</label>
                        <input type="text" id="meta-title" name="meta_title"
                            value="<?php echo htmlspecialchars($settings['meta_title'] ?? ''); ?>"
                            class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 text-[14px] focus:outline-none focus:border-[#10B981] focus:ring-1 focus:ring-[#10B981] transition-colors" />
                    </div>
                    <div class="flex flex-col gap-2 w-full">
                        <label class="text-[13px] font-bold text-[#161d19]" for="meta-description">Default Meta
                            Description</label>
                        <textarea id="meta-description" name="meta_description" rows="3"
                            class="w-full bg-white border border-[#D1D5DB] rounded px-4 py-2 text-[14px] focus:outline-none focus:border-[#10B981] focus:ring-1 focus:ring-[#10B981] resize-none transition-colors"><?php echo htmlspecialchars($settings['meta_description'] ?? ''); ?></textarea>
                    </div>
                    <div class="flex items-center justify-between border-t border-[#E5E7EB] pt-6 mt-2">
                        <div>
                            <span class="text-[14px] font-bold text-[#161d19] block">Index Search Engines</span>
                            <span class="text-[13px] text-[#575e70]">Allow search engines to index this site.</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="index_search" value="1" class="sr-only peer" <?php echo ($settings['index_search'] ?? '0') == '1' ? 'checked' : ''; ?>>
                            <div
                                class="w-11 h-6 bg-gray-200 rounded-full peer peer-focus:ring-2 peer-focus:ring-[#10B981] peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#10B981]">
                            </div>
                        </label>
                    </div>
                </div>
            </section>

            <?php
            $social_links_json = $settings['social_links'] ?? '[]';
            $social_links = json_decode($social_links_json, true) ?: [];
            ?>
            <section class="bg-white border border-[#E5E7EB] rounded-lg overflow-hidden shadow-sm">
                <div class="px-6 py-4 border-b border-[#E5E7EB] bg-[#F9FAFB] flex justify-between items-center">
                    <h3 class="text-[18px] font-bold text-[#161d19]">Social Links</h3>
                    <button type="button" id="add-social-btn"
                        class="text-[12px] font-bold text-[#10B981] hover:text-[#0e9f6e] transition-colors flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">add</span> Add Link
                    </button>
                </div>
                <div class="p-6">
                    <div id="social-links-container" class="flex flex-col gap-3">
                        <?php foreach ($social_links as $link): ?>
                            <div class="social-row flex items-center gap-3 bg-gray-50 border border-gray-200 p-2 rounded">
                                <span
                                    class="material-symbols-outlined text-gray-400 cursor-move hover:text-[#10B981] transition-colors drag-handle">drag_indicator</span>
                                <input type="text" name="social_names[]"
                                    value="<?php echo htmlspecialchars($link['name']); ?>" placeholder="Name (e.g. YouTube)"
                                    class="w-1/3 bg-white border border-[#D1D5DB] rounded px-3 py-1.5 text-[13px] focus:outline-none focus:border-[#10B981] focus:ring-1 focus:ring-[#10B981]">
                                <input type="text" name="social_urls[]"
                                    value="<?php echo htmlspecialchars($link['url']); ?>" placeholder="https://..."
                                    class="flex-1 bg-white border border-[#D1D5DB] rounded px-3 py-1.5 text-[13px] focus:outline-none focus:border-[#10B981] focus:ring-1 focus:ring-[#10B981]">
                                <button type="button"
                                    class="remove-social-btn text-gray-400 hover:text-red-600 transition-colors p-1">
                                    <span class="material-symbols-outlined text-[18px]">close</span>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p id="no-links-msg"
                        class="text-[13px] text-gray-500 italic mt-2 <?php echo count($social_links) > 0 ? 'hidden' : ''; ?>">
                        No social links added yet. Click "+ Add Link" to create one.</p>
                </div>
            </section>

        </div>
    </form>

    <section class="bg-white border border-red-200 rounded-lg overflow-hidden mt-8 shadow-sm">
        <div class="px-6 py-4 border-b border-red-200 bg-red-50">
            <h3 class="text-[18px] font-bold text-red-600">Danger Zone</h3>
        </div>
        <div class="p-6 flex flex-col gap-4">

            <div class="flex items-center justify-between py-4 border-b border-[#E5E7EB]">
                <div>
                    <h4 class="text-[14px] font-bold text-[#161d19]">Clear Application Cache</h4>
                    <p class="text-[13px] text-[#575e70] mt-1">Forces all views and compiled assets to regenerate on
                        next request.</p>
                </div>
                <form method="POST" action="settings.php">
                    <input type="hidden" name="action" value="clear_cache">
                    <button type="submit"
                        class="flex items-center justify-center gap-1.5 bg-white text-[#111827] border border-[#E5E7EB] font-bold text-[13px] px-4 py-2 rounded hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-[#10B981] transition-colors relative">
                        <span class="material-symbols-outlined text-[18px] btn-icon flex-shrink-0">mop</span>
                        <span class="btn-text">Clear Cache</span>
                    </button>
                </form>
            </div>

            <div class="flex items-center justify-between py-4">
                <div>
                    <h4 class="text-[14px] font-bold text-red-600">Reset Database</h4>
                    <p class="text-[13px] text-[#575e70] mt-1">Permanently deletes all data. This cannot be undone.</p>
                </div>
                <button type="button" onclick="openModal('resetDbModal')"
                    class="flex items-center justify-center gap-1.5 bg-white text-red-600 border border-red-300 font-bold text-[13px] px-4 py-2 rounded hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-600 transition-colors relative">
                    <span class="material-symbols-outlined text-[18px] flex-shrink-0">delete_forever</span>
                    <span>Reset Database</span>
                </button>
            </div>

        </div>
    </section>

    <div id="resetDbModal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl border border-gray-200 p-6 max-w-[400px] w-full mx-4 shadow-lg">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0 w-10 h-10 rounded-full bg-[#ffdad6] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[#ba1a1a]">warning</span>
                </div>
                <div>
                    <h2 class="font-bold text-[18px] text-gray-900 m-0">Reset Database</h2>
                    <p class="text-[14px] text-gray-600 mt-2">Are you sure? This will permanently delete ALL articles,
                        pages, and analytics data. This cannot be undone.</p>
                </div>
            </div>
            <div class="mt-8 flex items-center justify-end gap-3">
                <button type="button" onclick="closeModal('resetDbModal')"
                    class="px-4 py-2 rounded border border-gray-300 bg-white text-gray-700 text-[13px] font-bold hover:bg-gray-50 transition-colors">Cancel</button>

                <form method="POST" action="settings.php" class="m-0">
                    <input type="hidden" name="action" value="reset_database">
                    <button type="submit"
                        class="px-4 py-2 rounded bg-[#ba1a1a] text-white text-[13px] font-bold hover:bg-[#a31717] transition-colors flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] btn-icon flex-shrink-0">delete_forever</span>
                        <span class="btn-text">Reset Database</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <script>
        function openModal(modalId) { document.getElementById(modalId).classList.remove('hidden'); }
        function closeModal(modalId) { document.getElementById(modalId).classList.add('hidden'); }
        document.addEventListener("DOMContentLoaded", function () {
            document.querySelectorAll('form').forEach(form => {
                form.addEventListener('submit', function (e) {
                    if (e.defaultPrevented) return;

                    const btn = this.querySelector('button[type="submit"]');
                    if (btn && !btn.dataset.loading) {
                        btn.dataset.loading = 'true';

                        const rect = btn.getBoundingClientRect();
                        btn.style.width = rect.width + 'px';
                        btn.classList.add('opacity-80', 'cursor-not-allowed');

                        const iconSpan = btn.querySelector('.btn-icon');

                        if (iconSpan) {
                            iconSpan.classList.remove('material-symbols-outlined');
                            iconSpan.innerHTML = `<svg class="animate-spin h-[18px] w-[18px] ${btn.classList.contains('bg-white') ? 'text-gray-500' : 'text-white'}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>`;
                        }
                    }
                });
            });
        });

        document.addEventListener("DOMContentLoaded", function () {
            const container = document.getElementById('social-links-container');
            const addBtn = document.getElementById('add-social-btn');
            const noLinksMsg = document.getElementById('no-links-msg');

            if (container) {
                Sortable.create(container, {
                    handle: '.drag-handle',
                    animation: 150,
                    ghostClass: 'bg-gray-200'
                });
            }

            addBtn.addEventListener('click', function () {
                noLinksMsg.classList.add('hidden');
                const row = document.createElement('div');
                row.className = 'social-row flex items-center gap-3 bg-gray-50 border border-gray-200 p-2 rounded';
                row.innerHTML = `
                    <span class="material-symbols-outlined text-gray-400 cursor-move hover:text-[#10B981] transition-colors drag-handle">drag_indicator</span>
                    <input type="text" name="social_names[]" placeholder="Name (e.g. Instagram)" class="w-1/3 bg-white border border-[#D1D5DB] rounded px-3 py-1.5 text-[13px] focus:outline-none focus:border-[#10B981] focus:ring-1 focus:ring-[#10B981]" required>
                    <input type="text" name="social_urls[]" placeholder="instagram.com/..." class="flex-1 bg-white border border-[#D1D5DB] rounded px-3 py-1.5 text-[13px] focus:outline-none focus:border-[#10B981] focus:ring-1 focus:ring-[#10B981]" required>
                    <button type="button" class="remove-social-btn text-gray-400 hover:text-red-600 transition-colors p-1">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                `;
                container.appendChild(row);
            });

            container.addEventListener('click', function (e) {
                if (e.target.closest('.remove-social-btn')) {
                    e.target.closest('.social-row').remove();
                    if (container.children.length === 0) {
                        noLinksMsg.classList.remove('hidden');
                    }
                }
            });
        });
    </script>
</main>

<?php include '../views/admin/admin-footer.php'; ?>