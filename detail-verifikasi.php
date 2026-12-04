<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("Location: masuk.php");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header("Location: masuk.php");
    exit;
}

$id_admin   = $_SESSION['id_akun'];
$nama_admin = $_SESSION['nama'];
$words      = explode(" ", trim($nama_admin));
$inisial    = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));

if (!isset($_GET['id'])) {
    header("Location: antrean-verifikasi.php");
    exit;
}
$id_dataset = (int)$_GET['id'];

$q_total_menunggu = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE status = 'menunggu'");
$jml_menunggu     = mysqli_fetch_assoc($q_total_menunggu)['jml'] ?? 0;

$pesan_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_verifikasi'])) {
    $keputusan  = $_POST['aksi_verifikasi'] === 'setujui' ? 'disetujui' : 'ditolak';
    $catatan    = trim($_POST['catatan'] ?? '');
    $tgl_tinjau = date('Y-m-d');

    if ($keputusan === 'ditolak' && $catatan === '') {
        $pesan_error = "Catatan admin wajib diisi jika dataset ditolak!";
    } else {
        $catatan_safe = mysqli_real_escape_string($conn, $catatan);

        mysqli_query($conn, "UPDATE dataset SET status = '$keputusan' WHERE id_dataset = $id_dataset");

        $cek_tinjauan = mysqli_query($conn, "SELECT id_tinjauan FROM tinjauan WHERE id_dataset = $id_dataset");
        if (mysqli_num_rows($cek_tinjauan) > 0) {
            $sql_t = "UPDATE tinjauan SET keputusan = '$keputusan', catatan = '$catatan_safe', tanggal_tinjau = '$tgl_tinjau', id_akun = $id_admin WHERE id_dataset = $id_dataset";
        } else {
            $sql_t = "INSERT INTO tinjauan (keputusan, catatan, tanggal_tinjau, id_dataset, id_akun) VALUES ('$keputusan', '$catatan_safe', '$tgl_tinjau', $id_dataset, $id_admin)";
        }
        mysqli_query($conn, $sql_t);

        $label_notif = $keputusan === 'disetujui' ? 'disetujui dan dipublikasikan' : 'ditolak dengan catatan';
        echo "<script>alert('Dataset berhasil $label_notif!'); window.location.href = 'antrean-verifikasi.php';</script>";
        exit;
    }
}

$sql_detail = "SELECT d.*, a.nama AS kontributor, a.nim_nip, a.status_keanggotaan, k.nama_kategori FROM dataset d JOIN akun_pengguna a ON d.id_akun = a.id_akun JOIN kategori k ON d.id_kategori = k.id_kategori WHERE d.id_dataset = $id_dataset LIMIT 1";
$q_detail   = mysqli_query($conn, $sql_detail);

if (mysqli_num_rows($q_detail) === 0) {
    header("Location: antrean-verifikasi.php");
    exit;
}
$ds = mysqli_fetch_assoc($q_detail);

$q_berkas      = mysqli_query($conn, "SELECT * FROM berkas_data WHERE id_dataset = $id_dataset");
$daftar_berkas = [];
while ($b = mysqli_fetch_assoc($q_berkas)) {
    $daftar_berkas[] = $b;
}

$csv_headers = [];
$csv_rows    = [];
$is_csv      = false;

if (count($daftar_berkas) > 0) {
    $berkas_utama = $daftar_berkas[0];
    if (strtolower($berkas_utama['format']) === 'csv' && file_exists($berkas_utama['path_file'])) {
        $is_csv = true;
        $handle = fopen($berkas_utama['path_file'], "r");
        if ($handle !== false) {
            $first_line = fgets($handle);
            $delimiter  = (substr_count($first_line, ';') > substr_count($first_line, ',')) ? ';' : ',';
            rewind($handle);

            $line_idx = 0;
            while (($data = fgetcsv($handle, 2000, $delimiter)) !== false && $line_idx <= 4) {
                if ($line_idx === 0) {
                    $csv_headers = $data;
                } else {
                    $csv_rows[] = $data;
                }
                $line_idx++;
            }
            fclose($handle);
        }
    }
}

