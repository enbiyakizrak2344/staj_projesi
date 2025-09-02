<?php
require_once 'auth.php';
require_once 'config.php';
require_once 'includes/security.php';
security_session_bootstrap();
security_headers();

// Filtreler - güvenli tanımlar
$type = $_GET['type'] ?? '';
$brand = $_GET['brand'] ?? '';
$model = $_GET['model'] ?? '';
$date = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

// Global güvenlik - $search boş olabilir
if (!isset($search)) {
    $search = '';
}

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

// Arama filtresi
if ($search) {
    $where[] = '(a.description LIKE ? OR b.name LIKE ? OR m.name LIKE ? OR t.name LIKE ?)';
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
}

// Tür seçenekleri al
try {
    $stmt = $pdo->query("SELECT * FROM types ORDER BY name");
    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $types = [];
}

// Marka seçenekleri al 
try {
    $stmt = $pdo->query("SELECT * FROM brands ORDER BY name");
    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $brands = [];
}

// Model seçenekleri al
try {
    $stmt = $pdo->query("SELECT * FROM models ORDER BY name");
    $models = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $models = [];
}

// Ana SQL sorgusu
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT a.*, t.name as type, b.name as brand, m.name as model, u.name as unit 
        FROM assets a
        LEFT JOIN asset_types t ON a.type_id = t.id
        LEFT JOIN brands b ON a.brand_id = b.id
        LEFT JOIN models m ON a.model_id = m.id
        LEFT JOIN units u ON a.unit_id = u.id
        $whereSQL 
        ORDER BY a.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demirbaş Listesi - İnönü Üniversitesi Demirbaş Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css" rel="stylesheet">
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

        .container {
            padding: 2rem !important;
        }

        /* Cards */
        .card, .filter-card {
            background: var(--inonu-white) !important;
            border-radius: 16px !important;
            box-shadow: 0 4px 20px rgba(30, 58, 138, 0.1) !important;
            border: 1px solid var(--inonu-border) !important;
            transition: all 0.3s ease !important;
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
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--inonu-blue) !important;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25) !important;
        }

        .form-label {
            font-weight: 600 !important;
            color: var(--inonu-text) !important;
            margin-bottom: 0.5rem !important;
        }

        /* Buttons */
        .btn {
            border-radius: 8px !important;
            font-weight: 600 !important;
            padding: 0.75rem 1.5rem !important;
            transition: all 0.3s ease !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            border: none !important;
        }

        .btn-primary:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 16px rgba(30, 58, 138, 0.3) !important;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
            border: none !important;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
            border: none !important;
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--inonu-gold) 0%, #d97706 100%) !important;
            border: none !important;
            color: var(--inonu-navy) !important;
        }

        /* DataTables Custom Styling */
        .dataTables_wrapper {
            margin-top: 1rem !important;
        }

        .dataTables_filter input {
            border: 2px solid var(--inonu-border) !important;
            border-radius: 8px !important;
            padding: 0.5rem 1rem !important;
        }

        .dataTables_length select {
            border: 2px solid var(--inonu-border) !important;
            border-radius: 8px !important;
            padding: 0.5rem !important;
        }

        .table-responsive {
            border-radius: 12px !important;
            overflow: hidden !important;
            box-shadow: 0 4px 20px rgba(30, 58, 138, 0.1) !important;
        }

        .table {
            background: var(--inonu-white) !important;
            margin-bottom: 0 !important;
            box-shadow: none !important;
            width: 100% !important;
            table-layout: fixed !important;
        }

        .table thead {
            position: sticky !important;
            top: 0 !important;
            z-index: 10 !important;
        }

        .table thead th {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            color: white !important;
            font-weight: 600 !important;
            border: none !important;
            padding: 1rem 0.5rem !important;
            font-size: 0.85rem !important;
            text-align: center !important;
            vertical-align: middle !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }

        .table thead th:first-child { width: 60px !important; }
        .table thead th:nth-child(2) { width: 100px !important; }
        .table thead th:nth-child(3) { width: 100px !important; }
        .table thead th:nth-child(4) { width: 80px !important; }
        .table thead th:nth-child(5) { width: 100px !important; }
        .table thead th:nth-child(6) { width: 80px !important; }
        .table thead th:nth-child(7) { width: auto !important; }
        .table thead th:nth-child(8) { width: 180px !important; min-width: 180px !important; }

        .table tbody td {
            padding: 0.75rem 0.5rem !important;
            vertical-align: middle !important;
            border-bottom: 1px solid var(--inonu-border) !important;
            font-size: 0.85rem !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            white-space: nowrap !important;
        }

        .table tbody tr:hover {
            background: var(--inonu-light-blue) !important;
        }

        /* Button spacing fixes */
        .btn-group-flex {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 0.5rem !important;
            align-items: center !important;
        }

        .btn-sm {
            padding: 0.5rem 1rem !important;
            font-size: 0.875rem !important;
            min-width: auto !important;
        }

        /* Form improvements */
        .form-control, .form-select {
            min-height: 42px !important;
        }

        /* Card header responsive */
        .card-header {
            padding: 1.25rem !important;
        }

        .card-header h5 {
            font-size: 1.2rem !important;
            margin-bottom: 0.5rem !important;
        }

        /* Mobile specific adjustments */
        @media (max-width: 768px) {
            .card-header {
                padding: 1rem !important;
            }
            
            .card-header h5 {
                font-size: 1.1rem !important;
                text-align: center !important;
            }
            
            .btn-group-flex {
                justify-content: center !important;
                width: 100% !important;
            }
            
            .table thead th {
                font-size: 0.75rem !important;
                padding: 0.75rem 0.25rem !important;
            }
            
            .table tbody td {
                font-size: 0.75rem !important;
                padding: 0.5rem 0.25rem !important;
            }
            
            /* Tarih sütunu için özel mobil stili */
            .table tbody td:last-child .d-flex {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 0.25rem !important;
            }
            
            .table tbody td:last-child .btn {
                font-size: 0.7rem !important;
                padding: 0.25rem 0.5rem !important;
            }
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
            
            .container {
                padding: 1rem !important;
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
        
        <div class="main-content flex-grow-1">
            <!-- Üst Header Bar -->
            <div class="top-header-bar">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <img src="img/inonu-logo.png" alt="İnönü Üniversitesi" class="inonu-logo me-3">
                        <div class="welcome-section">
                            <h4 class="mb-0 text-white header-title">
                                Demirbaş Listesi ve Filtreleme Sistemi
                            </h4>
                            <small class="text-white-75 header-subtitle">
                                Toplam <?php echo count($assets); ?> demirbaş kayıtlı | <?php echo htmlspecialchars($user['full_name']); ?>
                            </small>
                        </div>
                    </div>
                    <div class="header-actions">
                        <span class="badge bg-warning text-dark px-3 py-2">
                            <i class="fas fa-list me-1"></i>
                            Demirbaş Listesi
                        </span>
                    </div>
                </div>
            </div>
            
        <div class="container"
        <!-- Filtreler -->
        <div class="card filter-card">
            <div class="card-header">
                <h5><i class="fas fa-filter me-2"></i>Akıllı Filtreleme Sistemi</h5>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-12 col-md-6 col-lg-3">
                        <label for="liveSearch" class="form-label"><i class="fas fa-search me-1"></i>Canlı Arama</label>
                        <input type="text" 
                               id="liveSearch" 
                               name="search"
                               class="form-control" 
                               aria-label="Demirbaş arama kutusu"
                               placeholder="🔍 Dell, HP, ASUS, Lenovo..."
                               value="<?php echo htmlspecialchars($search ?? ''); ?>"
                               autocomplete="off"
                               minlength="2">
                    </div>
                    
                    <div class="col-6 col-md-3 col-lg-2">
                        <label for="dateFilter" class="form-label"><i class="fas fa-calendar me-1"></i>Tarih</label>
                        <input type="date" name="date" id="dateFilter" class="form-control" aria-label="Tarih filtresi" value="<?php echo htmlspecialchars($date); ?>">
                    </div>
                    
                    <div class="col-6 col-md-3 col-lg-2">
                        <label for="typeSelect" class="form-label"><i class="fas fa-tags me-1"></i>Tür</label>
                        <select name="type" id="typeSelect" class="form-select" aria-label="Demirbaş türü seçiniz">
                            <option value="">Tümü</option>
                            <?php 
                            try {
                                $types = $pdo->query('SELECT * FROM asset_types ORDER BY name');
                                foreach($types as $t) {
                                    $selected = ($type == $t['id']) ? 'selected' : '';
                                    echo "<option value='{$t['id']}' $selected>{$t['name']}</option>";
                                }
                            } catch(Exception $e) {}
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-12 col-md-6 col-lg-3">
                        <label for="brandSelect" class="form-label"><i class="fas fa-trademark me-1"></i>Marka</label>
                        <select name="brand" id="brandSelect" class="form-select" aria-label="Marka seçiniz">
                            <option value="">Tümü</option>
                            <?php 
                            try {
                                $brands = $pdo->query('SELECT * FROM brands ORDER BY name');
                                foreach($brands as $b) {
                                    $selected = ($brand == $b['id']) ? 'selected' : '';
                                    echo "<option value='{$b['id']}' $selected>{$b['name']}</option>";
                                }
                            } catch(Exception $e) {}
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-12">
                        <div class="d-flex flex-wrap justify-content-center justify-content-md-start gap-2 mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i> Ara
                            </button>
                            <a href="assets_list.php" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i> Temizle
                            </a>
                            <button type="button" class="btn btn-success" onclick="exportToExcel()">
                                <i class="fas fa-file-excel me-1"></i> Excel
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tablo -->
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                <h5 class="mb-2 mb-md-0">
                    <i class="fas fa-table me-2"></i>Demirbaş Kayıtları (<?php echo count($assets); ?> adet)
                </h5>
                <div class="btn-group-flex">
                    <a href="asset_add.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus me-1"></i>Yeni Ekle
                    </a>
                    <a href="assets_print.php<?php echo !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''; ?>" target="_blank" class="btn btn-success btn-sm">
                        <i class="fas fa-print me-1"></i>Yazdır
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="assetsTable" class="table table-hover mb-0 display nowrap" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Tür</th>
                                <th>Marka</th>
                                <th>Model</th>
                                <th>Birim</th>
                                <th>Boyut</th>
                                <th>Açıklama</th>
                                <th style="min-width: 180px;">Tarih & İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($assets)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Henüz kayıt bulunmuyor.</p>
                                        <a href="asset_add.php" class="btn btn-primary">
                                            <i class="fas fa-plus me-2"></i>İlk Kaydı Ekle
                                        </a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($assets as $index => $asset): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo htmlspecialchars($asset['type'] ?? 'Belirsiz'); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($asset['brand'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($asset['model'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($asset['unit'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($asset['size'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($asset['description'] ?? '-'); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center justify-content-between">
                                                <span class="text-nowrap me-2">
                                                    <?php echo date('d.m.Y H:i', strtotime($asset['created_at'])); ?>
                                                </span>
                                                <button type="button" 
                                                        class="btn btn-outline-danger btn-sm flex-shrink-0" 
                                                        onclick="silDemirbaş(<?php echo $asset['id']; ?>, '<?php echo htmlspecialchars($asset['description']); ?>')"
                                                        title="Demirbaşı Sil">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-4 text-center">
            <a href="dashboard.php" class="btn btn-secondary btn-custom">
                <i class="fas fa-arrow-left me-2"></i>Ana Panele Dön
            </a>
        </div>
    </div>
    </div>


    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <!-- SweetAlert2 for Modern Alerts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/dark-mode.js?v=<?= time() ?>"></script>
    <script>
        // 🚀 DATATABLES INITIALIZATION - PROFESSIONAL TABLE SYSTEM
        $(document).ready(function() {
            $('#assetsTable').DataTable({
                // Temel Ayarlar
                "language": {
                    "url": "https://cdn.datatables.net/plug-ins/1.13.7/i18n/tr.json"
                },
                
                // Responsive & Layout
                "responsive": false,
                "autoWidth": false,
                "pageLength": 25,
                "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Tümü"]],
                
                // Export Buttons
                "dom": '<"row"<"col-md-6"l><"col-md-6"f>>' +
                       '<"row"<"col-12"B>>' +
                       '<"row"<"col-12"t>>' +
                       '<"row"<"col-md-5"i><"col-md-7"p>>',
                       
                "buttons": [
                    {
                        extend: 'copy',
                        text: '<i class="fas fa-copy"></i> Kopyala',
                        className: 'btn btn-secondary btn-sm',
                        title: 'İnönü Üniversitesi - Demirbaş Listesi'
                    },
                    {
                        extend: 'excel',
                        text: '<i class="fas fa-file-excel"></i> Excel',
                        className: 'btn btn-success btn-sm',
                        title: 'İnönü Üniversitesi - Demirbaş Listesi',
                        filename: 'Inonu_Demirbas_' + new Date().toISOString().slice(0,10)
                    },
                    {
                        extend: 'pdf',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger btn-sm',
                        title: 'İnönü Üniversitesi - Demirbaş Listesi',
                        filename: 'Inonu_Demirbas_' + new Date().toISOString().slice(0,10),
                        orientation: 'landscape'
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print"></i> Yazdır',
                        className: 'btn btn-info btn-sm',
                        title: 'İnönü Üniversitesi - Demirbaş Listesi'
                    }
                ],
                
                // Column Definitions
                "columnDefs": [
                    {
                        "targets": [0], // ID sütunu
                        "width": "50px"
                    },
                    {
                        "targets": [7], // Tarih & İşlem sütunu
                        "orderable": true,
                        "searchable": false,
                        "width": "180px"
                    }
                ],
                
                // Order
                "order": [[7, 'desc']], // Tarihe göre azalan sıralama
                
                // Style
                "scrollX": true,
                "processing": true
            });
            
            // Custom styling for buttons
            $('.dt-buttons').addClass('mb-3');
        });

        // 🗑️ MODERN DELETE FUNCTION WITH SWEETALERT2
        function silDemirbaş(id, açıklama) {
            Swal.fire({
                title: 'Demirbaş Silinecek!',
                html: `<strong>"${açıklama}"</strong> demirbaşını silmek istediğinizden emin misiniz?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-trash"></i> Evet, Sil!',
                cancelButtonText: '<i class="fas fa-times"></i> İptal',
                background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#2d2d2d' : '#ffffff',
                color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#ffffff' : '#333333',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch('delete_asset.php', {
                        method: 'POST',
                        body: 'delete_asset=' + id,
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'}
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            throw new Error(data.message || 'Silme işlemi başarısız!');
                        }
                        return data;
                    })
                    .catch(error => {
                        Swal.showValidationMessage(`Hata: ${error.message}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Silindi!',
                        text: 'Demirbaş başarıyla silindi.',
                        icon: 'success',
                        background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#2d2d2d' : '#ffffff',
                        color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#ffffff' : '#333333',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                }
            });
        }

        // Load saved theme (handled by dark-mode.js as well)
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        });

        //  MODERN EXCEL EXPORT FUNCTION
        function exportToExcel() {
            const urlParams = new URLSearchParams(window.location.search);
            const exportUrl = 'export_excel.php?' + urlParams.toString();
            
            Swal.fire({
                title: 'Excel Dışa Aktarılıyor...',
                html: 'Lütfen bekleyiniz, dosyanız hazırlanıyor.',
                icon: 'info',
                background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#2d2d2d' : '#ffffff',
                color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#ffffff' : '#333333',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                    
                    const link = document.createElement('a');
                    link.href = exportUrl;
                    link.click();
                    
                    setTimeout(() => {
                        Swal.fire({
                            title: 'İndirme Başladı!',
                            text: 'Excel dosyası başarıyla oluşturuldu.',
                            icon: 'success',
                            background: document.documentElement.getAttribute('data-theme') === 'dark' ? '#2d2d2d' : '#ffffff',
                            color: document.documentElement.getAttribute('data-theme') === 'dark' ? '#ffffff' : '#333333',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }, 1000);
                }
            });
        }
    </script>
</body>
</html>
