<footer class="footer">
    <span>site by:</span>
    <a class="footer-brand" target="_blank" href="<?php echo e($arContactgegevens['url_developer']); ?>">
        <img src="img/hoorncode-Photoroom.png" alt="">
        <span><?php echo e($arContactgegevens['developer']); ?></span>
    </a>
</footer>
</div>
<script>
var themeToggle = document.getElementById('themeToggle');

function updateThemeButton() {
    // Knoptekst past zich aan het huidige thema aan.
    if (!themeToggle) {
        return;
    }

    themeToggle.textContent = document.documentElement.classList.contains('light-mode') ? 'Donker' : 'Licht';
}

if (themeToggle) {
    updateThemeButton();
    themeToggle.addEventListener('click', function () {
        // Keuze wordt opgeslagen, zodat het thema blijft staan na verversen.
        document.documentElement.classList.toggle('light-mode');
        localStorage.setItem('theme', document.documentElement.classList.contains('light-mode') ? 'light' : 'dark');
        updateThemeButton();
    });
}
</script>
</body>
</html>
