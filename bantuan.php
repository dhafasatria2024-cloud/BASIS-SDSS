<?php
session_start();
include 'koneksi.php';

$is_login = isset($_SESSION['login']) && $_SESSION['login'] === true;
if ($is_login) {
    $nama_user      = $_SESSION['nama'];
    $status_anggota = ucfirst($_SESSION['status_keanggotaan']);
    $words          = explode(" ", trim($nama_user));
    $inisial        = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bantuan dan Panduan | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  html { scroll-behavior: smooth; }
  .faq { cursor: pointer; }
  .faq p { display: none; }
  .faq.faq--buka p { display: block; }
  .faq__q svg { transition: transform .2s ease; }
  .faq.faq--buka .faq__q svg { transform: rotate(180deg); }
</style>
</head>
<body>

<?php if ($is_login): ?>
<header class="navbar">
  <a href="homepage.php"><img class="navbar__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
  <nav class="navbar__nav">
    <a href="homepage.php"><span>Beranda</span></a>
    <a href="hasil-pencarian.php"><span>Dataset</span></a>
    <a href="form-unggah.php"><span>Unggah</span></a>
    <a href="status-pengajuan.php"><span>Pengajuan saya</span></a>
    <a href="bantuan.php" class="aktif"><span>Bantuan</span></a>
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
    <a href="hasil-pencarian.php"><span>Dataset</span></a>
    <a href="bantuan.php" class="aktif"><span>Bantuan</span></a>
  </nav>
  <div class="navbar__aksi">
    <a class="btn btn--outline" href="masuk.php">Masuk</a>
    <a class="btn" href="daftar.php">Daftar</a>
  </div>
</header>
<?php endif; ?>

<section class="band" style="height:121px">
  <div class="band__isi">
    <p class="crumb">Beranda / Bantuan</p>
    <h1>Bantuan dan panduan</h1>
    <p class="band__sub">Cara memakai BASIS dari mendaftar sampai mengunggah.</p>
  </div>
  <img class="band__orn" src="assets/img/ornamen-kanan.svg" alt="">
</section>

<main class="main main--bantuan" style="min-height:1657px; padding-bottom: 60px;">
  <div class="container bantuan-layout">
    <aside class="card toc">
      <h3>Di halaman ini</h3>
      <a class="toc__item toc__item--aktif" href="#mulai">Mulai cepat</a>
      <a class="toc__item" href="#status">Status pengajuan</a>
      <a class="toc__item" href="#ketentuan">Ketentuan dataset</a>
      <a class="toc__item" href="#faq">Pertanyaan umum</a>
      <a class="toc__item" href="#hubungi">Hubungi admin</a>
    </aside>

    <div class="bantuan-isi">
      <h2 id="mulai">Mulai cepat</h2>
      <div class="mulai-grid">
        <div class="card mulai"><span class="langkah__no langkah__no--hijau">1</span><h3>Daftar dengan NIM/NIP</h3><p>Akun khusus civitas Teknik Industri UNY.</p></div>
        <div class="card mulai"><span class="langkah__no langkah__no--biru">2</span><h3>Cari dan unduh</h3><p>Telusuri lewat kategori atau kata kunci, lalu unduh.</p></div>
        <div class="card mulai"><span class="langkah__no langkah__no--kuning">3</span><h3>Unggah dataset</h3><p>Isi judul, deskripsi, kategori, lampirkan berkas.</p></div>
        <div class="card mulai"><span class="langkah__no langkah__no--koral">4</span><h3>Tunggu tinjauan admin</h3><p>Pantau status: menunggu, disetujui, atau ditolak.</p></div>
      </div>

      <h2 id="status">Status pengajuan</h2>
      <section class="card status-kartu">
        <div class="alur"><span class="badge badge--menunggu">Menunggu</span><p>Berkasmu sedang diperiksa admin Lab SDSS.</p></div>
        <div class="alur"><span class="badge badge--disetujui">Disetujui</span><p>Dataset sudah tampil dan bisa diunduh civitas.</p></div>
        <div class="alur"><span class="badge badge--ditolak">Ditolak</span><p>Ada yang perlu diperbaiki. Baca catatan admin, lalu unggah ulang.</p></div>
      </section>

      <h2 id="ketentuan">Ketentuan dataset</h2>
      <section class="card ketentuan">
        <ul>
          <li>Format berkas XLSX atau CSV.</li>
          <li>Ukuran maksimal 10 MB per berkas.</li>
          <li>Hapus data pribadi atau samarkan identitas responden.</li>
          <li>Cantumkan sumber dan tahun pengambilan data.</li>
          <li>Satu dataset hanya masuk ke satu kategori.</li>
        </ul>
      </section>

      <h2 id="faq">Pertanyaan umum</h2>
      <div class="faq-daftar">
        <div class="card faq faq--buka">
          <div class="faq__q"><b>Siapa yang boleh mengunduh dataset?</b><svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></div>
          <p>Semua civitas Teknik Industri UNY (mahasiswa maupun dosen) yang akunnya telah terdaftar dan diverifikasi oleh admin Lab SDSS.</p>
        </div>

        <div class="card faq">
          <div class="faq__q"><b>Berapa lama tinjauan admin?</b><svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></div>
          <p>Proses tinjauan berkas dan metadata oleh admin Lab SDSS umumnya memakan waktu 1–3 hari kerja sejak dataset diunggah.</p>
        </div>

        <div class="card faq">
          <div class="faq__q"><b>Bagaimana jika dataset saya ditolak?</b><svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></div>
          <p>Buka halaman <b>Pengajuan saya</b> untuk membaca catatan penolakan dari admin, perbaiki berkas atau deskripsinya, lalu unggah ulang melalui menu <b>Unggah</b>.</p>
        </div>

        <div class="card faq">
          <div class="faq__q"><b>Apakah saya bisa mengubah dataset yang sudah disetujui?</b><svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></div>
          <p>Dataset yang sudah disetujui dan dipublikasikan tidak dapat diedit langsung. Jika ada pembaruan data, silakan unggah versi baru atau hubungi admin Lab SDSS.</p>
        </div>

        <div class="card faq">
          <div class="faq__q"><b>Bagaimana jika lupa password?</b><svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></div>
          <p>Silakan hubungi asisten atau admin Lab SDSS dengan menyertakan bukti NIM/NIP dan email UNY terdaftar untuk melakukan pengaturan ulang kata sandi.</p>
        </div>
      </div>

      <section class="bantuan-cta" id="hubungi">
        <div><h2>Masih butuh bantuan?</h2><p>Hubungi admin Lab SDSS dan kami bantu.</p></div>
        <a class="btn btn--putih" href="mailto:sdss@uny.ac.id?subject=Bantuan%20BASIS%20Lab%20SDSS">Hubungi admin</a>
      </section>
    </div>
  </div>
</main>

<div class="stripe"><i></i><i></i><i></i><i></i></div>
<footer class="footer"><div class="footer__isi"><b>BASIS</b><span>Lab SDSS, Program Studi Teknik Industri, Universitas Negeri Yogyakarta</span></div></footer>

<script>
document.querySelectorAll('.faq').forEach(function(item) {
  item.addEventListener('click', function() {
    this.classList.toggle('faq--buka');
  });
});

document.querySelectorAll('.toc__item').forEach(function(link) {
  link.addEventListener('click', function() {
    document.querySelectorAll('.toc__item').forEach(l => l.classList.remove('toc__item--aktif'));
    this.classList.add('toc__item--aktif');
  });
});
</script>
</body>
</html>