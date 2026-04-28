<?php
$active_cat = isset($_GET['cat']) ? $_GET['cat'] : 'All';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

$cat_stmt = $pdo->query("SELECT DISTINCT category FROM articles ORDER BY category ASC");
$all_categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT * FROM articles WHERE 1=1";
$params = [];

if ($active_cat !== 'All') {
    $sql .= " AND category = ?";
    $params[] = $active_cat;
}

if ($search_query !== '') {
    $sql .= " AND (title LIKE ? OR content LIKE ? OR excerpt LIKE ?)";
    $search_term = "%" . $search_query . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$sql .= " ORDER BY publish_date DESC";

$art_stmt = $pdo->prepare($sql);
$art_stmt->execute($params);
$articles = $art_stmt->fetchAll();
?>

<div class="relative w-full">

    <header
        class="relative overflow-hidden mb-12 flex flex-col md:flex-row md:items-end justify-between gap-8 border border-[#bbcabf] p-8 md:p-10 bg-[#e8f0e9] rounded-xl shadow-sm">

        <div id="carving-container"
            class="absolute inset-0 z-0 pointer-events-none flex items-center justify-center opacity-30 transition-transform duration-1000"
            style="transform-style: preserve-3d;">
            <svg id="carving-svg" viewBox="0 0 100 100"
                class="w-full h-[250%] md:h-[350%] absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2"
                fill="none" stroke="#006c49" stroke-width="0.5" stroke-linecap="square" stroke-linejoin="miter">
                <path id="carving-path" d="" />
            </svg>
        </div>

        <div class="relative z-10 reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out">
            <h1 class="text-4xl md:text-5xl font-bold text-[#161d19] mb-3 tracking-tight">
                <?php echo $search_query ? 'Query Results' : 'The Archives'; ?>
            </h1>
            <?php if ($search_query): ?>
                <p class="text-[14px] text-[#575e70] font-mono">Retrieving data for: <span
                        class="font-bold text-[#10b981]">"<?php echo htmlspecialchars($search_query); ?>"</span></p>
            <?php else: ?>
                <p class="text-[14px] text-[#575e70]">Access the immutable ledger of past and present directives.</p>
            <?php endif; ?>
        </div>

        <form method="GET" action="index.php"
            class="relative z-10 reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out delay-100 w-full md:max-w-md flex gap-2 shadow-sm">
            <input type="hidden" name="page" value="blog">
            <input type="hidden" name="cat" value="<?php echo htmlspecialchars($active_cat); ?>">

            <div class="relative w-full group/search">
                <span
                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[#6c7a71] text-[18px]">search</span>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search_query); ?>"
                    class="w-full bg-white border border-[#bbcabf] rounded py-3 pl-10 pr-4 focus:ring-1 focus:ring-[#10b981] focus:border-[#10b981] text-[#161d19] text-sm outline-none transition-all placeholder:text-[#575e70]"
                    placeholder="Enter query...">
            </div>
            <button type="submit"
                class="px-6 py-3 bg-[#161d19] text-white font-bold rounded hover:bg-[#10b981] transition-colors text-[13px] uppercase tracking-wider">
                Search
            </button>

            <?php if ($search_query): ?>
                <a href="index.php?page=blog&cat=<?php echo urlencode($active_cat); ?>"
                    class="px-4 py-3 bg-white border border-[#bbcabf] text-[#161d19] font-bold rounded hover:bg-[#ffdad6] hover:text-[#ba1a1a] hover:border-[#ba1a1a] transition-all text-sm flex items-center justify-center"
                    title="Clear Search">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </a>
            <?php endif; ?>
        </form>
    </header>

    <section class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out delay-200 mb-10">
        <div class="flex flex-wrap items-center gap-2 text-[12px]">
            <a href="index.php?page=blog&cat=All<?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>"
                class="px-4 py-1.5 rounded-full transition-colors border <?php echo $active_cat === 'All' ? 'bg-[#10b981] border-[#10b981] text-white font-bold shadow-sm' : 'bg-white border-[#bbcabf] text-[#575e70] hover:border-[#10b981] hover:text-[#10b981]'; ?>">
                All Data
            </a>

            <?php foreach ($all_categories as $cat): ?>
                <a href="index.php?page=blog&cat=<?php echo urlencode($cat); ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>"
                    class="px-4 py-1.5 rounded-full transition-colors border <?php echo $active_cat === $cat ? 'bg-[#10b981] border-[#10b981] text-white font-bold shadow-sm' : 'bg-white border-[#bbcabf] text-[#575e70] hover:border-[#10b981] hover:text-[#10b981]'; ?>">
                    <?php echo htmlspecialchars($cat); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <?php if (count($articles) > 0): ?>

            <?php foreach ($articles as $index => $article): ?>
                <article
                    class="reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out bg-white border border-[#bbcabf] rounded-xl overflow-hidden group hover:border-[#10b981] hover:shadow-lg flex flex-col h-full"
                    style="transition-delay: <?php echo ($index % 3) * 100; ?>ms;">

                    <div
                        class="h-48 bg-transparent border-b border-[#bbcabf] flex items-center justify-center relative overflow-hidden">
                        <?php
                        $public_cover = !empty($article['cover_image']) ? str_replace('../', '', $article['cover_image']) : '';

                        if ($public_cover && file_exists($public_cover)):
                            ?>
                            <img src="<?php echo htmlspecialchars($public_cover); ?>" alt="Cover"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                        <?php else: ?>
                            <span
                                class="material-symbols-outlined text-5xl text-[#6c7a71] z-10 group-hover:scale-110 transition-transform duration-500 opacity-50">article</span>
                        <?php endif; ?>
                    </div>

                    <div class="p-6 flex flex-col flex-grow">
                        <div class="flex items-center justify-between mb-4">
                            <span
                                class="inline-flex items-center px-2 py-1 bg-[#eef6ee] text-[#006c49] border border-[#bbcabf] text-[10px] font-bold uppercase tracking-widest rounded">
                                <?php echo htmlspecialchars($article['category']); ?>
                            </span>
                            <span class="text-[11px] text-[#575e70] font-mono">
                                <?php echo date("Y-m-d", strtotime($article['publish_date'])); ?>
                            </span>
                        </div>

                        <h3
                            class="text-[18px] font-bold text-[#161d19] mb-3 leading-tight group-hover:text-[#006c49] transition-colors line-clamp-2">
                            <?php echo htmlspecialchars($article['title']); ?>
                        </h3>

                        <p class="text-[13px] text-[#575e70] line-clamp-3 mt-auto mb-6 leading-relaxed">
                            <?php echo htmlspecialchars($article['excerpt']); ?>
                        </p>
                        <div class="mt-auto pt-4 border-t border-[#e5e7eb] flex items-center justify-between">
                            <a href="index.php?article=<?php echo urlencode($article['slug']); ?>"
                                class="text-[12px] font-bold text-[#006c49] flex items-center gap-1 group-hover:underline">
                                Read Directive <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

        <?php else: ?>
            <div
                class="col-span-full py-20 flex flex-col items-center justify-center text-center reveal-element opacity-0 translate-y-8 transition-all duration-[800ms] ease-out">
                <span class="material-symbols-outlined text-[#bbcabf] text-5xl mb-4">gpp_bad</span>
                <h2 class="text-2xl font-bold text-[#161d19] mb-3">No Records Found</h2>
                <a href="index.php?page=blog"
                    class="mt-4 bg-[#10b981] text-white px-6 py-2.5 rounded font-bold hover:bg-[#0e9f6e] transition-all flex items-center gap-2 text-sm">
                    Reset Query
                </a>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {

        const pathElement = document.getElementById('carving-path');
        const container = document.getElementById('carving-container');

        const symbols = [
            "M 20 80 L 20 20 L 50 50 L 80 20 L 80 80", //​​ M
            "M 10 50 Q 50 10 90 50 Q 50 90 10 50 M 50 30 A 20 20 0 1 0 50 70 A 20 20 0 1 0 50 30", // Eye
            "M 20 20 L 80 20 M 20 50 L 80 50 M 20 80 L 80 80 M 20 20 L 20 80 M 80 20 L 80 80" // Grid
        ];

        let currentSymbolIndex = 0;
        let flipRotation = 0;

        function runMachineCycle() {
            pathElement.setAttribute('d', symbols[currentSymbolIndex]);
            const length = pathElement.getTotalLength();

            pathElement.style.transition = 'none';
            pathElement.style.strokeDasharray = length;
            pathElement.style.strokeDashoffset = length;

            pathElement.getBoundingClientRect();

            pathElement.style.transition = 'stroke-dashoffset 4s steps(40, end)';
            pathElement.style.strokeDashoffset = '0';

            setTimeout(() => {
                flipRotation += 180;
                container.style.transform = `rotateX(${flipRotation}deg)`;

                setTimeout(() => {
                    currentSymbolIndex = (currentSymbolIndex + 1) % symbols.length;
                    runMachineCycle();
                }, 1000);
            }, 5000);
        }

        runMachineCycle();

        const observerOptions = { root: null, rootMargin: '0px', threshold: 0.15 };
        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.remove('opacity-0', 'translate-y-8');
                    entry.target.classList.add('opacity-100', 'translate-y-0');
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        document.querySelectorAll('.reveal-element').forEach(element => {
            observer.observe(element);
        });
    });
</script>