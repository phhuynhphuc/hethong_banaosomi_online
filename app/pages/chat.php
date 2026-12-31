<?php
declare(strict_types=1);

$customer = $u['role'] === 'customer';
render_header($customer ? 'Chăm sóc khách hàng' : 'Tin nhắn', 'chat');
?>
<section class="page-heading">
    <span class="eyebrow">SƠ MI VIỆT</span>
    <h1>Chăm sóc <em>khách hàng</em></h1>
    <p><?= $customer ? 'Bạn cần chọn size, hỏi về chất vải hay kiểm tra đơn hàng? Nhắn cho cửa hàng nhé.' : 'Xem và trả lời tin nhắn của khách hàng.' ?></p>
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
        <?php if (!$customer || !$conversations || count($contacts)>1): ?>
        <div class="new-chat">
            <span class="product-brand">BẮT ĐẦU TRÒ CHUYỆN MỚI</span>
            <form method="post" action="<?= APP_BASE ?>/index.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="chat_start">
                <input type="hidden" name="_back" value="chat">
                <?php if ($customer && count($contacts) === 1): ?>
                    <input type="hidden" name="recipient_id" value="<?= (int)$contacts[0]['id'] ?>">
                <?php else: ?>
                <select name="recipient_id" required>
                    <option value="">Chọn người trò chuyện</option>
                    <?php foreach ($contacts as $c): ?>
                        <option value="<?= $c['id'] ?>">
                            <?= $customer ? 'Chăm sóc khách hàng' : e($c['full_name'].' · @'.$c['username']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <button class="btn btn-outline btn-small full"><?= $customer ? 'Nhắn cho cửa hàng' : 'Bắt đầu trò chuyện' ?></button>
            </form>
        </div>
        <?php endif; ?>
    </aside>
    <div class="chat-window">
        <?php if (!$cid || !$selectedConversation): ?>
            <div class="chat-empty">
                <span>✳</span>
                <h3><?= $customer ? 'Cửa hàng có thể giúp gì cho bạn?' : 'Chọn một cuộc trò chuyện' ?></h3>
                <p><?= $customer ? 'Chọn “Nhắn cho cửa hàng” để được hỗ trợ.' : 'Chọn khách hàng để bắt đầu.' ?></p>
            </div>
        <?php else: ?>
            <div class="chat-window-head">
                <span class="avatar"><?= e(mb_substr($selectedConversation['other_name'] ?? 'A', 0, 1)) ?></span>
                <div>
                    <b><?= e($selectedConversation['other_name'] ?? 'Trò chuyện') ?></b>
                    <small><?= $customer ? 'Sơ Mi Việt' : 'Tin nhắn riêng' ?></small>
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
