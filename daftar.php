<?php
include 'koneksi.php';

$pesan_error = "";
$pesan_sukses = "";

if (isset($_POST['daftar'])) {
    $nama   = mysqli_real_escape_string($conn, $_POST['nama']);
    $nim    = mysqli_real_escape_string($conn, $_POST['nim_nip']);
    $status = mysqli_real_escape_string($conn, $_POST['status_keanggotaan']);
    $email  = mysqli_real_escape_string($conn, $_POST['email']);
    $pass   = $_POST['password'];
    $role   = 'pengguna'; // Default role pendaftar baru

    // Cek apakah NIM/NIP atau Email sudah terdaftar
    $cek = mysqli_query($conn, "SELECT * FROM akun_pengguna WHERE nim_nip = '$nim' OR email = '$email'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan_error = "NIM/NIP atau Email sudah terdaftar!";
    } else {
        // Enkripsi password
        $pass_hash = password_hash($pass, PASSWORD_DEFAULT);

        $query = "INSERT INTO akun_pengguna (nama, nim_nip, email, password, role, status_keanggotaan) 
                  VALUES ('$nama', '$nim', '$email', '$pass_hash', '$role', '$status')";

        if (mysqli_query($conn, $query)) {
            echo "<script>
                    alert('Pendaftaran berhasil! Silakan masuk menggunakan akunmu.');
                    window.location.href = 'masuk.php';
                  </script>";
            exit;
        } else {
            $pesan_error = "Gagal mendaftar: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .radio, .setuju { cursor: pointer; user-select: none; }
  .radio input[type="radio"], .setuju input[type="checkbox"] { display: none; }
  .setuju .cek--on::after { content: "✓"; color: #fff; font-size: 13px; font-weight: 700; }
  .alert-err { background: #fee7e7; color: #d64545; padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 14px; text-align: center; }
</style>
</head>
<body class="halaman-auth">
<a href="homepage.php"><img class="auth__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
<main class="auth auth--daftar">
  <section class="auth__kartu">
    <h1>Daftar</h1>
    <p class="auth__sub">Khusus civitas Teknik Industri UNY.</p>

    <?php if ($pesan_error != ""): ?>
      <div class="alert-err"><?= $pesan_error; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
      <div class="field">
        <label for="nama">Nama lengkap <i class="req">*</i></label>
        <input class="input" id="nama" name="nama" type="text" placeholder="Masukkan nama lengkap" required>
      </div>
      <div class="field">
        <label for="nim">NIM / NIP <i class="req">*</i></label>
        <input class="input" id="nim" name="nim_nip" type="text" placeholder="Masukkan NIM atau NIP" required>
      </div>
      <div class="field">
        <span class="label">Status keanggotaan <i class="req">*</i></span>
        <div class="radio-2">
          <label class="radio radio--on" onclick="pilihStatus(this)">
            <input type="radio" name="status_keanggotaan" value="mahasiswa" checked>
            <span class="radio__bulat"></span>Mahasiswa
          </label>
          <label class="radio" onclick="pilihStatus(this)">
            <input type="radio" name="status_keanggotaan" value="dosen">
            <span class="radio__bulat"></span>Dosen
          </label>
        </div>
      </div>
      <div class="field">
        <label for="email">Email <i class="req">*</i></label>
        <input class="input" id="email" name="email" type="email" placeholder="nama@students.uny.ac.id" required>
      </div>
      <div class="field">
        <label for="pw">Password <i class="req">*</i></label>
        <input class="input" id="pw" name="password" type="password" minlength="8" placeholder="Minimal 8 karakter" required>
      </div>
      <label class="setuju" onclick="toggleSetuju(this)">
        <input type="checkbox" name="setuju" required>
        <span class="cek"></span>Saya setuju dengan ketentuan penggunaan BASIS
      </label>
      <button class="btn btn--block auth__btn" type="submit" name="daftar">Daftar</button>
    </form>

    <p class="auth__alt">Sudah punya akun? <a href="masuk.php">Masuk</a></p>
  </section>
  <p class="auth__catatan">Akun aktif setelah keanggotaanmu diverifikasi admin Lab SDSS.</p>
  <div class="auth__maskot auth__maskot--katak"><img src="assets/img/maskot-katak.png" alt="Maskot katak"></div>
</main>
<img class="auth__orn auth__orn--kiri" src="assets/img/ornamen-kiri.svg" alt="">
<img class="auth__orn auth__orn--kanan" src="assets/img/ornamen-kanan.svg" alt="">

<script>
  function pilihStatus(el) {
    document.querySelectorAll('.radio').forEach(r => r.classList.remove('radio--on'));
    el.classList.add('radio--on');
    el.querySelector('input').checked = true;
  }
  function toggleSetuju(el) {
    const cb = el.querySelector('input');
    const box = el.querySelector('.cek');
    setTimeout(() => {
      if (cb.checked) box.classList.add('cek--on');
      else box.classList.remove('cek--on');
    }, 10);
  }
</script>
</body>
</html>