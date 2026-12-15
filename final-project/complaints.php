<?php
require_once 'config.php';
require_login();

$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$kategoriFilter = (int)($_GET['kategori'] ?? 0);

$where = [];
$types = '';
$params = [];

if (!is_admin()) {
	$where[] = 'c.id_user = ?';
	$types .= 'i';
	$params[] = (int)$_SESSION['user_id'];
}
if ($q !== '') {
	$where[] = '(c.judul LIKE ? OR c.lokasi LIKE ? OR c.deskripsi LIKE ?)';
	$like = '%' . $q . '%';
	$types .= 'sss';
	$params[] = $like;
	$params[] = $like;
	$params[] = $like;
}
if ($statusFilter !== '') {
	$where[] = 'c.status = ?';
	$types .= 's';
	$params[] = $statusFilter;
}
if ($kategoriFilter > 0) {
	$where[] = 'c.id_kategori = ?';
	$types .= 'i';
	$params[] = $kategoriFilter;
}

$sql = 'SELECT c.*, u.nama AS pelapor, k.nama_kategori
	FROM complaints c
	JOIN users u ON c.id_user = u.id_user
	JOIN categories k ON c.id_kategori = k.id_kategori';
if (!empty($where)) {
	$sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.created_at DESC';

$stmt = $conn->prepare($sql);
if ($types !== '') {
	$stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$categories = $conn->query('SELECT * FROM categories ORDER BY nama_kategori ASC');

$pageTitle = 'Daftar Pengaduan';
require_once 'includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
	<h4 class="mb-0">Daftar Pengaduan</h4>
	<div class="d-flex gap-2">
		<a href="complaint_form.php" class="btn btn-primary btn-sm">+ Tambah Pengaduan</a>
		<a href="export_pdf.php?status=<?= urlencode($statusFilter) ?>&q=<?= urlencode($q) ?>" target="_blank" class="btn btn-outline-danger btn-sm">Export PDF</a>
	</div>
</div>

<form method="GET" class="card card-body shadow-sm mb-3">
	<div class="row g-2">
		<div class="col-md-4">
			<input type="text" name="q" class="form-control form-control-sm" placeholder="Cari judul, lokasi, atau deskripsi..." value="<?= e($q) ?>">
		</div>
		<div class="col-md-3">
			<select name="kategori" class="form-select form-select-sm">
				<option value="0">Semua Kategori</option>
				<?php while ($cat = $categories->fetch_assoc()): ?>
					<option value="<?= (int)$cat['id_kategori'] ?>" <?= $kategoriFilter === (int)$cat['id_kategori'] ? 'selected' : '' ?>>
						<?= e($cat['nama_kategori']) ?>
					</option>
				<?php endwhile; ?>
			</select>
		</div>
		<div class="col-md-3">
			<select name="status" class="form-select form-select-sm">
				<option value="">Semua Status</option>
				<?php foreach (['Menunggu', 'Diproses', 'Selesai', 'Ditolak'] as $st): ?>
					<option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-2 d-flex gap-1">
			<button type="submit" class="btn btn-primary btn-sm w-100">Cari</button>
			<a href="complaints.php" class="btn btn-outline-secondary btn-sm">Reset</a>
		</div>
	</div>
</form>

<div class="card shadow-sm">
	<div class="table-responsive">
		<table class="table table-hover mb-0 align-middle">
			<thead class="table-light">
				<tr>
					<th>#</th>
					<th>Foto</th>
					<th>Judul &amp; Lokasi</th>
					<th>Kategori</th>
					<th>Pelapor</th>
					<th>Status</th>
					<th>Aksi</th>
				</tr>
			</thead>
			<tbody>
			<?php if ($result->num_rows === 0): ?>
				<tr><td colspan="7" class="text-center text-muted py-4">Data pengaduan tidak ditemukan.</td></tr>
			<?php else: ?>
				<?php $no = 1; while ($row = $result->fetch_assoc()): ?>
				<tr>
					<td><?= $no++ ?></td>
					<td>
						<?php if ($row['foto']): ?>
							<img src="uploads/<?= e($row['foto']) ?>" alt="Bukti" class="rounded" style="width:48px;height:48px;object-fit:cover;">
						<?php else: ?>
							<span class="text-muted small">-</span>
						<?php endif; ?>
					</td>
					<td>
						<strong><?= e($row['judul']) ?></strong><br>
						<small class="text-muted"><?= e($row['lokasi']) ?> &middot; <?= date('d/m/Y', strtotime($row['created_at'])) ?></small>
					</td>
					<td><?= e($row['nama_kategori']) ?></td>
					<td><?= e($row['pelapor']) ?></td>
					<td><?= status_badge($row['status']) ?></td>
					<td class="text-nowrap">
						<a href="complaint_detail.php?id=<?= (int)$row['id_pengaduan'] ?>" class="btn btn-sm btn-outline-primary">Detail</a>
						<?php if (is_admin() || ((int)$row['id_user'] === (int)$_SESSION['user_id'] && $row['status'] === 'Menunggu')): ?>
							<a href="complaint_form.php?id=<?= (int)$row['id_pengaduan'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
							<a href="complaint_delete.php?id=<?= (int)$row['id_pengaduan'] ?>" class="btn btn-sm btn-outline-danger js-confirm-delete">Hapus</a>
						<?php endif; ?>
					</td>
				</tr>
				<?php endwhile; ?>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
<?php require_once 'includes/footer.php'; ?>
