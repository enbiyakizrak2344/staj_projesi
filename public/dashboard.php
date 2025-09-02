<?php
require_once 'auth.php'; // auth.php zaten security_session_bootstrap() çağırıyor
require_once 'config.php';

// Kullanıcı bilgileri ve rol kontrolü
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT u.*, r.name as role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: login.php');
    exit;
}
// İstatistikleri tek sorguda al
try {
    $stats_query = "
        SELECT 
            (SELECT COUNT(*) FROM assets) as total_assets,
            (SELECT COUNT(*) FROM asset_types) as total_types,
            (SELECT COUNT(*) FROM brands) as total_brands,
            (SELECT COUNT(*) FROM assets WHERE DATE(created_at) = DATE('now')) as recent_assets
    ";
    $stats_result = $pdo->query($stats_query)->fetch();
    $total_assets = $stats_result['total_assets'];
    $total_types = $stats_result['total_types'];
    $total_brands = $stats_result['total_brands'];
    $recent_assets = $stats_result['recent_assets'];
} catch (Exception $e) {
    // Fallback values
    $total_assets = 0;
    $total_types = 0;
    $total_brands = 0;
    $recent_assets = 0;
}

// Grafik verilerini hazırla
$type_stats = [];
$brand_stats = [];

try {
    // Tür dağılımı - doğru tablo adları
    $type_query = "SELECT at.name, COUNT(a.id) as count 
                   FROM asset_types at 
                   LEFT JOIN assets a ON at.id = a.type_id 
                   GROUP BY at.id, at.name 
                   ORDER BY count DESC 
                   LIMIT 8";
    $type_result = $pdo->query($type_query);
    $type_stats = $type_result->fetchAll(PDO::FETCH_ASSOC);

    // Marka dağılımı - doğru tablo adları
    $brand_query = "SELECT b.name, COUNT(a.id) as count 
                    FROM brands b 
                    LEFT JOIN assets a ON b.id = a.brand_id 
                    GROUP BY b.id, b.name 
                    ORDER BY count DESC 
                    LIMIT 10";
    $brand_result = $pdo->query($brand_query);
    $brand_stats = $brand_result->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    // Fallback veriler
    $type_stats = [['name' => 'Veri Yok', 'count' => 0]];
    $brand_stats = [['name' => 'Veri Yok', 'count' => 0]];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa - İnönü Üniversitesi Demirbaş Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
    <link rel="icon" type="image/x-icon" href="img/inonu-logo.png">
    <style>
        :root {
            --inonu-navy: #1e3a8a;
            --inonu-blue: #3b82f6;
            --inonu-gold: #f59e0b;
            --inonu-light-blue: #e0f2fe;
            --inonu-gray: #f8fafc;
            --inonu-dark: #0f172a;
            --inonu-white: #ffffff;
            --inonu-text: #334155;
            --inonu-border: #e2e8f0;
        }

        * {
            font-family: 'Inter', sans-serif !important;
        }

        body {
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, var(--inonu-gray) 0%, var(--inonu-light-blue) 100%);
            font-family: 'Inter', sans-serif;
            color: var(--inonu-text);
            min-height: 100vh;
        }
        /* Header Styles */
        .inonu-header {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%);
            color: white;
            padding: 1.5rem 0;
            box-shadow: 0 8px 32px rgba(30, 58, 138, 0.3);
            border-bottom: 3px solid var(--inonu-gold);
        }

        .inonu-logo {
            height: 60px;
            width: auto;
            filter: brightness(1.1);
        }

        .header-title {
            font-weight: 700;
            font-size: 1.5rem;
            margin: 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .header-subtitle {
            font-size: 0.9rem;
            opacity: 0.9;
            margin: 0;
            font-weight: 400;
        }

        /* Main Layout */
        .main-container {
            display: flex;
            min-height: calc(100vh - 120px);
            margin-top: 0;
        }

        /* Top Header Bar */
        .top-header-bar {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            color: #fff !important;
            padding: 20px 30px !important;
            margin: 0 0 30px 0 !important;
            border-radius: 0 0 20px 20px !important;
            box-shadow: 0 4px 20px rgba(30, 58, 138, 0.3) !important;
            position: relative !important;
            z-index: 10 !important;
            border-bottom: 3px solid var(--inonu-gold);
        }

        .top-header-bar .welcome-section h4 {
            font-size: 1.8rem !important;
            font-weight: 700 !important;
            margin: 0 !important;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .top-header-bar .text-white-75 {
            color: rgba(255,255,255,0.9) !important;
            font-size: 1rem !important;
            font-weight: 500;
        }

        .badge.bg-warning {
            background: var(--inonu-gold) !important;
            color: var(--inonu-navy) !important;
            font-weight: 600;
            border-radius: 12px;
            padding: 8px 16px;
        }

        /* Sidebar Styles */
        .sidebar {
            min-height: 100vh !important;
            background: linear-gradient(180deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            width: 250px !important;
            position: fixed !important;
            left: 0 !important;
            top: 0 !important;
            z-index: 1000 !important;
            overflow-x: hidden !important;
            box-shadow: 4px 0 20px rgba(30, 58, 138, 0.3) !important;
            border-right: 3px solid var(--inonu-gold);
        }

        .main-content {
            margin-left: 250px !important;
            padding: 0 !important;
            width: calc(100% - 250px) !important;
            min-height: 100vh !important;
            background: var(--inonu-gray) !important;
        }
        /* Content Area */
        .container-fluid {
            padding: 2rem;
        }

        /* Stats Cards */
        .card, .stat-card, .modern-card, .action-card {
            background: var(--inonu-white) !important;
            border-radius: 16px !important;
            box-shadow: 0 4px 20px rgba(30, 58, 138, 0.1) !important;
            border: 1px solid var(--inonu-border) !important;
            transition: all 0.3s ease !important;
            position: relative;
            overflow: hidden;
        }

        .card:hover, .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 32px rgba(30, 58, 138, 0.15) !important;
        }

        .card::before, .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }

        .stat-card.assets::before,
        .stat-card:first-child::before { 
            background: linear-gradient(90deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%); 
        }
        .stat-card.types::before,
        .stat-card:nth-child(2)::before { 
            background: linear-gradient(90deg, var(--inonu-blue) 0%, var(--inonu-gold) 100%); 
        }
        .stat-card.brands::before,
        .stat-card:nth-child(3)::before { 
            background: linear-gradient(90deg, var(--inonu-gold) 0%, #f97316 100%); 
        }
        .stat-card.recent::before,
        .stat-card:nth-child(4)::before { 
            background: linear-gradient(90deg, #10b981 0%, #059669 100%); 
        }

        .stat-icon-wrapper {
            width: 60px !important;
            height: 60px !important;
            border-radius: 12px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin-bottom: 1rem !important;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1) !important;
        }

        .stat-icon-wrapper.bg-primary { 
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important; 
        }
        .stat-icon-wrapper.bg-success { 
            background: linear-gradient(135deg, var(--inonu-blue) 0%, var(--inonu-gold) 100%) !important; 
        }
        .stat-icon-wrapper.bg-info { 
            background: linear-gradient(135deg, var(--inonu-gold) 0%, #f97316 100%) !important; 
        }
        .stat-icon-wrapper.bg-warning { 
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important; 
        }

        .stat-icon {
            font-size: 1.5rem !important;
            color: white !important;
        }

        .card-title, h5.card-title {
            font-size: 0.85rem !important;
            font-weight: 600 !important;
            letter-spacing: 0.3px !important;
            text-transform: uppercase !important;
            color: var(--inonu-text) !important;
            margin-bottom: 8px !important;
        }

        .stat-number, h2.stat-number {
            font-size: 2.5rem !important;
            font-weight: 800 !important;
            line-height: 1 !important;
            margin: 5px 0 8px 0 !important;
            letter-spacing: -0.5px !important;
            color: var(--inonu-navy) !important;
        }

        .text-primary { color: var(--inonu-navy) !important; }
        .text-success { color: var(--inonu-blue) !important; }
        .text-info { color: var(--inonu-gold) !important; }
        .text-warning { color: #10b981 !important; }

        small.text-muted {
            font-size: 0.75rem !important;
            font-weight: 500 !important;
            color: var(--inonu-text) !important;
            opacity: 0.8;
        }

        /* Chart Cards */
        .card-header {
            background: transparent !important;
            border-bottom: 1px solid var(--inonu-border) !important;
            padding: 1.5rem 1.5rem 1rem !important;
        }

        .card-header h5 {
            color: var(--inonu-navy) !important;
            font-size: 1.3rem !important;
            font-weight: 700 !important;
            margin: 0 !important;
        }

        .card-body {
            padding: 1.5rem !important;
        }
        /* Buttons */
        .btn-modern {
            border-radius: 12px !important;
            padding: 12px 20px !important;
            font-weight: 600 !important;
            border: none !important;
            transition: all 0.3s ease !important;
            font-size: 0.95rem;
        }

        .btn-modern:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2) !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            border-color: var(--inonu-navy) !important;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--inonu-blue) 0%, var(--inonu-gold) 100%) !important;
            border-color: var(--inonu-blue) !important;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%) !important;
            border-color: #6b7280 !important;
        }

        .btn-info {
            background: linear-gradient(135deg, var(--inonu-gold) 0%, #f97316 100%) !important;
            border-color: var(--inonu-gold) !important;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
            border-color: #f59e0b !important;
            color: var(--inonu-navy) !important;
        }

        /* Log Items */
        .log-item {
            background: var(--inonu-white) !important;
            border-radius: 12px !important;
            padding: 1rem !important;
            margin-bottom: 0.75rem !important;
            border-left: 4px solid var(--inonu-blue) !important;
            box-shadow: 0 2px 8px rgba(30, 58, 138, 0.08) !important;
            transition: all 0.3s ease;
        }

        .log-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 16px rgba(30, 58, 138, 0.15) !important;
        }

        /* Action Cards Title */
        .action-card .card-title {
            color: var(--inonu-navy) !important;
            font-size: 1.25rem !important;
            font-weight: 700 !important;
            margin-bottom: 1.5rem !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                width: 100% !important;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
            }
            
            .top-header-bar {
                margin: 0 !important;
                border-radius: 0 !important;
            }
            
            .container-fluid {
                padding: 1rem !important;
            }
            
            .top-header-bar .welcome-section h4 {
                font-size: 1.5rem !important;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php 
        // Kullanıcı bilgilerini sidebar için al
        $user_id = $_SESSION['user_id'];
        $stmt = $pdo->prepare('SELECT u.*, r.name as role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        include 'includes/sidebar.php'; 
        ?>
        
        <div class="main-content">
            <!-- Üst Header Bar -->
            <div class="top-header-bar">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <img src="img/inonu-logo.png" alt="İnönü Üniversitesi" class="inonu-logo me-3">
                        <div class="welcome-section">
                            <h4 class="mb-0 text-white header-title">
                                İnönü Üniversitesi Demirbaş Yönetim Sistemi
                            </h4>
                            <small class="text-white-75 header-subtitle">
                                Hoşgeldiniz, <?php echo htmlspecialchars($user['full_name']); ?>! | <?php echo ucfirst($user['role']); ?>
                            </small>
                        </div>
                    </div>
                    <div class="header-actions">
                        <span class="badge bg-warning text-dark px-3 py-2">
                            <i class="fas fa-user-shield me-1"></i>
                            <?php echo ucfirst($user['role']); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Ana container -->
            <div class="container-fluid"
                style="padding: 2rem;">
            
            
        
        <div class="row mb-4">
            <div class="col-lg-3 col-6 mb-3">
                <div class="card stat-card modern-card assets">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon-wrapper bg-primary">
                            <i class="fas fa-boxes stat-icon"></i>
                        </div>
                        <div class="stat-content ms-3">
                            <h5 class="card-title">Toplam Demirbaş</h5>
                            <h2 class="stat-number text-primary"><?php echo $total_assets; ?></h2>
                            <small class="text-muted">
                                <i class="fas fa-arrow-up text-success me-1"></i>
                                Kayıtlı eşya sayısı
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6 mb-3">
                <div class="card stat-card modern-card types">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon-wrapper bg-success">
                            <i class="fas fa-tags stat-icon"></i>
                        </div>
                        <div class="stat-content ms-3">
                            <h5 class="card-title">Demirbaş Türleri</h5>
                            <h2 class="stat-number text-success"><?php echo $total_types; ?></h2>
                            <small class="text-muted">
                                <i class="fas fa-layer-group text-info me-1"></i>
                                Farklı kategori
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6 mb-3">
                <div class="card stat-card modern-card brands">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon-wrapper bg-info">
                            <i class="fas fa-trademark stat-icon"></i>
                        </div>
                        <div class="stat-content ms-3">
                            <h5 class="card-title">Kayıtlı Marka</h5>
                            <h2 class="stat-number text-info"><?php echo $total_brands; ?></h2>
                            <small class="text-muted">
                                <i class="fas fa-certificate text-warning me-1"></i>
                                Marka çeşitliliği
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-6 mb-3">
                <div class="card stat-card modern-card recent">
                    <div class="card-body d-flex align-items-center">
                        <div class="stat-icon-wrapper bg-warning">
                            <i class="fas fa-calendar-day stat-icon"></i>
                        </div>
                        <div class="stat-content ms-3">
                            <h5 class="card-title">Bugünkü Kayıtlar</h5>
                            <h2 class="stat-number text-warning"><?php echo $recent_assets; ?></h2>
                            <small class="text-muted">
                                <i class="fas fa-plus text-success me-1"></i>
                                Yeni eklenenler
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Grafik Bölümü -->
        <div class="row mb-4">
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-pie me-2 text-primary"></i>Türlere Göre Dağılım
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="typeChart" style="max-height: 300px;"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-bar me-2 text-success"></i>Popüler Markalar
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="brandChart" style="max-height: 300px;"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card action-card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-rocket me-2 text-primary"></i>Hızlı İşlemler
                        </h5>
                    </div>
                    <div class="card-body">
                        <a href="asset_add.php" class="btn btn-primary btn-modern w-100 mb-3">
                            <i class="fas fa-plus-circle me-2"></i>Yeni Demirbaş Ekle
                        </a>
                        <a href="assets_list.php" class="btn btn-success btn-modern w-100 mb-3">
                            <i class="fas fa-list me-2"></i>Demirbaş Listesi
                        </a>
                        <a href="export_excel.php" class="btn btn-secondary btn-modern w-100 mb-3">
                            <i class="fas fa-file-excel me-2"></i>Excel'e Aktar
                        </a>
                        <a href="campus_map.php" class="btn btn-info btn-modern w-100 mb-3">
                            <i class="fas fa-map-marked-alt me-2"></i>Kampüs Haritası
                        </a>
                        <?php if ($user['role'] === 'admin'): ?>
                        <a href="admin_panel.php" class="btn btn-warning btn-modern w-100">
                            <i class="fas fa-cog me-2"></i>Yönetici Paneli
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4">
                <div class="card action-card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history me-2 text-success"></i>Son İşlemler
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            $recent_logs = $pdo->prepare('SELECT l.action, l.created_at, u.full_name FROM logs l JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 3');
                            $recent_logs->execute();
                            $logs = $recent_logs->fetchAll();
                            if (count($logs) > 0): 
                                foreach($logs as $log): ?>
                        <div class="log-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong class="text-primary"><?php echo htmlspecialchars($log['full_name']); ?></strong><br>
                                    <span class="text-dark"><?php echo htmlspecialchars($log['action']); ?></span>
                                </div>
                                <small class="text-muted"><?php echo date('d.m.Y H:i', strtotime($log['created_at'])); ?></small>
                            </div>
                        </div>
                        <?php endforeach; 
                            else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-history fa-2x mb-3" style="opacity: 0.5;"></i>
                            <p>Henüz işlem geçmişi bulunmuyor</p>
                        </div>
                        <?php endif; 
                        } catch (Exception $e) { ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-exclamation-triangle fa-2x mb-3" style="opacity: 0.5;"></i>
                            <p>Log verileri yüklenemedi</p>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dark-mode.js?v=<?= time() ?>"></script>
    <script>
        // Sayfa yüklendiğinde grafikler oluşturulsun
        document.addEventListener('DOMContentLoaded', function() {
            createCharts();
        });

        function createCharts() {
        if (typeof Chart === 'undefined') {
            console.log('Chart.js yüklenemedi, 2 saniye sonra tekrar denenecek...');
            setTimeout(createCharts, 2000);
            return;
        }
        
        const typeData = <?php echo json_encode($type_stats); ?>;
        const brandData = <?php echo json_encode($brand_stats); ?>;
        
        console.log('Type Data:', typeData);
        console.log('Brand Data:', brandData);
        
        // Türlere Göre Dağılım Grafiği (Doughnut)
        const typeCtx = document.getElementById('typeChart');
        if (typeCtx && typeData.length > 0) {
            new Chart(typeCtx, {
                type: 'doughnut',
                data: {
                    labels: typeData.map(item => item.name),
                    datasets: [{
                        data: typeData.map(item => item.count),
                        backgroundColor: [
                            '#667eea',
                            '#764ba2', 
                            '#f093fb',
                            '#f5576c',
                            '#4facfe',
                            '#00f2fe',
                            '#a8edea',
                            '#fed6e3'
                        ],
                        borderWidth: 0,
                        hoverBorderWidth: 3,
                        hoverBorderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { 
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0,0,0,0.8)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#667eea',
                            borderWidth: 1
                        }
                    },
                    cutout: '60%',
                    animation: {
                        animateRotate: true,
                        duration: 2000
                    }
                }
            });
    } else if (typeCtx && typeCtx.parentElement) {
            // Veri yoksa placeholder göster
            typeCtx.parentElement.innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-chart-pie fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Henüz veri bulunmuyor</p>
                    <small class="text-muted">Demirbaş ekleyince grafik görünecek</small>
                </div>
            `;
        }

        // Popüler Markalar Grafiği (Bar)
        const brandCtx = document.getElementById('brandChart');
        if (brandCtx && brandData.length > 0) {
            new Chart(brandCtx, {
                type: 'bar',
                data: {
                    labels: brandData.map(item => item.name),
                    datasets: [{
                        label: 'Adet',
                        data: brandData.map(item => item.count),
                        backgroundColor: 'rgba(102, 126, 234, 0.8)',
                        borderColor: '#667eea',
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { 
                            display: false 
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0,0,0,0.8)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#667eea',
                            borderWidth: 1
                        }
                    },
                    scales: { 
                        y: { 
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            },
                            ticks: {
                                stepSize: 1
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeOutBounce'
                    },
                    onHover: (event, activeElements) => {
                        event.native.target.style.cursor = activeElements.length > 0 ? 'pointer' : 'default';
                    }
                }
            });
    } else if (brandCtx && brandCtx.parentElement) {
            // Veri yoksa placeholder göster
            brandCtx.parentElement.innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Henüz veri bulunmuyor</p>
                    <small class="text-muted">Demirbaş ekleyince grafik görünecek</small>
                </div>
            `;
        }
    } // <-- Add this closing brace for createCharts
    </script>
</body>
</html>
