<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("Location: masuk.php");
    exit;
}

// Proses logout jika diklik
if (isset($_GET['keluar'])) {
    session_unset();
    session_destroy();
    header("Location: masuk.php");
    exit;
}

$id_akun = (int)$_SESSION['id_akun'];
$pesan_sukses = "";
$pesan_error  = "";

// 1. Proses Simpan Perubahan Data Diri (Nama & Email)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama_baru  = trim($_POST['nama'] ?? '');
    $email_baru = trim($_POST['email'] ?? '');

    if ($nama_baru === '' || $email_baru === '') {
        $pesan_error = "Nama lengkap dan email wajib diisi.";
    } elseif (!filter_var($email_baru, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = "Format email tidak valid.";
    } else {
        $nama_safe  = mysqli_real_escape_string($conn, $nama_baru);
        $email_safe = mysqli_real_escape_string($conn, $email_baru);

        // Pastikan email belum dipakai akun lain
        $cek_email = mysqli_query($conn, "SELECT id_akun FROM akun_pengguna WHERE email = '$email_safe' AND id_akun != $id_akun LIMIT 1");
        if (mysqli_num_rows($cek_email) > 0) {
            $pesan_error = "Email tersebut sudah terdaftar pada akun lain.";
        } else {
            $sql_upd = "UPDATE akun_pengguna SET nama = '$nama_safe', email = '$email_safe' WHERE id_akun = $id_akun";
            if (mysqli_query($conn, $sql_upd)) {
                $_SESSION['nama'] = $nama_baru;
                $pesan_sukses = "Data diri berhasil diperbarui.";
            } else {
                $pesan_error = "Gagal memperbarui data diri: " . mysqli_error($conn);
            }
        }
    }
}

// 2. Proses Perbarui Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_password'])) {
    $pw_lama = $_POST['password_lama'] ?? '';
    $pw_baru = $_POST['password_baru'] ?? '';
    $pw_konf = $_POST['konfirmasi_password'] ?? '';

    if ($pw_lama === '' || $pw_baru === '' || $pw_konf === '') {
        $pesan_error = "Semua kolom password wajib diisi.";
    } elseif (strlen($pw_baru) < 8) {
        $pesan_error = "Password baru minimal 8 karakter.";
    } elseif ($pw_baru !== $pw_konf) {
        $pesan_error = "Konfirmasi password baru tidak cocok.";
    } else {
        $q_pw = mysqli_query($conn, "SELECT password FROM akun_pengguna WHERE id_akun = $id_akun LIMIT 1");
        $row_pw = mysqli_fetch_assoc($q_pw);

        if ($row_pw && password_verify($pw_lama, $row_pw['password'])) {
            $hash_baru = mysqli_real_escape_string($conn, password_hash($pw_baru, PASSWORD_DEFAULT));
            if (mysqli_query($conn, "UPDATE akun_pengguna SET password = '$hash_baru' WHERE id_akun = $id_akun")) {
                $pesan_sukses = "Password berhasil diperbarui.";
            } else {
                $pesan_error = "Gagal memperbarui password: " . mysqli_error($conn);
            }
        } else {
            $pesan_error = "Password lama yang kamu masukkan salah.";
        }
    }
}

// 3. Ambil data terbaru akun pengguna & jumlah dataset yang diunggah
$q_user = mysqli_query($conn, "SELECT * FROM akun_pengguna WHERE id_akun = $id_akun LIMIT 1");
$user   = mysqli_fetch_assoc($q_user);

$q_jml_ds = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE id_akun = $id_akun");
$jml_ds   = mysqli_fetch_assoc($q_jml_ds)['jml'] ?? 0;

$nama_user      = $user['nama'];
$status_anggota = ucfirst($user['status_keanggotaan']);
$label_nomor    = strtolower($user['status_keanggotaan']) === 'dosen' ? 'NIP' : 'NIM';
$is_verified    = ($user['status_verifikasi'] ?? 'terverifikasi') === 'terverifikasi';

$words   = explode(" ", trim($nama_user));
$inisial = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Profil Saya | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .profil-kiri { height: auto !important; }
  .form-profil { height: auto !important; }
  .alert-ok { background: var(--hijau-soft); color: var(--hijau-teks); padding: 12px 16px; border-radius: 12px; font-size: 13.5px; margin-bottom: 16px; }
  .alert-err { background: var(--merah-soft); color: var(--merah-teks); padding: 12px 16px; border-radius: 12px; font-size: 13.5px; margin-bottom: 16px; }
