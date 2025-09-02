<?php
// Hata raporlamayı aç (geliştirme için)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Veritabanı bağlantı ayarları - Geçici SQLite kullanımı
$db_file = __DIR__ . '/demirbas.sqlite';

try {
    // SQLite veritabanına bağlan
    $pdo = new PDO("sqlite:$db_file", null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    // Basit tabloları oluştur (SQLite uyumlu)
    $pdo->exec("CREATE TABLE IF NOT EXISTS roles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name VARCHAR(50) NOT NULL UNIQUE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS units (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        role_id INTEGER DEFAULT 1,
        unit_id INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS asset_types (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name VARCHAR(50) NOT NULL UNIQUE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS brands (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS models (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        brand_id INTEGER NOT NULL,
        name VARCHAR(100) NOT NULL
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS assets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        type_id INTEGER DEFAULT 1,
        brand_id INTEGER DEFAULT 1,
        model_id INTEGER DEFAULT NULL,
        unit_id INTEGER DEFAULT 1,
        size VARCHAR(50),
        description TEXT,
        created_by INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER DEFAULT 1,
        action VARCHAR(255) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Temel veriler (SQLite uyumlu)
    $pdo->exec("INSERT OR IGNORE INTO roles (name) VALUES ('admin'), ('user')");
    $pdo->exec("INSERT OR IGNORE INTO units (name) VALUES ('Bilgi İşlem'), ('Mühendislik')");
    $pdo->exec("INSERT OR IGNORE INTO asset_types (name) VALUES ('Masa'), ('Sandalye'), ('Bilgisayar')");
    $pdo->exec("INSERT OR IGNORE INTO brands (name) VALUES ('HP'), ('Dell'), ('Samsung')");
    
    // Admin kullanıcı
    $admin_password = password_hash('123456', PASSWORD_DEFAULT);
    $pdo->exec("INSERT OR IGNORE INTO users (username, password, full_name, role_id) 
                VALUES ('admin', '$admin_password', 'Admin', 1)");
    
    // Sample veri ekle - sadece yoksa
    $check_assets = $pdo->query("SELECT COUNT(*) FROM assets")->fetchColumn();
    if ($check_assets == 0) {
        // Sample demirbaş verileri
        $sample_assets = [
            [1, 1, 1, 1, 'Büyük', 'Ofis masası - ahşap', 1],
            [1, 2, 2, 1, 'Orta', 'Çalışma masası - metal', 1],
            [2, 1, 3, 1, 'Standart', 'Ofis sandalyesi - döner', 1],
            [2, 3, 4, 1, 'Ergonomik', 'Yönetici sandalyesi', 1],
            [3, 1, 5, 1, '15 inch', 'HP Laptop EliteBook', 1],
            [3, 2, 6, 1, '14 inch', 'Dell Latitude 5420', 1],
            [3, 3, 7, 1, '24 inch', 'Samsung Monitor', 1],
            [1, 1, 8, 2, 'Küçük', 'Toplantı masası', 1],
            [2, 2, 9, 2, 'Standart', 'Toplantı sandalyesi', 1],
            [3, 1, 10, 2, '27 inch', 'HP Monitor', 1]
        ];
        
        $stmt = $pdo->prepare('INSERT INTO assets (type_id, brand_id, model_id, unit_id, size, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($sample_assets as $asset) {
            $stmt->execute($asset);
        }
        
        // Sample model verileri
        $sample_models = [
            [1, 'Klasik Masa'],
            [2, 'Modern Masa'], 
            [1, 'Ergonomik Sandalye'],
            [3, 'Yönetici Sandalyesi'],
            [1, 'EliteBook 850'],
            [2, 'Latitude 5420'],
            [3, 'F24T450FQN'],
            [1, 'Toplantı Masası'],
            [2, 'Konferans Sandalyesi'],
            [1, 'EliteDisplay E27']
        ];
        
        $stmt = $pdo->prepare('INSERT IGNORE INTO models (brand_id, name) VALUES (?, ?)');
        foreach ($sample_models as $model) {
            $stmt->execute($model);
        }
    }
    
} catch (PDOException $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}
?>
