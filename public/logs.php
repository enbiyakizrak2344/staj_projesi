<?php
require_once 'auth.php';
require_once 'config.php';

// Kullanıcı rolü kontrolü - Sadece admin görebilir
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT u.*, r.name as role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($user['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Filtreleme parametreleri
$date_filter = $_GET['date'] ?? '';
$user_filter = $_GET['user'] ?? '';
$action_filter = $_GET['action'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Filtre koşulları
$where = [];
$params = [];

if ($date_filter) {
    $where[] = 'DATE(l.created_at) = ?';
    $params[] = $date_filter;
}

if ($user_filter) {
    $where[] = 'l.user_id = ?';
    $params[] = $user_filter;
}

if ($action_filter) {
    $where[] = 'l.action LIKE ?';
    $params[] = "%$action_filter%";
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Toplam log sayısı
$count_sql = "SELECT COUNT(*) FROM logs l JOIN users u ON l.user_id = u.id $whereSQL";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_logs = $count_stmt->fetchColumn();
$total_pages = ceil($total_logs / $per_page);

// Logları getir
$sql = "SELECT l.*, u.full_name 
        FROM logs l 
        JOIN users u ON l.user_id = u.id 
        $whereSQL 
        ORDER BY l.created_at DESC 
        LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Kullanıcı listesi filtreleme için
$users = $pdo->query('SELECT id, full_name FROM users ORDER BY full_name')->fetchAll();
?>
<!DOCTYPE html>
<html lang='tr'>
<head>
    <meta charset='UTF-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İşlem Logları - İnönü Üniversitesi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="css/dark-mode.css" rel="stylesheet">
    <link href="css/theme-system.css?v=<?= time() ?>" rel="stylesheet">
    <link href="css/inonu-font.css?v=<?= time() ?>" rel="stylesheet">
    <link href="css/corporate.css?v=<?= time() ?>" rel="stylesheet">
    <!-- notification-system.css kaldırıldı - dosya mevcut değil -->
    <!-- favicon geçici olarak devre dışı -->
    <style>
        /* İNÖNÜ ÜNİVERSİTESİ TASARIM SİSTEMİ */
        :root {
            --inonu-navy: #1e3a8a;
            --inonu-blue: #3b82f6;
            --inonu-gold: #f59e0b;
            --inonu-gray: #f8fafc;
            --inonu-white: #ffffff;
            --inonu-text: #1f2937;
            --inonu-border: #e5e7eb;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
            background: var(--inonu-gray) !important;
            color: var(--inonu-text) !important;
            line-height: 1.6 !important;
        }

        .main-content {
            margin-left: 280px !important;
            min-height: 100vh !important;
            background: var(--inonu-gray) !important;
        }

        .container-fluid {
            padding: 2rem !important;
        }

        /* İnönü Header */
        .inonu-header {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            color: white !important;
            border-radius: 16px !important;
            padding: 2.5rem !important;
            margin-bottom: 2rem !important;
            box-shadow: 0 10px 40px rgba(30, 58, 138, 0.2) !important;
            position: relative !important;
            overflow: hidden !important;
        }

        .inonu-header::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            right: 0 !important;
            width: 200px !important;
            height: 200px !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border-radius: 50% !important;
            transform: translate(50%, -50%) !important;
        }

        .inonu-header .content {
            position: relative !important;
            z-index: 2 !important;
        }

        .inonu-header h2 {
            font-family: 'Inter', sans-serif !important;
            font-size: 2.2rem !important;
            font-weight: 900 !important;
            margin: 0 0 0.5rem 0 !important;
            text-shadow: 0 3px 6px rgba(0,0,0,0.3) !important;
            letter-spacing: -0.5px !important;
            color: #ffffff !important;
        }

        .inonu-header p {
            font-family: 'Inter', sans-serif !important;
            opacity: 0.95 !important;
            margin: 0 !important;
            font-size: 1.15rem !important;
            font-weight: 600 !important;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2) !important;
            color: #ffffff !important;
        }

        /* İstatistik Kartları */
        .stats-card {
            background: var(--inonu-white) !important;
            border-radius: 16px !important;
            padding: 2rem !important;
            text-align: center !important;
            box-shadow: 0 4px 20px rgba(30, 58, 138, 0.1) !important;
            border: 1px solid var(--inonu-border) !important;
            transition: all 0.3s ease !important;
            margin-bottom: 1.5rem !important;
        }

        .stats-card:hover {
            transform: translateY(-3px) !important;
            box-shadow: 0 8px 32px rgba(30, 58, 138, 0.15) !important;
        }

        .stats-card h3 {
            font-family: 'Inter', sans-serif !important;
            font-size: 2.5rem !important;
            font-weight: 800 !important;
            margin-bottom: 0.5rem !important;
            color: var(--inonu-blue) !important;
            letter-spacing: -1px !important;
        }

        .stats-card small {
            font-family: 'Inter', sans-serif !important;
            font-size: 0.875rem !important;
            font-weight: 600 !important;
            color: var(--inonu-text) !important;
            opacity: 0.7 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
        }

        /* Kartlar */
        .card {
            background: var(--inonu-white) !important;
            border-radius: 16px !important;
            box-shadow: 0 4px 20px rgba(30, 58, 138, 0.1) !important;
            border: 1px solid var(--inonu-border) !important;
            transition: all 0.3s ease !important;
            margin-bottom: 1.5rem !important;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 32px rgba(30, 58, 138, 0.15) !important;
        }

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

        /* Form Elements */
        .form-control, .form-select {
            border: 2px solid var(--inonu-border) !important;
            border-radius: 8px !important;
            padding: 0.75rem 1rem !important;
            font-size: 0.95rem !important;
            transition: all 0.3s ease !important;
            min-height: 48px !important;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--inonu-blue) !important;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25) !important;
        }

        .form-label {
            font-weight: 600 !important;
            color: var(--inonu-text) !important;
            margin-bottom: 0.5rem !important;
            font-size: 0.95rem !important;
        }

        /* Butonlar */
        .btn-primary {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            border: none !important;
            border-radius: 8px !important;
            padding: 0.75rem 1.5rem !important;
            font-weight: 600 !important;
            transition: all 0.3s ease !important;
        }

        .btn-primary:hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 4px 16px rgba(30, 58, 138, 0.3) !important;
        }

        /* Log Items */
        .log-item {
            background: var(--inonu-white) !important;
            border-radius: 12px !important;
            padding: 1.5rem !important;
            margin-bottom: 1rem !important;
            box-shadow: 0 2px 10px rgba(30, 58, 138, 0.08) !important;
            border-left: 4px solid var(--inonu-blue) !important;
            transition: all 0.3s ease !important;
        }

        .log-item:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.12) !important;
        }

        .log-action {
            background: linear-gradient(135deg, var(--inonu-blue) 0%, var(--inonu-navy) 100%) !important;
            color: white !important;
            padding: 0.25rem 0.75rem !important;
            border-radius: 20px !important;
            font-size: 0.8rem !important;
            font-weight: 600 !important;
        }

        /* Pagination */
        .pagination .page-link {
            border: 2px solid var(--inonu-border) !important;
            color: var(--inonu-navy) !important;
            margin: 0 2px !important;
            border-radius: 8px !important;
        }

        .pagination .page-link:hover {
            background: var(--inonu-blue) !important;
            border-color: var(--inonu-blue) !important;
            color: white !important;
        }

        .pagination .page-item.active .page-link {
            background: var(--inonu-navy) !important;
            border-color: var(--inonu-navy) !important;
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
            
            .container-fluid {
                padding: 1rem !important;
            }

            .inonu-header h2 {
                font-size: 1.8rem !important;
            }

            .stats-card h3 {
                font-size: 2rem !important;
            }
        }
        .log-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        .log-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-right: 15px;
        }
        .log-add { border-left-color: #28a745; }
        .log-edit { border-left-color: #ffc107; }
        .log-delete { border-left-color: #dc3545; }
        .log-login { border-left-color: #17a2b8; }
        .log-other { border-left-color: #6c757d; }
        
        .btn-modern {
            border-radius: 10px;
            padding: 8px 15px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .pagination .page-link {
            border-radius: 8px;
            margin: 0 3px;
            border: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            margin-bottom: 20px;
        }
        .copybar { 
            position: fixed;
            bottom: 0;
            width: 100%;
            background: linear-gradient(135deg, rgba(0,0,0,0.8), rgba(45,52,54,0.9));
            color: white;
            text-align: center;
            padding: 15px;
            z-index: 1000;
            border-top: 3px solid #00b894;
        }
        
        .copybar a {
            color: #74b9ff;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .copybar a:hover {
            color: #0984e3;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="main-content flex-grow-1">
            <div class="container-fluid py-4">
                <!-- İnönü Üniversitesi Header -->
                <div class="inonu-header">
                    <div class="content">
                        <h2><i class="fas fa-history me-2"></i>İşlem Logları</h2>
                        <p>İnönü Üniversitesi Demirbaş Yönetim Sistemi - Sistem Aktiviteleri</p>
                    </div>
                </div>

                <!-- İstatistikler -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo $total_logs; ?></h3>
                            <small>Toplam Log</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo count($logs); ?></h3>
                            <small>Bu Sayfada</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo $total_pages; ?></h3>
                            <small>Toplam Sayfa</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo $page; ?></h3>
                            <small>Mevcut Sayfa</small>
                        </div>
                    </div>
                </div>

                <!-- Filtreleme -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-filter me-2"></i>Akıllı Filtreleme</h5>
                    </div>
                    <div class="card-body">
                        <form method="get" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label"><i class="fas fa-calendar me-1"></i>Tarih</label>
                                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date_filter); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"><i class="fas fa-user me-1"></i>Kullanıcı</label>
                                <select name="user" class="form-select">
                                    <option value="">Tüm Kullanıcılar</option>
                                    <?php foreach($users as $u): ?>
                                        <option value="<?php echo $u['id']; ?>" <?php echo ($user_filter == $u['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($u['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><i class="fas fa-search me-1"></i>İşlem Ara</label>
                                <input type="text" name="action" class="form-control" placeholder="İşlem açıklamasında ara..." value="<?php echo htmlspecialchars($action_filter); ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-1"></i>Filtrele
                                </button>
                            </div>
                </form>
                <?php if ($date_filter || $user_filter || $action_filter): ?>
                    <div class="mt-3">
                        <a href="logs.php" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-times me-1"></i>Filtreleri Temizle
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

                <!-- Log Listesi -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list me-2"></i>İşlem Geçmişi</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($logs) > 0): ?>
                            <?php foreach($logs as $log): 
                                $log_class = 'log-other';
                                $icon = 'fas fa-circle';
                                $icon_color = 'secondary';
                                
                                if (strpos($log['action'], 'eklendi') !== false || strpos($log['action'], 'Yeni') !== false) {
                                    $log_class = 'log-add';
                                    $icon = 'fas fa-plus';
                                    $icon_color = 'success';
                                } elseif (strpos($log['action'], 'güncellendi') !== false || strpos($log['action'], 'düzenlendi') !== false) {
                                    $log_class = 'log-edit';
                                    $icon = 'fas fa-edit';
                                    $icon_color = 'warning';
                                } elseif (strpos($log['action'], 'silindi') !== false) {
                                    $log_class = 'log-delete';
                                    $icon = 'fas fa-trash';
                                    $icon_color = 'danger';
                                } elseif (strpos($log['action'], 'giriş') !== false) {
                                    $log_class = 'log-login';
                                    $icon = 'fas fa-sign-in-alt';
                                    $icon_color = 'info';
                                }
                            ?>
                            <div class="log-item">
                                <div class="d-flex align-items-start">
                                    <div class="me-3">
                                        <span class="log-action">
                                            <i class="<?php echo $icon; ?> me-1"></i>
                                            <?php 
                                            if ($icon_color == 'success') echo 'EKLEME';
                                            elseif ($icon_color == 'warning') echo 'GÜNCELLEME';
                                            elseif ($icon_color == 'danger') echo 'SİLME';
                                            elseif ($icon_color == 'info') echo 'GİRİŞ';
                                            else echo 'DİĞER';
                                            ?>
                                        </span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1" style="color: var(--inonu-navy); font-weight: 600;">
                                                    <?php echo htmlspecialchars($log['full_name']); ?>
                                                </h6>
                                                <p class="mb-0 text-muted"><?php echo htmlspecialchars($log['action']); ?></p>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted d-block">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('d.m.Y', strtotime($log['created_at'])); ?>
                                                </small>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo date('H:i:s', strtotime($log['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-history fa-3x mb-3 opacity-50"></i>
                        <h5>Log kaydı bulunamadı</h5>
                        <p>Belirtilen kriterlere uygun işlem geçmişi bulunmuyor.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

                <!-- Sayfalama -->
                <?php if ($total_pages > 1): ?>
                    <div class="d-flex justify-content-center mt-4">
                        <nav>
                            <ul class="pagination">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&date=<?php echo urlencode($date_filter); ?>&user=<?php echo urlencode($user_filter); ?>&action=<?php echo urlencode($action_filter); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>

                <!-- Ana Panele Dön -->
                <div class="text-center mt-4">
                    <a href="dashboard.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>Ana Panele Dön
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dark-mode.js?v=<?= time() ?>"></script>
</body>
</html>
