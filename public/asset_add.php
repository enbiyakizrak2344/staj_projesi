<?php
require_once 'auth.php';
require_once 'config.php';

// Tür, marka, birim dropdownları için veriler
$types = $pdo->query('SELECT * FROM asset_types')->fetchAll();
$brands = $pdo->query('SELECT * FROM brands')->fetchAll();
$units = $pdo->query('SELECT * FROM units')->fetchAll();
$error = '';
$success_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        
        $success_message = "✅ Demirbaş başarıyla kaydedildi! Marka: $brand_name" . ($model_name ? ", Model: $model_name" : "");
        // Form alanlarını temizle
        $_POST = [];
    } else {
        $error = 'Zorunlu alanları doldurun!';
    }
}
?>
<!DOCTYPE html>
<html lang='tr'>
<head>
    <meta charset='UTF-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Demirbaş Ekle - İnönü Üniversitesi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="css/theme-system.css?v=<?= time() ?>" rel="stylesheet">
    <link href="css/inonu-font.css?v=<?= time() ?>" rel="stylesheet">
    <link href="css/corporate.css?v=<?= time() ?>" rel="stylesheet">
    <link href="css/dark-mode.css" rel="stylesheet">
    <style>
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
            min-height: 100vh; 
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
            background: var(--inonu-gray) !important;
            color: var(--inonu-text) !important;
        }

        /* İnönü Üniversitesi Header */
        .inonu-header {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            color: white !important;
            border-radius: 16px !important;
            padding: 2rem !important;
            margin-bottom: 2rem !important;
            text-align: center !important;
            box-shadow: 0 8px 32px rgba(30, 58, 138, 0.2) !important;
            position: relative !important;
            overflow: hidden !important;
        }

        .inonu-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"><g fill="none" fill-rule="evenodd"><g fill="%23ffffff" fill-opacity="0.05"><circle cx="30" cy="30" r="10"/></g></svg>') repeat;
            z-index: 1;
        }

        .inonu-header .content {
            position: relative;
            z-index: 2;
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
        }

        /* Modern Card Design */
        .modern-card {
            background: var(--inonu-white) !important;
            border-radius: 20px !important;
            box-shadow: 0 4px 20px rgba(30, 58, 138, 0.1) !important;
            border: 1px solid var(--inonu-border) !important;
            overflow: hidden !important;
            transition: all 0.3s ease !important;
        }

        .modern-card:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 8px 32px rgba(30, 58, 138, 0.15) !important;
        }

        .card-header {
            background: transparent !important;
            border-bottom: 2px solid var(--inonu-border) !important;
            padding: 1.5rem 2rem 1rem !important;
        }

        .card-header h5 {
            color: var(--inonu-navy) !important;
            font-size: 1.3rem !important;
            font-weight: 700 !important;
            margin: 0 !important;
        }

        .card-body {
            padding: 2rem !important;
        }

        /* Form Elements */
        .form-control, .form-select {
            border: 2px solid var(--inonu-border) !important;
            border-radius: 12px !important;
            padding: 0.875rem 1rem !important;
            font-size: 0.95rem !important;
            transition: all 0.3s ease !important;
            font-family: 'Inter', sans-serif !important;
            background: var(--inonu-white) !important;
            color: var(--inonu-text) !important;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--inonu-blue) !important;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25) !important;
            transform: translateY(-1px) !important;
        }

        .form-label {
            font-family: 'Inter', sans-serif !important;
            font-weight: 600 !important;
            color: var(--inonu-text) !important;
            margin-bottom: 0.5rem !important;
            font-size: 0.95rem !important;
        }

        .form-label.required::after {
            content: ' *';
            color: #ef4444;
            font-weight: 700;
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
        .btn-primary {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            border: none !important;
            border-radius: 12px !important;
            padding: 0.875rem 2rem !important;
            font-weight: 600 !important;
            font-size: 1rem !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 4px 12px rgba(30, 58, 138, 0.2) !important;
        }

        .btn-primary:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.3) !important;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%) !important;
            border: none !important;
            border-radius: 12px !important;
            padding: 0.875rem 2rem !important;
            font-weight: 600 !important;
            transition: all 0.3s ease !important;
        }

        .btn-secondary:hover {
            transform: translateY(-2px) !important;
        }

        /* Alert Messages */
        .alert {
            border-radius: 12px !important;
            border: none !important;
            padding: 1rem 1.5rem !important;
            margin-bottom: 1.5rem !important;
            font-weight: 500 !important;
        }

        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
            color: white !important;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3) !important;
        }

        .alert-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
            color: white !important;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3) !important;
        }

        /* Form Text Helper */
        .form-text {
            color: #6b7280 !important;
            font-size: 0.875rem !important;
            margin-top: 0.25rem !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .inonu-header {
                padding: 1.5rem !important;
                margin-bottom: 1.5rem !important;
            }

            .inonu-header h2 {
                font-size: 1.5rem !important;
            }

            .card-body {
                padding: 1.5rem !important;
            }

            .btn-primary, .btn-secondary {
                padding: 0.75rem 1.5rem !important;
                font-size: 0.9rem !important;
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
            <div class="container-fluid py-4">
                <!-- İnönü Üniversitesi Header -->
                <div class="inonu-header">
                    <div class="content">
                        <h2><i class="fas fa-plus-circle me-2"></i>Yeni Demirbaş Ekleme</h2>
                        <p>İnönü Üniversitesi Demirbaş Yönetim Sistemi</p>
                    </div>
                </div>

                <!-- Alert Messages -->
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Form Card -->
                <div class="modern-card">
                    <div class="card-header">
                        <h5><i class="fas fa-plus-circle me-2"></i>Demirbaş Bilgileri</h5>
                    </div>
                    <div class="card-body">
                        <form id="asset-form" method="post" class="needs-validation" novalidate>
                            
                            <div class="row">
                                <!-- Sol Kolon -->
                                <div class="col-md-6">
                                    <div class="section-header">
                                        <h6><i class="fas fa-info-circle me-2"></i>Temel Bilgiler</h6>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label required">
                                            <i class="fas fa-tags me-2"></i>Demirbaş Türü
                                        </label>
                                        <select name="type" class="form-select" required>
                                            <option value="">Tür seçiniz...</option>
                                            <?php foreach($types as $t): ?>
                                                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Lütfen bir tür seçin.</div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label required">
                                            <i class="fas fa-trademark me-2"></i>Marka
                                        </label>
                                        <input type="text" name="brand" class="form-control" 
                                               placeholder="Marka adını yazın (Ör: Apple, Dell, HP)" 
                                               required list="brand-suggestions">
                                        <datalist id="brand-suggestions">
                                            <?php foreach($brands as $b): ?>
                                                <option value="<?= htmlspecialchars($b['name']) ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                        <div class="form-text">Mevcut markalardan seçebilir veya yeni marka ekleyebilirsiniz</div>
                                        <div class="invalid-feedback">Lütfen bir marka adı girin.</div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label">
                                            <i class="fas fa-cube me-2"></i>Model
                                        </label>
                                        <input type="text" name="model_name" class="form-control" 
                                               placeholder="Model adını yazın (Ör: iPhone 13, ThinkPad X1)">
                                        <div class="form-text">Model adını manuel olarak yazabilirsiniz</div>
                                    </div>
                                </div>
                                
                                <!-- Sağ Kolon -->
                                <div class="col-md-6">
                                    <div class="section-header">
                                        <h6><i class="fas fa-cogs me-2"></i>Detay Bilgileri</h6>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label required">
                                            <i class="fas fa-balance-scale me-2"></i>Birim
                                        </label>
                                        <select name="unit" class="form-select" required>
                                            <option value="">Birim seçiniz...</option>
                                            <?php foreach($units as $u): ?>
                                                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Lütfen bir birim seçin.</div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label">
                                            <i class="fas fa-ruler me-2"></i>Boyut/Özellik
                                        </label>
                                        <input type="text" name="size" class="form-control" 
                                               placeholder="Ör: 24&quot;, 120x80cm, 500GB">
                                        <div class="form-text">Demirbaşın fiziksel boyutu veya teknik özelliği</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Açıklama - Tam Genişlik -->
                            <div class="row">
                                <div class="col-12">
                                    <div class="mb-4">
                                        <label class="form-label">
                                            <i class="fas fa-comment-alt me-2"></i>Açıklama
                                        </label>
                                        <textarea name="description" class="form-control" rows="3"
                                                  placeholder="Demirbaş hakkında detaylı bilgi, kullanım alanı, konumu vs."></textarea>
                                        <div class="form-text">Demirbaş hakkında ek bilgiler ekleyebilirsiniz</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Butonları -->
                            <div class="d-flex gap-3 justify-content-center mt-5">
                                <button type="submit" class="btn btn-primary btn-lg px-5">
                                    <i class="fas fa-save me-2"></i>Kaydet
                                </button>
                                <a href="assets_list.php" class="btn btn-secondary btn-lg px-4">
                                    <i class="fas fa-list me-2"></i>Listeye Dön
                                </a>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dark-mode.js?v=<?= time() ?>"></script>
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
                        } else {
                            // Loading state için submit butonunu güncelle
                            const submitBtn = form.querySelector('button[type="submit"]');
                            if (submitBtn) {
                                submitBtn.disabled = true;
                                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Kaydediliyor...';
                            }
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Load saved theme
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        });
    </script>
</body>
</html>
