<?php
require_once 'config.php';
require_once 'includes/security.php';
security_session_bootstrap();
security_headers();

// Zaten giriş yapmış kullanıcıyı dashboard'a yönlendir
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate()) {
        http_response_code(400);
        $error = 'Güvenlik doğrulaması başarısız (CSRF). Lütfen tekrar deneyin.';
    } else {
    // Basit brute-force koruması: 5 başarısız denemede 2 dakika kilit
    $now = time();
    $attempts = $_SESSION['login_attempts'] ?? 0;
    $lockUntil = $_SESSION['login_lock_until'] ?? 0;
    if ($lockUntil && $now < $lockUntil) {
        $wait = $lockUntil - $now;
        $error = 'Çok sayıda hatalı deneme tespit edildi. Lütfen ' . $wait . ' saniye sonra tekrar deneyin.';
    } else {
        if ($now >= ($lockUntil ?: 0)) { $_SESSION['login_lock_until'] = 0; $_SESSION['login_attempts'] = 0; $attempts = 0; }
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if ($username && $password) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
                // başarılı girişte sayaç sıfırla
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_lock_until'] = 0;
            header('Location: dashboard.php');
            exit;
        } else {
                $_SESSION['login_attempts'] = $attempts + 1;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['login_lock_until'] = $now + 120; // 2 dk
                }
                $error = 'Kullanıcı adı veya parola hatalı!';
        }
    } else {
        $error = 'Lütfen tüm alanları doldurun!';
    }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İnönü Üniversitesi - Demirbaş Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="css/loading-animations.css" rel="stylesheet">
    <link href="css/toast-notifications.css" rel="stylesheet">
    <link href="css/dark-mode.css" rel="stylesheet">
    <link href="css/corporate.css?v=<?= time() ?>" rel="stylesheet">
    <style>
        /* İNÖNÜ ÜNİVERSİTESİ LOGIN TASARIMI */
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
            background: linear-gradient(135deg, 
                #f0f9ff 0%, 
                #e0f2fe 25%, 
                #f8fafc 50%, 
                #f1f5f9 75%, 
                #f0f9ff 100%) !important;
            min-height: 100vh !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 2rem !important;
            position: relative !important;
        }

        body::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            background: 
                radial-gradient(circle at 20% 20%, rgba(30, 58, 138, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(59, 130, 246, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 40% 60%, rgba(245, 158, 11, 0.05) 0%, transparent 50%) !important;
            pointer-events: none !important;
        }

        .login-card {
            background: var(--inonu-white) !important;
            border-radius: 20px !important;
            box-shadow: 
                0 25px 60px rgba(30, 58, 138, 0.12),
                0 10px 30px rgba(0, 0, 0, 0.08),
                0 0 0 1px rgba(30, 58, 138, 0.05) !important;
            overflow: hidden !important;
            width: 420px !important;
            max-width: 95vw !important;
            backdrop-filter: blur(10px) !important;
            position: relative !important;
            z-index: 1 !important;
        }

        .login-header {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            color: white !important;
            padding: 3rem 2rem 2.5rem !important;
            text-align: center !important;
            position: relative !important;
            overflow: hidden !important;
        }

        .login-header::before {
            content: '' !important;
            position: absolute !important;
            top: -50% !important;
            right: -20% !important;
            width: 200px !important;
            height: 200px !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border-radius: 50% !important;
            transform: rotate(45deg) !important;
        }

        .login-header::after {
            content: '' !important;
            position: absolute !important;
            bottom: -30% !important;
            left: -10% !important;
            width: 150px !important;
            height: 150px !important;
            background: rgba(245, 158, 11, 0.2) !important;
            border-radius: 50% !important;
        }

        .login-header h4 {
            font-family: 'Inter', sans-serif !important;
            font-size: 1.75rem !important;
            font-weight: 800 !important;
            margin: 1rem 0 0.5rem 0 !important;
            position: relative !important;
            z-index: 2 !important;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1) !important;
        }

        .login-header p {
            font-family: 'Inter', sans-serif !important;
            font-size: 1rem !important;
            opacity: 0.9 !important;
            margin: 0 !important;
            position: relative !important;
            z-index: 2 !important;
        }

        .login-body {
            padding: 2.5rem !important;
        }

        .form-label {
            font-family: 'Inter', sans-serif !important;
            font-weight: 600 !important;
            color: var(--inonu-text) !important;
            margin-bottom: 0.75rem !important;
            font-size: 0.95rem !important;
        }

        .form-control {
            border-radius: 12px !important;
            border: 2px solid var(--inonu-border) !important;
            padding: 0.875rem 1rem !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 1rem !important;
            transition: all 0.3s ease !important;
            background: var(--inonu-white) !important;
        }

        .form-control:focus {
            border-color: var(--inonu-blue) !important;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25) !important;
            outline: none !important;
        }

        .input-group .btn-toggle-pass {
            border-top-left-radius: 0 !important;
            border-bottom-left-radius: 0 !important;
            border-top-right-radius: 12px !important;
            border-bottom-right-radius: 12px !important;
            border: 2px solid var(--inonu-border) !important;
            border-left: none !important;
            color: var(--inonu-blue) !important;
            background: var(--inonu-white) !important;
            transition: all 0.3s ease !important;
        }

        .input-group .btn-toggle-pass:hover {
            background: var(--inonu-gray) !important;
            border-color: var(--inonu-blue) !important;
            color: var(--inonu-navy) !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
            border: none !important;
            border-radius: 12px !important;
            padding: 0.875rem 1.5rem !important;
            font-weight: 700 !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 1rem !important;
            transition: all 0.3s ease !important;
            position: relative !important;
            overflow: hidden !important;
        }

        .btn-primary:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 10px 25px rgba(30, 58, 138, 0.3) !important;
        }

        .btn-primary:active {
            transform: translateY(0) !important;
        }

        .alert-danger {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%) !important;
            border: 1px solid #fca5a5 !important;
            color: #991b1b !important;
            border-radius: 12px !important;
            padding: 1rem !important;
            margin-bottom: 1.5rem !important;
            font-family: 'Inter', sans-serif !important;
        }

        .caps-warning { 
            display: none !important;
            color: var(--inonu-gold) !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 0.875rem !important;
        }
        
        .caps-warning.show { 
            display: block !important;
        }

        .logo {
            width: 90px !important;
            height: 90px !important;
            margin: 0 auto 1rem !important;
            border-radius: 50% !important;
            background: var(--inonu-white) !important;
            box-shadow: 
                0 10px 30px rgba(0, 0, 0, 0.15),
                0 0 0 3px rgba(255, 255, 255, 0.2) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            border: 3px solid rgba(255, 255, 255, 0.3) !important;
            position: relative !important;
            z-index: 2 !important;
        }

        .logo img { 
            width: 76px !important;
            height: 76px !important;
            object-fit: contain !important;
            display: block !important;
        }

        .text-center.p-3.bg-light {
            background: var(--inonu-gray) !important;
            padding: 1.5rem !important;
        }

        .text-muted {
            color: #6b7280 !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 0.875rem !important;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .login-card {
                width: 100% !important;
                margin: 1rem !important;
            }
            
            .login-header {
                padding: 2rem 1.5rem !important;
            }
            
            .login-body {
                padding: 2rem 1.5rem !important;
            }
            
            .logo {
                width: 80px !important;
                height: 80px !important;
            }
            
            .logo img {
                width: 66px !important;
                height: 66px !important;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <div class="logo">
                <img id="uniLogo" src="img/inonu-logo.png?v=<?= time() ?>" alt="İnönü Üniversitesi">
            </div>
            <h4>İnönü Üniversitesi</h4>
            <p class="mb-0">Demirbaş Kontrol Sistemi</p>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-user me-2"></i>Kullanıcı Adı
                    </label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">
                        <i class="fas fa-lock me-2"></i>Parola
                    </label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control" required aria-describedby="capsWarning">
                        <button type="button" class="btn btn-outline-secondary btn-toggle-pass" id="togglePassword" aria-label="Şifreyi göster/gizle">
                            <i class="fas fa-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                    <small id="capsWarning" class="caps-warning text-warning mt-1">
                        <i class="fas fa-exclamation-triangle me-1"></i>Caps Lock açık olabilir
                    </small>
                </div>
                
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-sign-in-alt me-2"></i>Giriş Yap
                </button>
            </form>
        </div>
        
        <div class="text-center p-3 bg-light">
            <small class="text-muted">© 2025 İnönü Üniversitesi - Mert ÖNAL tarafından geliştirildi</small>
        </div>
    </div>

    <script src="js/loading-manager.js"></script>
    <script src="js/toast-manager.js"></script>
    <script src="js/dark-mode.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loginManager = new LoadingManager();
            const loginForm = document.querySelector('form');
            const submitBtn = document.querySelector('button[type="submit"]');
            const pwd = document.getElementById('password');
            const toggle = document.getElementById('togglePassword');
            const toggleIcon = document.getElementById('togglePasswordIcon');
            const caps = document.getElementById('capsWarning');
            const logoImg = document.getElementById('uniLogo');
            // Show/Hide password
            if (toggle && pwd) {
                toggle.addEventListener('click', function() {
                    const isText = pwd.type === 'text';
                    pwd.type = isText ? 'password' : 'text';
                    if (toggleIcon) {
                        toggleIcon.className = isText ? 'fas fa-eye' : 'fas fa-eye-slash';
                    }
                });
            }
            // Caps Lock detection
            function updateCaps(e) {
                try {
                    const on = e.getModifierState && e.getModifierState('CapsLock');
                    if (caps) caps.classList.toggle('show', !!on);
                } catch(_) {}
            }
            if (pwd) {
                ['keydown','keyup'].forEach(evt => pwd.addEventListener(evt, updateCaps));
                pwd.addEventListener('focus', (e)=>{ updateCaps(e); });
                pwd.addEventListener('blur', ()=>{ if (caps) caps.classList.remove('show'); });
            }
            
            // Hata mesajı varsa toast olarak göster
            <?php if ($error): ?>
                toastManager.error('<?php echo addslashes($error); ?>', 'Giriş Hatası');
            <?php endif; ?>
            
            if (loginForm) {
                loginForm.addEventListener('submit', function() {
                    loginManager.showButtonLoading(submitBtn, 'Giriş yapılıyor...');
                    toastManager.info('Giriş bilgileri kontrol ediliyor...', 'Lütfen Bekleyin');
                    
                    // 2 saniye sonra normal haline dönsün (hata durumunda)
                    setTimeout(() => {
                        if (!document.hidden) {
                            loginManager.hideButtonLoading(submitBtn, '<i class="fas fa-sign-in-alt"></i> Giriş Yap');
                        }
                    }, 2000);
                });
            }

            // Logo yüklenemezse metin tabanlı yedek göster
            try {
                const ensureLogo = () => {
                    if (!logoImg || !logoImg.complete || !logoImg.naturalWidth) {
                        const logoBox = document.querySelector('.logo');
                        if (logoBox) {
                            logoBox.innerHTML = '<span style="font-weight:700;color:'+getComputedStyle(document.body).getPropertyValue('--brand-primary')+';font-size:22px;">İÜ</span>';
                        }
                    }
                };
                if (logoImg) {
                    if (!logoImg.complete) logoImg.addEventListener('load', ensureLogo);
                    logoImg.addEventListener('error', ensureLogo);
                }
                setTimeout(ensureLogo, 200);
            } catch(_) {}
        });
    </script>
</body>
</html>
