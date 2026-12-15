<?php
require_once 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$complaint = [
	'id_kategori' => 0,
	'judul' => '',
	'lokasi' => '',
	'deskripsi' => '',
	'foto' => null,
];

if ($isEdit) {
	$stmt = $conn->prepare('SELECT * FROM complaints WHERE id_pengaduan = ? LIMIT 1');
	$stmt->bind_param('i', $id);
	$stmt->execute();
	$found = $stmt->get_result()->fetch_assoc();
	$stmt->close();

	if (!$found) {
		set_flash('danger', 'Pengaduan tidak ditemukan.');
		header('Location: complaints.php');
		exit;
	}
	if (!is_admin() && ((int)$found['id_user'] !== (int)$_SESSION['user_id'] || $found['status'] !== 'Menunggu')) {
		set_flash('danger', 'Anda tidak memiliki izin mengubah pengaduan ini.');
		header('Location: complaints.php');
		exit;
	}
	$complaint = $found;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$idKategori = (int)($_POST['id_kategori'] ?? 0);
	$judul = trim($_POST['judul'] ?? '');
	$lokasi = trim($_POST['lokasi'] ?? '');
	$deskripsi = trim($_POST['deskripsi'] ?? '');

	if ($idKategori <= 0 || $judul === '' || $lokasi === '' || $deskripsi === '') {
		$error = 'Kategori, judul, lokasi, dan deskripsi wajib diisi.';
	} else {
		$upload = handle_photo_upload($_FILES['foto'] ?? [], $complaint['foto']);
		if (!$upload['ok']) {
			$error = $upload['error'];
		} else {
			$fotoName = $upload['filename'];
			if ($isEdit) {
				$stmt = $conn->prepare('UPDATE complaints SET id_kategori = ?, judul = ?, lokasi = ?, deskripsi = ?, foto = ? WHERE id_pengaduan = ?');
				$stmt->bind_param('issssi', $idKategori, $judul, $lokasi, $deskripsi, $fotoName, $id);
				$stmt->execute();
				$stmt->close();
				set_flash('success', 'Pengaduan berhasil diperbarui.');
			} else {
				$userId = (int)$_SESSION['user_id'];
				$stmt = $conn->prepare('INSERT INTO complaints (id_user, id_kategori, judul, lokasi, deskripsi, foto) VALUES (?, ?, ?, ?, ?, ?)');
				$stmt->bind_param('iissss', $userId, $idKategori, $judul, $lokasi, $deskripsi, $fotoName);
				$stmt->execute();
				$stmt->close();
				set_flash('success', 'Pengaduan berhasil dikirim.');
			}
			header('Location: complaints.php');
			exit;
		}
	}
}

$categories = $conn->query('SELECT * FROM categories ORDER BY nama_kategori ASC');
$pageTitle = $isEdit ? 'Edit Pengaduan' : 'Buat Pengaduan';
require_once 'includes/header.php';
?>
<div class="row justify-content-center">
	<div class="col-lg-8">
		<div class="card shadow-sm">
			<div class="card-header bg-white">
				<strong><?= e($pageTitle) ?></strong>
			</div>
			<div class="card-body">
				<?php if ($error): ?>
					<div class="alert alert-danger"><?= e($error) ?></div>
				<?php endif; ?>
				<form method="POST" enctype="multipart/form-data" id="complaintForm">
					<div class="mb-3">
						<label class="form-label">Kategori</label>
						<select name="id_kategori" class="form-select" required>
							<option value="">-- Pilih Kategori --</option>
							<?php while ($cat = $categories->fetch_assoc()): ?>
								<option value="<?= (int)$cat['id_kategori'] ?>" <?= (int)$complaint['id_kategori'] === (int)$cat['id_kategori'] ? 'selected' : '' ?>>
									<?= e($cat['nama_kategori']) ?>
								</option>
							<?php endwhile; ?>
						</select>
					</div>
					<div class="mb-3">
						<label class="form-label">Judul Pengaduan</label>
						<input type="text" name="judul" class="form-control" required value="<?= e($_POST['judul'] ?? $complaint['judul']) ?>">
					</div>
					<div class="mb-3">
						<label class="form-label">Lokasi Kejadian / Fasilitas</label>
						<input type="text" name="lokasi" class="form-control" required value="<?= e($_POST['lokasi'] ?? $complaint['lokasi']) ?>">
					</div>
					<div class="mb-3">
						<label class="form-label">Deskripsi Lengkap</label>
						<textarea name="deskripsi" rows="4" class="form-control" required><?= e($_POST['deskripsi'] ?? $complaint['deskripsi']) ?></textarea>
					</div>
					<div class="mb-3">
						<label class="form-label">Upload Foto Bukti (Opsional, JPG/PNG/WEBP, maks 2 MB)</label>
						<input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
						<?php if ($complaint['foto']): ?>
							<div class="mt-2">
								<small class="text-muted d-block">Foto saat ini:</small>
								<img src="uploads/<?= e($complaint['foto']) ?>" alt="Foto Bukti" class="img-thumbnail" style="max-height:140px;">
							</div>
						<?php endif; ?>
					</div>
					<div class="d-flex gap-2">
						<button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Kirim Pengaduan' ?></button>
						<a href="complaints.php" class="btn btn-outline-secondary">Batal</a>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>
<?php require_once 'includes/footer.php'; ?>
