<?php
$base = '../';
require '../config/database.php';
require '../includes/auth.php';
require '../includes/jadwal.php';
require '../includes/siswa_helper.php';

require_role('siswa', $base);

$siswa = get_siswa_by_user($conn, $_SESSION['id_user']);
$pendaftaran = $siswa ? get_pendaftaran_aktif($conn, $siswa['id_siswa'], $tahun_ajaran) : null;
$pas_foto = $pendaftaran ? get_pas_foto($conn, $pendaftaran['id_pendaftaran']) : null;

$foto_ada = false;
if ($pas_foto) {
	$foto_path = __DIR__ . '/../uploads/foto/' . $pas_foto['nama_file'];
	$foto_ada = is_file($foto_path);
}

$page_title = 'Dashboard Siswa';
$active = '';
require '../includes/header.php';
?>

<main class="container py-5">
	<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
		<div>
			<p class="text-secondary mb-1">Calon siswa - Tahun Ajaran <?= e($tahun_ajaran) ?></p>
			<h1 class="mb-0">Halo, <?= e($_SESSION['nama']) ?></h1>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a class="btn btn-outline-dark" href="pendaftaran.php">Biodata &amp; Jurusan</a>
			<a class="btn btn-papan" href="upload_foto.php">Upload Pas Foto</a>
			<?php if ($siswa && $pendaftaran): ?>
				<a class="btn btn-manila" href="cetak_bukti.php" target="_blank">
					<i class="bi bi-file-earmark-pdf me-1"></i> Cetak Bukti PDF
				</a>
			<?php endif; ?>
		</div>
	</div>

	<?php show_flash(); ?>

	<?php if (!$siswa || !$pendaftaran): ?>
		<div class="panel p-4 mb-4">
			<h2 class="h4 mb-2">Lengkapi biodata dan pilihan jurusan</h2>
			<p class="mb-3">Sebelum mengunggah pas foto, isi biodata calon siswa dan pilih jurusan untuk tahun ajaran <?= e($tahun_ajaran) ?>.</p>
			<a class="btn btn-papan" href="pendaftaran.php">Isi Biodata &amp; Pilih Jurusan</a>
		</div>
	<?php else: ?>
		<div class="row g-4">
			<div class="col-lg-4">
				<div class="panel p-4 h-100 d-flex flex-column align-items-center text-center">
					<h2 class="h5 mb-3">Pas Foto Pendaftar</h2>
					<div class="pas-foto-box mb-3">
						<?php if ($foto_ada): ?>
							<img src="../uploads/foto/<?= e($pas_foto['nama_file']) ?>" alt="Pas foto <?= e($siswa['nama_lengkap']) ?>">
						<?php else: ?>
							<div class="pas-foto-kosong">
								<i class="bi bi-person-bounding-box"></i>
								<span class="small">Belum ada pas foto</span>
							</div>
						<?php endif; ?>
					</div>

					<?php if ($foto_ada): ?>
						<p class="small text-secondary mb-3">Diunggah: <?= e($pas_foto['tanggal_upload']) ?></p>
						<a class="btn btn-outline-dark w-100 mt-auto" href="upload_foto.php">Ganti / Hapus Foto</a>
					<?php elseif ($pas_foto): ?>
						<p class="small text-secondary mb-3">File foto sebelumnya belum tersedia di folder uploads/foto. Unggah ulang pas foto kamu.</p>
						<a class="btn btn-papan w-100 mt-auto" href="upload_foto.php">Unggah Pas Foto</a>
					<?php else: ?>
						<p class="small text-secondary mb-3">Unggah pas foto 3x4 berformat JPG atau PNG (maks. 2 MB).</p>
						<a class="btn btn-papan w-100 mt-auto" href="upload_foto.php">Unggah Pas Foto</a>
					<?php endif; ?>
				</div>
			</div>

			<div class="col-lg-8">
				<div class="panel p-4 h-100">
					<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
						<h2 class="h5 mb-0">Ringkasan Pendaftaran</h2>
						<?= badge_status($pendaftaran['status']) ?>
					</div>

					<dl class="row mb-0">
						<dt class="col-sm-4 text-secondary fw-normal">Jurusan pilihan</dt>
						<dd class="col-sm-8 fw-semibold">
							<span class="kode-jurusan me-2"><?= e($pendaftaran['kode_jurusan']) ?></span>
							<?= e($pendaftaran['nama_jurusan']) ?>
						</dd>

						<dt class="col-sm-4 text-secondary fw-normal">NISN</dt>
						<dd class="col-sm-8"><?= e($siswa['nisn']) ?></dd>

						<dt class="col-sm-4 text-secondary fw-normal">Nama lengkap</dt>
						<dd class="col-sm-8"><?= e($siswa['nama_lengkap']) ?></dd>

						<dt class="col-sm-4 text-secondary fw-normal">Jenis kelamin</dt>
						<dd class="col-sm-8"><?= $siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></dd>

						<dt class="col-sm-4 text-secondary fw-normal">Tempat, tanggal lahir</dt>
						<dd class="col-sm-8"><?= e($siswa['tempat_lahir'] ?: '-') ?>, <?= e($siswa['tanggal_lahir'] ?: '-') ?></dd>

						<dt class="col-sm-4 text-secondary fw-normal">Asal sekolah</dt>
						<dd class="col-sm-8"><?= e($siswa['asal_sekolah'] ?: '-') ?></dd>

						<dt class="col-sm-4 text-secondary fw-normal">Nomor HP</dt>
						<dd class="col-sm-8"><?= e($siswa['no_hp'] ?: '-') ?></dd>

						<dt class="col-sm-4 text-secondary fw-normal">Alamat</dt>
						<dd class="col-sm-8 mb-0"><?= e($siswa['alamat'] ?: '-') ?></dd>
					</dl>
				</div>
			</div>
		</div>
	<?php endif; ?>
</main>

<?php require '../includes/footer.php'; ?>
