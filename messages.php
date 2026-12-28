<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if(!isset($_SESSION['user_id'])){
    header('Location: /allure_capelli/login.php');
    exit;
}

$page_title = 'Messages';
$user_id = $_SESSION['user_id'];

// DELETE CHAT CONVERSATION
if(isset($_GET['delete_conv'])){
    $conv_id = $_GET['delete_conv'];
    // Confirm user is part of the conversation
    $chk = $pdo->prepare("SELECT message_id FROM messages WHERE conversation_id = ? AND (sender_id = ? OR receiver_id = ?) LIMIT 1");
    $chk->execute([$conv_id, $user_id, $user_id]);
    if($chk->fetch()){
        $del = $pdo->prepare("DELETE FROM messages WHERE conversation_id = ?");
        $del->execute([$conv_id]);
        header("Location: /allure_capelli/messages.php?deleted_chat=1");
        exit;
    }
}

// DELETE SINGLE MESSAGE
if(isset($_GET['delete_msg']) && isset($_GET['conv'])){
    $msg_id = intval($_GET['delete_msg']);
    $conv_id = $_GET['conv'];
    // Ensure the message exists and belongs to the user
    $chk = $pdo->prepare("SELECT message_id FROM messages WHERE message_id = ? AND sender_id = ?");
    $chk->execute([$msg_id, $user_id]);
    if($chk->fetch()){
        $del = $pdo->prepare("DELETE FROM messages WHERE message_id = ?");
        $del->execute([$msg_id]);
        header("Location: /allure_capelli/messages.php?conv=" . urlencode($conv_id));
        exit;
    }
}

// Get all conversations
$convs = $pdo->prepare("
    SELECT
        m.*,
        u.username AS other_username,
        l.title AS listing_title,
        l.image_path,
        l.listing_id,
        (SELECT COUNT(*) FROM messages m2
         WHERE m2.conversation_id = m.conversation_id
         AND m2.receiver_id = ? AND m2.is_read = 0) AS unread
    FROM messages m
    JOIN (
        SELECT conversation_id, MAX(message_id) AS max_id
        FROM messages
        WHERE sender_id = ? OR receiver_id = ?
        GROUP BY conversation_id
    ) latest ON m.message_id = latest.max_id
    JOIN users u ON u.user_id = IF(m.sender_id = ?, m.receiver_id, m.sender_id)
    LEFT JOIN listings l ON l.listing_id = m.listing_id
    ORDER BY m.created_at DESC
");
$convs->execute([$user_id, $user_id, $user_id, $user_id]);
$conversations = $convs->fetchAll();

// Open a specific conversation
$active_conv = null;
$messages    = [];
if(isset($_GET['conv'])){
    $conv_id = $_GET['conv'];

    // Mark as read
    $pdo->prepare("UPDATE messages SET is_read=1 WHERE conversation_id=? AND receiver_id=?")
        ->execute([$conv_id, $user_id]);

    $msgs = $pdo->prepare("
        SELECT m.*, u.username AS sender_name
        FROM messages m
        JOIN users u ON u.user_id = m.sender_id
        WHERE m.conversation_id = ?
        ORDER BY m.created_at ASC
    ");
    $msgs->execute([$conv_id]);
    $messages = $msgs->fetchAll();

    // Find the other person
    if($messages){
        $first = $messages[0];
        $other_id = ($first['sender_id'] == $user_id) ? $first['receiver_id'] : $first['sender_id'];
        $other = $pdo->prepare("SELECT username FROM users WHERE user_id=?");
        $other->execute([$other_id]);
        $active_conv = ['id' => $conv_id, 'other_id' => $other_id, 'other_name' => $other->fetchColumn()];
    }
}

// Send reply
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply']) && $active_conv){
    $msg = trim($_POST['message'] ?? '');
    if($msg){
        $pdo->prepare("
            INSERT INTO messages (conversation_id, sender_id, receiver_id, listing_id, message, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, 0, NOW())
        ")->execute([
            $active_conv['id'],
            $user_id,
            $active_conv['other_id'],
            $messages[0]['listing_id'] ?? null,
            $msg
        ]);
        header("Location: /allure_capelli/messages.php?conv={$active_conv['id']}");
        exit;
    }
}

include 'includes/header.php';
?>

