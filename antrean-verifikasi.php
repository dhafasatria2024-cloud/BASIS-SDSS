<?php
session_start();
include 'koneksi.php';

// Proteksi: wajib login dan role harus 'admin'
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: masuk.php");
    exit;
}

$nama_admin = $_SESSION['nama'];
$words      = explode(" ", trim($nama_admin));
$inisial    = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));

// 1. Hitung total dataset menunggu (untuk badge sidebar & info filter)
$q_total_menunggu = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE status = 'menunggu'");
$jml_menunggu     = mysqli_fetch_assoc($q_total_menunggu)['jml'] ?? 0;

// 2. Ambil daftar kategori untuk dropdown filter
$kategori_list = mysqli_query($conn, "SELECT * FROM kategori ORDER BY id_kategori ASC");

// 3. Tangkap parameter filter & urutkan
$cari     = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$kat_id   = isset($_GET['kategori']) && is_numeric($_GET['kategori']) ? (int)$_GET['kategori'] : 0;
$urutkan  = isset($_GET['urut']) && $_GET['urut'] === 'terbaru' ? 'terbaru' : 'terlama';

$where_clauses = ["d.status = 'menunggu'"];

if ($cari !== '') {
    $cari_safe = mysqli_real_escape_string($conn, $cari);
    $where_clauses[] = "(d.judul LIKE '%$cari_safe%' OR a.nama LIKE '%$cari_safe%')";
}
if ($kat_id > 0) {
    $where_clauses[] = "d.id_kategori = $kat_id";
}

$where_sql = "WHERE " . implode(" AND ", $where_clauses);
$order_sql = ($urutkan === 'terbaru') ? "ORDER BY d.id_dataset DESC" : "ORDER BY d.id_dataset ASC";

