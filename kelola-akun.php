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

// Badge jumlah antrean verifikasi dataset di sidebar
$q_total_menunggu = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE status = 'menunggu'");
$jml_menunggu     = mysqli_fetch_assoc($q_total_menunggu)['jml'] ?? 0;

// 1. Proses Aksi Admin (Verifikasi, Tolak/Hapus, Nonaktifkan)
if (isset($_GET['aksi']) && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $aksi    = $_GET['aksi'];
    $id_user = (int)$_GET['id'];

    if ($aksi === 'verifikasi') {
        mysqli_query($conn, "UPDATE akun_pengguna SET status_verifikasi = 'terverifikasi' WHERE id_akun = $id_user AND role = 'pengguna'");
        echo "<script>alert('Akun berhasil diverifikasi!'); window.location.href = 'kelola-akun.php';</script>";
        exit;
    } elseif ($aksi === 'nonaktifkan') {
        mysqli_query($conn, "UPDATE akun_pengguna SET status_verifikasi = 'menunggu' WHERE id_akun = $id_user AND role = 'pengguna'");
        echo "<script>alert('Status akun dikembalikan menjadi menunggu verifikasi.'); window.location.href = 'kelola-akun.php';</script>";
        exit;
    } elseif ($aksi === 'tolak') {
        $cek_ds = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE id_akun = $id_user");
        $punya_ds = mysqli_fetch_assoc($cek_ds)['jml'] ?? 0;

        if ($punya_ds > 0) {
            echo "<script>alert('Akun tidak dapat dihapus karena sudah memiliki $punya_ds dataset.'); window.location.href = 'kelola-akun.php';</script>";
            exit;
        } else {
            mysqli_query($conn, "DELETE FROM akun_pengguna WHERE id_akun = $id_user AND role = 'pengguna'");
            echo "<script>alert('Pengajuan akun ditolak dan dihapus.'); window.location.href = 'kelola-akun.php';</script>";
            exit;
        }
    }
}

