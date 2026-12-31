<?php
declare(strict_types=1);

function find_chat_conversations(array $user): array
{
    $s = db()->prepare(
        'SELECT c.id, MAX(m.created_at) last_message, MAX(m.id) last_id,
                (SELECT body FROM messages mx
                 WHERE mx.conversation_id=c.id ORDER BY mx.id DESC LIMIT 1) preview,
                (SELECT u2.full_name FROM conversation_participants cp2
                 JOIN users u2 ON u2.id=cp2.user_id
                 WHERE cp2.conversation_id=c.id AND cp2.user_id<>? LIMIT 1) other_name
         FROM conversations c
         JOIN conversation_participants cp ON cp.conversation_id=c.id
         LEFT JOIN messages m ON m.conversation_id=c.id
         WHERE cp.user_id=?
         GROUP BY c.id
         ORDER BY COALESCE(MAX(m.id),0) DESC'
    );
    $s->execute([$user['id'], $user['id']]);
    return $s->fetchAll();
}

function find_chat_contacts(array $user): array
{
    $role = $user['role'] === 'admin' ? 'customer' : 'admin';
    $s = db()->prepare(
        'SELECT id,full_name,username,role FROM users WHERE role=? AND status=\'active\' ORDER BY full_name'
    );
    $s->execute([$role]);
    return $s->fetchAll();
}

function find_chat_messages(int $conversationId): array
{
    $s = db()->prepare(
        'SELECT m.*, CASE WHEN u.role=\'admin\' THEN \'Chăm sóc khách hàng\' ELSE u.full_name END full_name
         FROM (SELECT * FROM messages WHERE conversation_id=? ORDER BY id DESC LIMIT 200) m
         JOIN users u ON u.id=m.sender_id
         ORDER BY m.id'
    );
    $s->execute([$conversationId]);
    return $s->fetchAll();
}

function user_can_access_conversation(int $conversationId, int $userId): bool
{
    $s = db()->prepare('SELECT 1 FROM conversation_participants WHERE conversation_id=? AND user_id=?');
    $s->execute([$conversationId, $userId]);
    return (bool) $s->fetchColumn();
}

function find_new_chat_messages(int $conversationId, int $after): array
{
    $s = db()->prepare(
        'SELECT m.id,m.body,m.sender_id,m.created_at,CASE WHEN u.role=\'admin\' THEN \'Chăm sóc khách hàng\' ELSE u.full_name END full_name
         FROM messages m
         JOIN users u ON u.id=m.sender_id
         WHERE m.conversation_id=? AND m.id>?
         ORDER BY m.id LIMIT 100'
    );
    $s->execute([$conversationId, $after]);
    return $s->fetchAll();
}
