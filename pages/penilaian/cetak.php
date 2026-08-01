<?php
/**
 * pages/penilaian/cetak.php
 * Laporan cetak lengkap hasil penilaian SAW: kop surat, data kriteria,
 * matriks keputusan, normalisasi, perangkingan, dan blok tanda tangan.
 *
 * Dipanggil dari hasil.php lewat tombol "Cetak Laporan" (lihat printHasil()
 * di bagian bawah file ini / assets/js/app.js).
 */

define('BASE_URL', rtrim(str_replace(['/pages/penilaian'], [''], dirname($_SERVER['SCRIPT_NAME'])), '/'));
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../algorithm/SAW.php';

requireLogin();

$db           = getDB();
$periodeAktif = $_GET['periode'] ?? date('Y-m');

// ==========================================================
// KOP SURAT — ganti sesuai identitas instansi Anda.
// Kalau nanti sudah ada tabel/halaman pengaturan di database,
// tinggal ganti bagian ini dengan query ke tabel tersebut.
// ==========================================================
$namaInstansi   = 'PT Global Hefatek Indonesia';
$alamatInstansi = 'Sedayu City Kelapa Gading SCBRC Blok C, No 16 Jalan Sedayu City Bulevard, 
Jakarta Timur 13920';
$logoPath       = BASE_URL . '/assets/img/logo.png'; // pastikan file logo ada di path ini

// ==========================================================
// Ambil data & hitung SAW (logika sama seperti hasil.php)
// ==========================================================
$kriteriaList = $db->query('SELECT * FROM kriteria ORDER BY kode')->fetchAll();
$karyawanList = $db->query('SELECT * FROM karyawan ORDER BY kode')->fetchAll();

$matriksKeputusan = [];
$karyawanMap      = [];
foreach ($karyawanList as $k) {
    $matriksKeputusan[$k['id']] = [];
    $karyawanMap[$k['id']]      = $k;
}

$stmt = $db->prepare('SELECT karyawan_id, kriteria_id, nilai FROM nilai_matriks WHERE periode = ?');
$stmt->execute([$periodeAktif]);
foreach ($stmt->fetchAll() as $row) {
    $matriksKeputusan[$row['karyawan_id']][$row['kriteria_id']] = $row['nilai'];
}
$matriksKeputusan = array_filter($matriksKeputusan, fn($v) => !empty($v));

if (empty($matriksKeputusan) || empty($kriteriaList)) {
    http_response_code(400);
    echo 'Tidak ada data untuk dicetak pada periode ' . sanitize($periodeAktif) . '.';
    exit;
}

$saw = new SAW($kriteriaList, $matriksKeputusan);
$saw->normalize()->rank();
$ringkasan     = $saw->getRingkasan();
$rankingData   = $ringkasan['nilai_preferensi'];   // [karyawan_id => Vi]
$normaData     = $ringkasan['matriks_normalisasi'];
$keputusanData = $ringkasan['matriks_keputusan'];
$medals        = ['🥇', '🥈', '🥉'];