// 2. Hitung statistik untuk tab pil
$q_stat = mysqli_query($conn, "
    SELECT 
        COUNT(*) AS total_semua,
        SUM(CASE WHEN status_verifikasi = 'menunggu' THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN status_verifikasi = 'terverifikasi' THEN 1 ELSE 0 END) AS total_terverifikasi
    FROM akun_pengguna
    WHERE role = 'pengguna'
");
$stat = mysqli_fetch_assoc($q_stat);
$jml_semua         = $stat['total_semua'] ?? 0;
$jml_akun_menunggu = $stat['total_menunggu'] ?? 0;
$jml_terverifikasi = $stat['total_terverifikasi'] ?? 0;

// 3. Filter tab & pencarian
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'semua';
if (!in_array($filter, ['semua', 'menunggu', 'terverifikasi'])) {
    $filter = 'semua';
}
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';

$where_clauses = ["role = 'pengguna'"];
if ($filter !== 'semua') {
    $where_clauses[] = "status_verifikasi = '$filter'";
}
if ($cari !== '') {
    $cari_safe = mysqli_real_escape_string($conn, $cari);
    $where_clauses[] = "(nama LIKE '%$cari_safe%' OR nim_nip LIKE '%$cari_safe%' OR email LIKE '%$cari_safe%')";
}
$where_sql = "WHERE " . implode(" AND ", $where_clauses);

// 4. Pagination (8 akun per halaman sesuai desain)
$limit  = 8;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$q_count_filtered = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM akun_pengguna $where_sql");
$total_filtered   = mysqli_fetch_assoc($q_count_filtered)['jml'] ?? 0;
$total_pages      = ceil($total_filtered / $limit);

// 5. Query utama daftar akun
$sql   = "SELECT * FROM akun_pengguna $where_sql ORDER BY id_akun DESC LIMIT $limit OFFSET $offset";
$hasil = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Akun | BASIS</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="halaman-admin">
<div class="admin" style="min-height:1024px">
  <aside class="side">
    <a href="admin-dashboard.php"><img class="side__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
    <p class="side__label">Admin Lab SDSS</p>
    <nav class="side__menu">
      <a class="side__item side__item--hijau" href="admin-dashboard.php"><i class="ic ic--bulat"></i><span>Dashboard</span></a>
      <a class="side__item side__item--kuning" href="antrean-verifikasi.php"><i class="ic ic--belah"></i><span>Antrean verifikasi</span><em><?= $jml_menunggu; ?></em></a>
      <a class="side__item side__item--biru" href="kelola-kategori.php"><i class="ic ic--kotak"></i><span>Kelola kategori</span></a>
      <a class="side__item side__item--koral aktif" href="kelola-akun.php"><i class="ic ic--seperempat"></i><span>Kelola akun</span></a>
    </nav>
    <a class="side__user" href="masuk.php"><span class="avatar avatar--admin"><?= $inisial; ?></span><span><b><?= htmlspecialchars($nama_admin); ?></b><small>Keluar</small></span></a>
  </aside>

  <div class="admin__kanan">
    <header class="topbar">
      <p>Admin / Kelola akun</p>
      <div class="topbar__user"><b><?= htmlspecialchars($nama_admin); ?></b><span class="avatar avatar--admin avatar--38"><?= $inisial; ?></span></div>
    </header>

    <main class="admin__main">
      <h1 class="admin__judul">Kelola akun pengguna</h1>
      <p class="admin__sub">Verifikasi keanggotaan sebelum akun dipakai.</p>

      <div class="filter-bar filter-bar--akun">
        <div class="pills">
          <a class="pill <?= $filter === 'semua' ? 'aktif' : ''; ?>" href="?filter=semua">Semua (<?= $jml_semua; ?>)</a>
          <a class="pill <?= $filter === 'menunggu' ? 'aktif' : ''; ?>" href="?filter=menunggu">Menunggu verifikasi (<?= $jml_akun_menunggu; ?>)</a>
          <a class="pill <?= $filter === 'terverifikasi' ? 'aktif' : ''; ?>" href="?filter=terverifikasi">Terverifikasi (<?= $jml_terverifikasi; ?>)</a>
        </div>
        <form class="cari-input cari-input--akun" method="GET" action="">
          <input type="hidden" name="filter" value="<?= htmlspecialchars($filter); ?>">
          <svg class="ikon-cari" viewBox="0 0 24 24" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
          <input type="text" name="cari" value="<?= htmlspecialchars($cari); ?>" placeholder="Cari nama atau NIM/NIP" aria-label="Cari">
        </form>
      </div>

      <div class="tabel-wrap">
        <table class="tabel tabel--akun">
          <thead>
            <tr>
              <th>Nama</th>
              <th>NIM / NIP</th>
              <th>Status</th>
              <th>Email</th>
              <th>Keanggotaan</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($hasil) > 0): ?>
              <?php while ($row = mysqli_fetch_assoc($hasil)): ?>
                <?php
                  $is_dosen   = strtolower($row['status_keanggotaan']) === 'dosen';
                  $badge_role = $is_dosen ? 'badge--dosen' : 'badge--mahasiswa';
                  $is_verified = $row['status_verifikasi'] === 'terverifikasi';
                ?>
                <tr>
                  <td>
                    <div class="judul"><?= htmlspecialchars($row['nama']); ?></div>
                    <div class="sub">ID Akun #<?= $row['id_akun']; ?></div>
                  </td>
                  <td><?= htmlspecialchars($row['nim_nip']); ?></td>
                  <td><span class="badge <?= $badge_role; ?>"><?= ucfirst($row['status_keanggotaan']); ?></span></td>
                  <td><?= htmlspecialchars($row['email']); ?></td>
                  <td>
                    <?php if ($is_verified): ?>
                      <span class="badge badge--terverifikasi">Terverifikasi</span>
                    <?php else: ?>
                      <span class="badge badge--menunggu">Menunggu</span>
                    <?php endif; ?>
                  </td>
                  <td class="aksi-sel">
                    <?php if (!$is_verified): ?>
                      <a class="btn btn--sm" href="?aksi=verifikasi&id=<?= $row['id_akun']; ?>">Verifikasi</a>
                      <a class="link-merah" href="?aksi=tolak&id=<?= $row['id_akun']; ?>" onclick="return confirm('Tolak dan hapus akun ini?')">Tolak</a>
                    <?php else: ?>
                      <a class="link-merah" href="?aksi=nonaktifkan&id=<?= $row['id_akun']; ?>" onclick="return confirm('Nonaktifkan verifikasi akun ini?')">Nonaktifkan</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" style="text-align:center; padding: 48px 20px; color: var(--muted);">
                  Tidak ada akun pengguna yang sesuai kriteria.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($total_pages > 1): ?>
        <?php $q_base = "filter=$filter&cari=" . urlencode($cari); ?>
        <div class="pages pages--admin">
          <?php if ($page > 1): ?>
            <a href="?<?= $q_base; ?>&page=<?= $page - 1; ?>">‹</a>
          <?php endif; ?>
          <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a class="<?= $i === $page ? 'aktif' : ''; ?>" href="?<?= $q_base; ?>&page=<?= $i; ?>"><?= $i; ?></a>
          <?php endfor; ?>
          <?php if ($page < $total_pages): ?>
            <a href="?<?= $q_base; ?>&page=<?= $page + 1; ?>">›</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>
</body>
</html>