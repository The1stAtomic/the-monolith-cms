<?php
$current_route = isset($_GET['article']) ? 'article' : (isset($_GET['page']) ? $_GET['page'] : 'home');
$is_home = ($current_route === 'home');

$global_settings = [];
if (isset($pdo)) {
    $setting_stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $setting_stmt->fetch()) {
        $global_settings[$row['setting_key']] = $row['setting_value'];
    }
}

$site_name = htmlspecialchars($global_settings['site_name'] ?? 'The Monolith');
$meta_desc = htmlspecialchars($global_settings['meta_description'] ?? '');
$index_search = $global_settings['index_search'] ?? '1';
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $site_name; ?></title>
    <meta name="description" content="<?php echo $meta_desc; ?>">
    
    <?php if ($index_search == '0'): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php else: ?>
        <meta name="robots" content="index, follow">
    <?php endif; ?>

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { primary: "#006c49", "primary-container": "#10b981", "on-surface": "#161d19", secondary: "#575e70", error: "#ba1a1a", "surface": "#f4fbf4", "outline-variant": "#bbcabf" },
                    fontFamily: { "body-base": ["Inter"], "h1": ["Inter"], "h2": ["Inter"] }
                }
            }
        }
    </script>
</head>

<body class="bg-surface text-on-surface font-body-base min-h-screen flex flex-col">

    <nav class="bg-white border-b border-gray-200 w-full sticky top-0 z-50">
        <div class="flex items-center justify-between px-6 py-4 max-w-7xl mx-auto w-full">
            <div class="flex items-center gap-8">
                <a href="index.php" class="flex items-center gap-3 hover:opacity-80 transition-opacity">
                    <img src="assets/logo.svg" alt="Site Logo" class="w-8 h-8">
                    <span class="text-xl font-bold text-primary tracking-tight"><?php echo $site_name; ?></span>
                </a>
                <div class="hidden md:flex gap-6 items-center text-sm">
                    <?php
                    if (isset($pdo)) {
                        $nav_stmt = $pdo->query("SELECT slug, title FROM pages ORDER BY menu_order ASC");

                        while ($nav_item = $nav_stmt->fetch()) {
                            
                            if (isset($_GET['article'])) {
                                $current = 'blog';
                            } else {
                                $current = isset($_GET['page']) ? $_GET['page'] : 'home';
                            }

                            if ($current === $nav_item['slug']) {
                                echo '<a class="text-primary font-semibold border-b-2 border-primary pb-1" href="index.php?page=' . urlencode($nav_item['slug']) . '">' . htmlspecialchars($nav_item['title']) . '</a>';
                            } else {
                                echo '<a class="text-secondary hover:text-primary transition-colors" href="index.php?page=' . urlencode($nav_item['slug']) . '">' . htmlspecialchars($nav_item['title']) . '</a>';
                            }
                        }
                    }
                    ?>
                </div>
            </div>
            <div>
                <a href="login.php" class="bg-primary-container text-white px-4 py-2 rounded text-[13px] font-medium hover:bg-opacity-90 transition-all border border-transparent">
                    Admin Access
                </a>
            </div>
        </div>
    </nav>

    <?php
    $main_classes = $is_home 
        ? 'flex-grow w-full flex flex-col overflow-x-hidden' 
        : 'flex-grow w-full max-w-4xl mx-auto px-6 py-7 md:py-11';
    ?>

    <main class="<?php echo $main_classes; ?>">