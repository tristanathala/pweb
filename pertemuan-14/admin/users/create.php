<?php
$base = '../../';
require '../../config/database.php';
require '../../includes/auth.php';

require_roles(['admin'], $base);

$roles = valid_roles();
$nama = '';
$email = '';
$role = 'siswa';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$nama = trim($_POST['nama'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';
	$role = trim($_POST['role'] ?? 'siswa');

	if ($nama === '' || $email === '' || $password === '') {
		$error = 'Semua kolom wajib diisi.';
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = 'Format email tidak valid.';
	} elseif (strlen($password) < 6) {
		$error = 'Password minimal 6 karakter.';
	} elseif (!array_key_exists($role, $roles)) {
		$error = 'Role yang dipilih tidak valid.';
	} else {
		$stmt = mysqli_prepare($conn, 'SELECT id_user FROM users WHERE email = ?');
		mysqli_stmt_bind_param($stmt, 's', $email);
		mysqli_stmt_execute($stmt);
		$cek = mysqli_stmt_get_result($stmt);
		$sudah_ada = mysqli_fetch_assoc($cek);
		mysqli_stmt_close($stmt);

		if ($sudah_ada) {
			$error = 'Email tersebut sudah terdaftar.';
		} else {
			$hash = password_hash($password, PASSWORD_DEFAULT);
			$stmt = mysqli_prepare($conn, 'INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)');
			mysqli_stmt_bind_param($stmt, 'ssss', $nama, $email, $hash, $role);

			if (mysqli_stmt_execute($stmt)) {
				mysqli_stmt_close($stmt);
				set_flash('success', 'Pengguna "' . $nama . '" berhasil ditambahkan.');
				header('Location: index.php');
				exit;
			}

			mysqli_stmt_close($stmt);
			$error = 'Gagal menyimpan pengguna baru.';
		}
	}
}

$page_title = 'Tambah Pengguna';
$active = '';
require '../../includes/header.php';
?>

<main class="container py-5">
	<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
		<div>
			<p class="text-secondary mb-1">Manajemen Pengguna</p>
			<h1 class="mb-0">Tambah Pengguna Baru</h1>
		</div>
		<a class="btn btn-outline-dark" href="index.php">Kembali ke Daftar</a>
	</div>

	<div class="panel p-4" style="max-width: 640px;">
		<?php if ($error !== ''): ?>
			<div class="alert alert-danger"><?= e($error) ?></div>
		<?php endif; ?>

		<form method="post" action="create.php">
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
				<label for="password" class="form-label">Password</label>
				<input type="password" class="form-control" id="password" name="password"
				       minlength="6" required>
				<div class="form-text">Minimal 6 karakter. Password akan disimpan dalam bentuk hash.</div>
			</div>

			<div class="mb-4">
				<label for="role" class="form-label">Role</label>
				<select class="form-select" id="role" name="role" required>
					<?php foreach ($roles as $key => $label): ?>
						<option value="<?= e($key) ?>" <?= $role === $key ? 'selected' : '' ?>>
							<?= e($label) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="d-flex gap-2">
				<button type="submit" class="btn btn-papan">Simpan Pengguna</button>
				<a class="btn btn-outline-dark" href="index.php">Batal</a>
			</div>
		</form>
	</div>
</main>

<?php require '../../includes/footer.php'; ?>
