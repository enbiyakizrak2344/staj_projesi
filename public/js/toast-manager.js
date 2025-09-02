// 🔔 TOAST MANAGER - Modern Notification System
class ToastManager {
    constructor() {
        this.container = this.createContainer();
        this.toastId = 0;
    }
    
    createContainer() {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                max-width: 350px;
            `;
            document.body.appendChild(container);
        }
        return container;
    }
    
    show(message, title = '', type = 'info', duration = 5000) {
        const toastId = ++this.toastId;
        const toast = document.createElement('div');
        toast.className = `toast-item toast-${type}`;
        toast.id = `toast-${toastId}`;
        
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-times-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        
        const colors = {
            success: '#28a745',
            error: '#dc3545',
            warning: '#ffc107',
            info: '#17a2b8'
        };
        
        toast.innerHTML = `
            <div class="toast-content">
                <div class="toast-icon">
                    <i class="fas ${icons[type]}"></i>
                </div>
                <div class="toast-text">
                    ${title ? `<div class="toast-title">${title}</div>` : ''}
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" onclick="toastManager.hide('${toastId}')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="toast-progress"></div>
        `;
        
        toast.style.cssText = `
            background: white;
            border-left: 4px solid ${colors[type]};
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 10px;
            padding: 15px;
            transform: translateX(100%);
            transition: all 0.3s ease;
            opacity: 0;
            position: relative;
            overflow: hidden;
        `;
        
        this.container.appendChild(toast);
        
        // Animasyon
        setTimeout(() => {
            toast.style.transform = 'translateX(0)';
            toast.style.opacity = '1';
        }, 10);
        
        // Progress bar
        if (duration > 0) {
            const progress = toast.querySelector('.toast-progress');
            progress.style.cssText = `
                position: absolute;
                bottom: 0;
                left: 0;
                height: 3px;
                background: ${colors[type]};
                width: 100%;
                animation: toast-progress ${duration}ms linear;
            `;
            
            setTimeout(() => this.hide(toastId), duration);
        }
        
        return toastId;
    }
    
    hide(toastId) {
        const toast = document.getElementById(`toast-${toastId}`);
        if (toast) {
            toast.style.transform = 'translateX(100%)';
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }
    }
    
    success(message, title = 'Başarılı') {
        return this.show(message, title, 'success');
    }
    
    error(message, title = 'Hata') {
        return this.show(message, title, 'error');
    }
    
    warning(message, title = 'Uyarı') {
        return this.show(message, title, 'warning');
    }
    
    info(message, title = 'Bilgi') {
        return this.show(message, title, 'info');
    }
}

// CSS ekle
const style = document.createElement('style');
style.textContent = `
    @keyframes toast-progress {
        from { width: 100%; }
        to { width: 0%; }
    }
    
    .toast-content {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .toast-icon {
        font-size: 18px;
        width: 24px;
        text-align: center;
    }
    
    .toast-text {
        flex: 1;
    }
    
    .toast-title {
        font-weight: 600;
        margin-bottom: 4px;
    }
    
    .toast-message {
        font-size: 14px;
        color: #666;
    }
    
    .toast-close {
        background: none;
        border: none;
        font-size: 12px;
        cursor: pointer;
        opacity: 0.5;
        transition: opacity 0.2s;
    }
    
    .toast-close:hover {
        opacity: 1;
    }
`;
document.head.appendChild(style);

// Global erişim
window.toastManager = new ToastManager();
