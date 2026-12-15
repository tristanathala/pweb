<?php
$pageTitle = $pageTitle ?? 'Sistem Pengaduan Kampus';
$currentPage = basename($_SERVER['PHP_SELF']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= e($pageTitle) ?> - LaporKampus</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php if (is_logged_in()): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
	<div class="container">
		<a class="navbar-brand fw-bold" href="dashboard.php">LaporKampus</a>
		<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
			<span class="navbar-toggler-icon"></span>
		</button>
		<div class="collapse navbar-collapse" id="mainNav">
			<ul class="navbar-nav me-auto">
				<li class="nav-item">
					<a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
				</li>
				<li class="nav-item">
					<a class="nav-link <?= in_array($currentPage, ['complaints.php', 'complaint_form.php', 'complaint_detail.php'], true) ? 'active' : '' ?>" href="complaints.php">Pengaduan</a>
				</li>
				<?php if (is_admin()): ?>
				<li class="nav-item">
					<a class="nav-link <?= $currentPage === 'categories.php' ? 'active' : '' ?>" href="categories.php">Kategori</a>
				</li>
				<li class="nav-item">
					<a class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>" href="users.php">Manajemen User</a>
				</li>
				<?php endif; ?>
			</ul>
			<div class="d-flex align-items-center text-white gap-3">
				<small><?= e($_SESSION['nama']) ?> (<?= strtoupper(e($_SESSION['role'])) ?>)</small>
				<a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
			</div>
		</div>
	</div>
</nav>
<?php endif; ?>
<div class="container pb-5">
<?php if ($flash): ?>
	<div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
		<?= e($flash['message']) ?>
		<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
	</div>
<?php endif; ?>
