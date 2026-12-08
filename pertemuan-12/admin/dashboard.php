<?php
$base = '../';
require '../config/database.php';
require '../includes/auth.php';
require '../includes/jadwal.php';
require '../includes/siswa_helper.php';

require_role('admin', $base);

$sql = "SELECT p.id_pendaftaran, p.tahun_ajaran, p.status, p.tanggal_daftar,
		       s.nisn, s.nama_lengkap, s.jenis_kelamin, s.asal_sekolah,
		       j.kode_jurusan, j.nama_jurusan,
		       (SELECT b.nama_file FROM berkas b
		        WHERE b.id_pendaftaran = p.id_pendaftaran AND b.jenis_berkas = 'pas_foto'
		        ORDER BY b.id_berkas DESC LIMIT 1) AS pas_foto
		FROM pendaftaran p
		JOIN siswa s ON p.id_siswa = s.id_siswa
		JOIN jurusan j ON p.id_jurusan = j.id_jurusan
		ORDER BY p.tanggal_daftar DESC";
$result = mysqli_query($conn, $sql);

$pendaftar = [];
$jumlah_berfoto = 0;
while ($row = mysqli_fetch_assoc($result)) {
	$row['foto_ada'] = !empty($row['pas_foto']) && is_file(__DIR__ . '/../uploads/foto/' . $row['pas_foto']);
	if ($row['foto_ada']) {
		$jumlah_berfoto++;
	}
	$pendaftar[] = $row;
}

$page_title = 'Dashboard Admin';
$active = '';
require '../includes/header.php';
?>

<main class="container py-5">
	<p class="text-secondary mb-1">Panitia PPDB - Tahun Ajaran <?= e($tahun_ajaran) ?></p>
	<h1 class="mb-4">Halo, <?= e($_SESSION['nama']) ?></h1>

	<div class="row g-3 mb-4">
		<div class="col-sm-6 col-lg-3">
			<div class="panel p-3">
				<div class="small text-secondary">Total pendaftar</div>
				<div class="h3 mb-0 mt-1"><?= count($pendaftar) ?></div>
			</div>
		</div>
		<div class="col-sm-6 col-lg-3">
			<div class="panel p-3">
				<div class="small text-secondary">Sudah unggah pas foto</div>
				<div class="h3 mb-0 mt-1"><?= $jumlah_berfoto ?></div>
			</div>
		</div>
	</div>

	<div class="panel p-4">
		<h2 class="h5 mb-3">Daftar Pendaftar &amp; Pas Foto</h2>
		<?php if (empty($pendaftar)): ?>
			<p class="text-secondary mb-0">Belum ada data pendaftar.</p>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table align-middle mb-0">
					<thead>
						<tr>
							<th>Foto</th>
							<th>NISN</th>
							<th>Nama</th>
							<th>Asal Sekolah</th>
							<th>Jurusan</th>
							<th>Status</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($pendaftar as $row): ?>
							<tr>
								<td>
									<?php if ($row['foto_ada']): ?>
										<img class="pas-foto-thumb" src="../uploads/foto/<?= e($row['pas_foto']) ?>" alt="Pas foto <?= e($row['nama_lengkap']) ?>">
									<?php else: ?>
										<div class="pas-foto-thumb-kosong" title="Belum ada foto">
											<i class="bi bi-person"></i>
										</div>
									<?php endif; ?>
								</td>
								<td><?= e($row['nisn']) ?></td>
								<td class="fw-semibold"><?= e($row['nama_lengkap']) ?></td>
								<td><?= e($row['asal_sekolah'] ?: '-') ?></td>
								<td><span class="kode-jurusan"><?= e($row['kode_jurusan']) ?></span></td>
								<td><?= badge_status($row['status']) ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php require '../includes/footer.php'; ?>
