
document.addEventListener('DOMContentLoaded', function () {
    const menuButton = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const mainContent = document.querySelector('.main-content');

    if (!menuButton || !sidebar || !overlay || !mainContent) {
        return;
    }

    menuButton.addEventListener('click', function () {
        if (window.innerWidth <= 900) {
            // Tampilan tablet dan HP
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        } else {
            // Tampilan laptop dan desktop
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        }
    });

    overlay.addEventListener('click', function () {
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
    });
});