// Lokasi & tanggal cetak (format Indonesia)
$lokasiCetak = 'Bekasi';
$hariIndo    = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$bulanIndo   = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$ts          = time();
$tanggalCetak = $hariIndo[date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulanIndo[(int)date('n', $ts)] . ' ' . date('Y', $ts);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Hasil Penilaian SAW – Periode <?= sanitize($periodeAktif) ?></title>
<style>
  * { box-sizing: border-box; }
  body {
    font-family: 'Times New Roman', Times, serif;
    color: #1a1a1a;
    margin: 0;
    padding: 24px;
    background: #e9e9e9;
  }
  .sheet {
    max-width: 950px;
    margin: 0 auto 24px auto;
    background: #fff;
    border: 1px solid #222;
    padding: 8px 48px 40px 48px;
  }
  .kop {
    display: flex;
    align-items: center;
    gap: 16px;
    border-bottom: 3px solid #111;
    padding-bottom: 6px;
    margin-bottom: 16px;
  }
  .kop img { width: 130px; height: 130px; object-fit: contain; flex-shrink: 0; }
  .kop-text { text-align: left; }
  .kop-text h1 {
    font-size: 1.1rem; margin: 0 0 4px 0;
    letter-spacing: .5px; text-transform: uppercase;
  }
  .kop-text p { font-size: .85rem; margin: 0; color: #333; }

  .judul {
    text-align: center;
    font-size: 1rem;
    font-weight: 700;
    text-transform: uppercase;
    margin: 0 0 20px 0;
  }
  .subjudul {
    text-align: center;
    font-size: .85rem;
    margin: 0 0 4px 0;
  }
  .meta {
    text-align: center;
    font-size: .82rem;
    color: #444;
    margin-bottom: 22px;
    text-decoration: underline;
  }

  h2.sect {
    font-size: .92rem;
    text-transform: uppercase;
    margin: 26px 0 8px 0;
    border-bottom: 1px solid #999;
    padding-bottom: 4px;
  }

  table { width: 100%; border-collapse: collapse; font-size: .8rem; margin-bottom: 6px; }
  th, td { border: 1px solid #333; padding: 6px 8px; }
  thead th { background: #f0f0f0; font-weight: 700; text-align: center; }
  td.center, th.center { text-align: center; }
  tbody tr:nth-child(even) td { background: #fafafa; }
  tr.rank1 td { background: #fdf3e0 !important; font-weight: 700; }

  .badge {
    display: inline-block; padding: 2px 8px; border-radius: 10px;
    font-size: .68rem; font-weight: 700;
  }
  .badge.benefit { background: #e6f7f0; color: #0fa968; }
  .badge.cost    { background: #fee2e2; color: #ef4444; }

  .footer-tanda {
    display: flex;
    justify-content: flex-end;
    margin-top: 40px;
  }
  .ttd-box { text-align: center; min-width: 240px; font-size: .9rem; }
  .ttd-box .spasi { height: 70px; }
  .ttd-box .nama { font-weight: 700; text-decoration: underline; }

  .catatan { font-size: .78rem; color: #444; margin-top: 24px; line-height: 1.5; }

  .no-print { text-align: center; margin: 0 auto 16px auto; max-width: 950px; }
  .no-print button, .no-print a {
    padding: 8px 20px; font-size: .9rem; border: none; border-radius: 6px;
    background: #0fa968; color: #fff; cursor: pointer; text-decoration: none;
    display: inline-block;
  }
  .no-print a.back { background: #6b7a99; margin-left: 8px; }
  .no-print button:hover, .no-print a:hover { opacity: .9; }

  @media print {
    body { background: #fff; padding: 0; }
    .sheet { border: none; box-shadow: none; margin: 0; padding: 0mm 15mm 15mm 15mm; max-width: 100%; }
    .no-print { display: none !important; }
    tr { page-break-inside: avoid; }
    h2.sect { page-break-after: avoid; }
  }
</style>
</head>
<body>

<div class="no-print">
  <button onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
  <a href="javascript:window.close()" class="back">Tutup Tab</a>
</div>

<script>
  // Jika halaman ini dimuat lewat iframe tersembunyi dari hasil.php,
  // langsung munculkan dialog print tanpa perlu klik tombol.
  if (window.self !== window.top) {
    window.addEventListener('load', () => {
      window.focus();
      window.print();
    });
  }
</script>

<div class="sheet">

  <!-- KOP SURAT -->
  <div class="kop">
    <?php if ($logoPath): ?>
      <img src="<?= sanitize($logoPath) ?>" alt="Logo">
    <?php endif; ?>
    <div class="kop-text">
      <h1><?= sanitize($namaInstansi) ?></h1>
      <p><?= sanitize($alamatInstansi) ?></p>
    </div>
  </div>

  <div class="judul">Laporan Hasil Penilaian Kedisiplinan Karyawan</div>

  <!-- HASIL PERANGKINGAN -->
  <table>
    <thead>
      <tr>
        <th class="center" style="width:60px;">Ranking</th>
        <th>Kode</th>
        <th>Nama Karyawan</th>
        <th>Departemen</th>
        <th class="center" style="width:90px;">Nilai Vi</th>
      </tr>
    </thead>
    <tbody>
      <?php $rank = 1; foreach ($rankingData as $kid => $vi): $k = $karyawanMap[$kid]; ?>
      <tr class="<?= $rank === 1 ? 'rank1' : '' ?>">
        <td class="center"><?= $medals[$rank - 1] ?? '' ?> #<?= $rank ?></td>
        <td><?= sanitize($k['kode']) ?></td>
        <td><strong><?= sanitize($k['nama']) ?></strong></td>
        <td><?= sanitize($k['departemen']) ?></td>
        <td class="center"><strong><?= number_format($vi, 4) ?></strong></td>
      </tr>
      <?php $rank++; endforeach; ?>
    </tbody>
  </table>

  <!-- TANDA TANGAN -->
  <div class="footer-tanda">
    <div class="ttd-box">
      <div><?= sanitize($lokasiCetak) ?>, <?= sanitize($tanggalCetak) ?></div>
      <div>Mengetahui,</div>
      <div class="spasi"></div>
      <div class="nama">( ..................................... )</div>
    </div>
  </div>

</div>

</body>
</html>
