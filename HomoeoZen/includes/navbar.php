<?php
declare(strict_types=1);

$basePath = $basePath ?? '';
$activePage = $activePage ?? '';
$user = function_exists('currentUser') ? currentUser() : null;
$bp = htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8');
?>
<header>
    <nav class="navbar navbar-expand-lg navbar-light sticky-top glass-navbar">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?= $bp ?>index.html">
                <span class="brand-icon">✿</span> Homoeo<span>Zen</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar" aria-controls="mainNavbar"
                    aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>"
                           href="<?= $bp ?>index.html" data-en="Home" data-bn="হোম">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'medicines' ? 'active' : '' ?>"
                           href="<?= $bp ?>pages/medicines.html"
                           data-en="Medicine Library" data-bn="ওষুধের লাইব্রেরি">Medicine Library</a>
                    </li>
                    <?php if ($user !== null): ?>
                        <?php $dashHref = ($user['role'] ?? '') === 'admin' ? 'pages/admin-dashboard.html' : 'pages/dashboard.html'; ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>"
                               href="<?= $bp . $dashHref ?>"
                               data-en="Dashboard" data-bn="ড্যাশবোর্ড">Dashboard</a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item ms-lg-3">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="languageToggle">বাংলা</button>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="themeToggle">🌙 Dark</button>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <?php if ($user !== null): ?>
                            <a class="btn btn-outline-danger btn-sm"
                               href="<?= $bp ?>backend/logout.php"
                               data-en="Logout" data-bn="লগআউট">Logout</a>
                        <?php else: ?>
                            <a class="btn btn-primary login-btn"
                               href="<?= $bp ?>login.html"
                               data-en="Doctor Login" data-bn="ডাক্তার লগইন">Doctor Login</a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>
