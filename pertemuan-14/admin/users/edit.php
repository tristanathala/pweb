<?php
$base = '../../';
require '../../config/database.php';
require '../../includes/auth.php';

require_roles(['admin'], $base);

$roles = valid_roles();
$id_user = (int) ($_GET['id'] ?? $_POST['id_user'] ?? 0);

if ($id_user <= 0) {
	set_flash('danger', 'ID pengguna tidak valid.');
	header('Location: index.php');
	exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id_user, nama, email, role FROM users WHERE id_user = ?');
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
	set_flash('danger', 'Pengguna tidak ditemukan.');
	header('Location: index.php');
	exit;
}

$nama = $user['nama'];
$email = $user['email'];
$role = $user['role'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$nama = trim($_POST['nama'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$role = trim($_POST['role'] ?? '');
	$password = $_POST['password'] ?? '';

	if ($nama === '' || $email === '') {
		$error = 'Nama dan email wajib diisi.';
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = 'Format email tidak valid.';
	} elseif (!array_key_exists($role, $roles)) {
		$error = 'Role yang dipilih tidak valid.';
	} elseif ($password !== '' && strlen($password) < 6) {
		$error = 'Password baru minimal 6 karakter.';
	} else {
		$stmt = mysqli_prepare($conn, 'SELECT id_user FROM users WHERE email = ? AND id_user <> ?');
		mysqli_stmt_bind_param($stmt, 'si', $email, $id_user);
		mysqli_stmt_execute($stmt);
		$cek = mysqli_stmt_get_result($stmt);
		$duplikat = mysqli_fetch_assoc($cek);
		mysqli_stmt_close($stmt);

		if ($duplikat) {
			$error = 'Email tersebut sudah digunakan pengguna lain.';
		} elseif ($user['role'] === 'admin' && $role !== 'admin') {
			$res_admin = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
			$total_admin = (int) (mysqli_fetch_assoc($res_admin)['total'] ?? 0);
			if ($total_admin <= 1) {
				$error = 'Role tidak dapat diubah karena minimal harus ada satu akun admin di sistem.';
			}
		}

		if ($error === '') {
			if ($password !== '') {
				$hash = password_hash($password, PASSWORD_DEFAULT);
				$stmt = mysqli_prepare($conn, 'UPDATE users SET nama = ?, email = ?, role = ?, password = ? WHERE id_user = ?');
				mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $email, $role, $hash, $id_user);
			} else {
				$stmt = mysqli_prepare($conn, 'UPDATE users SET nama = ?, email = ?, role = ? WHERE id_user = ?');
				mysqli_stmt_bind_param($stmt, 'sssi', $nama, $email, $role, $id_user);
			}

			if (mysqli_stmt_execute($stmt)) {
				mysqli_stmt_close($stmt);

				if ($id_user === (int) $_SESSION['id_user']) {
					$_SESSION['nama'] = $nama;
					$_SESSION['role'] = $role;
				}

				set_flash('success', 'Data pengguna "' . $nama . '" berhasil diperbarui.');
				header('Location: index.php');
				exit;
			}

			mysqli_stmt_close($stmt);
			$error = 'Gagal memperbarui data pengguna.';
		}
	}
}

$page_title = 'Edit Pengguna';
$active = '';
require '../../includes/header.php';
?>

<main class="container py-5">
	<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
		<div>
			<p class="text-secondary mb-1">Manajemen Pengguna</p>
			<h1 class="mb-0">Edit Pengguna #<?= (int) $id_user ?></h1>
		</div>
		<a class="btn btn-outline-dark" href="index.php">Kembali ke Daftar</a>
	</div>

	<div class="panel p-4" style="max-width: 640px;">
		<?php if ($error !== ''): ?>
			<div class="alert alert-danger"><?= e($error) ?></div>
		<?php endif; ?>

		<form method="post" action="edit.php?id=<?= (int) $id_user ?>">
			<input type="hidden" name="id_user" value="<?= (int) $id_user ?>">

			<div class="mb-3">
				<label for="nama" class="form-label">Nama lengkap</label>
				<input type="text" class="form-control" id="nama" name="nama"
				       value="<?= e($nama) ?>" required>
			</div>

			<div class="mb-3">
				<label for="email" class="form-label">Email</label>
				<input type="email" class="form-control" id="email" name="email"
				       value="<?= e($email) ?>" required>
			</div>

			<div class="mb-3">
				<label for="role" class="form-label">Role</label>
				<select class="form-select" id="role" name="role" required>
					<?php foreach ($roles as $key => $label): ?>
						<option value="<?= e($key) ?>" <?= $role === $key ? 'selected' : '' ?>>
							<?= e($label) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="mb-4">
				<label for="password" class="form-label">Password baru (opsional)</label>
				<input type="password" class="form-control" id="password" name="password"
				       minlength="6" placeholder="Kosongkan jika tidak ingin mengubah password">
			</div>

			<div class="d-flex gap-2">
				<button type="submit" class="btn btn-papan">Simpan Perubahan</button>
				<a class="btn btn-outline-dark" href="index.php">Batal</a>
			</div>
		</form>
	</div>
</main>

<?php require '../../includes/footer.php'; ?>
