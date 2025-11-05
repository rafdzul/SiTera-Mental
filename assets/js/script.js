// Validasi Form dan Penanganan URL Alert
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.querySelector('form[name="loginForm"]');
    const registerForm = document.querySelector('form[name="registerForm"]');

    // === Validasi Form Login ===
    if (loginForm) {
        loginForm.addEventListener('submit', function(event) {
            const username = loginForm.querySelector('input[name="username"]').value.trim();
            const password = loginForm.querySelector('input[name="password"]').value.trim();

            if (username === '' || password === '') {
                event.preventDefault();
                alert('Peringatan: Username dan password wajib diisi.');
            }
        });
    }

    // === Validasi Form Register ===
    if (registerForm) {
        registerForm.addEventListener('submit', function(event) {
            const fields = ['nama_lengkap', 'username', 'email', 'password', 'konfirmasi_password'];
            let hasEmptyField = false;

            fields.forEach(field => {
                if (registerForm.querySelector(`input[name="${field}"]`).value.trim() === '') {
                    hasEmptyField = true;
                }
            });

            const password = registerForm.querySelector('input[name="password"]').value;
            const konfPassword = registerForm.querySelector('input[name="konfirmasi_password"]').value;

            if (hasEmptyField) {
                event.preventDefault(); 
                alert('Peringatan: Semua kolom registrasi wajib diisi.');
            } else if (password !== konfPassword) {
                event.preventDefault(); 
                alert('Peringatan: Konfirmasi kata sandi tidak cocok.');
            } else if (password.length < 6) {
                event.preventDefault();
                alert('Peringatan: Kata sandi minimal 6 karakter.');
            }
        });
    }
    
    // === Penanganan URL Alert ===
    function checkUrlAlert() {
        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');
        const status = urlParams.get('status');

        if (error === 'unauthorized') {
            alert('Akses Ditolak: Anda tidak memiliki izin untuk melihat halaman tersebut. Silakan login.');
        } else if (status === 'logout') {
             // Opsional: alert konfirmasi logout
             // alert('Anda berhasil keluar dari sistem.');
        }

        // Membersihkan URL
        if (error || status) {
             history.replaceState(null, '', window.location.pathname);
        }
    }
    checkUrlAlert();
});