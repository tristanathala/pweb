<?php
require_once 'config.php';
if (is_logged_in()) {
	header('Location: dashboard.php');
	exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$nama = trim($_POST['nama'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';

	if ($nama === '' || $email === '' || strlen($password) < 6) {
		$error = 'Semua field wajib diisi dan password minimal 6 karakter.';
	} else {
		$cek = $conn->prepare('SELECT id_user FROM users WHERE email = ? LIMIT 1');
		$cek->bind_param('s', $email);
		$cek->execute();
		if ($cek->get_result()->num_rows > 0) {
			$error = 'Email sudah terdaftar.';
		} else {
			$hash = password_hash($password, PASSWORD_DEFAULT);
			$role = 'user';
			$stmt = $conn->prepare('INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)');
			$stmt->bind_param('ssss', $nama, $email, $hash, $role);
			$stmt->execute();
			$stmt->close();
			set_flash('success', 'Registrasi berhasil. Silakan login.');
			header('Location: login.php');
			exit;
		}
		$cek->close();
	}
}

$pageTitle = 'Registrasi';
require_once 'includes/header.php';
?>
<div class="row justify-content-center mt-5">
	<div class="col-md-5">
		<div class="card shadow-sm">
			<div class="card-body p-4">
				<h4 class="mb-3 text-center">Daftar Akun Pelapor</h4>
				<?php if ($error): ?>
					<div class="alert alert-danger"><?= e($error) ?></div>
				<?php endif; ?>
				<form method="POST">
					<div class="mb-3">
						<label class="form-label">Nama Lengkap</label>
						<input type="text" name="nama" class="form-control" required value="<?= e($_POST['nama'] ?? '') ?>">
					</div>
					<div class="mb-3">
						<label class="form-label">Email</label>
						<input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
					</div>
					<div class="mb-3">
						<label class="form-label">Password (minimal 6 karakter)</label>
						<input type="password" name="password" class="form-control" minlength="6" required>
					</div>
					<button type="submit" class="btn btn-primary w-100">Daftar</button>
				</form>
				<hr>
				<div class="text-center small">
					Sudah punya akun? <a href="login.php">Kembali ke Login</a>
				</div>
			</div>
		</div>
	</div>
</div>
<?php require_once 'includes/footer.php'; ?>
