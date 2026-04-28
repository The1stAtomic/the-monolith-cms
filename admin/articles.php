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

    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        sleep(1); // Simulated network delay
        $id = $_POST['article_id'];
        $new_title = $_POST['title'];
        $new_content = $_POST['content'];
        $new_excerpt = $_POST['excerpt'];
        $new_category = $_POST['category'];
        $new_date = $_POST['publish_date'];

        $cover_path = $_POST['existing_cover'] ?? null;

        if (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/covers/';
            if (!is_dir($upload_dir))
                mkdir($upload_dir, 0777, true);

            $file = $_FILES['cover_file'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file['tmp_name']);

            $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
            if (in_array($mime_type, $allowed_types)) {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = 'cover_' . time() . '_' . uniqid() . '.' . $ext;
                $destination = $upload_dir . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $cover_path = $destination;
                } else {
                    $error = "Failed to save the cover image.";
                }
            } else {
                $error = "Only JPG, PNG, and WEBP images are allowed.";
            }
        }

        if (!$error) {
            $stmt = $pdo->prepare("UPDATE articles SET title = ?, content = ?, excerpt = ?, category = ?, publish_date = ?, cover_image = ? WHERE slug = ?");
            if ($stmt->execute([$new_title, $new_content, $new_excerpt, $new_category, $new_date, $cover_path, $id])) {
                $message = "Article successfully updated.";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        sleep(1);
        $slug = strtolower(str_replace(' ', '-', trim($_POST['slug'])));
        $title = $_POST['title'];
        $category = $_POST['category'];
        $publish_date = date('Y-m-d');

        $check = $pdo->prepare("SELECT slug FROM articles WHERE slug = ?");
        $check->execute([$slug]);
        if ($check->rowCount() > 0) {
            $error = "Error: URL slug already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO articles (slug, title, excerpt, content, category, publish_date) VALUES (?, ?, '', '', ?, ?)");
            if ($stmt->execute([$slug, $title, $category, $publish_date])) {
                header("Location: articles.php?action=edit&article=" . urlencode($slug));
                exit;
            }
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['article'])) {
    $stmt = $pdo->prepare("DELETE FROM articles WHERE slug = ?");
    if ($stmt->execute([$_GET['article']]))
        $message = "Article deleted.";
}

$cat_stmt = $pdo->query("SELECT DISTINCT category FROM articles WHERE category != '' ORDER BY category ASC");
$existing_categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

$admin_page = 'articles';
include '../views/admin/admin-header.php';
?>

<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<style>
    .ql-toolbar.ql-snow {
        border: none;
        border-bottom: 1px solid #e5e7eb;
        padding: 12px 0;
        margin-bottom: 16px;
        font-family: 'Inter', sans-serif;
    }

    .ql-container.ql-snow {
        border: none;
        font-family: 'Inter', sans-serif;
        font-size: 16px;
        color: #374151;
    }

    .ql-editor {
        padding: 0;
        min-height: 500px;
    }

    .ql-editor h2 {
        font-size: 24px;
        font-weight: bold;
        color: #161d19;
        margin-bottom: 16px;
    }

    .ql-editor h3 {
        font-size: 20px;
        font-weight: bold;
        color: #161d19;
        margin-bottom: 12px;
    }

    .ql-editor p {
        margin-bottom: 16px;
        line-height: 1.8;
    }

    .ql-editor img {
        max-width: 100%;
        border-radius: 8px;
        margin: 24px 0;
    }

    .ql-editor blockquote {
        border-left: 4px solid #10b981;
        padding-left: 16px;
        color: #575e70;
        font-style: italic;
    }
</style>

