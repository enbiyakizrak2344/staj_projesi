<?php 
require_once 'auth.php';
require_once 'config.php';

// Admin kontrolü
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT r.name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
$stmt->execute([$user_id]);
$role = $stmt->fetchColumn();
if ($role !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Kullanıcı bilgilerini al
$user_id = $_SESSION['user_id'] ?? 1;
$stmt = $pdo->prepare('SELECT u.*, r.name as role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$tab = $_GET['tab'] ?? 'users';
$valid_tabs = ['users', 'brands', 'units', 'roles'];
if (!in_array($tab, $valid_tabs)) {
    $tab = 'users';
}

// İstatistikleri çekelim
try {
    $stats = [];
    
    // Toplam kullanıcı sayısı
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $stats['users'] = $stmt->fetchColumn();
    
    // Toplam marka sayısı
    $stmt = $pdo->query("SELECT COUNT(*) FROM brands");
    $stats['brands'] = $stmt->fetchColumn();
    
    // Toplam birim sayısı
    $stmt = $pdo->query("SELECT COUNT(*) FROM units");
    $stats['units'] = $stmt->fetchColumn();
    
    // Toplam rol sayısı
    $stmt = $pdo->query("SELECT COUNT(*) FROM roles");
    $stats['roles'] = $stmt->fetchColumn();
    
} catch (Exception $e) {
    $stats = ['users' => 0, 'brands' => 0, 'units' => 0, 'roles' => 0];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetici Paneli - İnönü Üniversitesi Demirbaş Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="css/inonu-font.css?v=<?= time() ?>" rel="stylesheet">
    <link href="css/corporate.css?v=<?= time() ?>" rel="stylesheet">
    <link href="css/dark-mode.css" rel="stylesheet">
    <link href="css/theme-system.css" rel="stylesheet">
    <!-- favicon geçici olarak devre dışı -->
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inonu', sans-serif;
            padding-bottom: 80px;
        }
        
        .admin-container {
            margin-top: 20px;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            padding: 30px;
            border-radius: 20px 20px 0 0;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            margin-bottom: 0;
        }
        
        .admin-title {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .admin-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            margin: 10px 0 0 0;
        }
        
        .admin-nav-card {
            background: rgba(255,255,255,0.95);
            border-radius: 0 0 20px 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            padding: 0;
            overflow: hidden;
        }
        
        .nav-tabs {
            border-bottom: none;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 15px 15px 0 15px;
            margin: 0;
        }
        
        .nav-tabs .nav-item {
            margin-bottom: -1px;
        }
        
        .nav-tabs .nav-link {
            border: none;
            background: transparent;
            color: #495057;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 15px 15px 0 0;
            margin-right: 5px;
            transition: all 0.3s ease;
            box-shadow: none;
        }
        
        .nav-tabs .nav-link:hover {
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 92, 231, 0.4);
        }
        
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #00b894, #00cec9);
            color: white;
            border: none;
            box-shadow: 0 5px 15px rgba(0, 184, 148, 0.4);
            transform: translateY(-2px);
        }
        
        .nav-tabs .nav-link i {
            margin-right: 8px;
            font-size: 1.1rem;
        }
        
        .tab-content {
            padding: 30px;
            background: white;
            min-height: 500px;
        }
        
        .btn-return {
            background: linear-gradient(135deg, #fd79a8, #fdcb6e);
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 25px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-return:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(253, 121, 168, 0.4);
            color: white;
            text-decoration: none;
        }
        
        .stats-overview {
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #74b9ff, #0984e3);
            color: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(116, 185, 255, 0.3);
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(116, 185, 255, 0.4);
        }
        
        .stat-card.brands {
            background: linear-gradient(135deg, #fd79a8, #fdcb6e);
            box-shadow: 0 8px 25px rgba(253, 121, 168, 0.3);
        }
        
        .stat-card.brands:hover {
            box-shadow: 0 15px 35px rgba(253, 121, 168, 0.4);
        }
        
        .stat-card.units {
            background: linear-gradient(135deg, #00b894, #00cec9);
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.3);
        }
        
        .stat-card.units:hover {
            box-shadow: 0 15px 35px rgba(0, 184, 148, 0.4);
        }
        
        .stat-card.roles {
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            box-shadow: 0 8px 25px rgba(108, 92, 231, 0.3);
        }
        
        .stat-card.roles:hover {
            box-shadow: 0 15px 35px rgba(108, 92, 231, 0.4);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin: 0;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
            margin: 0;
        }
        
        /* Animasyon */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .admin-container {
            animation: fadeInUp 0.8s ease;
        }
        
        /* Tab content styling */
        .tab-pane {
            animation: fadeInUp 0.5s ease;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .admin-title {
                font-size: 2rem;
            }
            
            .nav-tabs {
                padding: 10px;
            }
            
            .nav-tabs .nav-link {
                padding: 10px 15px;
                font-size: 0.9rem;
                margin-right: 2px;
            }
            
            .tab-content {
                padding: 20px 15px;
            }
            
            .stat-card {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="main-content flex-grow-1">
            <div class="container-fluid admin-container">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <div class="admin-header text-center">
                    <h1 class="admin-title">
                        <i class="fas fa-cogs me-3"></i>
                        Yönetici Paneli
                    </h1>
                    <p class="admin-subtitle">Sistem ayarları ve kullanıcı yönetimi</p>
                    <div class="d-flex justify-content-center mt-3">
                        <a href="dashboard.php" class="btn-return">
                            <i class="fas fa-arrow-left"></i>
                            Panele Dön
                        </a>
                    </div>
                </div>

                <div class="admin-nav-card">
                    <!-- İstatistik Kartları -->
                    <div class="stats-overview mt-4 px-4">
                        <div class="row">
                            <div class="col-lg-3 col-md-6">
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <h3 class="stat-number"><?php echo $stats['users']; ?></h3>
                                    <p class="stat-label">Toplam Kullanıcı</p>
                                </div>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <div class="stat-card brands">
                                    <div class="stat-icon">
                                        <i class="fas fa-tags"></i>
                                    </div>
                                    <h3 class="stat-number"><?php echo $stats['brands']; ?></h3>
                                    <p class="stat-label">Toplam Marka</p>
                                </div>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <div class="stat-card units">
                                    <div class="stat-icon">
                                        <i class="fas fa-building"></i>
                                    </div>
                                    <h3 class="stat-number"><?php echo $stats['units']; ?></h3>
                                    <p class="stat-label">Toplam Birim</p>
                                </div>
                            </div>
                            <div class="col-lg-3 col-md-6">
                                <div class="stat-card roles">
                                    <div class="stat-icon">
                                        <i class="fas fa-shield-alt"></i>
                                    </div>
                                    <h3 class="stat-number"><?php echo $stats['roles']; ?></h3>
                                    <p class="stat-label">Toplam Rol</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Tabs -->
                    <ul class="nav nav-tabs" id="adminTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link<?php if($tab=='users') echo ' active'; ?>" href="?tab=users">
                                <i class="fas fa-users"></i> Kullanıcılar
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link<?php if($tab=='brands') echo ' active'; ?>" href="?tab=brands">
                                <i class="fas fa-tags"></i> Marka/Model
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link<?php if($tab=='units') echo ' active'; ?>" href="?tab=units">
                                <i class="fas fa-building"></i> Birimler
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link<?php if($tab=='roles') echo ' active'; ?>" href="?tab=roles">
                                <i class="fas fa-shield-alt"></i> Roller
                            </a>
                        </li>
                    </ul>
                    
                    <!-- Tab Content -->
                    <div class="tab-content">
                        <div class="tab-pane fade show active">
                            <?php include 'admin_tabs/' . $tab . '.php'; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dark-mode.js"></script>
    <script>
        // Tab geçişlerinde animasyon
        document.addEventListener('DOMContentLoaded', function() {
            const tabLinks = document.querySelectorAll('.nav-link');
            
            tabLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    if (this.href) {
                        e.preventDefault();
                        const targetUrl = this.href;
                        
                        // Fade out effect
                        document.querySelector('.tab-content').style.opacity = '0.5';
                        
                        setTimeout(() => {
                            window.location.href = targetUrl;
                        }, 200);
                    }
                });
            });
        });
    </script>
    
        </div>
    </div>
</body>
</html>
