<?php
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Database.php';

Auth::start();
header('Content-Type: application/json; charset=utf-8');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'غير مصرح']);
    exit;
}

$accountId = Auth::id();
$db = (new Database())->connect();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $db->prepare('SELECT members FROM FamilyTree WHERE account_id = ?');
    $stmt->execute([$accountId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['ok' => true, 'members' => $row ? $row['members'] : '[]']);
    exit;
}

if ($method === 'POST') {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    if (!isset($data['members'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'بيانات ناقصة']);
        exit;
    }
    $membersJson = json_encode($data['members'], JSON_UNESCAPED_UNICODE);
    $stmt = $db->prepare('
        INSERT INTO FamilyTree (account_id, members)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE members = VALUES(members), updated_at = CURRENT_TIMESTAMP
    ');
    $stmt->execute([$accountId, $membersJson]);
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
