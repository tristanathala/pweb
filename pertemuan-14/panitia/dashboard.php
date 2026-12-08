<?php
$base = '../';
require '../config/database.php';
require '../includes/auth.php';
require '../includes/jadwal.php';
require '../includes/siswa_helper.php';

require_roles(['panitia'], $base);

$sql = "SELECT p.id_pendaftaran, p.status, p.tanggal_daftar,
		       s.nisn, s.nama_lengkap, s.asal_sekolah,
		       j.kode_jurusan, j.nama_jurusan
		FROM pendaftaran p
		JOIN siswa s ON p.id_siswa = s.id_siswa
		JOIN jurusan j ON p.id_jurusan = j.id_jurusan
		ORDER BY p.tanggal_daftar DESC";
$result = mysqli_query($conn, $sql);

$pendaftar = [];
$jumlah_diterima = 0;
while ($row = mysqli_fetch_assoc($result)) {
	if ($row['status'] === 'diterima') {
		$jumlah_diterima++;
	}
	$pendaftar[] = $row;
}

$page_title = 'Dashboard Panitia';
$active = '';
require '../includes/header.php';
?>

<main class="container py-5">
	<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
		<div>
			<p class="text-secondary mb-1">Panitia PPDB - Tahun Ajaran <?= e($tahun_ajaran) ?></p>
			<h1 class="mb-0">Halo, <?= e($_SESSION['nama']) ?></h1>
		</div>
		<a class="btn btn-manila" href="../admin/laporan_pendaftar.php" target="_blank">
			<i class="bi bi-file-earmark-pdf me-1"></i> Cetak Laporan PDF
		</a>
	</div>

	<?php show_flash(); ?>

	<div class="row g-3 mb-4">
		<div class="col-sm-6 col-lg-3">
			<div class="panel p-3">
				<div class="small text-secondary">Total pendaftar</div>
				<div class="h3 mb-0 mt-1"><?= count($pendaftar) ?></div>
			</div>
		</div>
		<div class="col-sm-6 col-lg-3">
			<div class="panel p-3">
				<div class="small text-secondary">Sudah diterima</div>
				<div class="h3 mb-0 mt-1"><?= $jumlah_diterima ?></div>
			</div>
		</div>
		<div class="col-lg-6">
			<div class="panel p-3 h-100 d-flex flex-column justify-content-center">
				<div class="small text-secondary mb-1">Hak akses role <?= badge_role($_SESSION['role']) ?></div>
				<div class="small mb-0">Memantau data pendaftaran dan mencetak laporan PDF pendaftar. Menu Manajemen Pengguna hanya dapat diakses oleh Admin.</div>
			</div>
		</div>
	</div>

	<div class="panel p-4">
		<h2 class="h5 mb-3">Monitoring Pendaftar</h2>
		<?php if (empty($pendaftar)): ?>
			<p class="text-secondary mb-0">Belum ada data pendaftar.</p>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table align-middle mb-0">
					<thead>
						<tr>
							<th>NISN</th>
							<th>Nama</th>
							<th>Asal Sekolah</th>
							<th>Jurusan</th>
							<th>Status</th>
							<th class="text-end">Bukti</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($pendaftar as $row): ?>
							<tr>
								<td><?= e($row['nisn']) ?></td>
								<td class="fw-semibold"><?= e($row['nama_lengkap']) ?></td>
								<td><?= e($row['asal_sekolah'] ?: '-') ?></td>
								<td><span class="kode-jurusan"><?= e($row['kode_jurusan']) ?></span></td>
								<td><?= badge_status($row['status']) ?></td>
								<td class="text-end">
									<a class="btn btn-sm btn-outline-dark" href="../siswa/cetak_bukti.php?id=<?= (int) $row['id_pendaftaran'] ?>" target="_blank">
										<i class="bi bi-file-earmark-pdf"></i> PDF
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php require '../includes/footer.php'; ?>
