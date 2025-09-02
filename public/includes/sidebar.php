<?php
// Basit, çalışan sidebar
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="sidebar-header p-3 text-center">
        <img src="<?php echo (strpos($_SERVER['PHP_SELF'], 'admin_tabs') !== false) ? '../img/inonu-logo.png' : 'img/inonu-logo.png'; ?>" 
             alt="İnönü Üniversitesi" class="logo-image">
        <h5 class="text-white sidebar-title">Demirbaş Sistemi</h5>
    </div>

    <div class="user-card p-3 mx-3 mb-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
        <div class="d-flex align-items-center">
            <div class="user-avatar me-3" style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-user text-white"></i>
            </div>
            <div class="user-info">
                <div class="text-white fw-bold" style="font-size: 0.9rem;"><?php echo htmlspecialchars($user['full_name'] ?? 'Kullanıcı'); ?></div>
                <div class="text-light" style="font-size: 0.8rem;"><?php echo htmlspecialchars($user['role'] ?? 'Kullanıcı'); ?></div>
            </div>
        </div>
    </div>

    <ul class="nav flex-column px-2" style="margin-bottom: 120px !important; padding-bottom: 1rem !important;">
        <li class="nav-item">
            <a class="nav-link text-white d-flex align-items-center p-3 mb-1 <?php echo ($current_page == 'dashboard.php') ? 'active-nav' : ''; ?>" 
               href="<?php echo (strpos($_SERVER['PHP_SELF'], 'admin_tabs') !== false) ? '../dashboard.php' : 'dashboard.php'; ?>"
               style="border-radius: 8px;">
                <i class="fas fa-tachometer-alt me-3"></i>
                <span>Ana Sayfa</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white d-flex align-items-center p-3 mb-1 <?php echo ($current_page == 'assets_list.php') ? 'active-nav' : ''; ?>" 
               href="<?php echo (strpos($_SERVER['PHP_SELF'], 'admin_tabs') !== false) ? '../assets_list.php' : 'assets_list.php'; ?>"
               style="border-radius: 8px;">
                <i class="fas fa-list me-3"></i>
                <span>Demirbaş Listesi</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white d-flex align-items-center p-3 mb-1 <?php echo ($current_page == 'asset_add.php') ? 'active-nav' : ''; ?>" 
               href="<?php echo (strpos($_SERVER['PHP_SELF'], 'admin_tabs') !== false) ? '../asset_add.php' : 'asset_add.php'; ?>"
               style="border-radius: 8px;">
                <i class="fas fa-plus-circle me-3"></i>
                <span>Yeni Kayıt Ekle</span>
            </a>
        </li>
        
        <?php if (isset($user) && $user['role'] === 'admin'): ?>
        <li class="nav-item">
            <a class="nav-link text-white d-flex align-items-center p-3 mb-1 <?php echo ($current_page == 'admin_panel.php') ? 'active-nav' : ''; ?>" 
               href="<?php echo (strpos($_SERVER['PHP_SELF'], 'admin_tabs') !== false) ? '../admin_panel.php' : 'admin_panel.php'; ?>"
               style="border-radius: 8px;">
                <i class="fas fa-cog me-3"></i>
                <span>Yönetici Paneli</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-white d-flex align-items-center p-3 mb-1 <?php echo ($current_page == 'logs.php') ? 'active-nav' : ''; ?>" 
               href="<?php echo (strpos($_SERVER['PHP_SELF'], 'admin_tabs') !== false) ? '../logs.php' : 'logs.php'; ?>"
               style="border-radius: 8px;">
                <i class="fas fa-history me-3"></i>
                <span>İşlem Logları</span>
            </a>
        </li>
        <?php endif; ?>
        
        <li class="nav-item mt-auto">
            <a class="nav-link text-white d-flex align-items-center p-3 mb-1" 
               href="<?php echo (strpos($_SERVER['PHP_SELF'], 'admin_tabs') !== false) ? '../logout.php' : 'logout.php'; ?>"
               style="border-radius: 8px;">
                <i class="fas fa-sign-out-alt me-3"></i>
                <span>Çıkış Yap</span>
            </a>
        </li>
    </ul>
    
    <!-- Copyright Bar - Her zaman görünür -->
    <div class="sidebar-footer">
        <div class="copyright-text">
            <div class="year-line">© 2025</div>
            <div class="university-line">
                <a href="https://www.inonu.edu.tr" target="_blank" class="university-link">
                    İnönü Üniversitesi
                </a>
            </div>
            <div class="developer-line">
                <span class="developed-by">Mert ÖNAL tarafından geliştirildi</span>
            </div>
        </div>
    </div>
</div>

