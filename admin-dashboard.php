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

// 1. Hitung statistik ringkasan
$q_menunggu = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset WHERE status = 'menunggu'");
$jml_menunggu = mysqli_fetch_assoc($q_menunggu)['jml'] ?? 0;

$q_pengguna = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM akun_pengguna WHERE role = 'pengguna'");
$jml_pengguna = mysqli_fetch_assoc($q_pengguna)['jml'] ?? 0;

$q_dataset = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM dataset");
$jml_dataset = mysqli_fetch_assoc($q_dataset)['jml'] ?? 0;

// 2. Ambil 5 antrean verifikasi terbaru (status = 'menunggu')
$q_antrean = mysqli_query($conn, "
    SELECT d.id_dataset, d.judul, d.tanggal_unggah, a.nama AS kontributor, b.format
    FROM dataset d
    JOIN akun_pengguna a ON d.id_akun = a.id_akun
    LEFT JOIN berkas_data b ON d.id_dataset = b.id_dataset
    WHERE d.status = 'menunggu'
    ORDER BY d.id_dataset DESC
    LIMIT 5
");

// 3. Ambil jumlah dataset per kategori untuk grafik bar
$q_kat_bar = mysqli_query($conn, "
    SELECT k.nama_kategori, COUNT(d.id_dataset) AS jumlah
    FROM kategori k
    LEFT JOIN dataset d ON k.id_kategori = d.id_kategori
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY k.id_kategori ASC
");
$data_bar = [];
$max_kat  = 1;
while ($row_k = mysqli_fetch_assoc($q_kat_bar)) {
    $data_bar[] = $row_k;
    if ($row_k['jumlah'] > $max_kat) {
        $max_kat = $row_k['jumlah'];
    }
}
$warna_bar = ['bar__isi--hijau', 'bar__isi--biru', 'bar__isi--kuning', 'bar__isi--koral'];

// 4. Ambil 3 akun pengguna terbaru
$q_akun_baru = mysqli_query($conn, "
    SELECT id_akun, nama, nim_nip, status_keanggotaan
    FROM akun_pengguna
    WHERE role = 'pengguna'
    ORDER BY id_akun DESC
    LIMIT 3
");

function tglIndo($tanggal) {
    $bulan = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
        '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
        '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
    ];
    $pecah = explode('-', $tanggal);
    return (int)$pecah[2] . ' ' . $bulan[$pecah[1]] . ' ' . $pecah[0];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin | BASIS</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="halaman-admin">
<div class="admin" style="min-height:1120px">
  <aside class="side">
    <a href="admin-dashboard.php"><img class="side__logo" src="assets/img/logo.svg" alt="Simulation and Decision Support System"></a>
    <p class="side__label">Admin Lab SDSS</p>
    <nav class="side__menu">
      <a class="side__item side__item--hijau aktif" href="admin-dashboard.php"><i class="ic ic--bulat"></i><span>Dashboard</span></a>
      <a class="side__item side__item--kuning" href="antrean-verifikasi.php"><i class="ic ic--belah"></i><span>Antrean verifikasi</span><em><?= $jml_menunggu; ?></em></a>
      <a class="side__item side__item--biru" href="kelola-kategori.php"><i class="ic ic--kotak"></i><span>Kelola kategori</span></a>
      <a class="side__item side__item--koral" href="kelola-akun.php"><i class="ic ic--seperempat"></i><span>Kelola akun</span></a>
    </nav>
    <a class="side__user" href="masuk.php"><span class="avatar avatar--admin"><?= $inisial; ?></span><span><b><?= htmlspecialchars($nama_admin); ?></b><small>Keluar</small></span></a>
  </aside>

  <div class="admin__kanan">
    <header class="topbar">
      <p>Admin / Dashboard</p>
      <div class="topbar__user"><b><?= htmlspecialchars($nama_admin); ?></b><span class="avatar avatar--admin avatar--38"><?= $inisial; ?></span></div>
    </header>

    <main class="admin__main">
      <h1 class="admin__judul">Dashboard</h1>
      <p class="admin__sub">Ringkasan aktivitas BASIS.</p>

      <div class="ringkas">
        <a class="ringkas__kartu ringkas__kartu--sorot" href="antrean-verifikasi.php">
          <span class="ringkas__ikon ringkas__ikon--kuning"><i class="ic ic--belah"></i></span>
          <div><small>Dataset menunggu</small><b><?= $jml_menunggu; ?></b></div>
          <span class="ringkas__link">Buka antrean</span>
        </a>
        <div class="ringkas__kartu">
          <span class="ringkas__ikon ringkas__ikon--biru"><i class="ic ic--bulat"></i></span>
          <div><small>Total pengguna</small><b><?= $jml_pengguna; ?></b></div>
        </div>
        <div class="ringkas__kartu">
          <span class="ringkas__ikon ringkas__ikon--hijau"><i class="ic ic--kotak"></i></span>
          <div><small>Total dataset</small><b><?= $jml_dataset; ?></b></div>
        </div>
      </div>

      <div class="dash-grid">
        <div>
          <div class="seksi-kepala">
            <h2>Antrean verifikasi terbaru</h2>
            <a class="link-biru" href="antrean-verifikasi.php">Lihat semua</a>
          </div>
          <div class="tabel-wrap">
            <table class="tabel tabel--dash">
              <thead>
                <tr><th>Dataset</th><th>Kontributor</th><th>Tanggal</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php if (mysqli_num_rows($q_antrean) > 0): ?>
                  <?php while ($row = mysqli_fetch_assoc($q_antrean)): ?>
                    <tr>
                      <td>
                        <div class="judul"><?= htmlspecialchars($row['judul']); ?></div>
                        <div class="sub"><?= htmlspecialchars($row['format'] ?? 'FILE'); ?></div>
                      </td>
                      <td><?= htmlspecialchars($row['kontributor']); ?></td>
                      <td><?= tglIndo($row['tanggal_unggah']); ?></td>
                      <td><a class="btn btn--outline btn--sm" href="detail-verifikasi.php?id=<?= $row['id_dataset']; ?>">Tinjau</a></td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="4" style="text-align:center; padding: 32px; color: var(--muted);">Tidak ada dataset yang menunggu verifikasi.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div>
          <div class="seksi-kepala"><h2>Dataset per kategori</h2></div>
          <div class="card kartu-bar">
            <?php if (count($data_bar) > 0): ?>
              <?php foreach ($data_bar as $idx => $kb): ?>
                <?php
                  $persen = ($kb['jumlah'] > 0) ? round(($kb['jumlah'] / $max_kat) * 100) : 0;
                  $cls_warna = $warna_bar[$idx % count($warna_bar)];
                ?>
                <div class="bar">
                  <div class="bar__atas"><span><?= htmlspecialchars($kb['nama_kategori']); ?></span><b><?= $kb['jumlah']; ?></b></div>
                  <div class="bar__trek"><i class="bar__isi <?= $cls_warna; ?>" style="width:<?= $persen; ?>%"></i></div>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <p style="color: var(--muted); font-size: 13.5px;">Belum ada data kategori.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="seksi-kepala seksi-kepala--akun">
        <h2>Pengguna terdaftar terbaru</h2>
        <a class="link-biru" href="kelola-akun.php">Kelola akun</a>
      </div>
      <div class="tabel-wrap">
        <table class="tabel tabel--akun-dash">
          <thead>
            <tr><th>Nama</th><th>NIM / NIP</th><th>Status keanggotaan</th><th>ID Akun</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($q_akun_baru) > 0): ?>
              <?php while ($ak = mysqli_fetch_assoc($q_akun_baru)): ?>
                <tr>
                  <td><?= htmlspecialchars($ak['nama']); ?></td>
                  <td><?= htmlspecialchars($ak['nim_nip']); ?></td>
                  <td><span class="badge badge--mahasiswa"><?= ucfirst($ak['status_keanggotaan']); ?></span></td>
                  <td>#<?= $ak['id_akun']; ?></td>
                  <td class="aksi-sel">
                    <a class="btn btn--outline btn--sm" href="kelola-akun.php">Kelola</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" style="text-align:center; padding: 28px; color: var(--muted);">Belum ada pengguna terdaftar.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>
</body>
</html>