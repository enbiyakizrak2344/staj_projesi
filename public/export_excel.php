<?php
require_once 'auth.php';
require_once 'config.php';

// Sadece giriş yapmış kullanıcılar export edebilir
$user_id = $_SESSION['user_id'];

// Filtreleri al (assets_list.php'deki aynı filtreler)
$type = $_GET['type'] ?? '';
$brand = $_GET['brand'] ?? '';
$model = $_GET['model'] ?? '';
$date = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

// SQL sorgusu oluştur
$sql = 'SELECT 
    a.id,
    a.size,
    at.name as type_name,
    b.name as brand_name,
    m.name as model_name,
    a.description,
    u.name as unit_name,
    a.created_at,
    usr.full_name as created_by
FROM assets a 
LEFT JOIN asset_types at ON a.type_id = at.id 
LEFT JOIN brands b ON a.brand_id = b.id 
LEFT JOIN models m ON a.model_id = m.id
LEFT JOIN units u ON a.unit_id = u.id
LEFT JOIN users usr ON a.created_by = usr.id
WHERE 1=1';

$params = [];

// Filtreleri uygula
if ($type) { 
    $sql .= ' AND a.type_id = ?'; 
    $params[] = $type; 
}
if ($brand) { 
    $sql .= ' AND a.brand_id = ?'; 
    $params[] = $brand; 
}
if ($model) { 
    $sql .= ' AND a.model_id = ?'; 
    $params[] = $model; 
}
if ($date) { 
    $sql .= ' AND DATE(a.created_at) = ?'; 
    $params[] = $date; 
}
if ($search) {
    $sql .= ' AND (a.size LIKE ? OR a.description LIKE ? OR at.name LIKE ? OR b.name LIKE ? OR m.name LIKE ?)';
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam]);
}

$sql .= ' ORDER BY a.created_at DESC';

// Sorguyu çalıştır
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();

// Dosya adı oluştur (tarihli)
$filename = 'inonu_demirbas_listesi_' . date('Y_m_d_H_i') . '.csv';

// CSV headers ayarla
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: 0');

// UTF-8 BOM ekle (Excel'de Türkçe karakterler düzgün görünsün)
echo "\xEF\xBB\xBF";

// CSV çıktısını başlat
$output = fopen('php://output', 'w');

// Başlık satırı
$headers = [
    'Demirbaş ID',
    'Boyut',
    'Tür',
    'Marka', 
    'Model',
    'Açıklama',
    'Birim',
    'Eklenme Tarihi',
    'Ekleyen Kullanıcı'
];

fputcsv($output, $headers, ';', '"');

// Veri satırları
foreach ($assets as $asset) {
    $row = [
        $asset['id'],
        $asset['size'] ?: 'Boyut Yok',
        $asset['type_name'] ?: 'Belirtilmemiş',
        $asset['brand_name'] ?: 'Belirtilmemiş',
        $asset['model_name'] ?: 'Belirtilmemiş',
        $asset['description'] ?: '',
        $asset['unit_name'] ?: 'Adet',
        date('d.m.Y H:i', strtotime($asset['created_at'])),
        $asset['created_by'] ?: 'Bilinmiyor'
    ];
    
    fputcsv($output, $row, ';', '"');
}

// Dosya sonuna istatistik bilgisi ekle
fputcsv($output, [], ';', '"'); // Boş satır
fputcsv($output, ['RAPOR BİLGİLERİ'], ';', '"');
fputcsv($output, ['Toplam Demirbaş Sayısı', count($assets)], ';', '"');
fputcsv($output, ['Rapor Tarihi', date('d.m.Y H:i')], ';', '"');
fputcsv($output, ['Raporu Oluşturan', $_SESSION['user_name'] ?? 'Sistem'], ';', '"');

// Uygulanan filtreler
if ($type || $brand || $model || $date || $search) {
    fputcsv($output, [], ';', '"'); // Boş satır
    fputcsv($output, ['UYGULANAN FİLTRELER'], ';', '"');
    
    if ($type) {
        $type_stmt = $pdo->prepare('SELECT name FROM asset_types WHERE id = ?');
        $type_stmt->execute([$type]);
        $type_name = $type_stmt->fetchColumn();
        fputcsv($output, ['Tür Filtresi', $type_name], ';', '"');
    }
    
    if ($brand) {
        $brand_stmt = $pdo->prepare('SELECT name FROM brands WHERE id = ?');
        $brand_stmt->execute([$brand]);
        $brand_name = $brand_stmt->fetchColumn();
        fputcsv($output, ['Marka Filtresi', $brand_name], ';', '"');
    }
    
    if ($model) {
        $model_stmt = $pdo->prepare('SELECT name FROM models WHERE id = ?');
        $model_stmt->execute([$model]);
        $model_name = $model_stmt->fetchColumn();
        fputcsv($output, ['Model Filtresi', $model_name], ';', '"');
    }
    
    if ($date) {
        fputcsv($output, ['Tarih Filtresi', $date], ';', '"');
    }
    
    if ($search) {
        fputcsv($output, ['Arama Filtresi', $search], ';', '"');
    }
}

fputcsv($output, [], ';', '"'); // Boş satır
fputcsv($output, ['Bu rapor İnönü Üniversitesi Demirbaş Kontrol Sistemi tarafından oluşturulmuştur.'], ';', '"');
fputcsv($output, ['Geliştirici: Mert Reşit ÖNAL'], ';', '"');

fclose($output);

// Log kaydet
try {
    $log_stmt = $pdo->prepare('INSERT INTO logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)');
    $details = "Excel export - " . count($assets) . " demirbaş dışa aktarıldı";
    if ($type || $brand || $model || $date || $search) {
        $details .= " (Filtreli)";
    }
    $log_stmt->execute([
        $user_id,
        'export',
        $details,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
} catch (Exception $e) {
    // Log hatası sessizce devam et
}

exit;
?>
