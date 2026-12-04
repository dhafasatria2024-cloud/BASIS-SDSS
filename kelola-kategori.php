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

$nama_admin = $_SESSION['nama'];
$words      = explode(" ", trim($nama_admin));
$inisial    = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));

// Badge jumlah antrean menunggu
$q_total_menunggu = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE status = 'menunggu'");
$jml_menunggu     = mysqli_fetch_assoc($q_total_menunggu)['jml'] ?? 0;

$pesan_error  = "";
$pesan_sukses = "";

// 1. Proses Hapus Kategori
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];

    // Cek apakah masih ada dataset yang memakai kategori ini
    $cek_ds = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE id_kategori = $id_hapus");
    $jml_ds = mysqli_fetch_assoc($cek_ds)['jml'] ?? 0;

    if ($jml_ds > 0) {
        $pesan_error = "Kategori tidak dapat dihapus karena masih digunakan oleh $jml_ds dataset.";
    } else {
        if (mysqli_query($conn, "DELETE FROM kategori WHERE id_kategori = $id_hapus")) {
            echo "<script>alert('Kategori berhasil dihapus!'); window.location.href = 'kelola-kategori.php';</script>";
            exit;
        } else {
            $pesan_error = "Gagal menghapus kategori: " . mysqli_error($conn);
        }
    }
}

// 2. Proses Tambah atau Ubah Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_kategori'])) {
    $id_edit       = isset($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : 0;
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');

    if ($nama_kategori === '') {
        $pesan_error = "Nama kategori wajib diisi!";
    } else {
        $nama_safe = mysqli_real_escape_string($conn, $nama_kategori);
        $desk_safe = mysqli_real_escape_string($conn, $deskripsi);

        if ($id_edit > 0) {
            $sql = "UPDATE kategori SET nama_kategori = '$nama_safe', deskripsi = '$desk_safe' WHERE id_kategori = $id_edit";
            if (mysqli_query($conn, $sql)) {
                echo "<script>alert('Kategori berhasil diperbarui!'); window.location.href = 'kelola-kategori.php';</script>";
                exit;
            } else {
                $pesan_error = "Gagal memperbarui kategori: " . mysqli_error($conn);
            }
        } else {
            $sql = "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('$nama_safe', '$desk_safe')";
            if (mysqli_query($conn, $sql)) {
                echo "<script>alert('Kategori baru berhasil ditambahkan!'); window.location.href = 'kelola-kategori.php';</script>";
                exit;
            } else {
                $pesan_error = "Gagal menambahkan kategori: " . mysqli_error($conn);
            }
        }
    }
}

// 3. Cek jika sedang dalam mode Ubah (?edit=ID)
$data_edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $id_edit_get = (int)$_GET['edit'];
    $q_edit      = mysqli_query($conn, "SELECT * FROM kategori WHERE id_kategori = $id_edit_get LIMIT 1");
    if (mysqli_num_rows($q_edit) > 0) {
        $data_edit = mysqli_fetch_assoc($q_edit);
    }
}

