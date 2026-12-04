<?php
session_start();
include 'koneksi.php';

// Cek status login
$is_login = isset($_SESSION['login']) && $_SESSION['login'] === true;
$id_akun_login = $is_login ? (int)$_SESSION['id_akun'] : 0;
$role_login    = $is_login ? $_SESSION['role'] : '';

if ($is_login) {
    $nama_user      = $_SESSION['nama'];
    $status_anggota = ucfirst($_SESSION['status_keanggotaan']);
    $words          = explode(" ", trim($nama_user));
    $inisial        = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));
}

// Validasi ID dataset dari URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: hasil-pencarian.php");
    exit;
}
$id_dataset = (int)$_GET['id'];

// Ambil detail dataset + kategori + kontributor
$sql_detail = "SELECT d.*, a.nama AS kontributor, a.status_keanggotaan, k.nama_kategori
               FROM dataset d
               JOIN akun_pengguna a ON d.id_akun = a.id_akun
               JOIN kategori k ON d.id_kategori = k.id_kategori
               WHERE d.id_dataset = $id_dataset
               LIMIT 1";
$q_detail = mysqli_query($conn, $sql_detail);

if (mysqli_num_rows($q_detail) === 0) {
    header("Location: hasil-pencarian.php");
    exit;
}
$ds = mysqli_fetch_assoc($q_detail);

// Pastikan hanya dataset berstatus 'disetujui' yang tampil ke publik (kecuali pemiliknya atau admin)
if ($ds['status'] !== 'disetujui' && $role_login !== 'admin' && (int)$ds['id_akun'] !== $id_akun_login) {
    header("Location: hasil-pencarian.php");
    exit;
}

// Ambil seluruh berkas dari tabel berkas_data
$q_berkas      = mysqli_query($conn, "SELECT * FROM berkas_data WHERE id_dataset = $id_dataset ORDER BY id_berkas ASC");
$daftar_berkas = [];
$total_ukuran  = 0;
while ($b = mysqli_fetch_assoc($q_berkas)) {
    $daftar_berkas[] = $b;
    $total_ukuran   += (int)$b['ukuran'];
}

$jml_berkas    = count($daftar_berkas);
$format_utama  = $jml_berkas > 0 ? $daftar_berkas[0]['format'] : 'FILE';
$id_kat_ini    = (int)$ds['id_kategori'];

// Ambil maksimal 3 dataset terkait (prioritas kategori sama, lalu kategori lain)
$sql_terkait = "SELECT d.id_dataset, d.judul, d.deskripsi, d.tanggal_unggah,
                       k.nama_kategori,
                       MAX(b.format) AS format_berkas
                FROM dataset d
                JOIN kategori k ON d.id_kategori = k.id_kategori
                LEFT JOIN berkas_data b ON d.id_dataset = b.id_dataset
                WHERE d.status = 'disetujui' AND d.id_dataset != $id_dataset
                GROUP BY d.id_dataset
                ORDER BY (d.id_kategori = $id_kat_ini) DESC, d.id_dataset DESC
                LIMIT 3";
$q_terkait = mysqli_query($conn, $sql_terkait);

function tglSingkat($tanggal) {
    $bulan = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
    ];
    $pecah = explode('-', $tanggal);
    return (int)$pecah[2] . ' ' . $bulan[$pecah[1]] . ' ' . $pecah[0];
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
    if ($bytes <= 0) return '0 KB';
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1024 * 1024) return round($bytes / 1024) . ' KB';
    return number_format($bytes / (1024 * 1024), 1, ',', '.') . ' MB';
}

function slugKategori($nama_kat) {
    $lower = strtolower($nama_kat);
    if (strpos($lower, 'ergonomi') !== false) return 'ergonomi';
    if (strpos($lower, 'kualitas') !== false) return 'kualitas';
    if (strpos($lower, 'produksi') !== false) return 'produksi';
    if (strpos($lower, 'logistik') !== false) return 'logistik';
    return 'ergonomi';
}

