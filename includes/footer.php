</main>
</div>

<script>
function updateThemeButton(theme) {
    const icon = document.getElementById('themeIcon');
    const label = document.getElementById('themeLabel');
    if (!icon || !label) return;
    if (theme === 'light') {
        icon.textContent = '🌙';
        label.textContent = 'Mode Sombre';
    } else {
        icon.textContent = '☀️';
        label.textContent = 'Mode Clair';
    }
}

function toggleStolasTheme() {
    const current = document.documentElement.getAttribute('data-theme') || 'dark';
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('stolas_ui_theme', next);
    updateThemeButton(next);
}

document.addEventListener('DOMContentLoaded', function() {
    updateThemeButton(document.documentElement.getAttribute('data-theme') || 'dark');
});

document.addEventListener('click', function(e) {
    const menu = document.querySelector('.profile-menu');
    const dropdown = document.getElementById('profileDropdown');
    if (menu && dropdown && !menu.contains(e.target)) {
        dropdown.classList.remove('open');
    }
});
</script>
</body>
</html>