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

$folder_upload = __DIR__ . '/../uploads/foto/';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pendaftaran) {
	$aksi = $_POST['aksi'] ?? 'upload';

	if ($aksi === 'hapus') {
		if ($pas_foto) {
			$file_lama = $folder_upload . $pas_foto['nama_file'];
			if (is_file($file_lama)) {
				unlink($file_lama);
			}

			$stmt = mysqli_prepare($conn, 'DELETE FROM berkas WHERE id_berkas = ?');
			mysqli_stmt_bind_param($stmt, 'i', $pas_foto['id_berkas']);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			set_flash('success', 'Pas foto berhasil dihapus.');
		}
		header('Location: upload_foto.php');
		exit;
	}

	if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
		$error = 'Pilih file foto terlebih dahulu.';
	} elseif ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
		$error = 'Gagal mengunggah file. Coba pilih file lain dengan ukuran maksimal 2 MB.';
	} else {
		$nama_asli = $_FILES['foto']['name'];
		$tmp_file  = $_FILES['foto']['tmp_name'];
		$ukuran    = $_FILES['foto']['size'];
		$ekstensi  = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
		$diizinkan = ['jpg', 'jpeg', 'png'];

		if (!in_array($ekstensi, $diizinkan, true)) {
			$error = 'Format file harus JPG, JPEG, atau PNG.';
		} elseif ($ukuran > 2 * 1024 * 1024) {
			$error = 'Ukuran foto maksimal 2 MB.';
		} else {
			if (!is_dir($folder_upload)) {
				mkdir($folder_upload, 0775, true);
			}

			$nama_baru = 'foto_' . $pendaftaran['id_pendaftaran'] . '_' . date('YmdHis') . '.' . $ekstensi;
			$tujuan = $folder_upload . $nama_baru;

			if (move_uploaded_file($tmp_file, $tujuan)) {
				if ($pas_foto) {
					$file_lama = $folder_upload . $pas_foto['nama_file'];
					if (is_file($file_lama)) {
						unlink($file_lama);
					}

					$stmt = mysqli_prepare($conn, 'UPDATE berkas SET nama_file = ?, tanggal_upload = CURRENT_TIMESTAMP WHERE id_berkas = ?');
					mysqli_stmt_bind_param($stmt, 'si', $nama_baru, $pas_foto['id_berkas']);
					mysqli_stmt_execute($stmt);
					mysqli_stmt_close($stmt);

					set_flash('success', 'Pas foto berhasil diganti.');
				} else {
					$stmt = mysqli_prepare($conn, "INSERT INTO berkas (id_pendaftaran, jenis_berkas, nama_file) VALUES (?, 'pas_foto', ?)");
					mysqli_stmt_bind_param($stmt, 'is', $pendaftaran['id_pendaftaran'], $nama_baru);
					mysqli_stmt_execute($stmt);
					mysqli_stmt_close($stmt);

					set_flash('success', 'Pas foto berhasil diunggah.');
				}

				header('Location: upload_foto.php');
				exit;
			} else {
				$error = 'File gagal disimpan ke folder uploads/foto.';
			}
		}
	}
}

$foto_ada = $pas_foto && is_file($folder_upload . $pas_foto['nama_file']);

$page_title = 'Upload Pas Foto';
$active = '';
require '../includes/header.php';
?>

<main class="container py-5">
	<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
		<div>
			<p class="text-secondary mb-1">Pelengkap Pendaftaran <?= e($tahun_ajaran) ?></p>
			<h1 class="mb-0">Upload Pas Foto</h1>
		</div>
		<a class="btn btn-outline-dark" href="dashboard.php">Kembali ke Dashboard</a>
	</div>

	<?php show_flash(); ?>

	<?php if ($error !== ''): ?>
		<div class="alert alert-danger"><?= e($error) ?></div>
	<?php endif; ?>

	<?php if (!$pendaftaran): ?>
		<div class="panel p-4">
			<h2 class="h5 mb-2">Data pendaftaran belum tersedia</h2>
			<p class="mb-3">Lengkapi biodata dan pilih jurusan terlebih dahulu sebelum mengunggah pas foto.</p>
			<a class="btn btn-papan" href="pendaftaran.php">Isi Biodata &amp; Pilih Jurusan</a>
		</div>
	<?php else: ?>
		<div class="row g-4">
			<div class="col-md-5 col-lg-4">
				<div class="panel p-4 d-flex flex-column align-items-center text-center h-100">
					<h2 class="h5 mb-3">Preview Pas Foto</h2>
					<div class="pas-foto-box mb-3" id="previewBox">
						<?php if ($foto_ada): ?>
							<img id="previewImg" src="../uploads/foto/<?= e($pas_foto['nama_file']) ?>" alt="Pas foto <?= e($siswa['nama_lengkap']) ?>">
						<?php else: ?>
							<img id="previewImg" src="" alt="Preview pas foto" class="d-none">
							<div class="pas-foto-kosong" id="previewPlaceholder">
								<i class="bi bi-person-bounding-box"></i>
								<span class="small">Belum ada foto</span>
							</div>
						<?php endif; ?>
					</div>

					<p class="small text-secondary mb-0" id="infoFile">
						<?php if ($foto_ada): ?>
							File tersimpan: <?= e($pas_foto['nama_file']) ?>
						<?php else: ?>
							Pilih file untuk melihat preview
						<?php endif; ?>
					</p>
				</div>
			</div>

			<div class="col-md-7 col-lg-8">
				<div class="panel p-4 h-100">
					<h2 class="h5 mb-3"><?= $pas_foto ? 'Ganti Pas Foto' : 'Unggah Pas Foto Baru' ?></h2>
					<ul class="small text-secondary ps-3 mb-4">
						<li>Pas foto formal ukuran 3x4 dengan wajah terlihat jelas.</li>
						<li>Format yang diterima: JPG, JPEG, atau PNG.</li>
						<li>Ukuran file maksimal 2 MB.</li>
					</ul>

					<form method="post" action="upload_foto.php" enctype="multipart/form-data">
						<input type="hidden" name="aksi" value="upload">
						<div class="mb-3">
							<label for="foto" class="form-label">Pilih file foto</label>
							<input class="form-control" type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
						</div>
						<div class="d-flex flex-wrap gap-2">
							<button type="submit" class="btn btn-papan">
								<?= $pas_foto ? 'Simpan Foto Baru' : 'Unggah Pas Foto' ?>
							</button>
						</div>
					</form>

					<?php if ($pas_foto): ?>
						<hr class="my-4">
						<form method="post" action="upload_foto.php" onsubmit="return confirm('Yakin ingin menghapus pas foto ini?');">
							<input type="hidden" name="aksi" value="hapus">
							<button type="submit" class="btn btn-outline-danger btn-sm">Hapus Pas Foto</button>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>
</main>

<script>
const inputFoto = document.getElementById('foto');
const previewImg = document.getElementById('previewImg');
const previewPlaceholder = document.getElementById('previewPlaceholder');
const infoFile = document.getElementById('infoFile');

if (inputFoto && previewImg) {
	inputFoto.addEventListener('change', function () {
		const file = this.files && this.files[0];
		if (!file) {
			return;
		}
		previewImg.src = URL.createObjectURL(file);
		previewImg.classList.remove('d-none');
		if (previewPlaceholder) {
			previewPlaceholder.classList.add('d-none');
		}
		const ukuranKb = Math.round(file.size / 1024);
		infoFile.textContent = file.name + ' (' + ukuranKb + ' KB)';
	});
}
</script>

<?php require '../includes/footer.php'; ?>
