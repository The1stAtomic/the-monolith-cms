<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'src/db.php';

$settings_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'maintenance_mode'");
$maintenance_mode = $settings_stmt->fetchColumn();
$is_admin = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

if ($maintenance_mode == '1' && !$is_admin) {
    http_response_code(503);
    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Site Under Maintenance</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gray-50 flex items-center justify-center min-h-screen p-6">
        <div class="text-center max-w-md">
            <div class="w-16 h-16 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-8 h-8 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">We\'ll be right back</h1>
            <p class="text-gray-600">The site is currently undergoing scheduled maintenance. Please check back shortly.</p>
        </div>
    </body>
    </html>';
    exit;
}

$track_slug = isset($_GET['article']) ? 'article/' . $_GET['article'] : (isset($_GET['page']) ? $_GET['page'] : 'home');
$track_stmt = $pdo->prepare("INSERT INTO page_views (page_slug, view_date, session_id) VALUES (?, CURDATE(), ?)");
$track_stmt->execute([$track_slug, session_id()]);
$current_view_id = $pdo->lastInsertId();

include 'views/public/header.php';

if (isset($_GET['article'])) {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE slug = ?");
    $stmt->execute([$_GET['article']]);
    $article_data = $stmt->fetch();

    if ($article_data) {
        include 'views/public/template-article.php';
    } else {
        echo "<div class='text-center py-20 max-w-3xl mx-auto min-h-[calc(100vh-73px)] flex flex-col items-center justify-center'>";
        echo "<span class='material-symbols-outlined text-6xl text-[#bbcabf] mb-4'>error</span>";
        echo "<h1 class='text-3xl font-bold text-[#161d19] mb-4'>Article Not Found</h1>";
        echo "<p class='text-[#575e70] mb-8'>This post may have been unpublished or removed.</p>";
        echo "<a href='index.php?page=blog' class='text-[#10b981] font-bold hover:underline'>← Back to Blog</a>";
        echo "</div>";
    }
}

else {
    $current_page = isset($_GET['page']) ? $_GET['page'] : 'home';
    $stmt = $pdo->prepare("SELECT slug, title, content FROM pages WHERE slug = ?");
    $stmt->execute([$current_page]);
    $page_data = $stmt->fetch();

    if ($page_data) {
        $template_file = 'views/public/template-' . $page_data['slug'] . '.php';

        if (file_exists($template_file)) {
            include $template_file;
        } else {
            echo "<main class='max-w-[1440px] mx-auto py-12 px-6 min-h-[calc(100vh-73px)]'>";
            echo "<h1 class='text-4xl md:text-5xl font-bold text-[#161d19] mb-8 tracking-tight leading-tight'>" . htmlspecialchars($page_data['title']) . "</h1>";
            echo "<div class='article-content text-lg text-[#3c4a42] leading-relaxed space-y-6'>";
            echo $page_data['content'];
            echo "</div></main>";

            echo "<style>
                .article-content h2 { font-size: 24px; font-weight: 700; color: #161d19; margin-top: 32px; margin-bottom: 16px; letter-spacing: -0.01em; }
                .article-content h3 { font-size: 18px; font-weight: 700; color: #161d19; margin-top: 24px; margin-bottom: 12px; }
                .article-content p { margin-bottom: 16px; line-height: 1.8; color: #3c4a42; }
                .article-content img { max-width: 100%; border-radius: 8px; margin: 24px 0; border: 1px solid #bbcabf; }
                .article-content blockquote { border-left: 4px solid #10b981; padding-left: 20px; color: #575e70; font-style: italic; background-color: #f9fafb; padding: 20px; border-radius: 0 8px 8px 0; margin: 24px 0; }
                .article-content ul { list-style-type: disc; padding-left: 24px; margin-bottom: 16px; color: #3c4a42; }
                .article-content ol { list-style-type: decimal; padding-left: 24px; margin-bottom: 16px; color: #3c4a42; }
                .article-content a { color: #10b981; text-decoration: underline; font-weight: 500; }
            </style>";
        }
    } else {
        echo "<div class='text-center py-20 max-w-3xl mx-auto min-h-[calc(100vh-73px)] flex flex-col items-center justify-center'>";
        echo "<span class='material-symbols-outlined text-6xl text-[#bbcabf] mb-4'>error</span>";
        echo "<h1 class='text-3xl font-bold text-[#161d19] mb-4'>Page Not Found</h1>";
        echo "<p class='text-[#575e70] mb-8'>The content you are looking for has been moved or deleted.</p>";
        echo "<a href='index.php' class='text-[#10b981] font-bold hover:underline'>← Return to Home</a>";
        echo "</div>";
    }
}

include 'views/public/footer.php';
?>