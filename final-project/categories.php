<?php
require_once 'config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? '';
	if ($action === 'create') {
		$nama = trim($_POST['nama_kategori'] ?? '');
		$desc = trim($_POST['deskripsi'] ?? '');
		if ($nama !== '') {
			$stmt = $conn->prepare('INSERT INTO categories (nama_kategori, deskripsi) VALUES (?, ?)');
			$stmt->bind_param('ss', $nama, $desc);
			$stmt->execute();
			$stmt->close();
			set_flash('success', 'Kategori berhasil ditambahkan.');
		}
	} elseif ($action === 'update') {
		$id = (int)($_POST['id_kategori'] ?? 0);
		$nama = trim($_POST['nama_kategori'] ?? '');
		$desc = trim($_POST['deskripsi'] ?? '');
		if ($id > 0 && $nama !== '') {
			$stmt = $conn->prepare('UPDATE categories SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?');
			$stmt->bind_param('ssi', $nama, $desc, $id);
			$stmt->execute();
			$stmt->close();
			set_flash('success', 'Kategori berhasil diperbarui.');
		}
	} elseif ($action === 'delete') {
		$id = (int)($_POST['id_kategori'] ?? 0);
		try {
			$stmt = $conn->prepare('DELETE FROM categories WHERE id_kategori = ?');
			$stmt->bind_param('i', $id);
			$stmt->execute();
			$stmt->close();
			set_flash('success', 'Kategori berhasil dihapus.');
		} catch (Exception $e) {
			set_flash('danger', 'Kategori tidak bisa dihapus karena masih dipakai pengaduan.');
		}
	}
	header('Location: categories.php');
	exit;
}

$list = $conn->query('SELECT * FROM categories ORDER BY id_kategori ASC');
$pageTitle = 'Manajemen Kategori';
require_once 'includes/header.php';
?>
<h4 class="mb-3">Manajemen Kategori Pengaduan</h4>
<div class="row g-4">
	<div class="col-md-4">
		<div class="card shadow-sm">
			<div class="card-header bg-white"><strong>Tambah Kategori</strong></div>
			<div class="card-body">
				<form method="POST">
					<input type="hidden" name="action" value="create">
					<div class="mb-3">
						<label class="form-label">Nama Kategori</label>
						<input type="text" name="nama_kategori" class="form-control" required>
					</div>
					<div class="mb-3">
						<label class="form-label">Deskripsi</label>
						<textarea name="deskripsi" rows="2" class="form-control"></textarea>
					</div>
					<button type="submit" class="btn btn-primary btn-sm w-100">Tambah</button>
				</form>
			</div>
		</div>
	</div>
	<div class="col-md-8">
		<div class="card shadow-sm">
			<div class="table-responsive">
				<table class="table table-hover mb-0 align-middle">
					<thead class="table-light">
						<tr>
							<th>Nama Kategori</th>
							<th>Deskripsi</th>
							<th>Aksi</th>
						</tr>
					</thead>
					<tbody>
					<?php while ($c = $list->fetch_assoc()): ?>
					<tr>
						<td colspan="2">
							<form method="POST" class="row g-2 align-items-center">
								<input type="hidden" name="action" value="update">
								<input type="hidden" name="id_kategori" value="<?= (int)$c['id_kategori'] ?>">
								<div class="col-md-4">
									<input type="text" name="nama_kategori" class="form-control form-control-sm" value="<?= e($c['nama_kategori']) ?>" required>
								</div>
								<div class="col-md-6">
									<input type="text" name="deskripsi" class="form-control form-control-sm" value="<?= e($c['deskripsi']) ?>">
								</div>
								<div class="col-md-2">
									<button type="submit" class="btn btn-outline-primary btn-sm w-100">Simpan</button>
								</div>
							</form>
						</td>
						<td>
							<form method="POST" class="d-inline">
								<input type="hidden" name="action" value="delete">
								<input type="hidden" name="id_kategori" value="<?= (int)$c['id_kategori'] ?>">
								<button type="submit" class="btn btn-outline-danger btn-sm js-confirm-delete">Hapus</button>
							</form>
						</td>
					</tr>
					<?php endwhile; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
<?php require_once 'includes/footer.php'; ?>
