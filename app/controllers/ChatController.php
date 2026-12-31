<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/chat.php';

function chat_index(string $page): void
{
    $u = require_login();
    $cid = (int) ($_GET['id'] ?? 0);
    if ($page === 'chat_poll') {
        header('Content-Type: application/json; charset=utf-8');
        $after = max(0, (int) ($_GET['after'] ?? 0));
        if (!user_can_access_conversation($cid, (int) $u['id'])) {
            http_response_code(403);
            echo json_encode(['error' => 'forbidden']);
            exit();
        }
        echo json_encode(
            find_new_chat_messages($cid, $after),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        return;
    }
    if ($cid && !user_can_access_conversation($cid, (int) $u['id'])) {
        http_response_code(403);
        exit('Không có quyền truy cập cuộc trò chuyện này.');
    }
    $conversations = find_chat_conversations($u);
    if ($u['role'] === 'customer') {
        foreach ($conversations as $i => $conversation) {
            $conversations[$i]['other_name'] = 'Chăm sóc khách hàng';
        }
        if (!$cid && $conversations) $cid = (int)$conversations[0]['id'];
    }
    $contacts = find_chat_contacts($u);
    $messages = $cid ? find_chat_messages($cid) : [];
    $lastId = $messages ? (int) end($messages)['id'] : 0;
    $selectedConversation = null;
    foreach ($conversations as $conversation) {
        if ((int) $conversation['id'] === $cid) {
            $selectedConversation = $conversation;
        }
    }
    require __DIR__ . '/../pages/chat.php';
}

chat_index($page);
