<?php
require_once 'config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? '';
	if ($action === 'create') {
		$nama = trim($_POST['nama'] ?? '');
		$email = trim($_POST['email'] ?? '');
		$pass = $_POST['password'] ?? '';
		$role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
		if ($nama !== '' && $email !== '' && strlen($pass) >= 6) {
			try {
				$hash = password_hash($pass, PASSWORD_DEFAULT);
				$stmt = $conn->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)');
				$stmt->bind_param('ssss', $nama, $email, $hash, $role);
				$stmt->execute();
				$stmt->close();
				set_flash('success', 'User baru berhasil ditambahkan.');
			} catch (Exception $e) {
				set_flash('danger', 'Email sudah digunakan user lain.');
			}
		} else {
			set_flash('danger', 'Nama, email, dan password (min 6 karakter) wajib diisi.');
		}
	} elseif ($action === 'update_role') {
		$id = (int)($_POST['id_user'] ?? 0);
		$role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
		if ($id === (int)$_SESSION['user_id']) {
			set_flash('warning', 'Anda tidak dapat mengubah role akun sendiri.');
		} elseif ($id > 0) {
			$stmt = $conn->prepare('UPDATE users SET role = ? WHERE id_user = ?');
			$stmt->bind_param('si', $role, $id);
			$stmt->execute();
			$stmt->close();
			set_flash('success', 'Role user berhasil diperbarui.');
		}
	} elseif ($action === 'delete') {
		$id = (int)($_POST['id_user'] ?? 0);
		if ($id === (int)$_SESSION['user_id']) {
			set_flash('warning', 'Anda tidak dapat menghapus akun sendiri.');
		} elseif ($id > 0) {
			$stmt = $conn->prepare('DELETE FROM users WHERE id_user = ?');
			$stmt->bind_param('i', $id);
			$stmt->execute();
			$stmt->close();
			set_flash('success', 'User berhasil dihapus.');
		}
	}
	header('Location: users.php');
	exit;
}

$users = $conn->query('SELECT id_user, nama, email, role, created_at FROM users ORDER BY id_user ASC');
$pageTitle = 'Manajemen User';
require_once 'includes/header.php';
?>
<h4 class="mb-3">Manajemen User &amp; Role</h4>
<div class="row g-4">
	<div class="col-md-4">
		<div class="card shadow-sm">
			<div class="card-header bg-white"><strong>Tambah User Baru</strong></div>
			<div class="card-body">
				<form method="POST">
					<input type="hidden" name="action" value="create">
					<div class="mb-2">
						<label class="form-label">Nama</label>
						<input type="text" name="nama" class="form-control form-control-sm" required>
					</div>
					<div class="mb-2">
						<label class="form-label">Email</label>
						<input type="email" name="email" class="form-control form-control-sm" required>
					</div>
					<div class="mb-2">
						<label class="form-label">Password</label>
						<input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
					</div>
					<div class="mb-3">
						<label class="form-label">Role</label>
						<select name="role" class="form-select form-select-sm">
							<option value="user">User (Pelapor)</option>
							<option value="admin">Admin</option>
						</select>
					</div>
					<button type="submit" class="btn btn-primary btn-sm w-100">Simpan User</button>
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
							<th>Nama &amp; Email</th>
							<th>Role</th>
							<th>Aksi</th>
						</tr>
					</thead>
					<tbody>
					<?php while ($u = $users->fetch_assoc()): ?>
					<tr>
						<td>
							<strong><?= e($u['nama']) ?></strong><br>
							<small class="text-muted"><?= e($u['email']) ?></small>
						</td>
						<td>
							<form method="POST" class="d-flex gap-1">
								<input type="hidden" name="action" value="update_role">
								<input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
								<select name="role" class="form-select form-select-sm" style="width:110px;">
									<option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>user</option>
									<option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
								</select>
								<button type="submit" class="btn btn-outline-primary btn-sm">Ubah</button>
							</form>
						</td>
						<td>
							<?php if ((int)$u['id_user'] !== (int)$_SESSION['user_id']): ?>
							<form method="POST" class="d-inline">
								<input type="hidden" name="action" value="delete">
								<input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
								<button type="submit" class="btn btn-outline-danger btn-sm js-confirm-delete">Hapus</button>
							</form>
							<?php else: ?>
							<span class="badge bg-secondary">Akun Aktif</span>
							<?php endif; ?>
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
