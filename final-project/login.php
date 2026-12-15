<?php
require_once 'config.php';
if (is_logged_in()) {
	header('Location: dashboard.php');
	exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';

	if ($email === '' || $password === '') {
		$error = 'Email dan password wajib diisi.';
	} else {
		$stmt = $conn->prepare('SELECT id_user, nama, email, password, role FROM users WHERE email = ? LIMIT 1');
		$stmt->bind_param('s', $email);
		$stmt->execute();
		$user = $stmt->get_result()->fetch_assoc();
		$stmt->close();

		if ($user && password_verify($password, $user['password'])) {
			$_SESSION['user_id'] = (int)$user['id_user'];
			$_SESSION['nama'] = $user['nama'];
			$_SESSION['email'] = $user['email'];
			$_SESSION['role'] = $user['role'];
			set_flash('success', 'Selamat datang, ' . $user['nama'] . '.');
			header('Location: dashboard.php');
			exit;
		} else {
			$error = 'Email atau password salah.';
		}
	}
}

$pageTitle = 'Login';
require_once 'includes/header.php';
?>
<div class="row justify-content-center mt-5">
	<div class="col-md-5">
		<div class="card shadow-sm">
			<div class="card-body p-4">
				<h4 class="mb-3 text-center">Login LaporKampus</h4>
				<p class="text-muted text-center small">Sistem Pengaduan &amp; Aspirasi Fasilitas</p>
				<?php if ($error): ?>
					<div class="alert alert-danger"><?= e($error) ?></div>
				<?php endif; ?>
				<form method="POST">
					<div class="mb-3">
						<label class="form-label">Email</label>
						<input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
					</div>
					<div class="mb-3">
						<label class="form-label">Password</label>
						<input type="password" name="password" class="form-control" required>
					</div>
					<button type="submit" class="btn btn-primary w-100">Masuk</button>
				</form>
				<hr>
				<div class="text-center small">
					Belum punya akun? <a href="register.php">Daftar Pelapor</a>
				</div>
			</div>
		</div>
	</div>
</div>
<?php require_once 'includes/footer.php'; ?>
