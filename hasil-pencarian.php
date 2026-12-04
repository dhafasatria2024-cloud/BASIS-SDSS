<?php
session_start();
include 'koneksi.php';

// Cek status login untuk menyesuaikan navbar & tombol unduh
$is_login = isset($_SESSION['login']) && $_SESSION['login'] === true;
if ($is_login) {
    $nama_user      = $_SESSION['nama'];
    $status_anggota = ucfirst($_SESSION['status_keanggotaan']);
    $words          = explode(" ", trim($nama_user));
    $inisial        = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ""));
}

// 1. Tangkap parameter pencarian & filter dari GET
$q_keyword = isset($_GET['q']) ? trim($_GET['q']) : '';

// Mendukung baik ?kategori=1 (dari homepage) maupun ?kat[]=1&kat[]=2 (dari sidebar filter)
$selected_kats = [];
if (isset($_GET['kat']) && is_array($_GET['kat'])) {
    foreach ($_GET['kat'] as $kid) {
        if (is_numeric($kid) && (int)$kid > 0) {
            $selected_kats[] = (int)$kid;
        }
    }
} elseif (isset($_GET['kategori']) && is_numeric($_GET['kategori']) && (int)$_GET['kategori'] > 0) {
    $selected_kats[] = (int)$_GET['kategori'];
}

$selected_formats = [];
if (isset($_GET['fmt']) && is_array($_GET['fmt'])) {
    foreach ($_GET['fmt'] as $f) {
        $f_clean = strtoupper(trim($f));
        if (in_array($f_clean, ['XLSX', 'XLS', 'CSV'])) {
            $selected_formats[] = $f_clean;
        }
    }
}

$selected_tahun = isset($_GET['tahun']) && is_numeric($_GET['tahun']) ? (int)$_GET['tahun'] : 0;
$urutkan        = isset($_GET['urut']) ? $_GET['urut'] : 'terbaru';