<style>
/* İNÖNÜ ÜNİVERSİTESİ SIDEBAR TASARIMI */
:root {
    --inonu-navy: #1e3a8a;
    --inonu-blue: #3b82f6;
    --inonu-gold: #f59e0b;
    --inonu-gray: #f8fafc;
    --inonu-white: #ffffff;
    --inonu-text: #1f2937;
    --inonu-border: #e5e7eb;
}

.sidebar {
    height: 100vh !important;
    background: linear-gradient(180deg, var(--inonu-navy) 0%, var(--inonu-blue) 100%) !important;
    width: 280px !important;
    position: fixed !important;
    left: 0 !important;
    top: 0 !important;
    z-index: 1000 !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    box-shadow: 
        4px 0 20px rgba(30, 58, 138, 0.15),
        0 0 0 1px rgba(30, 58, 138, 0.1) !important;
    display: block !important;
    visibility: visible !important;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
    padding-bottom: 200px !important;
}

.sidebar::before {
    content: '' !important;
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    background: 
        radial-gradient(circle at 80% 20%, rgba(245, 158, 11, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 20% 80%, rgba(59, 130, 246, 0.1) 0%, transparent 50%) !important;
    pointer-events: none !important;
}

.sidebar-header {
    padding: 1.5rem 1rem !important;
    text-align: center !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15) !important;
    background: rgba(255, 255, 255, 0.08) !important;
    min-height: 140px !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    position: relative !important;
    z-index: 2 !important;
}

.sidebar-header::after {
    content: '' !important;
    position: absolute !important;
    bottom: -1px !important;
    left: 50% !important;
    transform: translateX(-50%) !important;
    width: 60px !important;
    height: 3px !important;
    background: linear-gradient(90deg, var(--inonu-gold) 0%, #fbbf24 100%) !important;
    border-radius: 2px !important;
}

.logo-image {
    width: 90px !important;
    height: 90px !important;
    margin-bottom: 0.75rem !important;
    display: block !important;
    margin-left: auto !important;
    margin-right: auto !important;
    visibility: visible !important;
    opacity: 1 !important;
    object-fit: contain !important;
    border-radius: 18px !important;
    background: rgba(255, 255, 255, 0.95) !important;
    padding: 12px !important;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
    box-shadow: 
        0 6px 20px rgba(0, 0, 0, 0.12),
        0 0 0 2px rgba(255, 255, 255, 0.2),
        inset 0 1px 3px rgba(255, 255, 255, 0.3) !important;
    border: 2px solid rgba(255, 255, 255, 0.3) !important;
}

.logo-image:hover {
    transform: scale(1.08) rotate(2deg) !important;
    background: rgba(255, 255, 255, 1) !important;
    box-shadow: 
        0 15px 40px rgba(0, 0, 0, 0.25),
        0 0 0 4px rgba(245, 158, 11, 0.3),
        inset 0 1px 3px rgba(255, 255, 255, 0.5) !important;
    border-color: rgba(245, 158, 11, 0.5) !important;
}

.sidebar-title {
    color: #ffffff !important;
    font-size: 1.15rem !important;
    font-weight: 700 !important;
    margin: 0 !important;
    display: block !important;
    font-family: 'Inter', sans-serif !important;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2) !important;
    letter-spacing: -0.01em !important;
    line-height: 1.2 !important;
}

.user-card {
    margin: 1rem !important;
    background: rgba(255, 255, 255, 0.12) !important;
    border-radius: 12px !important;
    padding: 1rem !important;
    border: 1px solid rgba(255, 255, 255, 0.15) !important;
    backdrop-filter: blur(10px) !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    z-index: 2 !important;
}

.user-card:hover {
    background: rgba(255, 255, 255, 0.18) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
}

.user-avatar {
    width: 48px !important;
    height: 48px !important;
    background: linear-gradient(135deg, var(--inonu-gold) 0%, #fbbf24 100%) !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin-right: 0.75rem !important;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3) !important;
}

.user-avatar i {
    font-size: 1.3rem !important;
    color: var(--inonu-navy) !important;
    font-weight: 900 !important;
}

.user-info .text-white {
    font-size: 1rem !important;
    font-weight: 700 !important;
    margin-bottom: 0.25rem !important;
    color: #ffffff !important;
}

.user-info .text-light {
    font-size: 0.875rem !important;
    color: rgba(255, 255, 255, 0.8) !important;
    font-weight: 500 !important;
}

.nav {
    padding: 0 1rem !important;
    position: relative !important;
    z-index: 3 !important;
}

.nav-link {
    color: rgba(255, 255, 255, 0.9) !important;
    padding: 1rem 1.25rem !important;
    margin-bottom: 0.5rem !important;
    border-radius: 12px !important;
    transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94) !important;
    font-weight: 600 !important;
    font-size: 0.95rem !important;
    border: 1px solid transparent !important;
    position: relative !important;
    overflow: hidden !important;
    z-index: 5 !important;
}

