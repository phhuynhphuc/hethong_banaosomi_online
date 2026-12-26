<?php
declare(strict_types=1);

render_header('Tin nhắn', 'chat');
?>
<section class="page-heading">
    <span class="eyebrow">HỖ TRỢ VÀ TƯ VẤN</span>
    <h1>Trò chuyện <em>cùng nhau</em></h1>
    <p>Hỏi chúng tôi về phom dáng, chất liệu hoặc cách chọn kích cỡ.</p>
</section>
<section class="chat-layout">
    <aside class="chat-sidebar">
        <div class="chat-sidebar-head">
            <b>Cuộc trò chuyện</b>
            <span><?= count($conversations) ?></span>
        </div>
        <?php foreach ($conversations as $c): ?>
            <a class="conversation-link <?= $cid === (int) $c['id'] ? 'selected' : '' ?>"
                href="<?= url('chat&id=' . $c['id']) ?>">
                <span class="avatar"><?= e(mb_substr($c['other_name'] ?? '?', 0, 1)) ?></span>
                <span>
                    <b><?= e($c['other_name'] ?? 'Thành viên') ?></b>
                    <small><?= e(mb_substr($c['preview'] ?? 'Bắt đầu trò chuyện', 0, 42)) ?></small>
                </span>
            </a>
        <?php endforeach; ?>
        <div class="new-chat">
            <span class="product-brand">BẮT ĐẦU TRÒ CHUYỆN MỚI</span>
            <form method="post" action="<?= APP_BASE ?>/index.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="chat_start">
                <input type="hidden" name="_back" value="chat">
                <select name="recipient_id" required>
                    <option value="">Chọn người trò chuyện</option>
                    <?php foreach ($contacts as $c): ?>
                        <option value="<?= $c['id'] ?>">
                            <?= e($c['full_name']) ?> · <?= $c['role'] === 'admin' ? 'Tư vấn viên' : '@' . e($c['username']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline btn-small full">Tạo cuộc trò chuyện</button>
            </form>
        </div>
    </aside>
    <div class="chat-window">
        <?php if (!$cid || !$selectedConversation): ?>
            <div class="chat-empty">
                <span>✳</span>
                <h3>Chọn một cuộc trò chuyện</h3>
                <p>Hoặc bắt đầu trò chuyện mới từ danh sách bên trái.</p>
            </div>
        <?php else: ?>
            <div class="chat-window-head">
                <span class="avatar"><?= e(mb_substr($selectedConversation['other_name'] ?? 'A', 0, 1)) ?></span>
                <div>
                    <b><?= e($selectedConversation['other_name'] ?? 'Trò chuyện') ?></b>
                    <small>Cuộc trò chuyện riêng tư</small>
                </div>
                <span class="live-dot"></span>
            </div>
            <div class="message-list" id="message-list" role="log" aria-label="Tin nhắn trong cuộc trò chuyện"
                data-conversation="<?= $cid ?>" data-after="<?= $lastId ?>">
                <?php foreach ($messages as $m): ?>
                    <div class="message-row <?= $m['sender_id'] == $u['id'] ? 'mine' : '' ?>">
                        <span class="message-author"><?= e($m['full_name']) ?></span>
                        <div class="message-bubble"><?= e($m['body']) ?></div>
                        <time><?= date('H:i', strtotime($m['created_at'])) ?></time>
                    </div>
                <?php endforeach; ?>
            </div>
            <form class="chat-compose" id="chat-form" method="post" action="<?= APP_BASE ?>/index.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="chat_send">
                <input type="hidden" name="_back" value="chat&id=<?= $cid ?>">
                <input type="hidden" name="conversation_id" value="<?= $cid ?>">
                <input name="body" id="chat-body" maxlength="2000" placeholder="Viết tin nhắn..."
                    autocomplete="off" required>
                <button type="submit" aria-label="Gửi tin nhắn">Gửi ↗</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php render_footer(); ?>
