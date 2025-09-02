<?php
require_once 'auth.php';
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Sadece POST istekleri kabul edilir']);
    exit;
}

if (!isset($_POST['delete_asset'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Demirbaş ID gerekli']);
    exit;
}

$asset_id = (int)$_POST['delete_asset'];

if ($asset_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Geçersiz demirbaş ID']);
    exit;
}

try {
    // Önce demirbaşın var olup olmadığını kontrol et
    $checkStmt = $pdo->prepare('SELECT id, description FROM assets WHERE id = ?');
    $checkStmt->execute([$asset_id]);
    $asset = $checkStmt->fetch();
    
    if (!$asset) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Demirbaş bulunamadı']);
        exit;
    }
    
    // Transaction başlat
    $pdo->beginTransaction();
    
    // Demirbaşı sil (resim tablosu henüz yok)
    $deleteStmt = $pdo->prepare('DELETE FROM assets WHERE id = ?');
    $deleteStmt->execute([$asset_id]);
    
    // Transaction commit
    $pdo->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Demirbaş başarıyla silindi',
        'deleted_description' => $asset['description']
    ]);
    
} catch (Exception $e) {
    // Transaction rollback
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Silme işlemi sırasında hata oluştu: ' . $e->getMessage()
    ]);
}
?>
