<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<script>
(function () {
    const STORAGE_KEY = 'kwiz_theme';
    const root = document.documentElement;

    function getPreferredTheme() {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'dark' || saved === 'light') {
            return saved;
        }
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark'
            : 'light';
    }

    function applyTheme(theme) {
        if (theme === 'dark') {
            root.setAttribute('data-theme', 'dark');
        } else {
            root.removeAttribute('data-theme');
        }
        localStorage.setItem(STORAGE_KEY, theme);

        const btn = document.getElementById('btn-dark-mode');
        if (btn) {
            const isDark = theme === 'dark';
            btn.setAttribute('aria-pressed', String(isDark));
            btn.textContent = isDark ? '☀️ Mode clair' : '🌙 Mode sombre';
            btn.title = isDark ? 'Passer en mode clair' : 'Passer en mode sombre';
        }
    }

    // Applique immédiatement le thème pour limiter le scintillement au chargement
    applyTheme(getPreferredTheme());

    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('btn-dark-mode');
        if (!btn) return;

        applyTheme(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

        btn.addEventListener('click', () => {
            const current = root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        });
    });

      
})();
</script>

<header class="main-header">
    <a href="<?= $_SESSION['dashboard'] ?>" class="logo">KWIZ</a>

    <div class="header-actions">
        <button
            type="button"
            id="btn-dark-mode"
            class="btn-theme-toggle"
            aria-pressed="false"
            title="Passer en mode sombre"
        >
            🌙 Mode sombre
        </button>

        <div class="header-actions">
            <a href="profil.php" class="btn-profil">Profil</a>
            <button type="button"class="logout-btn" onclick="deconnexion()">Déconnexion</button>
        </div>
    </div>
</header>

<script>
    async function deconnexion(){

        try {
            const response = await fetch('../api/deconnexion.php', {
                method : 'POST'
            });

            const result = await response.json();
            

            if(result.success){
                window.location.href = result.redirect;
            }
            
        } catch (error) {
            console.error('Erreur réseau:', error);
        }
    }
</script>