function tglLengkap($tanggal) {
    $bulan = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
    ];
    $pecah = explode('-', $tanggal);
    return (int)$pecah[2] . ' ' . $bulan[$pecah[1]] . ' ' . $pecah[0];
}

function formatBytes($bytes) {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1024 * 1024) return round($bytes / 1024) . ' KB';
    return number_format($bytes / (1024 * 1024), 1, ',', '.') . ' MB';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Verifikasi | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .verif-grid { position: relative; z-index: 10; }
  .keputusan { position: relative; z-index: 50 !important; pointer-events: auto !important; height: auto !important; }
  .cek-baris { cursor: pointer; user-select: none; position: relative; z-index: 55; pointer-events: auto !important; }
  .keputusan textarea, .keputusan button, .keputusan input { position: relative; z-index: 55; pointer-events: auto !important; }
  .alert-err { background: var(--merah-soft); color: var(--merah-teks); padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 12px; }
</style>
</head>
<body class="halaman-admin">
<div class="admin" style="min-height:1130px">
  <aside class="side">
    <a href="admin-dashboard.php"><img class="side__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
    <p class="side__label">Admin Lab SDSS</p>
    <nav class="side__menu">
      <a class="side__item side__item--hijau" href="admin-dashboard.php"><i class="ic ic--bulat"></i><span>Dashboard</span></a>
      <a class="side__item side__item--kuning aktif" href="antrean-verifikasi.php"><i class="ic ic--belah"></i><span>Antrean verifikasi</span><em><?= $jml_menunggu; ?></em></a>
      <a class="side__item side__item--biru" href="kelola-kategori.php"><i class="ic ic--kotak"></i><span>Kelola kategori</span></a>
      <a class="side__item side__item--koral" href="kelola-akun.php"><i class="ic ic--seperempat"></i><span>Kelola akun</span></a>
    </nav>
    <a class="side__user" href="masuk.php"><span class="avatar avatar--admin"><?= $inisial; ?></span><span><b><?= htmlspecialchars($nama_admin); ?></b><small>Keluar</small></span></a>
  </aside>

  <div class="admin__kanan">
    <header class="topbar">
      <p>Admin / Antrean verifikasi / Tinjau dataset</p>
      <div class="topbar__user"><b><?= htmlspecialchars($nama_admin); ?></b><span class="avatar avatar--admin avatar--38"><?= $inisial; ?></span></div>
    </header>

    <main class="admin__main">
      <h1 class="admin__judul">Tinjau dataset</h1>
      <p class="admin__sub">Periksa metadata dan berkas, lalu putuskan.</p>

      <div class="verif-grid">
        <div class="verif-kiri">
          <section class="card meta">
            <h2>Metadata</h2>
            <small>Judul</small><b class="meta__judul"><?= htmlspecialchars($ds['judul']); ?></b>
            <small>Deskripsi</small><p class="meta__desk"><?= nl2br(htmlspecialchars($ds['deskripsi'])); ?></p>
            <div class="meta__grid">
              <div><small>Kategori</small><span class="badge badge--ditolak badge--kat"><?= htmlspecialchars($ds['nama_kategori']); ?></span></div>
              <div><small>Kontributor</small><p><?= htmlspecialchars($ds['kontributor']); ?> (<?= ucfirst($ds['status_keanggotaan']); ?>)</p></div>
              <div><small>NIM / NIP</small><p><?= htmlspecialchars($ds['nim_nip']); ?></p></div>
              <div><small>Tanggal unggah</small><p><?= tglLengkap($ds['tanggal_unggah']); ?></p></div>
            </div>
          </section>

          <h2 class="judul-seksi">Berkas</h2>
          <div class="tabel-wrap">
            <table class="tabel tabel--berkas-v">
              <thead>
                <tr><th>Nama berkas</th><th>Format</th><th>Ukuran</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php if (count($daftar_berkas) > 0): ?>
                  <?php foreach ($daftar_berkas as $idx => $b): ?>
                    <tr>
                      <td>
                        <div class="judul"><?= htmlspecialchars($b['nama_berkas']); ?></div>
                        <div class="sub"><?= $idx === 0 ? 'Data utama' : 'Lampiran data'; ?></div>
                      </td>
                      <td><?= htmlspecialchars($b['format']); ?></td>
                      <td><?= formatBytes($b['ukuran']); ?></td>
                      <td><a class="btn btn--outline btn--sm" href="<?= htmlspecialchars($b['path_file']); ?>" download>Unduh</a></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="4" style="text-align:center; padding: 24px; color: var(--muted);">Tidak ada berkas terlampir.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="seksi-kepala">
            <h2 class="judul-seksi">Pratinjau data</h2>
            <span class="muted kecil">4 baris pertama</span>
          </div>
          <div class="tabel-wrap">
            <table class="tabel tabel--pratinjau">
              <?php if ($is_csv && count($csv_headers) > 0): ?>
                <thead>
                  <tr>
                    <?php foreach ($csv_headers as $h): ?>
                      <th><?= htmlspecialchars($h); ?></th>
                    <?php endforeach; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($csv_rows as $r): ?>
                    <tr>
                      <?php foreach ($r as $val): ?>
                        <td><?= htmlspecialchars($val); ?></td>
                      <?php endforeach; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              <?php else: ?>
                <tbody>
                  <tr>
                    <td style="text-align:center; padding: 28px; color: var(--muted);">
                      Pratinjau otomatis tersedia untuk berkas format <b>CSV</b>. Untuk berkas <b>XLSX</b>, silakan klik tombol <b>Unduh</b> di atas untuk memeriksa isinya.
                    </td>
                  </tr>
                </tbody>
              <?php endif; ?>
            </table>
          </div>
        </div>

        <aside class="card keputusan">
          <form method="POST" action="">
            <h2>Keputusan</h2>
            <?php if ($pesan_error !== ""): ?>
              <div class="alert-err"><?= $pesan_error; ?></div>
            <?php endif; ?>

            <h3>Daftar periksa</h3>
            <div class="cek-baris">
              <span class="cek cek--on"><svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Format berkas valid
            </div>
            <div class="cek-baris">
              <span class="cek cek--on"><svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Tidak ada data pribadi
            </div>
            <div class="cek-baris">
              <span class="cek"></span>Deskripsi jelas
            </div>
            <div class="cek-baris">
              <span class="cek"></span>Kategori sesuai
            </div>
            <hr>

            <label class="label" for="catatan">Catatan admin</label>
            <textarea class="input" id="catatan" name="catatan" placeholder="Tulis alasan atau saran perbaikan"><?= htmlspecialchars($_POST['catatan'] ?? ''); ?></textarea>
            <p class="hint">Wajib diisi jika dataset ditolak.</p>

            <button class="btn btn--block btn--hijau keputusan__setuju" type="submit" name="aksi_verifikasi" value="setujui">Setujui dataset</button>
            <button class="btn btn--block btn--bahaya btn--tolak" type="submit" name="aksi_verifikasi" value="tolak">Tolak dataset</button>
          </form>
        </aside>
      </div>
    </main>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const svgCheck = '<svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
  document.querySelectorAll('.cek-baris').forEach(function(baris) {
    baris.addEventListener('click', function() {
      const box = this.querySelector('.cek');
      if (box.classList.contains('cek--on')) {
        box.classList.remove('cek--on');
        box.innerHTML = '';
      } else {
        box.classList.add('cek--on');
        box.innerHTML = svgCheck;
      }
    });
  });
});
</script>
</body>
</html>