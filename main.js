document.addEventListener('DOMContentLoaded', function() {
    console.log('Сайт Учусь.РФ загружен');
    
    const containers = document.querySelectorAll('.auth-container, .welcome-card, .form-card, .applications-table');
    containers.forEach(container => {
        container.style.opacity = '0';
        container.style.transform = 'translateY(20px)';
        container.style.transition = 'all 0.5s ease';
        
        setTimeout(() => {
            container.style.opacity = '1';
            container.style.transform = 'translateY(0)';
        }, 100);
    });
    
});