<?php
session_start();
require '../src/db.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
  header("Location: ../login.php");
  exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['action']) && $_POST['action'] === 'reorder') {
    $order = json_decode($_POST['order'], true);
    if (is_array($order)) {
      $stmt = $pdo->prepare("UPDATE pages SET menu_order = ? WHERE slug = ?");
      foreach ($order as $index => $slug) {
        $stmt->execute([$index, $slug]);
      }
      echo json_encode(['status' => 'success']);
      exit;
    }
  } elseif (isset($_POST['action']) && $_POST['action'] === 'update') {
    sleep(1);
    $id = $_POST['page_id'];
    $new_title = $_POST['title'];
    $new_content = $_POST['content'];
    $stmt = $pdo->prepare("UPDATE pages SET title = ?, content = ? WHERE slug = ?");
    if ($stmt->execute([$new_title, $new_content, $id]))
      $message = "Page successfully updated.";
  }

  if (isset($_POST['action']) && $_POST['action'] === 'create') {
    sleep(1);
    $slug = strtolower(str_replace(' ', '-', trim($_POST['slug'])));
    $title = $_POST['title'];
    $content = $_POST['content'];

    $check = $pdo->prepare("SELECT slug FROM pages WHERE slug = ?");
    $check->execute([$slug]);
    if ($check->rowCount() > 0) {
      $message = "Error: URL slug already exists.";
    } else {
      $stmt = $pdo->prepare("INSERT INTO pages (slug, title, content) VALUES (?, ?, ?)");
      if ($stmt->execute([$slug, $title, $content])) {
        header("Location: pages.php?action=edit&page=" . urlencode($slug));
        exit;
      }
    }
  }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['page'])) {
  $slug_to_delete = $_GET['page'];
  $stmt = $pdo->prepare("DELETE FROM pages WHERE slug = ?");
  if ($stmt->execute([$slug_to_delete]))
    $message = "Page deleted.";
}

$admin_page = 'pages';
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
    min-height: 300px;
  }

  .ql-editor h2 {
    font-size: 24px;
    font-weight: bold;
    color: #161d19;
    margin-bottom: 16px;
  }

  .ql-editor p {
    margin-bottom: 16px;
    line-height: 1.8;
  }
</style>

