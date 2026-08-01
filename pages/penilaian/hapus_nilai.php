<?php
/**
 * pages/penilaian/hapus_nilai.php
 * Menghapus seluruh nilai_matriks milik satu karyawan untuk periode tertentu.
 * Dipanggil dari tombol "Hapus" per-baris di input.php.
 */

define('BASE_URL', rtrim(str_replace(['/pages/penilaian'], [''], dirname($_SERVER['SCRIPT_NAME'])), '/'));
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/session.php';

requireLogin();

$db          = getDB();
$karyawanId  = (int)($_GET['karyawan_id'] ?? 0);
$periode     = $_GET['periode'] ?? '';

if ($karyawanId <= 0 || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
    setFlash('error', 'Permintaan hapus nilai tidak valid.');
    redirect('pages/penilaian/input.php');
}

$stmt = $db->prepare('DELETE FROM nilai_matriks WHERE karyawan_id = ? AND periode = ?');
$stmt->execute([$karyawanId, $periode]);

setFlash('success', 'Nilai karyawan untuk periode ' . htmlspecialchars($periode) . ' berhasil dihapus.');
redirect('pages/penilaian/input.php?periode=' . urlencode($periode));
