<?php
require_once 'auth.php';
require_once 'config.php';
require_once 'includes/security.php';
security_session_bootstrap();
security_headers();

// Tür, marka, birim dropdownları için veriler
$types = $pdo->query('SELECT * FROM asset_types')->fetchAll();
$brands = $pdo->query('SELECT * FROM brands')->fetchAll();
$units = $pdo->query('SELECT * FROM units')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        $error = 'Güvenlik doğrulaması başarısız (CSRF). Lütfen formu tekrar gönderin.';
    } else {
    $type = $_POST['type'] ?? '';
    $brand_name = trim($_POST['brand'] ?? '');
    $model_name = trim($_POST['model_name'] ?? '');
    $unit = $_POST['unit'] ?? '';
    $size = $_POST['size'] ?? '';
    $desc = $_POST['description'] ?? '';
    $user_id = $_SESSION['user_id'];
    
    if ($type && $brand_name && $unit) {
        // Brand adı manuel girildiği için, önce brands tablosunda var mı kontrol et, yoksa ekle
        $brand_id = null;
        if ($brand_name) {
            $stmt = $pdo->prepare('SELECT id FROM brands WHERE name = ?');
            $stmt->execute([$brand_name]);
            $existing_brand = $stmt->fetch();
            
            if ($existing_brand) {
                $brand_id = $existing_brand['id'];
            } else {
                // Yeni brand ekle
                $stmt = $pdo->prepare('INSERT INTO brands (name) VALUES (?)');
                $stmt->execute([$brand_name]);
                $brand_id = $pdo->lastInsertId();
            }
        }
        
        // Eğer model adı girilmişse, önce models tablosunda var mı kontrol et, yoksa ekle
        $model_id = null;
        if ($model_name && $brand_id) {
            $stmt = $pdo->prepare('SELECT id FROM models WHERE name = ? AND brand_id = ?');
            $stmt->execute([$model_name, $brand_id]);
            $existing_model = $stmt->fetch();
            
            if ($existing_model) {
                $model_id = $existing_model['id'];
            } else {
                // Yeni model ekle - brand_id ile birlikte
                $stmt = $pdo->prepare('INSERT INTO models (name, brand_id) VALUES (?, ?)');
                $stmt->execute([$model_name, $brand_id]);
                $model_id = $pdo->lastInsertId();
            }
        }
        
        $stmt = $pdo->prepare('INSERT INTO assets (type_id, brand_id, model_id, unit_id, size, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$type, $brand_id, $model_id, $unit, $size, $desc, $user_id]);
        $asset_id = $pdo->lastInsertId();

        // Log kaydı yapalım
        try {
            $stmt_log = $pdo->prepare('INSERT INTO logs (user_id, action) VALUES (?, ?)');
            $stmt_log->execute([$user_id, "Yeni demirbaş eklendi: $brand_name"]);
        } catch(Exception $e) {
            // Log hatası olursa sessizce geç
        }
        
        header('Location: dashboard.php?success=1');
        exit;
    } else {
        $error = 'Zorunlu alanları doldurun!';
    }
    }
}
?>
<!DOCTYPE html>
<html lang='tr'>
<head>
    <meta charset='UTF-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Demirbaş Ekle - İnönü Üniversitesi Demirbaş Yönetim Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel='icon' type='image/png' href='img/inonu-logo.png'>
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
        .card {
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

        .form-text {
            color: var(--inonu-text) !important;
            opacity: 0.7;
            font-size: 0.875rem !important;
        }

        /* Section Headers */
        .section-header {
            border-bottom: 2px solid var(--inonu-border);
            padding-bottom: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .section-header h6 {
            color: var(--inonu-navy) !important;
            font-weight: 700 !important;
            margin: 0 !important;
            font-size: 1.1rem !important;
        }

        /* Buttons */
        .btn {
            border-radius: 8px !important;
            font-weight: 600 !important;
            padding: 0.75rem 1.5rem !important;
            transition: all 0.3s ease !important;
            font-size: 0.95rem !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            border: none !important;
        }

        .btn-primary:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 16px rgba(30, 58, 138, 0.3) !important;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%) !important;
            border: none !important;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
            border: none !important;
        }

        /* Alert Styles */
        .alert {
            border-radius: 12px !important;
            border: none !important;
            padding: 1rem 1.5rem !important;
            font-weight: 500 !important;
        }

        .alert-danger {
            background: linear-gradient(135deg, #fecaca 0%, #fee2e2 100%) !important;
            color: #dc2626 !important;
        }

        /* Required Field Indicator */
        .required::after {
            content: ' *';
            color: #ef4444;
            font-weight: bold;
        }

        /* Section Headers */
        .section-header {
            color: var(--inonu-navy) !important;
            font-weight: 600 !important;
            border-bottom: 2px solid var(--inonu-light-blue) !important;
            padding-bottom: 0.5rem !important;
            margin-bottom: 1rem !important;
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

            .top-header-bar .welcome-section h4 {
                font-size: 1.5rem !important;
            }

            .btn-lg {
                padding: 0.75rem 1.5rem !important;
                font-size: 1rem !important;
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
                                Yeni Demirbaş Ekleme Sistemi
                            </h4>
                            <small class="text-white-75 header-subtitle">
                                Demirbaş bilgilerini ekleyin | <?php echo htmlspecialchars($user['full_name']); ?>
                            </small>
                        </div>
                    </div>
                    <div class="header-actions">
                        <span class="badge bg-warning text-dark px-3 py-2">
                            <i class="fas fa-plus me-1"></i>
                            Yeni Kayıt
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="container">
                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-plus-circle me-2"></i>Yeni Demirbaş Ekleme Formu</h5>
                    </div>
                    <div class="card-body">
                        <form id="asset-form" method='post' class="needs-validation" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                            
                            <div class="row">
                                <!-- Sol Kolon - Temel Bilgiler -->
                                <div class="col-md-6">
                                    <div class="section-header mb-4">
                                        <h6><i class="fas fa-info-circle me-2"></i>Temel Bilgiler</h6>
                                    </div>
                                    
                                    <div class='mb-4'>
                                        <label class="form-label required">
                                            <i class="fas fa-tags me-1"></i>Demirbaş Türü
                                        </label>
                                        <select name='type' class='form-select' required>
                                            <option value=''>Tür seçiniz...</option>
                                            <?php foreach($types as $t){echo "<option value='{$t['id']}'>{$t['name']}</option>";}?>
                                        </select>
                                        <div class="invalid-feedback">Lütfen bir tür seçin.</div>
                                    </div>
                                    
                                    <div class='mb-4'>
                                        <label class="form-label required">
                                            <i class="fas fa-trademark me-1"></i>Marka
                                        </label>
                                        <input type='text' name='brand' class='form-control' placeholder='Marka adını yazın (Ör: Apple, Dell, HP)' required list="brand-suggestions">
                                        <datalist id="brand-suggestions">
                                            <?php foreach($brands as $b): ?>
                                                <option value="<?php echo htmlspecialchars($b['name']); ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                        <div class="invalid-feedback">Marka adı gerekli.</div>
                                        <div class="form-text">Var olan markalardan seçebilir veya yeni marka ekleyebilirsiniz.</div>
                                    </div>
                                    
                                    <div class='mb-4'>
                                        <label class="form-label">
                                            <i class="fas fa-cube me-1"></i>Model
                                        </label>
                                        <input type='text' name='model_name' class='form-control' placeholder='Model adını yazın (Ör: iPhone 13, ThinkPad X1)'>
                                        <div class="form-text">Model adını manuel olarak yazabilirsiniz.</div>
                                    </div>
                                </div>
                                
                                <!-- Sağ Kolon - Birim ve Detay Bilgiler -->
                                <div class="col-md-6">
                                    <div class="section-header mb-4">
                                        <h6><i class="fas fa-cogs me-2"></i>Birim ve Detay Bilgileri</h6>
                                    </div>
                                    
                                    <div class='mb-4'>
                                        <label class="form-label required">
                                            <i class="fas fa-balance-scale me-1"></i>Birim
                                        </label>
                                        <select name='unit' class='form-select' required>
                                            <option value=''>Birim seçiniz...</option>
                                            <?php foreach($units as $u){echo "<option value='{$u['id']}'>{$u['name']}</option>";}?>
                                        </select>
                                        <div class="invalid-feedback">Lütfen bir birim seçin.</div>
                                    </div>
                                    
                                    <div class='mb-4'>
                                        <label class="form-label">
                                            <i class="fas fa-ruler me-1"></i>Boyut/Özellik
                                        </label>
                                        <input type='text' name='size' class='form-control' placeholder='Ör: 24", 120x80cm, 500GB'>
                                        <div class="form-text">Demirbaşın fiziksel boyutu veya teknik özelliği.</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Açıklama - Tam Genişlik -->
                            <div class="row">
                                <div class="col-12">
                                    <div class="section-header mb-4">
                                        <h6><i class="fas fa-comment-alt me-2"></i>Açıklama</h6>
                                    </div>
                                    
                                    <div class='mb-4'>
                                        <label class="form-label">
                                            <i class="fas fa-comment-alt me-1"></i>Açıklama
                                        </label>
                                        <textarea name='description' class='form-control' rows="3" placeholder='Demirbaş hakkında detaylı bilgi, kullanım alanı, konumu vs.'></textarea>
                                        <div class="form-text">Demirbaş hakkında ek bilgiler ekleyebilirsiniz.</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Butonlar -->
                            <div class="d-flex gap-3 justify-content-center mt-5">
                                <button type='submit' class='btn btn-primary btn-lg px-4'>
                                    <i class="fas fa-save me-2"></i>Kaydet
                                </button>
                                <a href='dashboard.php' class='btn btn-secondary btn-lg px-4'>
                                    <i class="fas fa-times me-2"></i>İptal
                                </a>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Auto-complete için brand suggestions
        document.addEventListener('DOMContentLoaded', function() {
            const brandInput = document.querySelector('input[name="brand"]');
            if (brandInput) {
                brandInput.addEventListener('input', function() {
                    this.style.borderColor = this.value ? 'var(--inonu-blue)' : '';
                });
            }
        });
    </script>
</body>
</html>
