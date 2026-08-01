/**
 * assets/js/app.js
 * Logika JavaScript ringan untuk UI SPK.
 */

// Sidebar toggle (mobile)
document.addEventListener('DOMContentLoaded', () => {
  const toggle  = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');

  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
      if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Auto-hide flash message setelah 4 detik
  const flash = document.getElementById('flash-message');
  if (flash) setTimeout(() => flash.remove(), 4000);

  // Konfirmasi hapus
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm || 'Yakin ingin menghapus data ini?')) {
        e.preventDefault();
      }
    });
  });
});

// Fungsi cetak laporan hasil SAW — muat cetak.php di iframe tersembunyi,
// lalu langsung munculkan dialog print browser (tanpa pindah/buka tab baru).
function printHasil() {
  const baseUrl = document.body.dataset.baseUrl || '';
  const periode = document.body.dataset.periode || '';
  const url = `${baseUrl}/pages/penilaian/cetak.php?periode=${encodeURIComponent(periode)}`;

  let frame = document.getElementById('printFrameHasil');
  if (!frame) {
    frame = document.createElement('iframe');
    frame.id = 'printFrameHasil';
    // Ditaruh di luar layar, bukan display:none, supaya kontennya tetap
    // dirender dengan benar oleh browser saat proses print.
    frame.style.position = 'fixed';
    frame.style.right = '0';
    frame.style.bottom = '0';
    frame.style.width = '0';
    frame.style.height = '0';
    frame.style.border = '0';
    document.body.appendChild(frame);
  }

  frame.onload = () => {
    frame.contentWindow.focus();
    frame.contentWindow.print();
  };
  frame.src = url;
}