.nav-link::before {
    content: '' !important;
    position: absolute !important;
    top: 0 !important;
    left: -100% !important;
    width: 100% !important;
    height: 100% !important;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent) !important;
    transition: left 0.5s ease !important;
}

.nav-link:hover::before {
    left: 100% !important;
}

.nav-link:hover {
    background: rgba(255, 255, 255, 0.15) !important;
    color: #ffffff !important;
    transform: translateX(8px) !important;
    border-color: rgba(255, 255, 255, 0.2) !important;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1) !important;
}

.active-nav {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.9) 0%, rgba(251, 191, 36, 0.8) 100%) !important;
    color: var(--inonu-navy) !important;
    font-weight: 700 !important;
    box-shadow: 
        0 6px 20px rgba(245, 158, 11, 0.4),
        inset 0 1px 3px rgba(255, 255, 255, 0.3) !important;
    border-color: rgba(245, 158, 11, 0.3) !important;
    transform: translateX(4px) !important;
}

.active-nav:hover {
    background: linear-gradient(135deg, var(--inonu-gold) 0%, #fbbf24 100%) !important;
    transform: translateX(8px) !important;
    box-shadow: 
        0 8px 25px rgba(245, 158, 11, 0.5),
        inset 0 1px 3px rgba(255, 255, 255, 0.4) !important;
}

.nav-link i {
    font-size: 1.1rem !important;
    width: 22px !important;
    text-align: center !important;
    display: inline-block !important;
    margin-right: 0.875rem !important;
    transition: all 0.3s ease !important;
}

.nav-link:hover i {
    transform: scale(1.15) !important;
}

.active-nav i {
    color: var(--inonu-navy) !important;
    text-shadow: 0 1px 2px rgba(255, 255, 255, 0.3) !important;
}

.nav-link span {
    font-family: 'Inter', sans-serif !important;
    letter-spacing: -0.01em !important;
}

.active-nav span {
    color: var(--inonu-navy) !important;
    text-shadow: 0 1px 2px rgba(255, 255, 255, 0.2) !important;
}

.sidebar-footer {
    position: absolute !important;
    bottom: 0 !important;
    left: 0 !important;
    right: 0 !important;
    background: rgba(0, 0, 0, 0.35) !important;
    padding: 1.25rem 1rem !important;
    border-top: 2px solid rgba(245, 158, 11, 0.3) !important;
    backdrop-filter: blur(10px) !important;
    z-index: 1 !important;
    height: 120px !important;
}

.copyright-text {
    text-align: center !important;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
    font-size: 0.7rem !important;
    line-height: 1.3 !important;
    color: rgba(255, 255, 255, 0.9) !important;
}

.year-line {
    font-weight: 700 !important;
    color: rgba(255, 255, 255, 0.95) !important;
    margin-bottom: 0.25rem !important;
    font-size: 0.8rem !important;
}

.university-line {
    margin: 0.35rem 0 !important;
}

.university-link {
    color: var(--inonu-gold) !important;
    text-decoration: none !important;
    font-weight: 700 !important;
    transition: all 0.3s ease !important;
    border-radius: 6px !important;
    padding: 0.3rem 0.6rem !important;
    font-size: 0.85rem !important;
    display: inline-block !important;
}

.university-link:hover {
    color: #fbbf24 !important;
    background: rgba(245, 158, 11, 0.2) !important;
    text-decoration: none !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 3px 10px rgba(245, 158, 11, 0.4) !important;
}

.developer-line {
    margin-top: 0.35rem !important;
    font-size: 0.75rem !important;
    opacity: 0.8 !important;
    font-style: italic !important;
    color: rgba(255, 255, 255, 0.8) !important;
}

/* Main content layout */
.main-content {
    margin-left: 280px !important;
    padding: 2rem !important;
    width: calc(100% - 280px) !important;
    min-height: 100vh !important;
    background: var(--inonu-gray) !important;
    position: relative !important;
    z-index: 1 !important;
}

/* Responsive design */
@media (max-width: 768px) {
    .sidebar {
        width: 260px !important;
        transform: translateX(-100%) !important;
        transition: transform 0.3s ease !important;
    }
    
    .sidebar.show {
        transform: translateX(0) !important;
    }
    
    .main-content {
        margin-left: 0 !important;
        width: 100% !important;
    }
}

/* Font Awesome icons fix */
.fas, .fa-solid {
    font-family: 'Font Awesome 6 Free' !important;
    font-weight: 900 !important;
    display: inline-block !important;
}

/* Scrollbar styling */
.sidebar::-webkit-scrollbar {
    width: 6px !important;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.1) !important;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.3) !important;
    border-radius: 3px !important;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.5) !important;
}

/* Body and container adjustments */
body {
    margin: 0 !important;
    padding: 0 !important;
    overflow-x: hidden !important;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif !important;
}

.container, .container-fluid {
    padding-left: 1rem !important;
    padding-right: 1rem !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
}
</style>
