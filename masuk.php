<?php
session_start();
include 'koneksi.php';

$pesan_error = "";

if (isset($_POST['login'])) {
    $identitas = mysqli_real_escape_string($conn, $_POST['identitas']);
    $password  = $_POST['password'];

    // Cari akun berdasarkan nim_nip ATAU email
    $query  = "SELECT * FROM akun_pengguna WHERE nim_nip = '$identitas' OR email = '$identitas' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $akun = mysqli_fetch_assoc($result);

        // Cek password (mendukung password_hash maupun teks biasa jika input manual dari phpMyAdmin)
        if (password_verify($password, $akun['password']) || $password === $akun['password']) {
            // Simpan data login ke session
            $_SESSION['login']  = true;
            $_SESSION['id_akun'] = $akun['id_akun'];
            $_SESSION['nama']    = $akun['nama'];
            $_SESSION['nim_nip'] = $akun['nim_nip'];
            $_SESSION['role']    = $akun['role'];
            $_SESSION['status_keanggotaan'] = $akun['status_keanggotaan'];

            // Arahkan sesuai role
            if ($akun['role'] === 'admin') {
                header("Location: admin-dashboard.php");
            } else {
                header("Location: status-pengajuan.php");
            }
            exit;
        } else {
            $pesan_error = "Password yang kamu masukkan salah!";
        }
    } else {
        $pesan_error = "NIM/NIP atau Email tidak ditemukan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .alert-err { background: #fee7e7; color: #d64545; padding: 10px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 14px; text-align: center; }
</style>
</head>
<body class="halaman-auth">
<a href="homepage.php"><img class="auth__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
<main class="auth auth--masuk">
  <section class="auth__kartu">
    <h1>Masuk</h1>
    <p class="auth__sub">Pengguna dan admin masuk lewat halaman yang sama.</p>

    <?php if ($pesan_error != ""): ?>
      <div class="alert-err"><?= $pesan_error; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
      <div class="field">
        <label for="identitas">NIM / NIP atau email</label>
        <input class="input" id="identitas" name="identitas" type="text" placeholder="Masukkan NIM/NIP atau email" required>
      </div>
      <div class="field">
        <label for="pw">Password</label>
        <input class="input" id="pw" name="password" type="password" placeholder="Masukkan password" required>
      </div>
      <a class="auth__lupa" href="#">Lupa password?</a>
      <button class="btn btn--block auth__btn" type="submit" name="login">Masuk</button>
    </form>

    <p class="auth__hint">Kamu akan diarahkan sesuai peran akun.</p>
    <p class="auth__alt">Belum punya akun? <a href="daftar.php">Daftar sekarang</a></p>
  </section>
  <div class="auth__maskot auth__maskot--rubah"><img src="assets/img/maskot-rubah.png" alt="Maskot rubah"></div>
</main>
<img class="auth__orn auth__orn--kiri" src="assets/img/ornamen-kiri.svg" alt="">
<img class="auth__orn auth__orn--kanan" src="assets/img/ornamen-kanan.svg" alt="">
</body>
</html>