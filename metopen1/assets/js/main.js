// assets/js/main.js

document.addEventListener('DOMContentLoaded', function() {
    // 1. Sidebar Toggle untuk Tampilan Mobile
    const toggleBtn = document.querySelector('.toggle-sidebar-btn');
    const sidebar = document.querySelector('.sidebar');
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function(e) {
            sidebar.classList.toggle('active');
            e.stopPropagation();
        });
        
        // Klik di luar sidebar untuk menutup pada mobile
        document.addEventListener('click', function(e) {
            if (sidebar.classList.contains('active') && !sidebar.contains(e.target) && e.target !== toggleBtn) {
                sidebar.classList.remove('active');
            }
        });
    }

    // 2. Auto-dismiss Toast Alert setelah 5 detik
    const toast = document.getElementById('alert-toast');
    if (toast) {
        setTimeout(function() {
            toast.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-20px)';
            setTimeout(function() {
                toast.remove();
            }, 500);
        }, 5000);
    }
});

// Fungsi manual tutup alert toast
function closeAlert() {
    const toast = document.getElementById('alert-toast');
    if (toast) {
        toast.remove();
    }
}

// Fungsi konfirmasi hapus data
function confirmDelete(url, message = 'Apakah Anda yakin ingin menghapus data ini?') {
    if (confirm(message)) {
        window.location.href = url;
    }
}
