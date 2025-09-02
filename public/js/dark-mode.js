// 🌙 DARK MODE TOGGLE - Simple Theme System
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-bs-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-bs-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    
    // Update theme icon
    const themeIcon = document.getElementById('themeIcon');
    if (themeIcon) {
        themeIcon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
    
    // Update dashboard theme icon
    const dashboardIcon = document.getElementById('theme-icon');
    const dashboardText = document.getElementById('theme-text');
    if (dashboardIcon && dashboardText) {
        if (newTheme === 'dark') {
            dashboardIcon.className = 'fas fa-moon';
            dashboardText.textContent = 'Karanlık';
        } else {
            dashboardIcon.className = 'fas fa-sun';
            dashboardText.textContent = 'Aydınlık';
        }
    }
}

// Initialize theme on page load
document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', savedTheme);
    
    // Update icons based on current theme
    const themeIcon = document.getElementById('themeIcon');
    if (themeIcon) {
        themeIcon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
    
    const dashboardIcon = document.getElementById('theme-icon');
    const dashboardText = document.getElementById('theme-text');
    if (dashboardIcon && dashboardText) {
        if (savedTheme === 'dark') {
            dashboardIcon.className = 'fas fa-moon';
            dashboardText.textContent = 'Karanlık';
        } else {
            dashboardIcon.className = 'fas fa-sun';
            dashboardText.textContent = 'Aydınlık';
        }
    }
});
