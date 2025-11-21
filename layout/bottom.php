</main>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const sidebar = document.getElementById('sidebarMenu');
    const mobileBtn = document.getElementById('mobileMenuBtn');

    // --- MENU MOBILE ---
    if (mobileBtn) {
        mobileBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // --- ANIMAÇÃO SUAVE AO CARREGAR ---
    document.body.style.opacity = "0";
    setTimeout(() => {
        document.body.style.transition = "opacity .4s ease";
        document.body.style.opacity = "1";
    }, 50);

});
</script>

</body>
</html>