<style>
.msg-page{ background:#faf7ff; min-height:100vh; padding:40px 0; }
.msg-sidebar{
    background:white;
    border-radius:20px;
    box-shadow:0 6px 25px rgba(107,45,139,.08);
    overflow:hidden;
    height:75vh;
    display:flex;
    flex-direction:column;
}
.msg-sidebar-header{
    padding:22px 25px;
    background:linear-gradient(135deg,#4B1D66,#6B2D8B);
    color:white;
    font-size:18px;
    font-weight:700;
}
.conv-list{ overflow-y:auto; flex:1; }
.conv-item{
    display:flex;
    align-items:center;
    gap:14px;
    padding:16px 20px;
    border-bottom:1px solid #f3e8ff;
    text-decoration:none;
    color:inherit;
    transition:.2s;
}
.conv-item:hover, .conv-item.active{ background:#f9f0ff; }
.conv-avatar{
    width:48px;
    height:48px;
    border-radius:50%;
    background:linear-gradient(135deg,#6B2D8B,#A855F7);
    color:white;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:700;
    font-size:18px;
    flex-shrink:0;
}
.conv-meta{ flex:1; min-width:0; }
.conv-name{ font-weight:700; color:#1B1B1B; font-size:15px; }
.conv-preview{ color:#999; font-size:13px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.unread-dot{
    background:#6B2D8B;
    color:white;
    border-radius:50%;
    width:22px;
    height:22px;
    font-size:11px;
    font-weight:700;
    display:flex;
    align-items:center;
    justify-content:center;
    flex-shrink:0;
}
/* CHAT */
.chat-box{
    background:white;
    border-radius:20px;
    box-shadow:0 6px 25px rgba(107,45,139,.08);
    height:75vh;
    display:flex;
    flex-direction:column;
    overflow:hidden;
}
.chat-header{
    padding:20px 25px;
    background:linear-gradient(135deg,#4B1D66,#6B2D8B);
    color:white;
    font-weight:700;
    font-size:17px;
    flex-shrink:0;
}
.chat-messages{ flex:1; overflow-y:auto; padding:25px; display:flex; flex-direction:column; gap:14px; }
.bubble{
    max-width:70%;
    padding:14px 18px;
    border-radius:18px;
    font-size:15px;
    line-height:1.6;
    position:relative;
}
.bubble-me{
    background:linear-gradient(135deg,#6B2D8B,#A855F7);
    color:white;
    align-self:flex-end;
    border-bottom-right-radius:4px;
}
.bubble-them{
    background:#f3e8ff;
    color:#1B1B1B;
    align-self:flex-start;
    border-bottom-left-radius:4px;
}
.bubble-time{ font-size:11px; opacity:.65; margin-top:4px; }
.chat-input{
    padding:20px;
    border-top:1px solid #f3e8ff;
    display:flex;
    gap:12px;
    flex-shrink:0;
}
.chat-input textarea{
    flex:1;
    border:1.5px solid #E9D8FD;
    border-radius:14px;
    padding:13px 16px;
    font-size:15px;
    resize:none;
    outline:none;
    transition:.3s;
}
.chat-input textarea:focus{ border-color:#6B2D8B; }
.chat-send{
    background:linear-gradient(135deg,#4B1D66,#6B2D8B);
    color:white;
    border:none;
    border-radius:14px;
    padding:0 22px;
    font-weight:700;
    cursor:pointer;
    transition:.3s;
}
.chat-send:hover{ opacity:.9; }
.empty-state{ text-align:center; padding:60px 20px; color:#aaa; }
.empty-state i{ font-size:56px; color:#E9D8FD; display:block; margin-bottom:16px; }
.delete-msg-link {
    opacity: 0;
    transition: opacity 0.2s;
}
.bubble-me:hover .delete-msg-link {
    opacity: 1;
}
.delete-msg-link:hover {
    color: #fee2e2 !important;
}
</style>

<div class="msg-page">
<div class="container">
<div class="row g-4">

    <!-- SIDEBAR -->
    <div class="col-lg-4">
        <div class="msg-sidebar">
            <div class="msg-sidebar-header">
                <i class="bi bi-chat-dots me-2"></i> Inbox
            </div>
            <div class="conv-list">
                <?php if($conversations): ?>
                    <?php foreach($conversations as $c): ?>
                        <a href="?conv=<?php echo $c['conversation_id']; ?>"
                           class="conv-item <?php echo (isset($_GET['conv']) && $_GET['conv'] == $c['conversation_id']) ? 'active' : ''; ?>">
                            <div class="conv-avatar">
                                <?php echo strtoupper(substr($c['other_username'],0,1)); ?>
                            </div>
                            <div class="conv-meta">
                                <div class="conv-name"><?php echo htmlspecialchars($c['other_username']); ?></div>
                                <div class="conv-preview">
                                    <?php echo htmlspecialchars($c['listing_title'] ?? 'Conversation'); ?>
                                </div>
                            </div>
                            <?php if($c['unread'] > 0): ?>
                                <div class="unread-dot"><?php echo $c['unread']; ?></div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-chat-square-dots"></i>
                        <p>No messages yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- CHAT -->
    <div class="col-lg-8">
        <div class="chat-box">
            <?php if($active_conv): ?>
                <div class="chat-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-person-circle me-2"></i>
                        <?php echo htmlspecialchars($active_conv['other_name']); ?>
                    </div>
                    <a href="?delete_conv=<?php echo $active_conv['id']; ?>" class="btn btn-sm btn-outline-light border-0" onclick="return confirm('Delete this entire conversation?')">
                        <i class="bi bi-trash3-fill"></i> Delete Chat
                    </a>
                </div>
                <div class="chat-messages" id="chatMessages">
                    <?php foreach($messages as $m): ?>
                        <div>
                            <div class="bubble <?php echo ($m['sender_id'] == $user_id) ? 'bubble-me' : 'bubble-them'; ?>">
                                <?php echo nl2br(htmlspecialchars($m['message'])); ?>
                                <div class="bubble-time d-flex justify-content-between align-items-center">
                                    <span><?php echo date('d M, H:i', strtotime($m['created_at'])); ?></span>
                                    <?php if($m['sender_id'] == $user_id): ?>
                                        <a href="?conv=<?php echo $active_conv['id']; ?>&delete_msg=<?php echo $m['message_id']; ?>" 
                                           class="delete-msg-link text-white-50 ms-2"
                                           onclick="return confirm('Delete this message?')"
                                           title="Delete message">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="POST" class="chat-input">
                    <textarea name="message" rows="2" placeholder="Type a message..."></textarea>
                    <button type="submit" name="reply" class="chat-send">
                        <i class="bi bi-send-fill"></i>
                    </button>
                </form>
            <?php else: ?>
                <div class="empty-state" style="margin:auto;">
                    <i class="bi bi-chat-dots"></i>
                    <p>Select a conversation to start chatting</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>
</div>
</div>

<script>
// Auto scroll to bottom
const chat = document.getElementById('chatMessages');
if(chat) chat.scrollTop = chat.scrollHeight;
</script>

<?php include 'includes/footer.php'; ?>