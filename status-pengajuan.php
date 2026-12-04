<?php
session_start();
include 'koneksi.php';

// Proteksi: wajib login
if (!isset($_SESSION['login'])) {
    header("Location: masuk.php");
    exit;
}

$id_akun        = $_SESSION['id_akun'];
$nama_user      = $_SESSION['nama'];
$status_anggota = ucfirst($_SESSION['status_keanggotaan']);

// Buat inisial nama untuk avatar
$words   = explode(" ", trim($nama_user));
$inisial = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));

// 1. Hitung jumlah masing-masing status untuk badge [N] pada tab pil
$q_count = mysqli_query($conn, "
    SELECT 
        COUNT(*) AS total_semua,
        SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) AS total_disetujui,
        SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS total_ditolak
    FROM dataset 
    WHERE id_akun = '$id_akun'
");
$counts = mysqli_fetch_assoc($q_count);
$jml_semua     = $counts['total_semua'] ?? 0;
$jml_menunggu  = $counts['total_menunggu'] ?? 0;
$jml_disetujui = $counts['total_disetujui'] ?? 0;
$jml_ditolak   = $counts['total_ditolak'] ?? 0;

// 2. Filter status berdasarkan parameter GET
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'semua';
$allowed_status = ['semua', 'menunggu', 'disetujui', 'ditolak'];
if (!in_array($status_filter, $allowed_status)) {
    $status_filter = 'semua';
}

$where_status = ($status_filter !== 'semua') ? "AND d.status = '$status_filter'" : "";

// 3. Pengaturan Pagination (6 data per halaman sesuai desain)
$limit = 6;
$page  = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$q_total_filtered = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset d WHERE d.id_akun = '$id_akun' $where_status");
$total_data  = mysqli_fetch_assoc($q_total_filtered)['jml'];
$total_pages = ceil($total_data / $limit);

// 4. Query utama menggabungkan dataset, kategori, berkas_data, dan tinjauan
$sql = "SELECT d.*, k.nama_kategori, b.format, t.catatan
        FROM dataset d
        JOIN kategori k ON d.id_kategori = k.id_kategori
        LEFT JOIN berkas_data b ON d.id_dataset = b.id_dataset
        LEFT JOIN tinjauan t ON d.id_dataset = t.id_dataset
        WHERE d.id_akun = '$id_akun' $where_status
        ORDER BY d.id_dataset DESC
        LIMIT $limit OFFSET $offset";
$hasil = mysqli_query($conn, $sql);

// Helper format tanggal Indonesia (contoh: 20 Okt 2026)
function tglIndo($tanggal) {
    $bulan = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
    ];
    $pecah = explode('-', $tanggal);
    return (int)$pecah[2] . ' ' . $bulan[$pecah[1]] . ' ' . $pecah[0];
}

// Helper menentukan class titik warna kategori sesuai style.css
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
<title>Status Pengajuan | BASIS</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="navbar">
  <a href="homepage.php"><img class="navbar__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
  <nav class="navbar__nav">
    <a href="homepage.php"><span>Beranda</span></a>
    <a href="hasil-pencarian.php"><span>Dataset</span></a>
    <a href="form-unggah.php"><span>Unggah</span></a>
    <a href="status-pengajuan.php" class="aktif"><span>Pengajuan saya</span></a>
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
    <p class="crumb">Beranda / Pengajuan saya</p>
    <h1>Status pengajuan saya</h1>
    <p class="band__sub">Pantau dataset yang pernah kamu unggah dan catatan dari admin.</p>
  </div>
  <img class="band__orn" src="assets/img/ornamen-kanan.svg" alt="">
</section>

<main class="main main--status" style="min-height:746px; padding-bottom: 60px;">
  <div class="container">
    <div class="status-atas">
      <div class="pills">
        <a class="pill <?= $status_filter === 'semua' ? 'aktif' : ''; ?>" href="?status=semua">Semua (<?= $jml_semua; ?>)</a>
        <a class="pill <?= $status_filter === 'menunggu' ? 'aktif' : ''; ?>" href="?status=menunggu">Menunggu (<?= $jml_menunggu; ?>)</a>
        <a class="pill <?= $status_filter === 'disetujui' ? 'aktif' : ''; ?>" href="?status=disetujui">Disetujui (<?= $jml_disetujui; ?>)</a>
        <a class="pill <?= $status_filter === 'ditolak' ? 'aktif' : ''; ?>" href="?status=ditolak">Ditolak (<?= $jml_ditolak; ?>)</a>
      </div>
      <a class="btn" href="form-unggah.php">+ Unggah dataset</a>
    </div>

    <div class="tabel-wrap">
      <table class="tabel tabel--status">
        <thead>
          <tr>
            <th>Dataset</th>
            <th>Kategori</th>
            <th>Tanggal unggah</th>
            <th>Status</th>
            <th>Catatan admin</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($hasil) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($hasil)): ?>
              <?php
                $kat_cls    = classKategori($row['nama_kategori']);
                $status_cls = 'badge--' . $row['status'];
              ?>
              <tr>
                <td>
                  <div class="judul"><?= htmlspecialchars($row['judul']); ?></div>
                  <div class="sub"><?= htmlspecialchars($row['format'] ?? 'FILE'); ?></div>
                </td>
                <td class="td-kat">
                  <span class="cat <?= $kat_cls; ?> cat--netral"><span><?= htmlspecialchars($row['nama_kategori']); ?></span></span>
                </td>
                <td><?= tglIndo($row['tanggal_unggah']); ?></td>
                <td><span class="badge <?= $status_cls; ?>"><?= ucfirst($row['status']); ?></span></td>

                <?php if ($row['status'] === 'ditolak'): ?>
                  <td class="catatan catatan--merah"><?= htmlspecialchars(!empty($row['catatan']) ? $row['catatan'] : 'Ditolak oleh admin.'); ?></td>
                  <td><a class="btn btn--sm" href="form-unggah.php">Unggah ulang</a></td>
                <?php elseif ($row['status'] === 'disetujui'): ?>
                  <td class="catatan"><?= htmlspecialchars(!empty($row['catatan']) ? $row['catatan'] : 'Tanpa catatan'); ?></td>
                  <td><a class="btn btn--outline btn--sm" href="detail-dataset.php?id=<?= $row['id_dataset']; ?>">Lihat</a></td>
                <?php else: ?>
                  <td class="catatan">Belum ada catatan</td>
                  <td><a class="btn btn--outline btn--sm" href="detail-dataset.php?id=<?= $row['id_dataset']; ?>">Lihat</a></td>
                <?php endif; ?>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" style="text-align:center; padding: 48px 20px; color: var(--muted);">
                Belum ada pengajuan dataset pada status ini.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($total_pages > 1): ?>
      <div class="pages pages--bawah">
        <?php if ($page > 1): ?>
          <a href="?status=<?= $status_filter; ?>&page=<?= $page - 1; ?>">‹</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
          <a class="<?= $i === $page ? 'aktif' : ''; ?>" href="?status=<?= $status_filter; ?>&page=<?= $i; ?>"><?= $i; ?></a>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
          <a href="?status=<?= $status_filter; ?>&page=<?= $page + 1; ?>">›</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</main>

<div class="stripe"><i></i><i></i><i></i><i></i></div>
<footer class="footer"><div class="footer__isi"><b>BASIS</b><span>Lab SDSS, Program Studi Teknik Industri, Universitas Negeri Yogyakarta</span></div></footer>
</body>
</html>