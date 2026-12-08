<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

function is_logged_in()
{
	return isset($_SESSION['id_user']);
}

function valid_roles()
{
	return [
		'admin'       => 'Admin',
		'panitia'     => 'Panitia',
		'verifikator' => 'Verifikator',
		'siswa'       => 'Siswa',
	];
}

function badge_role($role)
{
	$map = [
		'admin'       => ['Admin', 'text-bg-danger'],
		'panitia'     => ['Panitia', 'text-bg-primary'],
		'verifikator' => ['Verifikator', 'text-bg-success'],
		'siswa'       => ['Siswa', 'text-bg-warning'],
	];

	$item = $map[$role] ?? [ucfirst($role), 'text-bg-secondary'];
	return '<span class="badge ' . $item[1] . '">' . e($item[0]) . '</span>';
}

function dashboard_url($base)
{
	$role = $_SESSION['role'] ?? 'siswa';

	if ($role === 'admin') {
		return $base . 'admin/dashboard.php';
	}
	if ($role === 'panitia') {
		return $base . 'panitia/dashboard.php';
	}
	if ($role === 'verifikator') {
		return $base . 'verifikator/dashboard.php';
	}

	return $base . 'siswa/dashboard.php';
}

function require_roles(array $roles, $base)
{
	if (!is_logged_in()) {
		set_flash('warning', 'Masuk dulu untuk membuka halaman itu.');
		header('Location: ' . $base . 'auth/login.php');
		exit;
	}

	if (!in_array($_SESSION['role'], $roles, true)) {
		http_response_code(403);
		$page_title = '403 - Akses Ditolak';
		$active = '';
		require __DIR__ . '/header.php';
		?>
		<main class="container py-5">
			<div class="panel p-4 p-lg-5 text-center mx-auto" style="max-width: 560px;">
				<div class="ikon-bulat mx-auto mb-3">
					<i class="bi bi-shield-lock"></i>
				</div>
				<p class="text-secondary small mb-1">HTTP 403 Forbidden</p>
				<h1 class="h3 mb-3">Akses Ditolak</h1>
				<p class="text-secondary mx-auto mb-4">
					Role akun kamu saat ini (<?= e(ucfirst($_SESSION['role'])) ?>) tidak memiliki izin untuk membuka halaman ini.
				</p>
				<a class="btn btn-papan" href="<?= e(dashboard_url($base)) ?>">Kembali ke Dashboard</a>
			</div>
		</main>
		<?php
		require __DIR__ . '/footer.php';
		exit;
	}
}

function require_role($role, $base)
{
	require_roles([$role], $base);
}

function set_flash($type, $message)
{
	$_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash()
{
	if (isset($_SESSION['flash'])) {
		$flash = $_SESSION['flash'];
		unset($_SESSION['flash']);
		echo '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
	}
}

function e($text)
{
	return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