// 4. Pagination (8 data per halaman sesuai desain)
$limit  = 8;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$q_count_filtered = mysqli_query($conn, "
    SELECT COUNT(*) AS jml
    FROM dataset d
    JOIN akun_pengguna a ON d.id_akun = a.id_akun
    $where_sql
");
$total_filtered = mysqli_fetch_assoc($q_count_filtered)['jml'] ?? 0;
$total_pages    = ceil($total_filtered / $limit);

// 5. Query utama antrean verifikasi
$sql = "SELECT d.id_dataset, d.judul, d.tanggal_unggah,
               a.nama AS kontributor, a.status_keanggotaan,
               k.nama_kategori,
               COUNT(b.id_berkas) AS jml_berkas,
               MAX(b.format) AS format_berkas
        FROM dataset d
        JOIN akun_pengguna a ON d.id_akun = a.id_akun
        JOIN kategori k ON d.id_kategori = k.id_kategori
        LEFT JOIN berkas_data b ON d.id_dataset = b.id_dataset
        $where_sql
        GROUP BY d.id_dataset
        $order_sql
        LIMIT $limit OFFSET $offset";
$hasil = mysqli_query($conn, $sql);

function tglIndo($tanggal) {
    $bulan = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
    ];
    $pecah = explode('-', $tanggal);
    return (int)$pecah[2] . ' ' . $bulan[$pecah[1]] . ' ' . $pecah[0];
}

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
<title>Antrean Verifikasi | BASIS</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="halaman-admin">
<div class="admin" style="min-height:1024px">
  <aside class="side">
    <a href="admin-dashboard.php"><img class="side__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
    <p class="side__label">Admin Lab SDSS</p>
    <nav class="side__menu">
      <a class="side__item side__item--hijau" href="admin-dashboard.php"><i class="ic ic--bulat"></i><span>Dashboard</span></a>
      <a class="side__item side__item--kuning aktif" href="antrean-verifikasi.php"><i class="ic ic--belah"></i><span>Antrean verifikasi</span><em><?= $jml_menunggu; ?></em></a>
      <a class="side__item side__item--biru" href="kelola-kategori.php"><i class="ic ic--kotak"></i><span>Kelola kategori</span></a>
      <a class="side__item side__item--koral" href="kelola-akun.php"><i class="ic ic--seperempat"></i><span>Kelola akun</span></a>
    </nav>
    <a class="side__user" href="masuk.php"><span class="avatar avatar--admin"><?= $inisial; ?></span><span><b><?= htmlspecialchars($nama_admin); ?></b><small>Keluar</small></span></a>
  </aside>

  <div class="admin__kanan">
    <header class="topbar">
      <p>Admin / Antrean verifikasi</p>
      <div class="topbar__user"><b><?= htmlspecialchars($nama_admin); ?></b><span class="avatar avatar--admin avatar--38"><?= $inisial; ?></span></div>
    </header>

    <main class="admin__main">
      <h1 class="admin__judul">Antrean verifikasi</h1>
      <p class="admin__sub">Dataset berstatus menunggu, urut dari yang <?= $urutkan === 'terbaru' ? 'terbaru' : 'terlama'; ?>.</p>

      <form class="filter-bar" method="GET" action="">
        <div class="cari-input">
          <svg class="ikon-cari" viewBox="0 0 24 24" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
          <input type="text" name="cari" value="<?= htmlspecialchars($cari); ?>" placeholder="Cari judul atau kontributor" aria-label="Cari">
        </div>
        <div class="select select--w218">
          <select name="kategori" aria-label="Kategori" onchange="this.form.submit()">
            <option value="0">Semua kategori</option>
            <?php while ($k = mysqli_fetch_assoc($kategori_list)): ?>
              <option value="<?= $k['id_kategori']; ?>" <?= $kat_id === (int)$k['id_kategori'] ? 'selected' : ''; ?>>
                <?= htmlspecialchars($k['nama_kategori']); ?>
              </option>
            <?php endwhile; ?>
          </select>
          <svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </div>
        <div class="select select--w198">
          <select name="urut" aria-label="Urutkan" onchange="this.form.submit()">
            <option value="terlama" <?= $urutkan === 'terlama' ? 'selected' : ''; ?>>Urutkan: Terlama</option>
            <option value="terbaru" <?= $urutkan === 'terbaru' ? 'selected' : ''; ?>>Urutkan: Terbaru</option>
          </select>
          <svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </div>
        <span class="filter-bar__info"><?= $total_filtered; ?> dataset menunggu</span>
      </form>

      <div class="tabel-wrap">
        <table class="tabel tabel--antrean">
          <thead>
            <tr>
              <th>Dataset</th>
              <th>Kontributor</th>
              <th>Kategori</th>
              <th>Tanggal unggah</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($hasil) > 0): ?>
              <?php while ($row = mysqli_fetch_assoc($hasil)): ?>
                <?php
                  $kat_cls    = classKategori($row['nama_kategori']);
                  $format_str = $row['format_berkas'] ? $row['format_berkas'] : 'FILE';
                  $jml_b      = $row['jml_berkas'] > 0 ? $row['jml_berkas'] : 1;
                ?>
                <tr>
                  <td>
                    <div class="judul"><?= htmlspecialchars($row['judul']); ?></div>
                    <div class="sub"><?= htmlspecialchars($format_str); ?> · <?= $jml_b; ?> berkas</div>
                  </td>
                  <td>
                    <div class="judul"><?= htmlspecialchars($row['kontributor']); ?></div>
                    <div class="sub"><?= ucfirst($row['status_keanggotaan']); ?></div>
                  </td>
                  <td class="td-kat">
                    <span class="cat <?= $kat_cls; ?> cat--netral"><span><?= htmlspecialchars($row['nama_kategori']); ?></span></span>
                  </td>
                  <td><?= tglIndo($row['tanggal_unggah']); ?></td>
                  <td><a class="btn btn--sm" href="detail-verifikasi.php?id=<?= $row['id_dataset']; ?>">Tinjau</a></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" style="text-align:center; padding: 48px 20px; color: var(--muted);">
                  Tidak ada dataset menunggu verifikasi yang sesuai filter.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($total_pages > 1): ?>
        <?php $query_base = "cari=" . urlencode($cari) . "&kategori=$kat_id&urut=$urutkan"; ?>
        <div class="pages pages--admin">
          <?php if ($page > 1): ?>
            <a href="?<?= $query_base; ?>&page=<?= $page - 1; ?>">‹</a>
          <?php endif; ?>

          <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a class="<?= $i === $page ? 'aktif' : ''; ?>" href="?<?= $query_base; ?>&page=<?= $i; ?>"><?= $i; ?></a>
          <?php endfor; ?>

          <?php if ($page < $total_pages): ?>
            <a href="?<?= $query_base; ?>&page=<?= $page + 1; ?>">›</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>
</body>
</html>