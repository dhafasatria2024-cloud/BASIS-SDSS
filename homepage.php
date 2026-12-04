<?php
session_start();
include 'koneksi.php';

// Cek status login untuk menyesuaikan navbar
$is_login = isset($_SESSION['login']) && $_SESSION['login'] === true;
if ($is_login) {
    $nama_user      = $_SESSION['nama'];
    $status_anggota = ucfirst($_SESSION['status_keanggotaan']);
    $words          = explode(" ", trim($nama_user));
    $inisial        = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));
}

// 1. Statistik Homepage
$q_ds_pub   = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE status = 'disetujui'");
$jml_ds_pub = mysqli_fetch_assoc($q_ds_pub)['jml'] ?? 0;

$q_kat_cnt   = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM kategori");
$jml_kat_cnt = mysqli_fetch_assoc($q_kat_cnt)['jml'] ?? 0;

$q_kontrib   = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM akun_pengguna WHERE role = 'pengguna'");
$jml_kontrib = mysqli_fetch_assoc($q_kontrib)['jml'] ?? 0;

// 2. Ambil daftar kategori beserta jumlah dataset yang sudah disetujui
$q_kategori = mysqli_query($conn, "
    SELECT k.*, COUNT(d.id_dataset) AS jml_ds
    FROM kategori k
    LEFT JOIN dataset d ON k.id_kategori = d.id_kategori AND d.status = 'disetujui'
    GROUP BY k.id_kategori
    ORDER BY k.id_kategori ASC
");

$daftar_kategori = [];
while ($row_k = mysqli_fetch_assoc($q_kategori)) {
    $daftar_kategori[] = $row_k;
}

// 3. Ambil 3 dataset terbaru yang sudah disetujui
$q_terbaru = mysqli_query($conn, "
    SELECT d.id_dataset, d.judul, d.deskripsi, d.tanggal_unggah,
           k.nama_kategori,
           MAX(b.format) AS format_berkas
    FROM dataset d
    JOIN kategori k ON d.id_kategori = k.id_kategori
    LEFT JOIN berkas_data b ON d.id_dataset = b.id_dataset
    WHERE d.status = 'disetujui'
    GROUP BY d.id_dataset
    ORDER BY d.id_dataset DESC
    LIMIT 3
");

function tglIndo($tanggal) {
    $bulan = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
    ];
    $pecah = explode('-', $tanggal);
    return (int)$pecah[2] . ' ' . $bulan[$pecah[1]] . ' ' . $pecah[0];
}

function slugKategori($nama_kat) {
    $lower = strtolower($nama_kat);
    if (strpos($lower, 'ergonomi') !== false) return 'ergonomi';
    if (strpos($lower, 'kualitas') !== false) return 'kualitas';
    if (strpos($lower, 'produksi') !== false) return 'produksi';
    if (strpos($lower, 'logistik') !== false) return 'logistik';
    return 'ergonomi';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Beranda | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .cari__select {
    border: 0;
    background: transparent;
    font: inherit;
    font-size: 14px;
    color: var(--teks);
    outline: none;
    cursor: pointer;
    padding: 0 8px;
  }
</style>
</head>
<body class="halaman-beranda">

<?php if ($is_login): ?>
<header class="navbar">
  <a href="homepage.php"><img class="navbar__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
  <nav class="navbar__nav">
    <a href="homepage.php" class="aktif"><span>Beranda</span></a>
    <a href="hasil-pencarian.php"><span>Dataset</span></a>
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
    <a href="homepage.php" class="aktif"><span>Beranda</span></a>
    <a href="hasil-pencarian.php"><span>Dataset</span></a>
    <a href="bantuan.php"><span>Bantuan</span></a>
  </nav>
  <div class="navbar__aksi">
    <a class="btn btn--outline" href="masuk.php">Masuk</a>
    <a class="btn" href="daftar.php">Daftar</a>
  </div>
</header>
<?php endif; ?>

<main class="home">
  <section class="hero container">
    <div class="hero__teks">
      <p class="hero__label">Bank Arsip Sistem Informasi SDSS</p>
      <h1><span class="h-hijau">Cari, unduh, dan</span><span class="h-kuning">bagikan dataset</span><span class="h-biru">Teknik Industri UNY</span></h1>
      <p class="hero__desk">Repositori digital terpusat milik Lab SDSS untuk penelitian, praktikum, dan kegiatan akademik. Tanpa perlu meminta data satu per satu ke pengelola lab.</p>
      <form class="cari" action="hasil-pencarian.php" method="GET">
        <input class="cari__input" type="text" name="q" placeholder="Cari judul atau kata kunci">
        <span class="cari__pemisah"></span>
        <select class="cari__select" name="kategori" aria-label="Pilih kategori">
          <option value="0">Semua kategori</option>
          <?php foreach ($daftar_kategori as $k): ?>
            <option value="<?= $k['id_kategori']; ?>"><?= htmlspecialchars($k['nama_kategori']); ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn cari__btn" type="submit">Cari dataset</button>
      </form>
    </div>
    <img class="hero__gambar" src="assets/img/ilustrasi-grafik.png" alt="Ilustrasi grafik batang dan garis">
  </section>

  <section class="stat container">
    <div class="stat__kartu stat__kartu--hijau"><b><?= $jml_ds_pub; ?></b><span>Dataset terpublikasi</span></div>
    <div class="stat__kartu stat__kartu--kuning"><b><?= $jml_kat_cnt; ?></b><span>Kategori dataset</span></div>
    <div class="stat__kartu stat__kartu--koral"><b><?= $jml_kontrib; ?></b><span>Kontributor civitas</span></div>
  </section>

  <section class="seksi container">
    <h2>Telusuri berdasarkan kategori</h2>
    <p class="seksi__sub">Pilih bidang yang kamu butuhkan.</p>
    <div class="kat-grid">
      <?php
        $tema_kat = [
            ['warna' => 'hijau',  'ikon' => 'ic--bulat'],
            ['warna' => 'biru',   'ikon' => 'ic--belah'],
            ['warna' => 'kuning', 'ikon' => 'ic--kotak'],
            ['warna' => 'koral',  'ikon' => 'ic--seperempat']
        ];
      ?>
      <?php foreach ($daftar_kategori as $idx => $kat): ?>
        <?php $t = $tema_kat[$idx % count($tema_kat)]; ?>
        <a class="kat-card" href="hasil-pencarian.php?kategori=<?= $kat['id_kategori']; ?>">
          <span class="kat-card__ikon kat-card__ikon--<?= $t['warna']; ?>"><i class="ic <?= $t['ikon']; ?>"></i></span>
          <h3><?= htmlspecialchars($kat['nama_kategori']); ?></h3>
          <p><?= htmlspecialchars($kat['deskripsi'] ?: 'Kumpulan dataset bidang ' . $kat['nama_kategori'] . '.'); ?></p>
          <b class="kat-card__jml kat-card__jml--<?= $t['warna']; ?>"><?= $kat['jml_ds']; ?> dataset</b>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="seksi container seksi--terbaru">
    <div class="seksi__kepala">
      <h2>Dataset terbaru</h2>
      <a class="link-biru" href="hasil-pencarian.php">Lihat semua dataset</a>
    </div>
    <div class="ds-grid">
      <?php if (mysqli_num_rows($q_terbaru) > 0): ?>
        <?php while ($ds = mysqli_fetch_assoc($q_terbaru)): ?>
          <?php
            $slug = slugKategori($ds['nama_kategori']);
            $desk_ringkas = strlen($ds['deskripsi']) > 95 ? substr($ds['deskripsi'], 0, 92) . '...' : $ds['deskripsi'];
          ?>
          <article class="ds-card">
            <div class="ds-card__atas">
              <span class="cat cat--<?= $slug; ?> ds-card__kat cat-teks--<?= $slug; ?>"><?= htmlspecialchars($ds['nama_kategori']); ?></span>
              <span class="chip"><?= htmlspecialchars($ds['format_berkas'] ?: 'FILE'); ?></span>
            </div>
            <h3><?= htmlspecialchars($ds['judul']); ?></h3>
            <p><?= htmlspecialchars($desk_ringkas); ?></p>
            <div class="ds-card__bawah">
              <small><?= tglIndo($ds['tanggal_unggah']); ?></small>
              <a class="btn btn--outline btn--sm" href="detail-dataset.php?id=<?= $ds['id_dataset']; ?>">Unduh</a>
            </div>
          </article>
        <?php endwhile; ?>
      <?php else: ?>
        <p style="color: var(--muted); grid-column: 1 / -1;">Belum ada dataset yang dipublikasikan.</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="seksi container seksi--cara">
    <h2>Cara menggunakan BASIS</h2>
    <div class="langkah-grid">
      <div class="langkah"><span class="langkah__no langkah__no--hijau">1</span><h3>Daftar dengan NIM/NIP</h3><p>Akun khusus civitas Teknik Industri UNY.</p></div>
      <div class="langkah"><span class="langkah__no langkah__no--biru">2</span><h3>Cari dan unduh</h3><p>Telusuri lewat kategori atau kata kunci, lalu unduh dataset terpublikasi.</p></div>
      <div class="langkah"><span class="langkah__no langkah__no--kuning">3</span><h3>Unggah dataset</h3><p>Isi judul, deskripsi, kategori, dan lampirkan berkas data.</p></div>
      <div class="langkah"><span class="langkah__no langkah__no--koral">4</span><h3>Tunggu tinjauan admin</h3><p>Pantau statusnya: menunggu, disetujui, atau ditolak.</p></div>
    </div>
  </section>

  <section class="cta container">
    <div class="cta__teks">
      <h2>Punya data penelitian atau praktikum?</h2>
      <p>Bagikan ke civitas Teknik Industri UNY. Setiap unggahan ditinjau Lab SDSS agar kualitas data terjaga.</p>
    </div>
    <img class="cta__orn" src="assets/img/ornamen-kiri.svg" alt="">
    <a class="btn btn--putih cta__btn" href="<?= $is_login ? 'form-unggah.php' : 'masuk.php'; ?>">Unggah dataset</a>
  </section>
</main>

<div class="stripe"><i></i><i></i><i></i><i></i></div>
<footer class="footer"><div class="footer__isi"><b>BASIS</b><span>Lab SDSS, Program Studi Teknik Industri, Universitas Negeri Yogyakarta</span></div></footer>
</body>
</html>