<main class="flex-1 overflow-y-auto p-8 max-w-[1440px] w-full">

  <?php if ($message): ?>
    <div class="mb-6 p-4 bg-green-100 text-green-800 rounded border border-green-200 font-bold shadow-sm">
      <?php echo htmlspecialchars($message); ?>
    </div>
  <?php endif; ?>

  <?php
  if (isset($_GET['action']) && in_array($_GET['action'], ['edit', 'create'])):
    $is_edit = $_GET['action'] == 'edit';
    $page_data = ['slug' => '', 'title' => '', 'content' => ''];

    if ($is_edit && isset($_GET['page'])) {
      $stmt = $pdo->prepare("SELECT slug, title, content FROM pages WHERE slug = ?");
      $stmt->execute([$_GET['page']]);
      $page_data = $stmt->fetch() ?: $page_data;
    }
    ?>

    <form method="POST" action="pages.php" class="flex w-full gap-6">
      <input type="hidden" name="action" value="<?php echo $is_edit ? 'update' : 'create'; ?>">
      <?php if ($is_edit): ?>
        <input type="hidden" name="page_id" value="<?php echo htmlspecialchars($page_data['slug']); ?>">
      <?php endif; ?>

      <div class="flex-1 bg-white border border-[#E5E7EB] rounded-lg p-8 shadow-sm h-fit">
        <div class="mb-8 border-b border-gray-200 pb-2">
          <input type="text" name="title" value="<?php echo htmlspecialchars($page_data['title']); ?>"
            class="w-full bg-transparent border-none text-3xl font-bold text-[#161d19] p-0 focus:ring-0 placeholder-gray-400 outline-none"
            placeholder="Page Title..." required />
        </div>
        <div class="min-h-[500px]">
          <input type="hidden" name="content" id="hidden-page-content">
          <div id="page-quill-editor" class="w-full mt-2 bg-gray-50 border border-gray-300 rounded-b p-4">
            <?php echo $page_data['content']; ?>
          </div>
        </div>
      </div>

      <aside
        class="w-[320px] bg-white border border-[#E5E7EB] rounded-lg p-5 flex flex-col gap-6 shadow-sm h-fit sticky top-6 shrink-0">
        <section class="flex gap-2">
          <a href="pages.php"
            class="flex-1 text-center py-2 border border-gray-300 text-gray-700 rounded hover:bg-gray-50 transition-colors font-bold text-sm">Cancel</a>
          <button type="submit"
            class="flex-1 flex items-center justify-center gap-1.5 bg-[#10b981] text-white py-2 rounded hover:bg-[#0e9f6e] transition-colors font-bold text-sm shadow-sm relative">
            <span class="material-symbols-outlined text-[18px] btn-icon flex-shrink-0">save</span>
            <span class="btn-text"><?php echo $is_edit ? 'Save Changes' : 'Publish Page'; ?></span>
          </button>
        </section>
        <hr class="border-gray-200" />
        <section>
          <h3 class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-3">Page Settings</h3>
          <div class="space-y-4">
            <div>
              <label class="block text-[13px] font-bold text-gray-800 mb-1">URL Slug</label>
              <div class="flex items-center mt-1">
                <span
                  class="px-3 py-2 bg-gray-100 border border-r-0 border-gray-300 rounded-l text-gray-500 text-sm">/</span>
                <input type="text" name="slug" value="<?php echo htmlspecialchars($page_data['slug']); ?>"
                  class="flex-1 bg-gray-50 border border-gray-300 rounded-r px-3 py-2 text-sm text-gray-700 outline-none focus:ring-1 focus:border-[#10b981] w-full"
                  <?php echo $is_edit ? 'readonly title="Cannot change slug after creation"' : 'required'; ?> />
              </div>
            </div>
          </div>
        </section>
      </aside>
    </form>

    <?php

  else:
    ?>
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-2xl font-bold text-[#161d19]">Pages</h1>
        <p class="text-[13px] text-gray-500 mt-1">Manage and organize your website content.</p>
      </div>
      <button onclick="openModal('createModal')"
        class="bg-[#10b981] text-white font-bold px-4 py-2 rounded hover:bg-[#0e9f6e] transition-colors flex items-center gap-2 text-sm cursor-pointer shadow-sm">
        <span class="material-symbols-outlined text-[18px]">add</span> Add New Page
      </button>
    </div>

    <div class="bg-white border border-[#E5E7EB] rounded-lg overflow-hidden shadow-sm">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-gray-50 border-b border-gray-200">
            <th class="py-3 px-4 w-10"></th>
            <th class="py-3 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">URL Slug</th>
            <th class="py-3 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider">Title</th>
            <th class="py-3 px-4 text-[11px] font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
          </tr>
        </thead>
        <tbody id="page-list" class="text-[13px] text-gray-800">
          <?php
          $stmt = $pdo->query("SELECT slug, title FROM pages ORDER BY menu_order ASC");
          while ($page = $stmt->fetch()):
            ?>
            <tr data-slug="<?php echo htmlspecialchars($page['slug']); ?>"
              class="border-b border-gray-200 hover:bg-gray-50 transition-colors group">
              <td class="py-3 px-4 w-10">
                <span
                  class="material-symbols-outlined text-gray-400 cursor-move hover:text-[#10B981] transition-colors drag-handle"
                  title="Drag to reorder">drag_indicator</span>
              </td>
              <td class="py-3 px-4 font-bold">
                <div class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-gray-400 text-[18px]">description</span>
                  /<?php echo htmlspecialchars($page['slug']); ?>
                </div>
              </td>
              <td class="py-3 px-4"><?php echo htmlspecialchars($page['title']); ?></td>
              <td class="py-3 px-4 text-right">
                <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                  <a href="pages.php?action=edit&page=<?php echo urlencode($page['slug']); ?>"
                    class="p-1 text-gray-500 hover:text-[#10b981] transition-colors rounded" title="Edit">
                    <span class="material-symbols-outlined text-[18px]">edit</span>
                  </a>
                  <a href="#" onclick="triggerDelete('<?php echo htmlspecialchars($page['slug']); ?>')"
                    class="p-1 text-gray-500 hover:text-red-600 transition-colors rounded" title="Delete">
                    <span class="material-symbols-outlined text-[18px]">delete</span>
                  </a>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <div id="createModal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm p-4">
    <form method="POST" action="pages.php" class="w-full max-w-lg bg-white rounded-lg shadow-lg flex flex-col">
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="content" value="">
      <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
        <h2 class="font-bold text-[18px] text-gray-900">Add New Page</h2>
        <button type="button" onclick="closeModal('createModal')"
          class="text-gray-500 hover:bg-gray-100 p-1 rounded transition-colors">
          <span class="material-symbols-outlined text-[20px]">close</span>
        </button>
      </div>

      <div class="p-6 flex flex-col gap-4">
        <div>
          <label class="text-[13px] font-bold text-gray-800 mb-1 block">Page Title</label>
          <input type="text" name="title" id="modal-title" required
            class="w-full bg-white border border-gray-300 rounded px-4 py-2 text-[14px] focus:border-[#10b981] focus:ring-1 outline-none"
            placeholder="e.g. About Us">
        </div>
        <div>
          <label class="text-[13px] font-bold text-gray-800 mb-1 block">URL Slug</label>
          <div class="relative flex items-center">
            <span class="absolute left-3 text-gray-500 text-[14px]">/</span>
            <input type="text" name="slug" id="modal-slug" required
              class="w-full bg-gray-50 border border-gray-300 rounded pl-8 pr-4 py-2 text-[14px] focus:border-[#10b981] focus:ring-1 outline-none"
              placeholder="about-us">
          </div>
        </div>
      </div>

      <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-end gap-4 bg-gray-50 rounded-b-lg">
        <button type="button" onclick="closeModal('createModal')"
          class="text-[13px] font-bold text-gray-600 hover:text-gray-900">Cancel</button>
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
          <h2 class="font-bold text-[18px] text-gray-900 m-0">Delete page</h2>
          <p class="text-[14px] text-gray-600 mt-2">Are you sure you want to delete this page? This action cannot be
            undone.</p>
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

  <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
  <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
  <script>
    function openModal(modalId) { document.getElementById(modalId).classList.remove('hidden'); }
    function closeModal(modalId) { document.getElementById(modalId).classList.add('hidden'); }

    function triggerDelete(slug) {
      // FIXED ROUTING
      const deleteLink = 'pages.php?action=delete&page=' + encodeURIComponent(slug);
      document.getElementById('confirmDeleteBtn').setAttribute('href', deleteLink);
      openModal('deleteModal');
    }

    document.getElementById('modal-title')?.addEventListener('input', function (e) {
      let slug = e.target.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
      document.getElementById('modal-slug').value = slug;
    });

    document.addEventListener("DOMContentLoaded", function () {
      const pageList = document.getElementById('page-list');
      if (pageList) {
        Sortable.create(pageList, {
          handle: '.drag-handle',
          animation: 150,
          ghostClass: 'bg-gray-100',
          onEnd: function () {
            const rows = pageList.querySelectorAll('tr');
            const newOrder = Array.from(rows).map(row => row.getAttribute('data-slug'));
            const formData = new FormData();
            formData.append('action', 'reorder');
            formData.append('order', JSON.stringify(newOrder));

            // FIXED ROUTING
            fetch('pages.php', { method: 'POST', body: formData })
              .then(response => response.json())
              .then(data => { if (data.status === 'success') console.log('Order updated.'); })
              .catch(error => console.error('Error:', error));
          }
        });
      }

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
    });

    if (document.getElementById('page-quill-editor')) {
      var pageQuill = new Quill('#page-quill-editor', {
        theme: 'snow',
        placeholder: 'Write page content here...',
        modules: {
          toolbar: [
            [{ 'header': [2, 3, false] }],
            ['bold', 'italic', 'underline', 'blockquote'],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            ['link', 'image'],
            ['clean']
          ]
        }
      });

      var pageForm = document.querySelector('form');
      if (pageForm) {
        pageForm.addEventListener('submit', function (e) {
          var html = document.querySelector('.ql-editor').innerHTML;
          if (html === '<p><br></p>') html = '';
          document.getElementById('hidden-page-content').value = html;
        });
      }
    }
  </script>
</main>

<?php include '../views/admin/admin-footer.php'; ?>