<main class="flex-1 overflow-y-auto p-8 w-full max-w-7xl">

    <?php if ($message): ?>
        <div
            class="mb-4 p-4 bg-green-100 text-green-800 rounded border border-green-200 font-bold shadow-sm shrink-0 transition-all">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div
            class="mb-4 p-4 bg-[#ffdad6] text-[#93000a] rounded border border-[#ba1a1a] font-bold shadow-sm shrink-0 transition-all flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px]">error</span>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php
    if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['article'])):
        $stmt = $pdo->prepare("SELECT * FROM articles WHERE slug = ?");
        $stmt->execute([$_GET['article']]);
        $art_data = $stmt->fetch();
        if ($art_data):
            ?>
            <form method="POST" action="articles.php" enctype="multipart/form-data" id="article-form"
                class="flex min-h-[calc(100vh-100px)] w-full gap-6">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="article_id" value="<?php echo htmlspecialchars($art_data['slug']); ?>">
                <input type="hidden" name="content" id="hidden-content">

                <div class="flex-1 flex flex-col bg-white border border-[#e5e7eb] rounded-lg p-8 shadow-sm">
                    <input type="text" name="title" value="<?php echo htmlspecialchars($art_data['title']); ?>"
                        class="w-full bg-transparent border-none text-3xl font-bold text-[#161d19] p-0 focus:ring-0 placeholder-gray-400 outline-none"
                        placeholder="Article Title..." required />

                    <div id="quill-editor" class="w-full mt-2">
                        <?php echo $art_data['content']; ?>
                    </div>
                </div>

                <aside
                    class="w-[320px] bg-white border border-[#e5e7eb] rounded-lg p-5 flex flex-col gap-6 shadow-sm h-fit sticky top-6 shrink-0">
                    <section class="flex gap-2">
                        <a href="articles.php"
                            class="flex-1 text-center py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50 transition-colors font-bold text-sm">Cancel</a>
                        <button type="submit"
                            class="flex-1 flex items-center justify-center gap-1.5 bg-[#10b981] text-white py-2 rounded hover:bg-[#0e9f6e] transition-colors font-bold text-[13px] shadow-sm relative">
                            <span class="material-symbols-outlined text-[18px] btn-icon flex-shrink-0">save</span>
                            <span class="btn-text">Save Post</span>
                        </button>
                    </section>

                    <hr class="border-gray-200" />

                    <section class="flex flex-col gap-4">
                        <div>
                            <label class="block text-[13px] font-bold text-gray-800 mb-2">Cover Image</label>
                            <input type="hidden" name="existing_cover"
                                value="<?php echo htmlspecialchars($art_data['cover_image'] ?? ''); ?>">

                            <div class="relative group cursor-pointer w-full h-32 rounded bg-gray-50 border-2 border-dashed border-gray-300 hover:border-[#10b981] transition-colors flex items-center justify-center overflow-hidden"
                                onclick="document.getElementById('cover-upload').click();">
                                <?php if (!empty($art_data['cover_image']) && file_exists($art_data['cover_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($art_data['cover_image']); ?>"
                                        class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-black/50 hidden group-hover:flex items-center justify-center">
                                        <span class="text-white text-[12px] font-bold">Change Image</span>
                                    </div>
                                <?php else: ?>
                                    <div
                                        class="flex flex-col items-center text-gray-400 group-hover:text-[#10b981] transition-colors">
                                        <span class="material-symbols-outlined text-3xl">image</span>
                                        <span class="text-[11px] font-bold mt-1">Upload Cover</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <input type="file" id="cover-upload" name="cover_file" accept="image/jpeg, image/png, image/webp"
                                class="hidden" onchange="previewImage(this)">
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-gray-800 mb-1">Category</label>
                            <div class="relative category-autocomplete">
                                <input type="text" name="category" autocomplete="off"
                                    value="<?php echo htmlspecialchars($art_data['category']); ?>"
                                    class="w-full bg-gray-50 border border-gray-300 rounded px-3 py-2 text-sm focus:border-[#10b981] focus:ring-1 outline-none transition-colors"
                                    placeholder="Select or type new..." required>
                                <div
                                    class="autocomplete-dropdown hidden absolute z-50 w-full mt-1 bg-white border border-[#E5E7EB] rounded shadow-lg max-h-40 overflow-y-auto">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-gray-800 mb-1">Publish Date</label>
                            <input type="date" name="publish_date"
                                value="<?php echo htmlspecialchars($art_data['publish_date']); ?>"
                                class="w-full bg-gray-50 border border-gray-300 rounded px-3 py-2 text-sm focus:border-[#10b981] focus:ring-1 outline-none"
                                required />
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-gray-800 mb-1">Short Excerpt</label>
                            <textarea name="excerpt" rows="4"
                                class="w-full bg-gray-50 border border-gray-300 rounded px-3 py-2 text-sm focus:border-[#10b981] focus:ring-1 outline-none resize-none"
                                placeholder="A brief summary for the blog grid..."
                                required><?php echo htmlspecialchars($art_data['excerpt']); ?></textarea>
                        </div>

                        <div>
                            <label class="block text-[13px] font-bold text-gray-800 mb-1">URL Slug</label>
                            <div class="flex items-center mt-1">
                                <span
                                    class="px-3 py-2 bg-gray-100 border border-r-0 border-gray-300 rounded-l text-gray-500 text-sm">/</span>
                                <input type="text" value="<?php echo htmlspecialchars($art_data['slug']); ?>"
                                    class="flex-1 bg-gray-50 border border-gray-300 rounded-r px-3 py-2 text-sm text-gray-500 outline-none w-full"
                                    readonly />
                            </div>
                        </div>
                    </section>
                </aside>
            </form>

            <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
            <script>
                var quill = new Quill('#quill-editor', {
                    theme: 'snow',
                    placeholder: 'Start writing your article here...',
                    modules: {
                        toolbar: [
                            [{ 'header': [2, 3, false] }],
                            ['bold', 'italic', 'underline', 'strike', 'blockquote'],
                            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                            ['link', 'image', 'video'],
                            ['clean']
                        ]
                    }
                });

                document.getElementById('article-form').addEventListener('submit', function (e) {
                    var htmlContent = document.querySelector('.ql-editor').innerHTML;
                    if (htmlContent === '<p><br></p>') htmlContent = '';
                    document.getElementById('hidden-content').value = htmlContent;
                });

                function previewImage(input) {
                    if (input.files && input.files[0]) {
                        var reader = new FileReader();
                        reader.onload = function (e) {
                            var container = input.previousElementSibling;
                            container.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">
                                                   <div class="absolute inset-0 bg-black/50 hidden group-hover:flex items-center justify-center">
                                                       <span class="text-white text-[12px] font-bold">Change Image</span>
                                                   </div>`;
                        }
                        reader.readAsDataURL(input.files[0]);
                    }
                }
            </script>
            <?php
        endif;

    else:
        ?>
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-[#161d19]">Articles</h1>
                <p class="text-[13px] text-gray-500 mt-1">Manage your blog posts and publications.</p>
            </div>
            <button onclick="openModal('createArticleModal')"
                class="bg-[#10b981] text-white px-4 py-2 rounded hover:bg-[#0e9f6e] transition-colors flex items-center gap-2 text-sm font-bold">
                <span class="material-symbols-outlined text-[18px]">add</span> Write Article
            </button>
        </div>

        <div class="bg-white border border-[#e5e7eb] rounded-lg overflow-hidden shadow-sm">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200">
                        <th class="py-3 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Title</th>
                        <th class="py-3 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="py-3 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="py-3 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">
                            Actions</th>
                    </tr>
                </thead>
                <tbody class="text-[13px] text-gray-800">
                    <?php
                    $stmt = $pdo->query("SELECT slug, title, category, publish_date FROM articles ORDER BY publish_date DESC");
                    while ($art = $stmt->fetch()):
                        ?>
                        <tr class="border-b border-gray-200 hover:bg-gray-50 transition-colors group">
                            <td class="py-3 px-4 font-bold"><?php echo htmlspecialchars($art['title']); ?></td>
                            <td class="py-3 px-4"><span
                                    class="px-2 py-1 bg-green-100 text-green-800 text-[11px] rounded uppercase font-bold"><?php echo htmlspecialchars($art['category']); ?></span>
                            </td>
                            <td class="py-3 px-4 text-gray-500"><?php echo date("M d, Y", strtotime($art['publish_date'])); ?>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div
                                    class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <a href="articles.php?action=edit&article=<?php echo urlencode($art['slug']); ?>"
                                        class="p-1 text-gray-500 hover:text-[#10b981] transition-colors rounded">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </a>
                                    <button type="button"
                                        onclick="triggerDelete('<?php echo htmlspecialchars($art['slug']); ?>')"
                                        class="p-1 text-gray-500 hover:text-red-600 transition-colors rounded">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div id="createArticleModal"
            class="hidden fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm p-4">
            <form method="POST" action="articles.php"
                class="w-full max-w-lg bg-white rounded-lg shadow-lg flex flex-col">
                <input type="hidden" name="action" value="create">

                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="font-bold text-[18px]">New Article</h2>
                    <button type="button" onclick="closeModal('createArticleModal')"
                        class="text-gray-500 hover:bg-gray-100 p-1 rounded transition-colors">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <div class="p-6 flex flex-col gap-4">
                    <div>
                        <label class="text-[13px] font-bold mb-1 block text-gray-800">Article Title</label>
                        <input type="text" name="title" id="modal-title" required
                            class="w-full border border-gray-300 rounded px-4 py-2 text-sm focus:border-[#10b981] focus:ring-1 outline-none transition-colors">
                    </div>
                    <div>
                        <label class="text-[13px] font-bold mb-1 block text-gray-800">Category</label>

                        <div class="relative category-autocomplete">
                            <input type="text" name="category" autocomplete="off"
                                class="w-full bg-white border border-gray-300 rounded px-4 py-2 text-sm focus:border-[#10b981] focus:ring-1 outline-none transition-colors"
                                placeholder="Select or type new..." required>
                            <div
                                class="autocomplete-dropdown hidden absolute z-50 w-full mt-1 bg-white border border-[#E5E7EB] rounded shadow-lg max-h-40 overflow-y-auto">
                            </div>
                        </div>

                    </div>
                    <div>
                        <label class="text-[13px] font-bold mb-1 block text-gray-800">URL Slug</label>
                        <input type="text" name="slug" id="modal-slug" required
                            class="w-full border border-gray-300 rounded px-4 py-2 text-sm focus:border-[#10b981] focus:ring-1 outline-none bg-gray-50 transition-colors">
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-end gap-4 bg-gray-50 rounded-b-lg">
                    <button type="button" onclick="closeModal('createArticleModal')"
                        class="text-[13px] font-bold text-gray-600 hover:text-gray-900 transition-colors">Cancel</button>
                    <button type="submit"
                        class="flex items-center justify-center gap-1.5 text-[13px] font-bold bg-[#10b981] text-white px-4 py-2 rounded hover:bg-[#0e9f6e] transition-colors relative shadow-sm">
                        <span class="material-symbols-outlined text-[18px] btn-icon flex-shrink-0">add</span>
                        <span class="btn-text">Create & Edit</span>
                    </button>
                </div>
            </form>
        </div>

        <div id="deleteModal"
            class="hidden fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm p-4">
            <div class="bg-white rounded-xl border border-gray-200 p-6 max-w-[400px] w-full mx-4 shadow-lg">
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-[#ffdad6] flex items-center justify-center">
                        <span class="material-symbols-outlined text-[#ba1a1a]">warning</span>
                    </div>
                    <div>
                        <h2 class="font-bold text-[18px] text-gray-900 m-0">Delete article</h2>
                        <p class="text-[14px] text-gray-600 mt-2">Are you sure you want to delete this article? This action
                            cannot be undone.</p>
                    </div>
                </div>
                <div class="mt-8 flex items-center justify-end gap-3">
                    <button type="button" onclick="closeModal('deleteModal')"
                        class="px-4 py-2 rounded border border-gray-300 bg-white text-gray-700 text-[13px] font-bold hover:bg-gray-50 transition-colors">Cancel</button>
                    <a id="confirmDeleteBtn" href="#"
                        class="px-4 py-2 rounded bg-[#ba1a1a] text-white text-[13px] font-bold hover:bg-[#a31717] transition-colors">Delete
                        Permanently</a>
                </div>
            </div>
        </div>

    <?php endif; ?>

    <script>
        function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
        function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
        function triggerDelete(slug) {
            document.getElementById('confirmDeleteBtn').href = 'articles.php?action=delete&article=' + encodeURIComponent(slug);
            openModal('deleteModal');
        }
        document.getElementById('modal-title')?.addEventListener('input', function (e) {
            document.getElementById('modal-slug').value = e.target.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
        });

        const dbCategories = <?php echo json_encode($existing_categories); ?>;

        document.querySelectorAll('.category-autocomplete').forEach(wrapper => {
            const input = wrapper.querySelector('input');
            const dropdown = wrapper.querySelector('.autocomplete-dropdown');

            function renderOptions(filterText) {
                dropdown.innerHTML = '';
                const filtered = dbCategories.filter(c => c.toLowerCase().includes(filterText.toLowerCase()));

                if (filtered.length === 0) {
                    dropdown.classList.add('hidden');
                    return;
                }

                dropdown.classList.remove('hidden');
                filtered.forEach(cat => {
                    const item = document.createElement('div');
                    item.className = 'px-3 py-2 text-[13px] text-gray-800 hover:bg-[#10B981] hover:text-white cursor-pointer transition-colors';
                    item.textContent = cat;

                    item.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                        input.value = cat;
                        dropdown.classList.add('hidden');
                    });
                    dropdown.appendChild(item);
                });
            }

            input.addEventListener('focus', () => renderOptions(input.value));
            input.addEventListener('input', (e) => renderOptions(e.target.value));
            input.addEventListener('blur', () => {
                dropdown.classList.add('hidden');
            });
        });

        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function () {
                const btn = this.querySelector('button[type="submit"]');
                if (btn && !btn.dataset.loading) {
                    btn.dataset.loading = 'true';

                    btn.classList.add('opacity-80', 'cursor-not-allowed');

                    const iconSpan = btn.querySelector('.btn-icon');

                    if (iconSpan) {
                        iconSpan.classList.remove('material-symbols-outlined');
                        iconSpan.innerHTML = `<svg class="animate-spin h-[18px] w-[18px] text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>`;
                    }
                }
            });
        });
    </script>
</main>

<?php include '../views/admin/admin-footer.php'; ?>