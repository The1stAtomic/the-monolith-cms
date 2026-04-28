<?php
session_start();
require '../src/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$message_alert = '';
$alert_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {

        if ($_POST['action'] === 'delete' && isset($_POST['message_id'])) {
            $msg_id = (int) $_POST['message_id'];
            $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
            if ($stmt->execute([$msg_id])) {
                $message_alert = "Message deleted.";
                unset($_GET['id']); // Clear reading pane
            }
        }

        if ($_POST['action'] === 'mark_unread' && isset($_POST['message_id'])) {
            $msg_id = (int) $_POST['message_id'];
            $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 0 WHERE id = ?");
            if ($stmt->execute([$msg_id])) {
                $message_alert = "Message marked as unread.";
                unset($_GET['id']);
            }
        }

        if ($_POST['action'] === 'reply' && isset($_POST['to_email'])) {

            $to = filter_var($_POST['to_email'], FILTER_SANITIZE_EMAIL);
            $subject = htmlspecialchars($_POST['subject']);
            $reply_body = htmlspecialchars($_POST['reply_body']);

            $admin_email_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'admin_email'");
            $admin_email = $admin_email_stmt->fetchColumn() ?: 'truth@themonolith.com';

            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = SMTP_HOST;
                $mail->SMTPAuth = true;

                $mail->Username = SMTP_USER;
                $mail->Password = SMTP_PASS;

                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = SMTP_PORT;

                $mail->setFrom($mail->Username, 'The Monolith');
                $mail->addAddress($to);
                $mail->addReplyTo($admin_email, 'The Monolith');

                $mail->isHTML(false);
                $mail->Subject = $subject;
                $mail->Body = $reply_body;

                $mail->send();
                $message_alert = "Transmission successful. Reply sent to " . htmlspecialchars($to) . ".";
                $alert_type = 'success';

            } catch (Exception $e) {
                $message_alert = "Transmission failed. Mailer Error: {$mail->ErrorInfo}";
                $alert_type = 'error';
            }
        }
    }
}

$stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY submitted_at DESC");
$all_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count Unread
$unread_count = 0;
foreach ($all_messages as $msg) {
    if ($msg['is_read'] == 0)
        $unread_count++;
}

$active_message = null;
$active_id = isset($_GET['id']) ? (int) $_GET['id'] : null;

if ($active_id) {
    foreach ($all_messages as &$msg) {
        if ($msg['id'] == $active_id) {
            $active_message = $msg;

            // If it's unread, mark it as read instantly
            if ($msg['is_read'] == 0) {
                $update_stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
                $update_stmt->execute([$active_id]);
                $msg['is_read'] = 1;
                $unread_count--;
            }
            break;
        }
    }
    unset($msg);
}

$admin_page = 'inbox';
include '../views/admin/admin-header.php';
?>