</style>
</head>
<body>
<header class="navbar">
  <a href="homepage.php"><img class="navbar__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
  <nav class="navbar__nav">
    <a href="homepage.php"><span>Beranda</span></a>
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

<section class="band" style="height:120px">
  <div class="band__isi">
    <p class="crumb">Beranda / Profil saya</p>
    <h1>Profil saya</h1>
    <p class="band__sub">Ubah data diri dan password.</p>
  </div>
  <img class="band__orn" src="assets/img/ornamen-kanan.svg" alt="">
</section>

<main class="main main--profil" style="min-height:884px; padding-bottom: 60px;">
  <div class="container profil-layout">
    <aside class="card profil-kiri">
      <span class="avatar avatar--besar"><?= $inisial; ?></span>
      <h2><?= htmlspecialchars($nama_user); ?></h2>
      <p class="profil-sub"><?= $status_anggota; ?> · <?= $label_nomor; ?> <?= htmlspecialchars($user['nim_nip']); ?></p>
      <?php if ($is_verified): ?>
        <span class="badge badge--terverifikasi">Terverifikasi</span>
      <?php else: ?>
        <span class="badge badge--menunggu">Menunggu verifikasi</span>
      <?php endif; ?>
      <hr>
      <dl>
        <dt>ID Akun</dt><dd>#<?= $user['id_akun']; ?></dd>
        <dt>Dataset diunggah</dt><dd><?= $jml_ds; ?> dataset</dd>
      </dl>
      <a class="btn btn--outline btn--block" href="?keluar=1" style="margin-top: 18px;" onclick="return confirm('Yakin ingin keluar dari akun?')">Keluar akun</a>
    </aside>

    <div class="profil-kanan">
      <?php if ($pesan_sukses !== ""): ?>
        <div class="alert-ok"><?= $pesan_sukses; ?></div>
      <?php endif; ?>
      <?php if ($pesan_error !== ""): ?>
        <div class="alert-err"><?= $pesan_error; ?></div>
      <?php endif; ?>

      <section class="card form-profil">
        <form method="POST" action="">
          <h2>Data diri</h2>
          <div class="grid-2">
            <div class="field">
              <label for="nama">Nama lengkap</label>
              <input class="input" id="nama" name="nama" type="text" value="<?= htmlspecialchars($user['nama']); ?>" required>
            </div>
            <div class="field">
              <label for="nim_nip">NIM / NIP</label>
              <input class="input input--ro" id="nim_nip" type="text" value="<?= htmlspecialchars($user['nim_nip']); ?>" readonly>
              <p class="hint">Hubungi admin jika NIM/NIP salah.</p>
            </div>
            <div class="field">
              <label for="status_keanggotaan">Status keanggotaan</label>
              <input class="input input--ro" id="status_keanggotaan" type="text" value="<?= $status_anggota; ?>" readonly>
            </div>
            <div class="field">
              <label for="email">Email</label>
              <input class="input" id="email" name="email" type="email" value="<?= htmlspecialchars($user['email']); ?>" required>
            </div>
          </div>
          <button class="btn" type="submit" name="simpan_profil">Simpan perubahan</button>
        </form>
      </section>

      <section class="card form-profil form-profil--pw">
        <form method="POST" action="">
          <h2>Ubah password</h2>
          <div class="grid-2">
            <div class="field">
              <label for="pw_lama">Password lama</label>
              <input class="input" id="pw_lama" name="password_lama" type="password" placeholder="Masukkan password lama" required>
            </div>
            <span></span>
            <div class="field">
              <label for="pw_baru">Password baru</label>
              <input class="input" id="pw_baru" name="password_baru" type="password" placeholder="Minimal 8 karakter" required>
            </div>
            <div class="field">
              <label for="pw_konf">Konfirmasi password baru</label>
              <input class="input" id="pw_konf" name="konfirmasi_password" type="password" placeholder="Ulangi password baru" required>
            </div>
          </div>
          <button class="btn" type="submit" name="ubah_password">Perbarui password</button>
        </form>
      </section>
    </div>
  </div>
</main>

<div class="stripe"><i></i><i></i><i></i><i></i></div>
<footer class="footer"><div class="footer__isi"><b>BASIS</b><span>Lab SDSS, Program Studi Teknik Industri, Universitas Negeri Yogyakarta</span></div></footer>
</body>
</html>