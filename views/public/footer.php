</main>

<footer class="bg-white border-t border-gray-200 w-full mt-auto relative z-20 bg-white/80 backdrop-blur-md">
    <div class="flex flex-col md:flex-row justify-between items-center px-8 py-8 max-w-7xl mx-auto">
        <div class="mb-4 md:mb-0">
            <span class="text-[13px] text-[#575e70] mb-6 md:mb-0 font-medium">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($site_name ?? 'The Monolith'); ?>. All
                rights reserved.
            </span>
        </div>
        <div class="flex items-center gap-6 font-['Inter'] text-xs uppercase tracking-wider text-[#575e70]">
            <?php
            // Fetch and decode social links
            $social_links_json = $global_settings['social_links'] ?? '[]';
            $social_links = json_decode($social_links_json, true) ?: [];

            if (count($social_links) > 0):
                ?>
                <div class="flex flex-wrap justify-center gap-6">
                    <?php foreach ($social_links as $link): ?>
                        <a class="text-[13px] text-[#575e70] hover:text-[#10b981] font-bold transition-colors uppercase tracking-wider"
                            href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" rel="noopener noreferrer">
                            <?php echo htmlspecialchars($link['name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</footer>

<script>
    const viewId = <?php echo (int) $current_view_id; ?>;

    setInterval(() => {
        const formData = new FormData();
        formData.append('view_id', viewId);
        fetch('ping.php', { method: 'POST', body: formData, keepalive: true });
    }, 10000);
</script>
</body>

</html>