<main class="flex-1 p-6 flex flex-col overflow-hidden max-w-[1440px] w-full h-[calc(100vh-64px)] mx-auto relative">

    <?php if ($message_alert): ?>
        <div
            class="mb-4 p-3 <?php echo $alert_type === 'error' ? 'bg-[#ffdad6] text-[#93000a] border-[#ba1a1a]' : 'bg-green-100 text-green-800 border-green-200'; ?> rounded border text-[13px] font-bold shadow-sm shrink-0 transition-all">
            <?php echo htmlspecialchars($message_alert); ?>
        </div>
    <?php endif; ?>

    <div class="flex flex-1 overflow-hidden bg-white border border-[#E5E7EB] rounded-lg shadow-sm">

        <aside class="w-full md:w-[35%] flex flex-col border-r border-[#E5E7EB] bg-[#F9FAFB] z-10 relative">

            <div class="p-4 border-b border-[#E5E7EB] flex flex-col gap-3 shrink-0 bg-white">
                <div class="flex items-center justify-between">
                    <h1 class="text-[18px] font-bold text-[#161d19]">Inbox</h1>
                    <?php if ($unread_count > 0): ?>
                        <span
                            class="text-[11px] font-bold uppercase tracking-wider text-[#93000a] bg-[#ffdad6] px-2 py-0.5 rounded-full">
                            <?php echo $unread_count; ?> Unread
                        </span>
                    <?php endif; ?>
                </div>
                <div class="relative w-full">
                    <span
                        class="material-symbols-outlined absolute left-[10px] top-1/2 -translate-y-1/2 text-gray-400 text-[18px]">search</span>
                    <input id="inbox-search"
                        class="w-full pl-9 pr-3 py-1.5 text-[13px] text-[#161d19] bg-white border border-[#D1D5DB] rounded focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] outline-none transition-colors"
                        placeholder="Search messages..." type="text" />
                </div>
            </div>

            <div class="flex-1 overflow-y-auto">
                <?php if (count($all_messages) > 0): ?>
                    <?php foreach ($all_messages as $msg):
                        $is_active = ($msg['id'] == $active_id);
                        $is_unread = ($msg['is_read'] == 0);

                        $bg_class = $is_active ? 'bg-[#ecfdf5] border-l-4 border-[#10b981]' : 'bg-white border-l-4 border-transparent hover:bg-gray-50';
                        $text_weight = $is_unread ? 'font-bold text-[#161d19]' : 'font-medium text-[#575e70]';
                        $preview_color = $is_unread ? 'text-[#3c4a42] font-medium' : 'text-[#575e70]';

                        $msg_time = strtotime($msg['submitted_at']);
                        $date_display = (date('Y-m-d', $msg_time) == date('Y-m-d')) ? date('g:i A', $msg_time) : date('M j', $msg_time);
                        ?>
                        <a href="inbox.php?id=<?php echo $msg['id']; ?>"
                            class="message-card block p-4 border-b border-[#E5E7EB] cursor-pointer relative group transition-colors <?php echo $bg_class; ?>">
                            <?php if ($is_unread): ?>
                                <div class="absolute left-3 top-5 w-2 h-2 rounded-full bg-[#10b981]"></div>
                            <?php endif; ?>
                            <div class="flex-1 min-w-0 <?php echo $is_unread ? 'pl-3' : ''; ?>">
                                <div class="flex justify-between items-baseline mb-1">
                                    <span
                                        class="text-[13px] truncate pr-2 <?php echo $text_weight; ?>"><?php echo htmlspecialchars($msg['name']); ?></span>
                                    <span
                                        class="text-[11px] font-bold uppercase tracking-wider text-gray-400 shrink-0"><?php echo $date_display; ?></span>
                                </div>
                                <p class="text-[12px] truncate <?php echo $preview_color; ?>">
                                    <?php echo htmlspecialchars(substr($msg['message'], 0, 60)) . (strlen($msg['message']) > 60 ? '...' : ''); ?>
                                </p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="p-8 text-center text-[13px] text-[#575e70]">
                        Your inbox is empty.
                    </div>
                <?php endif; ?>
            </div>
        </aside>

        <section class="hidden md:flex flex-col flex-1 w-[65%] bg-white relative">

            <?php if ($active_message): ?>
                <header class="p-6 border-b border-[#E5E7EB] flex justify-between items-start shrink-0 bg-[#F9FAFB]">
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center gap-2 mb-1">
                            <h2 class="text-2xl font-bold text-[#161d19]">
                                <?php echo htmlspecialchars($active_message['name']); ?>
                            </h2>
                            <span
                                class="text-[13px] text-[#575e70]">&lt;<?php echo htmlspecialchars($active_message['email']); ?>&gt;</span>
                        </div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500">
                            <?php echo date("F j, Y \a\\t g:i A", strtotime($active_message['submitted_at'])); ?>
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <form method="POST" action="inbox.php" class="m-0">
                            <input type="hidden" name="action" value="mark_unread">
                            <input type="hidden" name="message_id" value="<?php echo $active_message['id']; ?>">
                            <button type="submit"
                                class="w-8 h-8 rounded border border-[#E5E7EB] bg-white flex items-center justify-center text-gray-500 hover:text-[#10b981] hover:border-[#10b981] transition-colors shadow-sm"
                                title="Mark as Unread">
                                <span class="material-symbols-outlined text-[18px]">mark_email_unread</span>
                            </button>
                        </form>

                        <button type="button" onclick="openDeleteModal(<?php echo $active_message['id']; ?>)"
                            class="w-8 h-8 rounded border border-[#E5E7EB] bg-white flex items-center justify-center text-gray-500 hover:bg-[#ffdad6] hover:text-[#ba1a1a] hover:border-[#ba1a1a] transition-colors shadow-sm"
                            title="Delete">
                            <span class="material-symbols-outlined text-[18px]">delete</span>
                        </button>
                    </div>
                </header>

                <article class="flex-1 p-8 overflow-y-auto text-[14px] text-[#161d19] leading-relaxed whitespace-pre-wrap max-w-3xl"><?php echo htmlspecialchars($active_message['message']); ?></article>

                <footer class="p-4 border-t border-[#E5E7EB] bg-[#F9FAFB] shrink-0">
                    <button type="button" onclick="openModal('replyModal')"
                        class="bg-[#10b981] text-white rounded px-4 py-2 text-[11px] font-bold uppercase tracking-wider hover:bg-[#0e9f6e] transition-colors inline-flex items-center gap-2 shadow-sm">
                        <span class="material-symbols-outlined text-[16px]">reply</span>
                        REPLY TO SENDER
                    </button>
                </footer>
            <?php else: ?>
                <div class="flex-1 flex flex-col items-center justify-center text-[#575e70]">
                    <div
                        class="w-16 h-16 bg-[#F9FAFB] rounded-full flex items-center justify-center border border-[#E5E7EB] mb-4">
                        <span class="material-symbols-outlined text-3xl text-gray-400">mail</span>
                    </div>
                    <p class="text-[14px] font-medium">Select a message to read.</p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div id="deleteModal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl border border-gray-200 p-6 max-w-[400px] w-full mx-4 shadow-lg">
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0 w-10 h-10 rounded-full bg-[#ffdad6] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[#ba1a1a]">warning</span>
                </div>
                <div>
                    <h2 class="font-bold text-[18px] text-gray-900 m-0">Delete Message</h2>
                    <p class="text-[14px] text-gray-600 mt-2">Are you sure you want to permanently delete this message?
                        This action cannot be undone.</p>
                </div>
            </div>
            <div class="mt-8 flex items-center justify-end gap-3">
                <button type="button" onclick="closeModal('deleteModal')"
                    class="px-4 py-2 rounded border border-gray-300 bg-white text-gray-700 text-[13px] font-bold hover:bg-gray-50 transition-colors">Cancel</button>

                <form method="POST" action="inbox.php" class="m-0">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="message_id" id="delete_message_id" value="">
                    <button type="submit"
                        class="px-4 py-2 rounded bg-[#ba1a1a] text-white text-[13px] font-bold hover:bg-[#a31717] transition-colors flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] btn-icon flex-shrink-0">delete</span>
                        <span class="btn-text">Delete Permanently</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php if ($active_message): ?>
        <div id="replyModal"
            class="hidden fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm p-4">
            <div
                class="bg-white rounded-xl border border-gray-200 w-full max-w-2xl mx-4 shadow-lg flex flex-col overflow-hidden">

                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-[#F9FAFB]">
                    <h2 class="font-bold text-[18px] text-[#161d19] flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#10B981]">send</span> Compose Reply
                    </h2>
                    <button type="button" onclick="closeModal('replyModal')"
                        class="text-gray-500 hover:bg-gray-200 p-1 rounded transition-colors">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form method="POST" action="inbox.php" class="flex flex-col m-0">
                    <input type="hidden" name="action" value="reply">
                    <input type="hidden" name="to_email" value="<?php echo htmlspecialchars($active_message['email']); ?>">

                    <div class="p-6 flex flex-col gap-4">
                        <div class="flex items-center border-b border-gray-200 pb-2">
                            <span class="text-[13px] font-bold text-gray-500 w-16">To:</span>
                            <span
                                class="text-[14px] text-[#161d19] font-medium bg-gray-100 px-2 py-0.5 rounded"><?php echo htmlspecialchars($active_message['name']); ?>
                                &lt;<?php echo htmlspecialchars($active_message['email']); ?>&gt;</span>
                        </div>

                        <div class="flex items-center border-b border-gray-200 pb-2">
                            <span class="text-[13px] font-bold text-gray-500 w-16">Subject:</span>
                            <input type="text" name="subject" value="Re: Your Website Inquiry" required
                                class="flex-1 bg-transparent border-none text-[14px] text-[#161d19] p-0 focus:ring-0 outline-none placeholder-gray-400">
                        </div>

                        <div class="mt-2">
                            <textarea name="reply_body" rows="10" required placeholder="Type your reply here..."
                                class="w-full bg-white border border-[#D1D5DB] rounded-lg p-4 text-[14px] text-[#161d19] focus:outline-none focus:border-[#10b981] focus:ring-1 focus:ring-[#10b981] resize-y transition-colors"></textarea>
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-gray-200 bg-[#F9FAFB] flex items-center justify-end gap-3">
                        <button type="button" onclick="closeModal('replyModal')"
                            class="px-4 py-2 rounded text-gray-700 text-[13px] font-bold hover:bg-gray-200 transition-colors">Cancel</button>
                        <button type="submit"
                            class="px-6 py-2 rounded bg-[#10b981] text-white text-[13px] font-bold hover:bg-[#0e9f6e] transition-colors flex items-center gap-1.5 shadow-sm relative">
                            <span class="material-symbols-outlined text-[16px] btn-icon flex-shrink-0">send</span>
                            <span class="btn-text">Send Email</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

</main>

<script>
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

    function openDeleteModal(messageId) {
        document.getElementById('delete_message_id').value = messageId;
        openModal('deleteModal');
    }

    document.addEventListener("DOMContentLoaded", function () {
        const searchInput = document.getElementById('inbox-search');
        const messageCards = document.querySelectorAll('.message-card');

        if (searchInput) {
            searchInput.addEventListener('input', function (e) {
                const searchTerm = e.target.value.toLowerCase();
                messageCards.forEach(card => {
                    const cardText = card.innerText.toLowerCase();
                    card.style.display = cardText.includes(searchTerm) ? '' : 'none';
                });
            });
        }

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
                        iconSpan.innerHTML = `<svg class="animate-spin h-[16px] w-[16px] text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>`;
                    }
                }
            });
        });
    });
</script>

<?php include '../views/admin/admin-footer.php'; ?>