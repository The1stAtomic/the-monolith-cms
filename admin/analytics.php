<?php
session_start();
require '../src/db.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'export') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="cms_analytics_report_' . date('Y-m-d') . '.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, ['Page Slug', 'Total Views', 'Unique Visitors']);

    $export_stmt = $pdo->query("SELECT page_slug, COUNT(*) as total_views, COUNT(DISTINCT session_id) as unique_views FROM page_views GROUP BY page_slug ORDER BY total_views DESC");
    while ($row = $export_stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [$row['page_slug'], $row['total_views'], $row['unique_views']]);
    }

    fclose($output);
    exit;
}

$total_views = $pdo->query("SELECT COUNT(*) FROM page_views")->fetchColumn();

$unique_visitors = $pdo->query("SELECT COUNT(DISTINCT session_id) FROM page_views")->fetchColumn();

$avg_time_stmt = $pdo->query("SELECT AVG(duration) FROM page_views WHERE duration > 0");
$avg_seconds = (int) $avg_time_stmt->fetchColumn();
$avg_formatted = floor($avg_seconds / 60) . 'm ' . ($avg_seconds % 60) . 's';

$bounce_stmt = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM (SELECT session_id FROM page_views GROUP BY session_id HAVING COUNT(*) = 1) AS bounces) / 
        NULLIF((SELECT COUNT(DISTINCT session_id) FROM page_views), 0) * 100
");
$bounce_rate = round((float) $bounce_stmt->fetchColumn(), 1);