// 4. Ambil semua kategori beserta jumlah dataset-nya
$q_kategori = mysqli_query($conn, "
    SELECT k.*, COUNT(d.id_dataset) AS jml_dataset
    FROM kategori k
    LEFT JOIN dataset d ON k.id_kategori = d.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.id_kategori ASC
");

function classKategori($nama_kat) {
    $lower = strtolower($nama_kat);
    if (strpos($lower, 'ergonomi') !== false) return 'cat--ergonomi';
    if (strpos($lower, 'kualitas') !== false) return 'cat--kualitas';
    if (strpos($lower, 'produksi') !== false) return 'cat--produksi';
    if (strpos($lower, 'logistik') !== false) return 'cat--logistik';
    return 'cat--ergonomi';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Kategori | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .form-kat { height: auto !important; position: relative; z-index: 20; }
  .alert-err { background: var(--merah-soft); color: var(--merah-teks); padding: 12px 16px; border-radius: 12px; font-size: 13.5px; margin-bottom: 16px; }
</style>
</head>
<body class="halaman-admin">
<div class="admin" style="min-height:1024px">
  <aside class="side">
    <a href="admin-dashboard.php"><img class="side__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
    <p class="side__label">Admin Lab SDSS</p>
    <nav class="side__menu">
      <a class="side__item side__item--hijau" href="admin-dashboard.php"><i class="ic ic--bulat"></i><span>Dashboard</span></a>
      <a class="side__item side__item--kuning" href="antrean-verifikasi.php"><i class="ic ic--belah"></i><span>Antrean verifikasi</span><em><?= $jml_menunggu; ?></em></a>
      <a class="side__item side__item--biru aktif" href="kelola-kategori.php"><i class="ic ic--kotak"></i><span>Kelola kategori</span></a>
      <a class="side__item side__item--koral" href="kelola-akun.php"><i class="ic ic--seperempat"></i><span>Kelola akun</span></a>
    </nav>
    <a class="side__user" href="masuk.php"><span class="avatar avatar--admin"><?= $inisial; ?></span><span><b><?= htmlspecialchars($nama_admin); ?></b><small>Keluar</small></span></a>
  </aside>

  <div class="admin__kanan">
    <header class="topbar">
      <p>Admin / Kelola kategori</p>
      <div class="topbar__user"><b><?= htmlspecialchars($nama_admin); ?></b><span class="avatar avatar--admin avatar--38"><?= $inisial; ?></span></div>
    </header>

    <main class="admin__main">
      <div class="admin__kepala">
        <div>
          <h1 class="admin__judul">Kelola kategori</h1>
          <p class="admin__sub">Tambah, ubah, atau hapus kategori dataset.</p>
        </div>
        <a class="btn" href="kelola-kategori.php">+ Tambah kategori</a>
      </div>

      <?php if ($pesan_error !== ""): ?>
        <div class="alert-err"><?= $pesan_error; ?></div>
      <?php endif; ?>

      <div class="kat-grid-admin">
        <div>
          <div class="tabel-wrap">
            <table class="tabel tabel--kat">
              <thead>
                <tr>
                  <th>Nama kategori</th>
                  <th>Deskripsi</th>
                  <th>Dataset</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (mysqli_num_rows($q_kategori) > 0): ?>
                  <?php while ($row = mysqli_fetch_assoc($q_kategori)): ?>
                    <?php $kat_cls = classKategori($row['nama_kategori']); ?>
                    <tr>
                      <td class="td-kat">
                        <span class="cat <?= $kat_cls; ?> cat--netral"><span><?= htmlspecialchars($row['nama_kategori']); ?></span></span>
                      </td>
                      <td class="muted kecil-teks"><?= htmlspecialchars($row['deskripsi'] ?: '-'); ?></td>
                      <td><?= $row['jml_dataset']; ?></td>
                      <td class="aksi-sel">
                        <a class="link-biru" href="?edit=<?= $row['id_kategori']; ?>">Ubah</a>
                        <a class="link-merah" href="?hapus=<?= $row['id_kategori']; ?>" onclick="return confirm('Yakin ingin menghapus kategori ini?')">Hapus</a>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="4" style="text-align:center; padding: 36px; color: var(--muted);">Belum ada kategori.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="peringatan">
            <b>Sebelum menghapus kategori</b>
            <p>Pindahkan dulu dataset di dalamnya ke kategori lain.</p>
          </div>
        </div>

        <aside class="card form-kat">
          <form method="POST" action="kelola-kategori.php">
            <h2><?= $data_edit ? 'Ubah kategori' : 'Tambah kategori'; ?></h2>
            <input type="hidden" name="id_kategori" value="<?= $data_edit ? $data_edit['id_kategori'] : 0; ?>">

            <div class="field">
              <label for="nk">Nama kategori <i class="req">*</i></label>
              <input class="input" id="nk" name="nama_kategori" type="text" placeholder="Contoh: Perancangan Sistem Kerja" value="<?= htmlspecialchars($data_edit['nama_kategori'] ?? ''); ?>" required>
            </div>

            <div class="field">
              <label for="dk">Deskripsi</label>
              <textarea class="input" id="dk" name="deskripsi" placeholder="Ringkasan isi kategori"><?= htmlspecialchars($data_edit['deskripsi'] ?? ''); ?></textarea>
            </div>

            <div class="form-aksi form-aksi--kat">
              <a class="btn btn--outline" href="kelola-kategori.php">Batal</a>
              <button class="btn" type="submit" name="simpan_kategori"><?= $data_edit ? 'Simpan perubahan' : 'Simpan kategori'; ?></button>
            </div>
          </form>
        </aside>
      </div>
    </main>
  </div>
</div>
</body>
</html>