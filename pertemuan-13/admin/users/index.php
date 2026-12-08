<?php
$base = '../../';
require '../../config/database.php';
require '../../includes/auth.php';

require_roles(['admin'], $base);

$roles = valid_roles();
$q = trim($_GET['q'] ?? '');
$role_filter = trim($_GET['role'] ?? '');
if ($role_filter !== '' && !array_key_exists($role_filter, $roles)) {
	$role_filter = '';
}

$sql = "SELECT u.id_user, u.nama, u.email, u.role, u.created_at,
               (SELECT COUNT(*) FROM siswa s WHERE s.id_user = u.id_user) AS jml_siswa,
               (SELECT COUNT(*) FROM riwayat_status r WHERE r.id_admin = u.id_user) AS jml_riwayat
        FROM users u";

$where = [];
$types = '';
$params = [];

if ($q !== '') {
	$where[] = '(u.nama LIKE ? OR u.email LIKE ? OR CAST(u.id_user AS CHAR) LIKE ?)';
	$like = '%' . $q . '%';
	$types .= 'sss';
	$params[] = $like;
	$params[] = $like;
	$params[] = $like;
}

if ($role_filter !== '') {
	$where[] = 'u.role = ?';
	$types .= 's';
	$params[] = $role_filter;
}

if (!empty($where)) {
	$sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY u.id_user ASC';

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
	mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$users = [];
while ($row = mysqli_fetch_assoc($result)) {
	$users[] = $row;
}
mysqli_stmt_close($stmt);

$page_title = 'Manajemen Pengguna';
$active = '';
require '../../includes/header.php';
?>

<main class="container py-5">
	<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
		<div>
			<p class="text-secondary mb-1">Admin PPDB - Kontrol Akses &amp; Role</p>
			<h1 class="mb-0">Manajemen Pengguna</h1>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a class="btn btn-outline-dark" href="../dashboard.php">Kembali ke Dashboard</a>
			<a class="btn btn-papan" href="create.php">
				<i class="bi bi-person-plus me-1"></i> Tambah Pengguna
			</a>
		</div>
	</div>

	<?php show_flash(); ?>

	<div class="panel p-4 mb-4">
		<form method="get" action="index.php" class="row g-3 align-items-end">
			<div class="col-md-6">
				<label for="q" class="form-label">Cari pengguna</label>
				<input type="text" class="form-control" id="q" name="q"
				       value="<?= e($q) ?>" placeholder="Cari nama, email, atau ID...">
			</div>
			<div class="col-md-3">
				<label for="role" class="form-label">Filter role</label>
				<select class="form-select" id="role" name="role">
					<option value="">Semua role</option>
					<?php foreach ($roles as $key => $label): ?>
						<option value="<?= e($key) ?>" <?= $role_filter === $key ? 'selected' : '' ?>>
							<?= e($label) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-3 d-flex gap-2">
				<button type="submit" class="btn btn-papan flex-grow-1">Cari</button>
				<?php if ($q !== '' || $role_filter !== ''): ?>
					<a class="btn btn-outline-dark" href="index.php">Reset</a>
				<?php endif; ?>
			</div>
		</form>
	</div>

	<div class="panel p-4">
		<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
			<h2 class="h5 mb-0">Daftar Akun Pengguna</h2>
			<span class="small text-secondary">Menampilkan <?= count($users) ?> pengguna</span>
		</div>

		<?php if (empty($users)): ?>
			<p class="text-secondary mb-0">Tidak ada pengguna yang cocok dengan pencarian.</p>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table align-middle mb-0">
					<thead>
						<tr>
							<th>ID</th>
							<th>Nama</th>
							<th>Email</th>
							<th>Role</th>
							<th>Terdaftar</th>
							<th class="text-end">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($users as $row): ?>
							<?php
							$is_self = ((int) $row['id_user'] === (int) $_SESSION['id_user']);
							$has_history = ((int) $row['jml_siswa'] > 0 || (int) $row['jml_riwayat'] > 0);
							?>
							<tr>
								<td><?= (int) $row['id_user'] ?></td>
								<td>
									<span class="fw-semibold"><?= e($row['nama']) ?></span>
									<?php if ($is_self): ?>
										<span class="badge text-bg-light border ms-1">Anda</span>
									<?php endif; ?>
									<?php if ($has_history): ?>
										<div class="small text-secondary">Terhubung data PPDB</div>
									<?php endif; ?>
								</td>
								<td><?= e($row['email']) ?></td>
								<td><?= badge_role($row['role']) ?></td>
								<td class="small text-secondary"><?= e(date('d M Y', strtotime($row['created_at']))) ?></td>
								<td class="text-end">
									<div class="d-inline-flex gap-2">
										<a class="btn btn-sm btn-outline-dark" href="edit.php?id=<?= (int) $row['id_user'] ?>">
											<i class="bi bi-pencil"></i> Edit
										</a>
										<form method="post" action="delete.php" class="d-inline"
										      onsubmit="return confirm('Yakin ingin menghapus akun <?= e($row['nama']) ?>?');">
											<input type="hidden" name="id_user" value="<?= (int) $row['id_user'] ?>">
											<button type="submit" class="btn btn-sm btn-outline-danger">
												<i class="bi bi-trash"></i> Hapus
											</button>
										</form>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php require '../../includes/footer.php'; ?>
