<?php
session_start();
require '../src/db.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$page_count_stmt = $pdo->query("SELECT COUNT(*) FROM pages");
$total_pages = $page_count_stmt->fetchColumn();

$article_count_stmt = $pdo->query("SELECT COUNT(*) FROM articles");
$total_articles = $article_count_stmt->fetchColumn();

$current_month_stmt = $pdo->query("SELECT COUNT(DISTINCT session_id) FROM page_views WHERE view_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$monthly_visitors = $current_month_stmt->fetchColumn();

$prev_month_stmt = $pdo->query("SELECT COUNT(DISTINCT session_id) FROM page_views WHERE view_date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND view_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$prev_visitors = $prev_month_stmt->fetchColumn();

$trend_text = "0%";
$trend_color = "text-[#575e70]";
if ($prev_visitors > 0) {
    $percent = round((($monthly_visitors - $prev_visitors) / $prev_visitors) * 100);
    if ($percent > 0) {
        $trend_text = "+" . $percent . "%";
        $trend_color = "text-[#10B981]";
    } elseif ($percent < 0) {
        $trend_text = $percent . "%";
        $trend_color = "text-[#ba1a1a]";
    }
} elseif ($monthly_visitors > 0) {
    $trend_text = "+100%";
    $trend_color = "text-[#10B981]";
}

$recent_stmt = $pdo->query("SELECT title, category, publish_date FROM articles ORDER BY publish_date DESC LIMIT 5");
$recent_articles = $recent_stmt->fetchAll();

$admin_page = 'dashboard';
include '../views/admin/admin-header.php';
?>

<main class="flex-1 overflow-y-auto p-8 w-full max-w-7xl">
    
    <div class="flex items-center justify-between mb-8">
        <h2 class="text-2xl font-bold text-[#161d19]">Dashboard Overview</h2>
        <div class="flex gap-2">
            <a href="../index.php" target="_blank" class="px-4 py-2 border border-[#E5E7EB] bg-white text-[#111827] text-[13px] font-bold rounded hover:bg-gray-50 transition-colors">View Site</a>
            <a href="articles.php?action=create" class="px-4 py-2 bg-[#10B981] text-white text-[13px] font-bold rounded hover:bg-[#0e9f6e] transition-colors shadow-sm">New Article</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        
        <div class="bg-white border border-[#E5E7EB] rounded-lg p-6 flex flex-col justify-between shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <span class="text-[11px] font-bold text-[#575e70] uppercase tracking-wider">Total Pages</span>
                <span class="material-symbols-outlined text-[#6c7a71]">description</span>
            </div>
            <div class="flex items-end justify-between">
                <span class="text-3xl font-bold text-[#161d19]"><?php echo number_format($total_pages); ?></span>
            </div>
        </div>

        <div class="bg-white border border-[#E5E7EB] rounded-lg p-6 flex flex-col justify-between shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <span class="text-[11px] font-bold text-[#575e70] uppercase tracking-wider">Total Articles</span>
                <span class="material-symbols-outlined text-[#6c7a71]">article</span>
            </div>
            <div class="flex items-end justify-between">
                <span class="text-3xl font-bold text-[#161d19]"><?php echo number_format($total_articles); ?></span>
            </div>
        </div>

        <div class="bg-white border border-[#E5E7EB] rounded-lg p-6 flex flex-col justify-between shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <span class="text-[11px] font-bold text-[#575e70] uppercase tracking-wider">Monthly Visitors</span>
                <span class="material-symbols-outlined text-[#6c7a71]">group</span>
            </div>
            <div class="flex items-end justify-between">
                <span class="text-3xl font-bold text-[#161d19]"><?php echo number_format($monthly_visitors); ?></span>
                <span class="text-[13px] font-bold <?php echo $trend_color; ?>"><?php echo $trend_text; ?></span>
            </div>
        </div>

        <div class="bg-white border border-[#E5E7EB] rounded-lg p-6 flex flex-col justify-between shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <span class="text-[11px] font-bold text-[#575e70] uppercase tracking-wider">System Health</span>
                <span class="material-symbols-outlined text-[#6c7a71]">monitor_heart</span>
            </div>
            <div class="flex items-end justify-between">
                <span class="text-3xl font-bold text-[#161d19]">Optimal</span>
                <div class="w-3 h-3 rounded-full bg-[#10B981] animate-pulse" title="Database connection active"></div>
            </div>
        </div>
    </div>

    <div class="bg-white border border-[#E5E7EB] rounded-lg shadow-sm overflow-hidden">
        <div class="border-b border-[#E5E7EB] px-6 py-4 bg-[#F9FAFB]">
            <h3 class="text-[13px] font-bold text-[#575e70] uppercase tracking-wider">Recent Publications</h3>
        </div>
        <div class="p-6">
            <div class="relative pl-6 border-l-2 border-[#E5E7EB] space-y-8 ml-2 py-2">
                
                <?php if (count($recent_articles) > 0): ?>
                    <?php foreach ($recent_articles as $art): ?>
                        <div class="relative">
                            <div class="absolute -left-[33px] top-1 w-4 h-4 rounded-full bg-white border-2 border-[#10B981]"></div>
                            <p class="text-[14px] text-[#161d19]">
                                <strong>Admin</strong> published an article in <span class="text-[#006c49] font-semibold"><?php echo htmlspecialchars($art['category']); ?></span>
                            </p>
                            <p class="text-[15px] font-bold text-[#161d19] mt-1">"<?php echo htmlspecialchars($art['title']); ?>"</p>
                            <p class="text-[12px] font-medium text-[#575e70] mt-1"><?php echo date("F j, Y", strtotime($art['publish_date'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="relative">
                        <div class="absolute -left-[33px] top-1 w-4 h-4 rounded-full bg-white border-2 border-[#E5E7EB]"></div>
                        <p class="text-[14px] text-[#575e70]">No articles published yet.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

</main>

<?php include '../views/admin/admin-footer.php'; ?>