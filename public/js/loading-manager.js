// 🚀 LOADING MANAGER - Modern Loading Animations
class LoadingManager {
    constructor() {
        this.loadingStates = new Map();
    }
    
    // Buton loading durumu
    showButtonLoading(button, text = 'Yükleniyor...') {
        if (!button) return;
        
        const originalText = button.innerHTML;
        this.loadingStates.set(button, originalText);
        
        button.disabled = true;
        button.innerHTML = `
            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
            ${text}
        `;
    }
    
    hideButtonLoading(button, originalText = null) {
        if (!button) return;
        
        const storedText = this.loadingStates.get(button) || originalText;
        
        button.disabled = false;
        button.innerHTML = storedText || button.innerHTML;
        
        this.loadingStates.delete(button);
    }
    
    // Sayfa loading overlay
    showPageLoading(message = 'Yükleniyor...') {
        const overlay = document.createElement('div');
        overlay.id = 'page-loading-overlay';
        overlay.innerHTML = `
            <div class="loading-content">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-3">${message}</p>
            </div>
        `;
        
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            backdrop-filter: blur(5px);
        `;
        
        document.body.appendChild(overlay);
    }
    
    hidePageLoading() {
        const overlay = document.getElementById('page-loading-overlay');
        if (overlay) {
            overlay.remove();
        }
    }
}

// Global erişim
window.LoadingManager = LoadingManager;
