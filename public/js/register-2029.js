(function () {
    const form = document.getElementById('registerForm');
    const submitBtn = document.getElementById('registerSubmitBtn');

    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Mendaftarkan akun...';
        });
    }
})();