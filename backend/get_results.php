<?php
header('Content-Type: application/json; charset=utf-8');

require_once 'Database.php';
require_once 'Auth.php';
require_once 'AnalysisResult.php';

Auth::start();

// يجب أن يكون المستخدم مسجّل دخوله
if (!Auth::check()) {
    echo json_encode(['error' => 'غير مصرح بالوصول'], JSON_UNESCAPED_UNICODE);
    exit;
}

$database = new Database();
$db = $database->connect();

if (!$db) {
    echo json_encode(['error' => 'فشل الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
    exit;
}

$analysisResult = new AnalysisResult($db);
$canSeeAll      = Auth::canSeeAll();
$accountId      = Auth::id();

$type = $_GET['type'] ?? 'stats';

if ($type === 'all') {
    $results = $canSeeAll
        ? $analysisResult->getAll()
        : $analysisResult->getAllByAccountId($accountId);
    echo json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} else {
    $stats = $canSeeAll
        ? $analysisResult->getStats()
        : $analysisResult->getStatsByAccountId($accountId);
    echo json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
