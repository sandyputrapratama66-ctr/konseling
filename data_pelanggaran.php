<?php
session_start();
include "config/koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

/* ================= TAMBAH ================= */
if (isset($_POST['simpan'])) {

    $id_siswa          = $_POST['id_siswa'];
    $tanggal           = $_POST['tanggal'];
    $jenis_pelanggaran = $_POST['jenis_pelanggaran'];
    $poin              = $_POST['poin'];
    $keterangan        = $_POST['keterangan'];

    mysqli_query($koneksi,"INSERT INTO pelanggaran
    (id_siswa,tanggal,jenis_pelanggaran,poin,keterangan)
    VALUES
    ('$id_siswa','$tanggal','$jenis_pelanggaran','$poin','$keterangan')");

    header("Location: data_pelanggaran.php");
    exit;
}

/* ================= UPDATE ================= */
if (isset($_POST['update'])) {

    mysqli_query($koneksi,"UPDATE pelanggaran SET
    id_siswa='$_POST[id_siswa]',
    tanggal='$_POST[tanggal]',
    jenis_pelanggaran='$_POST[jenis_pelanggaran]',
    poin='$_POST[poin]',
    keterangan='$_POST[keterangan]'
    WHERE id_pelanggaran='$_POST[id_pelanggaran]'");

    header("Location: data_pelanggaran.php");
    exit;
}

/* ================= DELETE ================= */
if (isset($_GET['hapus'])) {
    mysqli_query($koneksi,"DELETE FROM pelanggaran WHERE id_pelanggaran='$_GET[hapus]'");
    header("Location: data_pelanggaran.php");
    exit;
}

/* ================= FILTER ================= */
$cari = $_GET['cari'] ?? '';
$terbanyak = $_GET['terbanyak'] ?? '';

$where = "";
if ($cari != '') {
    $where .= " AND siswa.nama LIKE '%$cari%'";
}

/* ================= DATA ================= */
if ($terbanyak == '1') {

    $data = mysqli_query($koneksi,"
    SELECT siswa.nama,
    COUNT(pelanggaran.id_siswa) as jumlah,
    SUM(pelanggaran.poin) as total_poin
    FROM pelanggaran
    LEFT JOIN siswa ON pelanggaran.id_siswa = siswa.id_siswa
    GROUP BY pelanggaran.id_siswa
    ORDER BY jumlah DESC
    ");

} else {

    $data = mysqli_query($koneksi,"
    SELECT pelanggaran.*, siswa.nama
    FROM pelanggaran
    LEFT JOIN siswa ON pelanggaran.id_siswa = siswa.id_siswa
    WHERE 1=1 $where
    ORDER BY id_pelanggaran DESC
    ");
}

$total = mysqli_num_rows(mysqli_query($koneksi,"SELECT * FROM pelanggaran"));
$total_poin = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT SUM(poin) as total FROM pelanggaran"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html>
<head>
<title>Data Pelanggaran</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
body { background:#f4f6f9; }
.sidebar {
    height:100vh;
    background:linear-gradient(180deg,#e74a3b,#be2617);
    color:white;
    position:fixed;
    width:220px;
}
.sidebar h4 { padding:20px; }
.sidebar a {
    display:block;
    padding:12px 20px;
    color:white;
    text-decoration:none;
}
.sidebar a:hover { background:rgba(255,255,255,0.2); }
.content { margin-left:220px; padding:30px; }
.card-stat { border:none; border-radius:15px; color:white; }
.table thead { background:#e74a3b; color:white; }
</style>
</head>
<body>

<div class="sidebar">
    <h4>E-Konseling</h4>
    <a href="dashboard.php">Dashboard</a>
    <a href="data_siswa.php">Data Siswa</a>
    <a href="data_konseling.php">Konseling</a>
    <a href="data_pelanggaran.php">Pelanggaran</a>
    <a href="jadwal.php">Jadwal</a>
    <a href="logout.php">Logout</a>
</div>

<div class="content">

<h3 class="mb-4">🚨 Data Pelanggaran</h3>

<form method="GET" class="row mb-3">
<div class="col-md-4">
<input type="text" name="cari" class="form-control"
placeholder="Cari nama siswa..."
value="<?= htmlspecialchars($cari) ?>">
</div>
<div class="col-md-2">
<button type="submit" class="btn btn-primary">
<i class="fas fa-search"></i> Cari
</button>
</div>
<div class="col-md-3">
<a href="?terbanyak=1" class="btn btn-warning">
Pelanggaran Terbanyak
</a>
</div>
<div class="col-md-2">
<a href="data_pelanggaran.php" class="btn btn-secondary">Reset</a>
</div>
</form>

<div class="row mb-3">
<div class="col-md-4">
<div class="card card-stat bg-danger p-4">
<h5>Total Pelanggaran</h5>
<h2><?= $total ?></h2>
</div>
</div>
<div class="col-md-4">
<div class="card card-stat bg-warning p-4">
<h5>Total Poin</h5>
<h2><?= $total_poin ?></h2>
</div>
</div>
</div>

<button class="btn btn-danger mb-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
<i class="fas fa-plus"></i> Tambah Pelanggaran
</button>

<div class="card">
<div class="card-body table-responsive">
<table class="table table-bordered table-hover">
<thead>
<tr>
<th>No</th>
<th>Nama</th>
<th>Tanggal</th>
<th>Jenis</th>
<th>Poin</th>
<th>Keterangan</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>

<?php $no=1; while($row=mysqli_fetch_assoc($data)){ ?>
<tr>
<td><?= $no++ ?></td>
<td><?= htmlspecialchars($row['nama']) ?></td>
<td><?= htmlspecialchars($row['tanggal']) ?></td>
<td><?= htmlspecialchars($row['jenis_pelanggaran']) ?></td>
<td><span class="badge bg-danger"><?= $row['poin'] ?></span></td>
<td><?= htmlspecialchars($row['keterangan']) ?></td>
<td>
<a href="?hapus=<?= $row['id_pelanggaran'] ?>"
class="btn btn-sm btn-danger"
onclick="return confirm('Yakin hapus data ini?')">
<i class="fas fa-trash"></i>
</a>
</td>
</tr>
<?php } ?>

</tbody>
</table>
</div>
</div>

<hr class="mt-5">

<h4 class="mb-3">📊 Rekap Pelanggaran Siswa</h4>

<?php
$rekap = mysqli_query($koneksi,"
SELECT siswa.nama,
COUNT(pelanggaran.id_siswa) as jumlah_pelanggaran,
SUM(pelanggaran.poin) as total_poin
FROM pelanggaran
LEFT JOIN siswa ON pelanggaran.id_siswa = siswa.id_siswa
GROUP BY pelanggaran.id_siswa
ORDER BY total_poin DESC
");
?>

<div class="card shadow-sm">
<div class="card-body table-responsive">

<table class="table table-bordered table-hover">
<thead class="bg-dark text-white">
<tr>
<th>Ranking</th>
<th>Nama</th>
<th>Jumlah</th>
<th>Total Poin</th>
<th>Status</th>
</tr>
</thead>
<tbody>

<?php 
$no=1; 
while($r=mysqli_fetch_assoc($rekap)){ 

    $status = "Aman";
    $badge  = "success";

    if($r['total_poin'] >= 100){
        $status = "Sangat Berat";
        $badge  = "danger";
    } elseif($r['total_poin'] >= 50){
        $status = "Perlu Pembinaan";
        $badge  = "warning";
    }
?>

<tr>
<td><?= $no++ ?></td>
<td><?= htmlspecialchars($r['nama']) ?></td>
<td><span class="badge bg-secondary"><?= $r['jumlah_pelanggaran'] ?></span></td>
<td><span class="badge bg-danger"><?= $r['total_poin'] ?></span></td>
<td><span class="badge bg-<?= $badge ?>"><?= $status ?></span></td>
</tr>

<?php } ?>

</tbody>
</table>

</div>
</div>

</div>

<!-- MODAL TAMBAH -->
<div class="modal fade" id="modalTambah">
<div class="modal-dialog">
<div class="modal-content">
<form method="POST">

<div class="modal-header">
<h5>Tambah Data Pelanggaran</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">

<select name="id_siswa" class="form-control mb-2" required>
<option value="">Pilih Siswa</option>
<?php
$siswaTambah = mysqli_query($koneksi,"SELECT * FROM siswa");
while($s=mysqli_fetch_assoc($siswaTambah)){
echo "<option value='{$s['id_siswa']}'>{$s['nama']}</option> - data_pelanggaran.php:293";
}
?>
</select>

<input type="date" name="tanggal" class="form-control mb-2" required>
<input type="text" name="jenis_pelanggaran" class="form-control mb-2" placeholder="Jenis Pelanggaran">
<input type="number" name="poin" class="form-control mb-2" placeholder="Poin">
<textarea name="keterangan" class="form-control mb-2" placeholder="Keterangan"></textarea>

</div>

<div class="modal-footer">
<button type="submit" name="simpan" class="btn btn-danger">Simpan</button>
</div>

</form>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>