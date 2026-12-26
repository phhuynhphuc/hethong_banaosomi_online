<?php
declare(strict_types=1);

if ($action === 'chat_start') {
    $u = require_login();
    $cid = action_start_chat((int) $u['id'], $u['role'], (int) ($_POST['recipient_id'] ?? 0));
    redirect('chat&id=' . $cid);
}
if ($action === 'chat_send') {
    $u = require_login();
    $cid = (int) ($_POST['conversation_id'] ?? 0);
    $body = trim(post_string('body', 2000));
    action_store_chat_message((int) $u['id'], $cid, $body);
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit();
    }
    redirect('chat&id=' . $cid);
}
