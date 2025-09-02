<?php
require_once 'auth.php';
require_once 'config.php';

// Kullanıcı bilgilerini al
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT u.*, r.name as role FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Filtreleri al
$type = $_GET['type'] ?? '';
$brand = $_GET['brand'] ?? '';
$model = $_GET['model'] ?? '';
$date = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

$where = [];
$params = [];

if ($type) { 
    $where[] = 'a.type_id = ?'; 
    $params[] = $type; 
}
if ($brand) { 
    $where[] = 'a.brand_id = ?'; 
    $params[] = $brand; 
}
if ($model) { 
    $where[] = 'a.model_id = ?'; 
    $params[] = $model; 
}
if ($date) { 
    $where[] = 'DATE(a.created_at) = ?'; 
    $params[] = $date; 
}
if ($search) {
    $where[] = '(a.size LIKE ? OR a.description LIKE ? OR at.name LIKE ? OR b.name LIKE ? OR m.name LIKE ?)';
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam]);
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT 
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
$whereSQL 
ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();

// Filtre isimlerini al
$filterNames = [];
if ($type) {
    $type_stmt = $pdo->prepare('SELECT name FROM asset_types WHERE id = ?');
    $type_stmt->execute([$type]);
    $filterNames['type'] = $type_stmt->fetchColumn();
}
if ($brand) {
    $brand_stmt = $pdo->prepare('SELECT name FROM brands WHERE id = ?');
    $brand_stmt->execute([$brand]);
    $filterNames['brand'] = $brand_stmt->fetchColumn();
}
if ($model) {
    $model_stmt = $pdo->prepare('SELECT name FROM models WHERE id = ?');
    $model_stmt->execute([$model]);
    $filterNames['model'] = $model_stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demirbaş Listesi - Yazdırma Raporu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/dark-mode.css" rel="stylesheet">
    <style>
        /* Genel Tasarım */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            line-height: 1.6;
        }
        
        /* Print Styles */
        @media print {
            .noprint { 
                display: none !important; 
            }
            body { 
                background: white !important; 
                font-size: 11px !important;
            }
            .header-section {
                background: #fff !important;
                border: 2px solid #333 !important;
                box-shadow: none !important;
            }
            .table {
                font-size: 10px !important;
            }
            .page-break {
                page-break-before: always;
            }
        }
        
        /* Header Section */
        .header-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .university-logo {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 30px;
            color: #667eea;
        }
        
        /* Filter Info */
        .filter-info {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 0 10px 10px 0;
            margin-bottom: 20px;
        }
        
        /* Table Styles */
        .report-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .table thead th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
            padding: 15px 10px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
            transform: scale(1.02);
        }
        
        .table tbody td {
            padding: 12px 10px;
            border-color: #e9ecef;
            vertical-align: middle;
            font-size: 13px;
        }
        
        .table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        /* Badge Styles */
        .status-badge {
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .badge-active {
            background: #d4edda;
            color: #155724;
        }
        
        /* Footer Info */
        .report-footer {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .stats-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .stats-number {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stats-label {
            font-size: 12px;
            color: #6c757d;
            text-transform: uppercase;
            margin-top: 5px;
        }
        
        /* Action Buttons */
        .action-buttons {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        
        .action-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: none;
            margin: 10px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        
        .action-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }
        
        .btn-print {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        
        .btn-back {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .table-responsive {
                font-size: 11px;
            }
            .action-buttons {
                position: static;
                text-align: center;
                margin-top: 20px;
            }
            .action-btn {
                display: inline-flex;
                margin: 0 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="container-fluid">
        <div class="header-section text-center">
            <div class="university-logo">
                <i class="fas fa-university"></i>
            </div>
            <h1 class="mb-2">İNÖNÜ ÜNİVERSİTESİ</h1>
            <h3 class="mb-1">Demirbaş Kontrol Sistemi</h3>
            <h4 class="mb-0">📋 YAZDIRMA RAPORU</h4>
            <p class="mt-3 mb-0">
                <i class="fas fa-calendar-alt me-2"></i>
                Rapor Tarihi: <strong><?php echo date('d.m.Y H:i'); ?></strong>
                <span class="ms-4">
                    <i class="fas fa-user me-2"></i>
                    Hazırlayan: <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                </span>
            </p>
        </div>
    </div>

    <div class="container-fluid">
        <!-- Filter Information -->
        <?php if ($type || $brand || $model || $date || $search): ?>
        <div class="filter-info">
            <h5><i class="fas fa-filter me-2"></i>Uygulanan Filtreler</h5>
            <div class="row">
                <?php if ($type): ?>
                <div class="col-md-3">
                    <strong>Tür:</strong> <?php echo htmlspecialchars($filterNames['type']); ?>
                </div>
                <?php endif; ?>
                <?php if ($brand): ?>
                <div class="col-md-3">
                    <strong>Marka:</strong> <?php echo htmlspecialchars($filterNames['brand']); ?>
                </div>
                <?php endif; ?>
                <?php if ($model): ?>
                <div class="col-md-3">
                    <strong>Model:</strong> <?php echo htmlspecialchars($filterNames['model']); ?>
                </div>
                <?php endif; ?>
                <?php if ($date): ?>
                <div class="col-md-3">
                    <strong>Tarih:</strong> <?php echo htmlspecialchars($date); ?>
                </div>
                <?php endif; ?>
                <?php if ($search): ?>
                <div class="col-md-12 mt-2">
                    <strong>Arama:</strong> "<?php echo htmlspecialchars($search); ?>"
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?php echo count($assets); ?></div>
                    <div class="stats-label">Toplam Demirbaş</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?php echo count(array_unique(array_column($assets, 'type_name'))); ?></div>
                    <div class="stats-label">Farklı Tür</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?php echo count(array_unique(array_column($assets, 'brand_name'))); ?></div>
                    <div class="stats-label">Farklı Marka</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number"><?php echo count(array_filter($assets, function($a) { return date('Y-m-d', strtotime($a['created_at'])) == date('Y-m-d'); })); ?></div>
                    <div class="stats-label">Bugün Eklenen</div>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="report-table">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%">#</th>
                            <th style="width: 10%">Boyut</th>
                            <th style="width: 15%">Tür</th>
                            <th style="width: 15%">Marka</th>
                            <th style="width: 15%">Model</th>
                            <th style="width: 25%">Açıklama</th>
                            <th style="width: 10%">Birim</th>
                            <th style="width: 15%">Eklenme Tarihi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assets)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Belirtilen kriterlere uygun demirbaş bulunamadı</h5>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach($assets as $i => $asset): ?>
                        <tr>
                            <td class="fw-bold"><?php echo $i + 1; ?></td>
                            <td>
                                <?php if ($asset['size']): ?>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($asset['size']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($asset['type_name'] ?: 'Belirtilmemiş'); ?></td>
                            <td><?php echo htmlspecialchars($asset['brand_name'] ?: 'Belirtilmemiş'); ?></td>
                            <td><?php echo htmlspecialchars($asset['model_name'] ?: 'Belirtilmemiş'); ?></td>
                            <td><?php echo htmlspecialchars($asset['description'] ?: '-'); ?></td>
                            <td>
                                <span class="status-badge badge-active">
                                    <?php echo htmlspecialchars($asset['unit_name'] ?: 'Adet'); ?>
                                </span>
                            </td>
                            <td>
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo date('d.m.Y', strtotime($asset['created_at'])); ?>
                                <br>
                                <small class="text-muted">
                                    <i class="fas fa-clock me-1"></i>
                                    <?php echo date('H:i', strtotime($asset['created_at'])); ?>
                                </small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Report Footer -->
        <div class="report-footer">
            <div class="row">
                <div class="col-md-6">
                    <h6><i class="fas fa-info-circle me-2"></i>Rapor Bilgileri</h6>
                    <p class="mb-1"><strong>Toplam Kayıt:</strong> <?php echo count($assets); ?></p>
                    <p class="mb-1"><strong>Hazırlanma Tarihi:</strong> <?php echo date('d.m.Y H:i:s'); ?></p>
                    <p class="mb-0"><strong>Raporu Hazırlayan:</strong> <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo htmlspecialchars($user['role']); ?>)</p>
                </div>
                <div class="col-md-6 text-end">
                    <h6><i class="fas fa-university me-2"></i>İletişim Bilgileri</h6>
                    <p class="mb-1">İnönü Üniversitesi</p>
                    <p class="mb-1">Demirbaş Kontrol Sistemi</p>
                    <p class="mb-0">Geliştirici: Mert Reşit ÖNAL</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="action-buttons noprint">
        <div class="d-flex flex-column">
            <button class="btn action-btn btn-print" onclick="window.print()" title="Yazdır">
                <i class="fas fa-print"></i>
            </button>
            <a href="assets_list.php" class="btn action-btn btn-back" title="Listeye Dön">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dark-mode.js"></script>
    <script>
        // Print işlemi öncesi optimizasyon
        window.addEventListener('beforeprint', function() {
            document.body.style.fontSize = '11px';
        });
        
        window.addEventListener('afterprint', function() {
            document.body.style.fontSize = '';
        });
        
        // Sayfa yüklendiğinde animasyon
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    row.style.transition = 'all 0.3s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateX(0)';
                }, index * 50);
            });
        });
    </script>
</body>
</html>
