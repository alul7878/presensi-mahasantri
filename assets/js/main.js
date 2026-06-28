// Toggle sidebar untuk tampilan mobile
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('overlayBg').classList.toggle('show');
}

document.addEventListener('DOMContentLoaded', function () {
    var overlay = document.getElementById('overlayBg');
    if (overlay) {
        overlay.addEventListener('click', toggleSidebar);
    }

    // Konfirmasi sebelum hapus data
    document.querySelectorAll('.btn-confirm-delete').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            var pesan = btn.getAttribute('data-confirm') || 'Apakah anda yakin ingin menghapus data ini?';
            if (!confirm(pesan)) {
                e.preventDefault();
            }
        });
    });

    // Auto hide alert setelah beberapa detik
    var alertBox = document.querySelector('.alert');
    if (alertBox) {
        setTimeout(function () {
            alertBox.style.transition = 'opacity .4s';
            alertBox.style.opacity = '0';
            setTimeout(function () { alertBox.style.display = 'none'; }, 400);
        }, 4000);
    }
});
