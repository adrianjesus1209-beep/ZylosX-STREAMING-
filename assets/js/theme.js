document.addEventListener('DOMContentLoaded', () => {
    let currentTheme = localStorage.getItem('theme') || 'dark';

    // Global setTheme function for the dropdown
    window.setTheme = function (themeId) {
        currentTheme = themeId;
        document.documentElement.setAttribute('data-theme', themeId);
        localStorage.setItem('theme', themeId);
        updateUI(themeId);

        // Close dropdown or overlay after selection
        const container = document.querySelector('.theme-dropdown-container');
        if (container) container.classList.remove('active');

        if (typeof toggleOverlay === 'function') {
            const overlay = document.getElementById('theme-overlay');
            if (overlay && overlay.style.display === 'flex') {
                toggleOverlay('theme-overlay');
            }
        }

        // Update active class in overlay grid if it's open
        document.querySelectorAll('.theme-grid-item').forEach(item => {
            item.classList.toggle('active', item.getAttribute('onclick').includes(`'${themeId}'`));
        });
    };

    // Initial setup
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateUI(currentTheme);

    function updateUI(theme) {
        // Update Logo
        const logos = document.querySelectorAll('.main-logo');
        const isAdmin = window.location.pathname.includes('/admin/');
        const logoPath = isAdmin ? '../logos/' : 'logos/';
        let logoFile = 'Logo_modo_oscuro.avif'; // Default

        if (theme === 'light') logoFile = 'Logo_modo_claro.avif';
        else if (theme === 'cyber') logoFile = 'Logo_modo_cyber.avif';
        else if (theme === 'orange' || theme === 'naranja') logoFile = 'Logo_modo_naranja.avif';
        else if (theme === 'red' || theme === 'rojo') logoFile = 'Logo_modo_rojo.avif';
        else if (theme === 'green' || theme === 'verde') logoFile = 'Logo_modo_verde.avif';
        else if (theme === 'violet' || theme === 'violeta') logoFile = 'Logo_modo_violeta.avif';
        else if (theme === 'bw') logoFile = 'Logo_modo_oscuro.avif'; // Use default dark logo for BW
        else logoFile = 'Logo_modo_oscuro.avif';

        logos.forEach(img => {
            img.src = logoPath + logoFile;
        });

        // Update Theme Button Icon (always palette)
        const themeIcon = document.querySelector('#theme-toggle i');
        if (themeIcon) {
            themeIcon.className = 'fas fa-palette';
        }

        // Highlight active option in dropdown
        document.querySelectorAll('.theme-option').forEach(opt => {
            opt.classList.toggle('active', opt.getAttribute('data-theme-id') === theme);
        });
    }
});