$top_content_stmt = $pdo->query("
    SELECT page_slug,
           COUNT(*) as total_views,
           COUNT(DISTINCT session_id) as unique_views
    FROM page_views
    GROUP BY page_slug
    ORDER BY total_views DESC
    LIMIT 5
");
$top_pages = $top_content_stmt->fetchAll();

$chart_stmt = $pdo->query("
    SELECT view_date, COUNT(*) as daily_views
    FROM page_views
    WHERE view_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY view_date
    ORDER BY view_date ASC
");
$chart_data = $chart_stmt->fetchAll(PDO::FETCH_ASSOC);

$chart_dates = [];
$chart_views = [];
foreach ($chart_data as $row) {
    $chart_dates[] = date('M j', strtotime($row['view_date']));
    $chart_views[] = $row['daily_views'];
}

$admin_page = 'analytics';
include '../views/admin/admin-header.php';
?>

<main class="flex-1 overflow-y-auto p-8 w-full max-w-7xl">
    <div class="mb-8 flex justify-between items-end">
        <div>
            <h2 class="text-3xl font-bold text-[#161d19] mb-1">Analytics</h2>
            <p class="text-[14px] text-[#575e70]">Traffic and engagement metrics.</p>
        </div>
        <a href="analytics.php?action=export"
            class="bg-[#10B981] text-white px-4 py-2 rounded text-[13px] font-bold hover:bg-[#0e9f6e] transition-colors shadow-sm inline-flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px]">download</span> Export Report
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white border border-[#E5E7EB] rounded-lg p-6 flex flex-col gap-2 shadow-sm">
            <span class="text-[11px] font-bold text-[#575e70] uppercase tracking-wider">Total Views</span>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-bold text-[#161d19]"><?php echo number_format($total_views); ?></span>
            </div>
        </div>

        <div class="bg-white border border-[#E5E7EB] rounded-lg p-6 flex flex-col gap-2 shadow-sm">
            <span class="text-[11px] font-bold text-[#575e70] uppercase tracking-wider">Unique Visitors</span>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-bold text-[#161d19]"><?php echo number_format($unique_visitors); ?></span>
            </div>
        </div>

        <div class="bg-white border border-[#E5E7EB] rounded-lg p-6 flex flex-col gap-2 shadow-sm">
            <span class="text-[11px] font-bold text-[#575e70] uppercase tracking-wider">Avg. Time on Page</span>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-bold text-[#161d19]"><?php echo $avg_formatted; ?></span>
            </div>
        </div>

        <div class="bg-white border border-[#E5E7EB] rounded-lg p-6 flex flex-col gap-2 shadow-sm">
            <span class="text-[11px] font-bold text-[#575e70] uppercase tracking-wider">Bounce Rate</span>
            <div class="flex items-end gap-2">
                <span class="text-3xl font-bold text-[#161d19]"><?php echo $bounce_rate; ?>%</span>
            </div>
        </div>
    </div>

    <div class="bg-white border border-[#E5E7EB] rounded-lg mb-8 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-[#E5E7EB] bg-[#F9FAFB] flex justify-between items-center">
            <h3 class="text-[18px] font-bold text-[#161d19]">Traffic Overview (Last 30 Days)</h3>
        </div>
        <div class="p-6 h-80 w-full relative">
            <?php if (count($chart_views) > 0): ?>
                <canvas id="trafficChart"></canvas>
            <?php else: ?>
                <div class="absolute inset-0 flex items-center justify-center">
                    <span
                        class="bg-gray-50 border border-[#E5E7EB] px-4 py-2 rounded text-[13px] font-bold text-[#575e70]">Not
                        enough data to display chart.</span>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="bg-white border border-[#E5E7EB] rounded-lg shadow-sm overflow-hidden">
        <div class="p-6 border-b border-[#E5E7EB] bg-[#F9FAFB]">
            <h3 class="text-[18px] font-bold text-[#161d19]">Top Performing Content</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E5E7EB]">
                        <th class="px-6 py-4 text-[11px] font-bold text-[#575e70] uppercase tracking-wider">Page / URL
                            Slug</th>
                        <th class="px-6 py-4 text-[11px] font-bold text-[#575e70] uppercase tracking-wider text-right">
                            Total Views</th>
                        <th class="px-6 py-4 text-[11px] font-bold text-[#575e70] uppercase tracking-wider text-right">
                            Unique Visitors</th>
                    </tr>
                </thead>
                <tbody class="text-[14px] text-[#161d19]">
                    <?php if (count($top_pages) > 0): ?>
                        <?php foreach ($top_pages as $page): ?>
                            <tr class="border-b border-[#E5E7EB] hover:bg-[#F9FAFB] transition-colors">
                                <td class="px-6 py-4 font-medium flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[#6c7a71] text-[18px]">link</span>
                                    /<?php echo htmlspecialchars($page['page_slug']); ?>
                                </td>
                                <td class="px-6 py-4 text-right font-bold"><?php echo number_format($page['total_views']); ?>
                                </td>
                                <td class="px-6 py-4 text-right text-[#575e70]">
                                    <?php echo number_format($page['unique_views']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-[#575e70]">No traffic data recorded yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const ctx = document.getElementById('trafficChart');
            if (ctx) {
                // Safely ingest the PHP arrays into JavaScript
                const labels = <?php echo json_encode($chart_dates); ?>;
                const dataPoints = <?php echo json_encode($chart_views); ?>;

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Daily Page Views',
                            data: dataPoints,
                            borderColor: '#10B981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            borderWidth: 3,
                            tension: 0.4, // Smooth curves
                            fill: true,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#10B981',
                            pointBorderWidth: 2,
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#111827',
                                padding: 12,
                                titleFont: { family: 'Inter', size: 13 },
                                bodyFont: { family: 'Inter', size: 14, weight: 'bold' },
                                displayColors: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0, color: '#575e70', font: { family: 'Inter', size: 12 } },
                                border: { display: false },
                                grid: { color: '#E5E7EB', drawTicks: false }
                            },
                            x: {
                                ticks: { color: '#575e70', font: { family: 'Inter', size: 12 } },
                                border: { display: false },
                                grid: { display: false }
                            }
                        }
                    }
                });
            }
        });
    </script>
</main>

<?php include '../views/admin/admin-footer.php'; ?>