$slug_utama = slugKategori($ds['nama_kategori']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($ds['judul']); ?> | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .detail-desk { height: auto !important; }
  .info { height: auto !important; }
</style>
</head>
<body>

<?php if ($is_login): ?>
<header class="navbar">
  <a href="homepage.php"><img class="navbar__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
  <nav class="navbar__nav">
    <a href="homepage.php"><span>Beranda</span></a>
    <a href="hasil-pencarian.php" class="aktif"><span>Dataset</span></a>
    <a href="form-unggah.php"><span>Unggah</span></a>
    <a href="status-pengajuan.php"><span>Pengajuan saya</span></a>
    <a href="bantuan.php"><span>Bantuan</span></a>
  </nav>
  <a class="navbar__akun" href="profil.php">
    <span class="avatar avatar--36"><?= $inisial; ?></span>
    <span class="navbar__nama"><b><?= htmlspecialchars($nama_user); ?></b><small><?= $status_anggota; ?></small></span>
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
  </a>
</header>
<?php else: ?>
<header class="navbar navbar--publik">
  <a href="homepage.php"><img class="navbar__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
  <nav class="navbar__nav">
    <a href="homepage.php"><span>Beranda</span></a>
    <a href="hasil-pencarian.php" class="aktif"><span>Dataset</span></a>
    <a href="bantuan.php"><span>Bantuan</span></a>
  </nav>
  <div class="navbar__aksi">
    <a class="btn btn--outline" href="masuk.php">Masuk</a>
    <a class="btn" href="daftar.php">Daftar</a>
  </div>
</header>
<?php endif; ?>

<section class="band" style="height:auto; min-height:160px; padding-bottom: 24px;">
  <div class="band__isi">
    <p class="crumb">Beranda / Dataset / Detail dataset</p>
    <div class="band__tag">
      <span class="cat cat--<?= $slug_utama; ?> cat-teks--<?= $slug_utama; ?> hasil__kat"><?= htmlspecialchars($ds['nama_kategori']); ?></span>
      <span class="chip chip--putih"><?= htmlspecialchars($format_utama); ?></span>
    </div>
    <h1><?= htmlspecialchars($ds['judul']); ?></h1>
    <p class="band__sub">Diunggah oleh <?= htmlspecialchars($ds['kontributor']); ?> pada <?= tglSingkat($ds['tanggal_unggah']); ?></p>
  </div>
  <img class="band__orn" src="assets/img/ornamen-kanan.svg" alt="">
</section>

<main class="main main--detail" style="min-height:904px; padding-bottom: 60px;">
  <div class="container detail-layout">
    <div class="detail-kiri">
      <section class="card detail-desk">
        <h2>Deskripsi</h2>
        <p><?= nl2br(htmlspecialchars($ds['deskripsi'])); ?></p>
        <div class="tag-baris">
          <span class="tag"><?= htmlspecialchars($ds['nama_kategori']); ?></span>
          <span class="tag"><?= htmlspecialchars($format_utama); ?></span>
          <span class="tag">Lab SDSS UNY</span>
        </div>
      </section>

      <h2 class="judul-seksi">Daftar berkas</h2>
      <div class="tabel-wrap">
        <table class="tabel tabel--berkas">
          <thead>
            <tr>
              <th>Nama berkas</th>
              <th>Format</th>
              <th>Ukuran</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($jml_berkas > 0): ?>
              <?php foreach ($daftar_berkas as $idx => $b): ?>
                <tr>
                  <td>
                    <div class="judul"><?= htmlspecialchars($b['nama_berkas']); ?></div>
                    <div class="sub"><?= $idx === 0 ? 'Data utama' : 'Lampiran data'; ?></div>
                  </td>
                  <td><?= htmlspecialchars($b['format']); ?></td>
                  <td><?= formatBytes($b['ukuran']); ?></td>
                  <td>
                    <?php if ($is_login): ?>
                      <a class="btn btn--outline btn--sm file-dl" href="<?= htmlspecialchars($b['path_file']); ?>" download>Unduh</a>
                    <?php else: ?>
                      <a class="btn btn--outline btn--sm" href="masuk.php">Masuk untuk unduh</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" style="text-align:center; padding: 28px; color: var(--muted);">Belum ada berkas yang dilampirkan.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <aside class="card info">
      <h2>Informasi dataset</h2>
      <dl>
        <dt>Kategori</dt><dd><?= htmlspecialchars($ds['nama_kategori']); ?></dd>
        <dt>Kontributor</dt><dd><?= htmlspecialchars($ds['kontributor']); ?> (<?= ucfirst($ds['status_keanggotaan']); ?>)</dd>
        <dt>Tanggal unggah</dt><dd><?= tglLengkap($ds['tanggal_unggah']); ?></dd>
        <dt>Jumlah berkas</dt><dd><?= $jml_berkas; ?> berkas</dd>
        <dt>Total ukuran</dt><dd><?= formatBytes($total_ukuran); ?></dd>
      </dl>
      <?php if ($is_login && $jml_berkas > 0): ?>
        <button class="btn btn--block" type="button" onclick="unduhSemuaBerkas()">Unduh semua berkas</button>
      <?php elseif (!$is_login): ?>
        <a class="btn btn--block" href="masuk.php">Masuk untuk mengunduh</a>
      <?php endif; ?>
    </aside>
  </div>

  <?php if (mysqli_num_rows($q_terkait) > 0): ?>
  <div class="container terkait">
    <h2 class="judul-seksi judul-seksi--besar">Dataset terkait</h2>
    <div class="ds-grid">
      <?php while ($tk = mysqli_fetch_assoc($q_terkait)): ?>
        <?php
          $slug_tk = slugKategori($tk['nama_kategori']);
          $desk_tk = strlen($tk['deskripsi']) > 95 ? substr($tk['deskripsi'], 0, 92) . '...' : $tk['deskripsi'];
        ?>
        <article class="ds-card">
          <div class="ds-card__atas">
            <span class="cat cat--<?= $slug_tk; ?> ds-card__kat cat-teks--<?= $slug_tk; ?>"><?= htmlspecialchars($tk['nama_kategori']); ?></span>
            <span class="chip"><?= htmlspecialchars($tk['format_berkas'] ?: 'FILE'); ?></span>
          </div>
          <h3><?= htmlspecialchars($tk['judul']); ?></h3>
          <p><?= htmlspecialchars($desk_tk); ?></p>
          <div class="ds-card__bawah">
            <small><?= tglSingkat($tk['tanggal_unggah']); ?></small>
            <a class="btn btn--outline btn--sm" href="detail-dataset.php?id=<?= $tk['id_dataset']; ?>">Unduh</a>
          </div>
        </article>
      <?php endwhile; ?>
    </div>
  </div>
  <?php endif; ?>
</main>

<div class="stripe"><i></i><i></i><i></i><i></i></div>
<footer class="footer"><div class="footer__isi"><b>BASIS</b><span>Lab SDSS, Program Studi Teknik Industri, Universitas Negeri Yogyakarta</span></div></footer>

<script>
function unduhSemuaBerkas() {
  const links = document.querySelectorAll('.file-dl');
  links.forEach((link, idx) => {
    setTimeout(() => {
      link.click();
    }, idx * 350);
  });
}
</script>
</body>
</html>