// 2. Ambil daftar kategori beserta jumlah dataset terpublikasi di tiap kategori
$q_kat_all = mysqli_query($conn, "
    SELECT k.id_kategori, k.nama_kategori, COUNT(d.id_dataset) AS jml_ds
    FROM kategori k
    LEFT JOIN dataset d ON k.id_kategori = d.id_kategori AND d.status = 'disetujui'
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY k.id_kategori ASC
");
$daftar_kategori = [];
$map_kategori    = [];
while ($rk = mysqli_fetch_assoc($q_kat_all)) {
    $daftar_kategori[] = $rk;
    $map_kategori[(int)$rk['id_kategori']] = $rk['nama_kategori'];
}

// 3. Ambil daftar tahun unggah yang tersedia di database
$q_tahun_list = mysqli_query($conn, "
    SELECT DISTINCT YEAR(tanggal_unggah) AS thn
    FROM dataset
    WHERE status = 'disetujui'
    ORDER BY thn DESC
");
$daftar_tahun = [];
while ($rt = mysqli_fetch_assoc($q_tahun_list)) {
    if (!empty($rt['thn'])) {
        $daftar_tahun[] = (int)$rt['thn'];
    }
}

// 4. Susun klausa WHERE dinamis
$where_clauses = ["d.status = 'disetujui'"];

if ($q_keyword !== '') {
    $kw_safe = mysqli_real_escape_string($conn, $q_keyword);
    $where_clauses[] = "(d.judul LIKE '%$kw_safe%' OR d.deskripsi LIKE '%$kw_safe%' OR a.nama LIKE '%$kw_safe%')";
}

if (count($selected_kats) > 0) {
    $in_kats = implode(',', $selected_kats);
    $where_clauses[] = "d.id_kategori IN ($in_kats)";
}

if (count($selected_formats) > 0) {
    $fmt_escaped = array_map(function($item) use ($conn) {
        return "'" . mysqli_real_escape_string($conn, $item) . "'";
    }, $selected_formats);
    $in_fmts = implode(',', $fmt_escaped);
    $where_clauses[] = "EXISTS (SELECT 1 FROM berkas_data bf WHERE bf.id_dataset = d.id_dataset AND UPPER(bf.format) IN ($in_fmts))";
}

if ($selected_tahun > 0) {
    $where_clauses[] = "YEAR(d.tanggal_unggah) = $selected_tahun";
}

$where_sql = "WHERE " . implode(" AND ", $where_clauses);

// Urutan hasil
if ($urutkan === 'terlama') {
    $order_sql = "ORDER BY d.id_dataset ASC";
} elseif ($urutkan === 'judul_asc') {
    $order_sql = "ORDER BY d.judul ASC";
} else {
    $urutkan   = 'terbaru';
    $order_sql = "ORDER BY d.id_dataset DESC";
}

// 5. Pagination (5 hasil per halaman sesuai desain)
$limit  = 5;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$q_total = mysqli_query($conn, "
    SELECT COUNT(*) AS jml
    FROM dataset d
    JOIN akun_pengguna a ON d.id_akun = a.id_akun
    $where_sql
");
$total_hasil = mysqli_fetch_assoc($q_total)['jml'] ?? 0;
$total_pages = ceil($total_hasil / $limit);

// 6. Query utama daftar dataset terpublikasi
$sql_hasil = "
    SELECT d.id_dataset, d.judul, d.deskripsi, d.tanggal_unggah,
           a.nama AS kontributor,
           k.nama_kategori,
           COUNT(b.id_berkas) AS jml_berkas,
           MAX(b.format) AS format_berkas,
           MAX(b.path_file) AS path_utama
    FROM dataset d
    JOIN akun_pengguna a ON d.id_akun = a.id_akun
    JOIN kategori k ON d.id_kategori = k.id_kategori
    LEFT JOIN berkas_data b ON d.id_dataset = b.id_dataset
    $where_sql
    GROUP BY d.id_dataset
    $order_sql
    LIMIT $limit OFFSET $offset
";
$res_hasil = mysqli_query($conn, $sql_hasil);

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

// Helper membangun URL tanpa parameter tertentu (untuk tombol hapus chip ×)
function buildFilterUrl($overrides = []) {
    $params = $_GET;
    foreach ($overrides as $key => $val) {
        if ($val === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $val;
        }
    }
    unset($params['page']);
    $qs = http_build_query($params);
    return 'hasil-pencarian.php' . ($qs !== '' ? '?' . $qs : '');
}

$ada_filter_aktif = ($q_keyword !== '' || count($selected_kats) > 0 || count($selected_formats) > 0 || $selected_tahun > 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hasil Pencarian Dataset | BASIS</title>
<link rel="stylesheet" href="css/style.css">
<style>
  .filter__baris { cursor: pointer; user-select: none; }
  .fchip a { color: inherit; text-decoration: none; margin-left: 4px; font-weight: 700; }
</style>
</head>
<body>

<?php if ($is_login): ?>
<header class="navbar">
  <a href="homepage.php"><img class="navbar__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
  <nav class="navbar__nav">
    <a href="homepage.php"><span>Beranda</span></a>
    <a href="hasil-pencarian.php" class="aktif"><span>Dataset</span></a>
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
    <a href="homepage.php"><span>Beranda</span></a>
    <a href="hasil-pencarian.php" class="aktif"><span>Dataset</span></a>
    <a href="bantuan.php"><span>Bantuan</span></a>
  </nav>
  <div class="navbar__aksi">
    <a class="btn btn--outline" href="masuk.php">Masuk</a>
    <a class="btn" href="daftar.php">Daftar</a>
  </div>
</header>
<?php endif; ?>

<section class="band" style="height:175px">
  <div class="band__isi">
    <p class="crumb">Beranda / Dataset / Hasil pencarian</p>
    <h1>Hasil pencarian dataset</h1>
    <form class="band-cari" method="GET" action="hasil-pencarian.php">
      <?php foreach ($selected_kats as $sk): ?>
        <input type="hidden" name="kat[]" value="<?= $sk; ?>">
      <?php endforeach; ?>
      <?php foreach ($selected_formats as $sf): ?>
        <input type="hidden" name="fmt[]" value="<?= htmlspecialchars($sf); ?>">
      <?php endforeach; ?>
      <?php if ($selected_tahun > 0): ?>
        <input type="hidden" name="tahun" value="<?= $selected_tahun; ?>">
      <?php endif; ?>
      <input type="hidden" name="urut" value="<?= htmlspecialchars($urutkan); ?>">

      <svg class="ikon-cari" viewBox="0 0 24 24" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
      <input type="text" name="q" value="<?= htmlspecialchars($q_keyword); ?>" placeholder="Cari judul, deskripsi, atau kontributor" aria-label="Kata kunci">
      <button class="btn" type="submit">Cari dataset</button>
    </form>
  </div>
  <img class="band__orn" src="assets/img/ornamen-kanan.svg" alt="">
</section>

<main class="main main--hasil" style="min-height:1105px; padding-bottom: 60px;">
  <div class="container hasil-layout">
    <aside class="filter">
      <form method="GET" action="hasil-pencarian.php" id="form-filter">
        <?php if ($q_keyword !== ''): ?>
          <input type="hidden" name="q" value="<?= htmlspecialchars($q_keyword); ?>">
        <?php endif; ?>
        <input type="hidden" name="urut" value="<?= htmlspecialchars($urutkan); ?>">

        <div class="filter__kepala">
          <h2>Filter</h2>
          <a class="link-biru" href="hasil-pencarian.php">Reset</a>
        </div>

        <div class="filter__grup">
          <h3>Kategori</h3>
          <?php foreach ($daftar_kategori as $kat): ?>
            <?php
              $kid = (int)$kat['id_kategori'];
              $checked = in_array($kid, $selected_kats);
            ?>
            <label class="filter__baris">
              <input type="checkbox" name="kat[]" value="<?= $kid; ?>" <?= $checked ? 'checked' : ''; ?> style="display:none;" onchange="toggleCekBox(this)">
              <span class="cek <?= $checked ? 'cek--on' : ''; ?>">
                <?php if ($checked): ?>
                  <svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                <?php endif; ?>
              </span>
              <span class="filter__nama"><?= htmlspecialchars($kat['nama_kategori']); ?></span>
              <em><?= $kat['jml_ds']; ?></em>
            </label>
          <?php endforeach; ?>
        </div>

        <hr>

        <div class="filter__grup">
          <h3>Format berkas</h3>
          <?php foreach (['XLSX', 'CSV'] as $fmt_opt): ?>
            <?php $checked_fmt = in_array($fmt_opt, $selected_formats); ?>
            <label class="filter__baris">
              <input type="checkbox" name="fmt[]" value="<?= $fmt_opt; ?>" <?= $checked_fmt ? 'checked' : ''; ?> style="display:none;" onchange="toggleCekBox(this)">
              <span class="cek <?= $checked_fmt ? 'cek--on' : ''; ?>">
                <?php if ($checked_fmt): ?>
                  <svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                <?php endif; ?>
              </span>
              <span class="filter__nama"><?= $fmt_opt; ?></span>
            </label>
          <?php endforeach; ?>
        </div>

        <hr>

        <div class="filter__grup">
          <h3>Tahun unggah</h3>
          <div class="select select--sm">
            <select name="tahun" aria-label="Tahun unggah">
              <option value="0">Semua tahun</option>
              <?php foreach ($daftar_tahun as $thn): ?>
                <option value="<?= $thn; ?>" <?= $selected_tahun === $thn ? 'selected' : ''; ?>><?= $thn; ?></option>
              <?php endforeach; ?>
            </select>
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>

        <button class="btn btn--block filter__btn" type="submit">Terapkan filter</button>
      </form>
    </aside>

    <section class="hasil-kolom">
      <?php if ($ada_filter_aktif): ?>
        <div class="aktif-filter">
          <?php if ($q_keyword !== ''): ?>
            <span class="fchip">Kata kunci: <?= htmlspecialchars($q_keyword); ?> <a href="<?= buildFilterUrl(['q' => null]); ?>">×</a></span>
          <?php endif; ?>

          <?php foreach ($selected_kats as $sk): ?>
            <?php
              $sisa_kats = array_values(array_diff($selected_kats, [$sk]));
              $url_hapus_kat = buildFilterUrl(['kategori' => null, 'kat' => count($sisa_kats) > 0 ? $sisa_kats : null]);
            ?>
            <span class="fchip">Kategori: <?= htmlspecialchars($map_kategori[$sk] ?? ''); ?> <a href="<?= $url_hapus_kat; ?>">×</a></span>
          <?php endforeach; ?>

          <?php foreach ($selected_formats as $sf): ?>
            <?php
              $sisa_fmts = array_values(array_diff($selected_formats, [$sf]));
              $url_hapus_fmt = buildFilterUrl(['fmt' => count($sisa_fmts) > 0 ? $sisa_fmts : null]);
            ?>
            <span class="fchip">Format: <?= htmlspecialchars($sf); ?> <a href="<?= $url_hapus_fmt; ?>">×</a></span>
          <?php endforeach; ?>

          <?php if ($selected_tahun > 0): ?>
            <span class="fchip">Tahun: <?= $selected_tahun; ?> <a href="<?= buildFilterUrl(['tahun' => null]); ?>">×</a></span>
          <?php endif; ?>

          <a class="link-biru" href="hasil-pencarian.php">Hapus semua</a>
        </div>
      <?php endif; ?>

      <div class="hasil-info">
        <span>Menampilkan <?= $total_hasil; ?> dataset</span>
        <form method="GET" action="hasil-pencarian.php" style="margin:0;">
          <?php if ($q_keyword !== ''): ?><input type="hidden" name="q" value="<?= htmlspecialchars($q_keyword); ?>"><?php endif; ?>
          <?php foreach ($selected_kats as $sk): ?><input type="hidden" name="kat[]" value="<?= $sk; ?>"><?php endforeach; ?>
          <?php foreach ($selected_formats as $sf): ?><input type="hidden" name="fmt[]" value="<?= htmlspecialchars($sf); ?>"><?php endforeach; ?>
          <?php if ($selected_tahun > 0): ?><input type="hidden" name="tahun" value="<?= $selected_tahun; ?>"><?php endif; ?>

          <div class="select select--urut">
            <select name="urut" aria-label="Urutkan" onchange="this.form.submit()">
              <option value="terbaru" <?= $urutkan === 'terbaru' ? 'selected' : ''; ?>>Urutkan: Terbaru</option>
              <option value="terlama" <?= $urutkan === 'terlama' ? 'selected' : ''; ?>>Urutkan: Terlama</option>
              <option value="judul_asc" <?= $urutkan === 'judul_asc' ? 'selected' : ''; ?>>Urutkan: Judul A–Z</option>
            </select>
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </form>
      </div>

      <?php if (mysqli_num_rows($res_hasil) > 0): ?>
        <?php while ($ds = mysqli_fetch_assoc($res_hasil)): ?>
          <?php
            $slug         = slugKategori($ds['nama_kategori']);
            $format_label = $ds['format_berkas'] ?: 'FILE';
            $jml_b        = $ds['jml_berkas'] > 0 ? $ds['jml_berkas'] : 1;
            $desk_singkat = strlen($ds['deskripsi']) > 150 ? substr($ds['deskripsi'], 0, 147) . '...' : $ds['deskripsi'];
          ?>
          <article class="hasil">
            <div class="hasil__meta">
              <span class="cat cat--<?= $slug; ?> cat-teks--<?= $slug; ?> hasil__kat"><?= htmlspecialchars($ds['nama_kategori']); ?></span>
              <span class="chip"><?= htmlspecialchars($format_label); ?></span>
            </div>
            <h3><?= htmlspecialchars($ds['judul']); ?></h3>
            <p><?= htmlspecialchars($desk_singkat); ?></p>
            <small><?= htmlspecialchars($ds['kontributor']); ?> · <?= tglIndo($ds['tanggal_unggah']); ?> · <?= $jml_b; ?> berkas</small>
            <div class="hasil__aksi">
              <a class="btn btn--outline btn--sm" href="detail-dataset.php?id=<?= $ds['id_dataset']; ?>">Lihat detail</a>
              <?php if ($is_login && !empty($ds['path_utama'])): ?>
                <a class="btn btn--sm" href="<?= htmlspecialchars($ds['path_utama']); ?>" download>Unduh</a>
              <?php elseif (!$is_login): ?>
                <a class="btn btn--sm" href="masuk.php">Unduh</a>
              <?php else: ?>
                <a class="btn btn--sm" href="detail-dataset.php?id=<?= $ds['id_dataset']; ?>">Unduh</a>
              <?php endif; ?>
            </div>
          </article>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="card" style="padding: 48px 24px; text-align: center;">
          <h3 style="margin-bottom: 8px;">Dataset tidak ditemukan</h3>
          <p style="color: var(--muted); font-size: 14px; margin-bottom: 16px;">Coba gunakan kata kunci lain atau hapus sebagian filter pencarian.</p>
          <a class="btn btn--outline btn--sm" href="hasil-pencarian.php">Tampilkan semua dataset</a>
        </div>
      <?php endif; ?>

      <?php if ($total_pages > 1): ?>
        <?php
          $page_params = $_GET;
          unset($page_params['page']);
          $base_qs = http_build_query($page_params);
          $prefix  = 'hasil-pencarian.php?' . ($base_qs !== '' ? $base_qs . '&' : '');
        ?>
        <div class="pages">
          <?php if ($page > 1): ?>
            <a href="<?= $prefix; ?>page=<?= $page - 1; ?>">‹</a>
          <?php endif; ?>
          <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a class="<?= $i === $page ? 'aktif' : ''; ?>" href="<?= $prefix; ?>page=<?= $i; ?>"><?= $i; ?></a>
          <?php endfor; ?>
          <?php if ($page < $total_pages): ?>
            <a href="<?= $prefix; ?>page=<?= $page + 1; ?>">›</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>

<div class="stripe"><i></i><i></i><i></i><i></i></div>
<footer class="footer"><div class="footer__isi"><b>BASIS</b><span>Lab SDSS, Program Studi Teknik Industri, Universitas Negeri Yogyakarta</span></div></footer>

<script>
const svgCheck = '<svg viewBox="0 0 24 24" fill="none" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
function toggleCekBox(checkbox) {
  const box = checkbox.parentElement.querySelector('.cek');
  if (checkbox.checked) {
    box.classList.add('cek--on');
    box.innerHTML = svgCheck;
  } else {
    box.classList.remove('cek--on');
    box.innerHTML = '';
  }
}
</script>
</body>
</html>