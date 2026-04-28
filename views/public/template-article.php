<main class="w-full max-w-3xl mx-auto px-4 py-12 md:py-16">
    <article>
        <div class="mb-8">
            <?php
            $public_cover = !empty($article_data['cover_image']) ? str_replace('../', '', $article_data['cover_image']) : '';

            if ($public_cover && file_exists($public_cover)):
                ?>
                <img src="<?php echo htmlspecialchars($public_cover); ?>" alt="Cover Image"
                    class="w-full h-64 md:h-[400px] object-cover rounded-xl mb-8 border border-[#bbcabf] shadow-sm" />
            <?php endif; ?>

            <div class="flex items-center gap-4 mb-3">
                <span
                    class="bg-[#eef6ee] text-[#006c49] px-3 py-1 rounded text-[11px] font-bold uppercase tracking-wider">
                    <?php echo htmlspecialchars($article_data['category']); ?>
                </span>
                <span class="text-[14px] text-[#575e70]">
                    Published <?php echo date("F j, Y", strtotime($article_data['publish_date'])); ?>
                </span>
            </div>

            <h1 class="text-4xl md:text-5xl font-bold text-[#161d19] mb-8 leading-tight tracking-tight">
                <?php echo htmlspecialchars($article_data['title']); ?>
            </h1>

            <div class="flex items-center gap-4 mb-8">
                <div
                    class="w-12 h-12 rounded-full bg-[#e8f0e9] border border-[#bbcabf] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[#6c7a71]">person</span>
                </div>
                <div>
                    <p class="text-[15px] font-bold text-[#161d19]">Monolith Admin</p>
                    <p class="text-[13px] text-[#575e70]">Editorial Team</p>
                </div>
            </div>

            <hr class="border-[#bbcabf] mb-8" />
        </div>

        <div class="article-content text-[#161d19] text-[16px] leading-relaxed">
            <?php echo $article_data['content']; ?>
        </div>

        <div class="mt-12 pt-8 border-t border-[#bbcabf] flex justify-between items-center">
            <a href="index.php?page=blog"
                class="flex items-center gap-2 text-[#575e70] hover:text-[#10b981] transition-colors text-[14px] font-bold bg-white border border-[#bbcabf] px-5 py-2.5 rounded shadow-sm">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Back to Articles
            </a>
        </div>
    </article>
</main>

<style>
    .article-content h2 {
        font-size: 28px;
        font-weight: 700;
        color: #161d19;
        margin-top: 40px;
        margin-bottom: 16px;
        letter-spacing: -0.01em;
    }

    .article-content h3 {
        font-size: 22px;
        font-weight: 700;
        color: #161d19;
        margin-top: 32px;
        margin-bottom: 12px;
    }

    .article-content p {
        margin-bottom: 20px;
        line-height: 1.8;
        color: #3c4a42;
    }

    .article-content img {
        max-width: 100%;
        border-radius: 8px;
        margin: 32px 0;
        border: 1px solid #bbcabf;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }

    .article-content blockquote {
        border-left: 4px solid #10b981;
        padding-left: 20px;
        color: #575e70;
        font-style: italic;
        background-color: #f9fafb;
        padding: 20px;
        border-radius: 0 8px 8px 0;
        margin: 32px 0;
    }

    .article-content ul {
        list-style-type: disc;
        padding-left: 24px;
        margin-bottom: 20px;
        color: #3c4a42;
    }

    .article-content ol {
        list-style-type: decimal;
        padding-left: 24px;
        margin-bottom: 20px;
        color: #3c4a42;
    }

    .article-content li {
        margin-bottom: 8px;
        line-height: 1.6;
    }

    .article-content a {
        color: #10b981;
        text-decoration: underline;
        font-weight: 500;
    }
</style>