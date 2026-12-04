<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['login'])) {
    header("Location: masuk.php");
    exit;
}

$id_akun        = $_SESSION['id_akun'];
$nama_user      = $_SESSION['nama'];
$status_anggota = ucfirst($_SESSION['status_keanggotaan']);

$words   = explode(" ", trim($nama_user));
$inisial = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));

$kategori_list = mysqli_query($conn, "SELECT * FROM kategori ORDER BY id_kategori ASC");
$pesan_error   = "";

if (isset($_POST['kirim_dataset'])) {
    $judul       = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi   = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $id_kategori = mysqli_real_escape_string($conn, $_POST['id_kategori']);
    $tanggal     = date('Y-m-d');
    $status      = 'menunggu';

    if (isset($_FILES['berkas']) && $_FILES['berkas']['error'] === 0) {
        $nama_asli = $_FILES['berkas']['name'];
        $ukuran    = $_FILES['berkas']['size'];
        $tmp_name  = $_FILES['berkas']['tmp_name'];
        $ekstensi  = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));

        $ekstensi_izin = ['xlsx', 'xls', 'csv'];
        $maks_ukuran   = 10 * 1024 * 1024;

        if (!in_array($ekstensi, $ekstensi_izin)) {
            $pesan_error = "Format ." . htmlspecialchars($ekstensi) . " tidak didukung. Gunakan XLSX atau CSV.";
        } elseif ($ukuran > $maks_ukuran) {
            $pesan_error = "Ukuran berkas melebihi batas maksimal 10 MB.";
        } else {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            $nama_baru   = time() . "_" . str_replace(" ", "_", basename($nama_asli));
            $path_simpan = "uploads/" . $nama_baru;

            if (move_uploaded_file($tmp_name, $path_simpan)) {
                $sql_ds = "INSERT INTO dataset (judul, deskripsi, status, tanggal_unggah, id_akun, id_kategori) VALUES ('$judul', '$deskripsi', '$status', '$tanggal', '$id_akun', '$id_kategori')";

                if (mysqli_query($conn, $sql_ds)) {
                    $id_dataset_baru = mysqli_insert_id($conn);
                    $format_upper    = strtoupper($ekstensi);
                    $nama_clean      = mysqli_real_escape_string($conn, $nama_asli);

                    $sql_berkas = "INSERT INTO berkas_data (format, nama_berkas, ukuran, path_file, id_dataset) VALUES ('$format_upper', '$nama_clean', '$ukuran', '$path_simpan', '$id_dataset_baru')";
                    mysqli_query($conn, $sql_berkas);

                    echo "<script>alert('Dataset berhasil dikirim untuk ditinjau admin!'); window.location.href = 'status-pengajuan.php';</script>";
                    exit;
                } else {
                    $pesan_error = "Gagal menyimpan data ke database: " . mysqli_error($conn);
                }
            } else {
                $pesan_error = "Gagal mengunggah berkas ke server.";
            }
        }
    } else {
        $pesan_error = "Silakan pilih berkas data (XLSX atau CSV) terlebih dahulu.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Unggah Dataset | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .form-card { height: auto !important; min-height: 781px; }
  .dropzone { cursor: pointer; transition: border-color .2s, background .2s; }
  .dropzone.dragover { border-color: var(--biru); background: #eaf3fc; }
  .alert-err { background: var(--merah-soft); color: var(--merah-teks); padding: 12px 16px; border-radius: 12px; font-size: 13.5px; margin-bottom: 16px; }
</style>
</head>
<body>
<header class="navbar">
  <a href="homepage.php"><img class="navbar__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
  <nav class="navbar__nav">
    <a href="homepage.php"><span>Beranda</span></a>
    <a href="hasil-pencarian.php"><span>Dataset</span></a>
    <a href="form-unggah.php" class="aktif"><span>Unggah</span></a>
    <a href="status-pengajuan.php"><span>Pengajuan saya</span></a>
    <a href="bantuan.php"><span>Bantuan</span></a>
  </nav>
  <a class="navbar__akun" href="profil.php">
    <span class="avatar avatar--36"><?= $inisial; ?></span>
    <span class="navbar__nama"><b><?= htmlspecialchars($nama_user); ?></b><small><?= $status_anggota; ?></small></span>
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
  </a>
</header>

<section class="band" style="height:121px">
  <div class="band__isi">
    <p class="crumb">Beranda / Unggah dataset</p>
    <h1>Unggah dataset</h1>
    <p class="band__sub">Dataset ditinjau admin Lab SDSS sebelum dipublikasikan.</p>
  </div>
  <img class="band__orn" src="assets/img/ornamen-kanan.svg" alt="">
</section>

<main class="main main--unggah" style="min-height:943px; padding-bottom: 60px;">
  <div class="container unggah-layout">
    <form class="card form-card" action="" method="POST" enctype="multipart/form-data">
      <?php if ($pesan_error != ""): ?>
        <div class="alert-err"><?= $pesan_error; ?></div>
      <?php endif; ?>

      <div class="field">
        <label for="judul">Judul dataset <i class="req">*</i></label>
        <input class="input" id="judul" name="judul" type="text" placeholder="Contoh: Data Cacat Produksi Line A" required>
      </div>

      <div class="field">
        <label for="desk">Deskripsi <i class="req">*</i></label>
        <textarea class="input" id="desk" name="deskripsi" placeholder="Jelaskan isi data, cara pengambilan, dan periodenya." required></textarea>
        <p class="hint">Deskripsi yang jelas mempercepat proses tinjauan.</p>
      </div>

      <div class="field">
        <label for="kat">Kategori <i class="req">*</i></label>
        <div class="select">
          <select id="kat" name="id_kategori" required>
            <option value="">Pilih kategori</option>
            <?php while ($kat = mysqli_fetch_assoc($kategori_list)): ?>
              <option value="<?= $kat['id_kategori']; ?>"><?= htmlspecialchars($kat['nama_kategori']); ?></option>
            <?php endwhile; ?>
          </select>
          <svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </div>
      </div>

      <div class="field">
        <span class="label">Berkas data<i class="req">*</i></span>
        <label class="dropzone" id="dropzone" for="input-berkas">
          <span class="dropzone__ikon">
            <svg viewBox="0 0 24 24" fill="none" stroke="#0070d3" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
          </span>
          <p>Seret berkas ke sini atau <b>pilih berkas</b></p>
          <small>Format XLSX atau CSV · maksimal 10 MB per berkas</small>
        </label>
        <input type="file" id="input-berkas" name="berkas" accept=".xlsx,.xls,.csv" style="display:none;" required>
        <div id="preview-berkas"></div>
      </div>

      <div class="form-aksi">
        <a class="btn btn--outline" href="status-pengajuan.php">Batal</a>
        <button class="btn" type="submit" name="kirim_dataset">Kirim untuk ditinjau</button>
      </div>
    </form>

    <aside class="unggah-kanan">
      <section class="card panel">
        <h2>Sebelum mengunggah</h2>
        <ul class="centang">
          <li><span><svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Format berkas XLSX atau CSV.</li>
          <li><span><svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Hapus atau samarkan data pribadi.</li>
          <li><span><svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Cantumkan sumber dan periode data.</li>
          <li><span><svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>Pilih satu kategori yang paling sesuai.</li>
        </ul>
      </section>
      <section class="card panel panel--alur">
        <h2>Alur tinjauan</h2>
        <div class="alur"><span class="badge badge--menunggu">Menunggu</span><p>Admin memeriksa berkasmu.</p></div>
        <div class="alur"><span class="badge badge--disetujui">Disetujui</span><p>Dataset tampil dan bisa diunduh.</p></div>
        <div class="alur"><span class="badge badge--ditolak">Ditolak</span><p>Perbaiki sesuai catatan admin.</p></div>
      </section>
    </aside>
  </div>
</main>

<div class="stripe"><i></i><i></i><i></i><i></i></div>
<footer class="footer"><div class="footer__isi"><b>BASIS</b><span>Lab SDSS, Program Studi Teknik Industri, Universitas Negeri Yogyakarta</span></div></footer>

<script>
const inputBerkas = document.getElementById('input-berkas');
const dropzone    = document.getElementById('dropzone');
const previewBox  = document.getElementById('preview-berkas');

function formatUkuran(bytes) {
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
  return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
}

function renderPreview(file) {
  if (!file) {
    previewBox.innerHTML = '';
    return;
  }
  const ext = file.name.split('.').pop().toLowerCase();
  const validExt = ['xlsx', 'xls', 'csv'].includes(ext);
  const validSize = file.size <= 10 * 1024 * 1024;
  const ukuranStr = formatUkuran(file.size);

  if (validExt && validSize) {
    previewBox.innerHTML = `
      <div class="berkas berkas--ok">
        <span class="berkas__ikon">${ext.toUpperCase()}</span>
        <div><b>${file.name}</b><em>Format valid</em></div>
        <span class="berkas__ukuran">${ukuranStr}</span>
        <a class="berkas__hapus" href="#" onclick="hapusBerkas(event)">Hapus</a>
      </div>`;
  } else {
    const pesanSalah = !validExt
      ? `Format .${ext} tidak didukung. Gunakan XLSX atau CSV.`
      : `Ukuran berkas melebihi 10 MB.`;
    previewBox.innerHTML = `
      <div class="berkas berkas--salah">
        <span class="berkas__ikon">${ext.toUpperCase()}</span>
        <div><b>${file.name}</b><em>${pesanSalah}</em></div>
        <span class="berkas__ukuran">${ukuranStr}</span>
        <a class="berkas__hapus" href="#" onclick="hapusBerkas(event)">Hapus</a>
      </div>`;
  }
}

function hapusBerkas(e) {
  e.preventDefault();
  inputBerkas.value = '';
  previewBox.innerHTML = '';
}

inputBerkas.addEventListener('change', function() {
  renderPreview(this.files[0]);
});

dropzone.addEventListener('dragover', (e) => {
  e.preventDefault();
  dropzone.classList.add('dragover');
});
dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
dropzone.addEventListener('drop', (e) => {
  e.preventDefault();
  dropzone.classList.remove('dragover');
  if (e.dataTransfer.files.length) {
    inputBerkas.files = e.dataTransfer.files;
    renderPreview(e.dataTransfer.files[0]);
  }
});
</script>
</body>
</html>