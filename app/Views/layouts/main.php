<?php
/**
 * app/Views/layouts/main.php
 * Layout principal (ADMIN) : sidebar claire + header — CodeIgniter 4
 * Même design que user_layout.php : logo Socolait (sidebar), logo BASAN (header), aucun CDN.
 *
 * Dans une page :
 *   <?= $this->extend('layouts/main') ?>
 *   <?= $this->section('content') ?> ... <?= $this->endSection() ?>
 * Variable optionnelle : $title
 */
helper('layout');

$session   = session();
$role      = (string) $session->get('role');
$prenom    = (string) $session->get('prenom');
$nom       = (string) $session->get('nom');
$email     = (string) $session->get('email');
$poste     = (string) $session->get('poste_travail');
$menu      = ui_menu($role);
$pageTitle = $title ?? 'Tableau de bord';
$initials  = ui_initials($prenom, $nom);

// Images (dossier public/assets/images/)
$logoSocolait = base_url('assets/images/logo-socolait.png');
$logoBasan    = base_url('assets/images/logo-basan.png');
$accueil      = site_url(\App\Models\UserModel::homeFor($role) ?? 'login');
?>
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle) ?> | KPI Socolait</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <style>
        /* Couleurs Socolait (remplacent la config Tailwind du CDN) */
        .bg-sidebar      { background: linear-gradient(180deg, #ffffff 0%, #f1f6ff 100%); border-right: 1px solid #e2e8f0; }
        .sb-texte        { color: #475569; }
        .sb-texte:hover  { background-color: #eaf2ff; color: #1e3a8a; }
        .sb-actif        { background: linear-gradient(135deg, #2563eb, #1e40af); color: #fff; box-shadow: 0 4px 10px rgba(37,99,235,.25); }
        .sb-logout       { color: #64748b; }
        .sb-logout:hover { background-color: #fee2e2; color: #dc2626; }
        .nav-actif       { color: #1e3a8a; font-weight: 600; }
        .avatar          { background-color: #151c6b; color: #fff; }
        .badge-role      { background-color: #e0e7ff; color: #1e3a8a; }
        .texte-brand     { color: #1e3a8a; }
        body             { font-family: "Segoe UI", system-ui, -apple-system, Arial, sans-serif; }
    </style>
</head>

<body class="min-h-full bg-slate-100 text-slate-800 antialiased">

    <!-- Voile (mobile) -->
    <div id="overlay" class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden"></div>

    <!-- ================= SIDEBAR ================= -->
    <aside id="sidebar"
           class="bg-sidebar fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col text-slate-700 shadow-lg transition-transform duration-200 lg:translate-x-0">

        <!-- Logo Socolait (image) -->
        <div class="relative px-4 pb-4 pt-5">
            <button type="button" id="sidebarClose" class="absolute right-3 top-3 rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Fermer le menu">
                <?= ui_icon('close', 'w-6 h-6') ?>
            </button>
            <a href="<?= $accueil ?>" class="block">
                <img src="<?= $logoSocolait ?>" alt="Socolait" class="mx-auto block h-auto w-36">
            </a>
            <p class="mt-2 text-center text-[11px] font-medium tracking-wide text-slate-500">
                Groupe BASAN · KPI
            </p>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-2" aria-label="Navigation principale">
            <?php foreach ($menu as $item): $active = ui_is_active($item); ?>
                <a href="<?= ui_url($item) ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>
                   class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium transition <?= $active ? 'sb-actif' : 'sb-texte' ?>">
                    <?= ui_icon($item['icon'], 'w-5 h-5 shrink-0') ?>
                    <span class="flex-1"><?= esc($item['label']) ?></span>
                    <?php if ($item['path'] === null): ?>
                        <span class="text-[10px] font-semibold uppercase opacity-60">bientôt</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Déconnexion -->
        <div class="border-t border-slate-200 px-3 pb-5 pt-4">
            <a href="<?= site_url('logout') ?>"
               class="sb-logout flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium transition">
                <?= ui_icon('logout', 'w-5 h-5 shrink-0') ?>
                Se déconnecter
            </a>
        </div>
    </aside>

    <!-- ================= CONTENU ================= -->
    <div class="flex min-h-screen flex-col lg:ml-64">

        <!-- ---------- HEADER ---------- -->
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 shadow-sm sm:px-6 lg:px-8">

            <div class="flex items-center gap-3">
                <!-- Burger (mobile) -->
                <button type="button" id="sidebarOpen" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Ouvrir le menu">
                    <?= ui_icon('menu', 'w-6 h-6') ?>
                </button>

                <!-- Logo BASAN (image) -->
                <a href="<?= $accueil ?>" class="flex items-center">
                    <img src="<?= $logoBasan ?>" alt="BASAN" class="block h-11 w-auto">
                </a>

                <!-- Liens du header -->
                <nav class="ml-4 hidden items-center gap-1 xl:flex" aria-label="Navigation secondaire">
                    <?php foreach (array_slice($menu, 0, 4) as $item): $active = ui_is_active($item); ?>
                        <a href="<?= ui_url($item) ?>"
                           class="rounded-md px-3 py-2 text-sm transition <?= $active ? 'nav-actif' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
                            <?= esc($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <!-- Titre (écrans moyens) -->
                <span class="hidden text-base font-semibold text-slate-800 sm:inline xl:hidden"><?= esc($pageTitle) ?></span>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <span class="hidden text-sm font-semibold text-slate-700 2xl:block"><?= esc(ui_date_fr()) ?></span>

                <button type="button" id="headerSearch" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="Rechercher">
                    <?= ui_icon('search', 'w-5 h-5') ?>
                </button>

                <button type="button" class="rounded-lg border border-slate-300 bg-white p-2 text-slate-500 hover:text-slate-800" aria-label="Notifications">
                    <?= ui_icon('bell', 'w-5 h-5') ?>
                </button>

                <!-- Menu utilisateur -->
                <div class="relative">
                    <button type="button" id="userBtn" aria-haspopup="true" aria-expanded="false"
                            class="flex items-center gap-1.5 rounded-full p-0.5 pr-1.5 hover:bg-slate-100">
                        <span class="avatar flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold">
                            <?= esc($initials) ?>
                        </span>
                        <?= ui_icon('chevron', 'w-4 h-4 text-slate-500') ?>
                    </button>

                    <div id="userMenu" class="absolute right-0 z-50 mt-2 hidden w-72 rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                        <div class="flex items-center gap-3 rounded-lg bg-slate-50 p-3">
                            <span class="avatar flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-base font-bold">
                                <?= esc($initials) ?>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900"><?= esc(trim($prenom . ' ' . $nom)) ?></p>
                                <p class="truncate text-xs text-slate-500"><?= esc($email) ?></p>
                                <span class="badge-role mt-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold">
                                    <?= esc($role) ?>
                                </span>
                            </div>
                        </div>
                        <?php if ($poste !== ''): ?>
                            <p class="px-3 pb-1 pt-3 text-xs text-slate-500">Poste : <span class="font-medium text-slate-700"><?= esc($poste) ?></span></p>
                        <?php endif; ?>
                        <a href="<?= site_url('logout') ?>"
                           class="mt-2 flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50">
                            <?= ui_icon('logout', 'w-5 h-5') ?> Se déconnecter
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- ---------- PAGE ---------- -->
        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            <div class="mx-auto w-full max-w-7xl">

                <?php if (session()->getFlashdata('error')): ?>
                    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        <?= esc(session()->getFlashdata('error')) ?>
                    </div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700" role="status">
                        <?= esc(session()->getFlashdata('success')) ?>
                    </div>
                <?php endif; ?>

                <?= $this->renderSection('content') ?>
            </div>
        </main>

        <footer class="border-t border-slate-200 px-4 py-4 text-center text-xs text-slate-400 sm:px-6 lg:px-8">
            &copy; <?= date('Y') ?> Socolait. Tous droits réservés.
        </footer>
    </div>

    <script>
        // --- Sidebar mobile ---
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        const openSidebar  = () => { sidebar.classList.remove('-translate-x-full'); overlay.classList.remove('hidden'); };
        const closeSidebar = () => { sidebar.classList.add('-translate-x-full');    overlay.classList.add('hidden'); };
        document.getElementById('sidebarOpen').addEventListener('click', openSidebar);
        document.getElementById('sidebarClose').addEventListener('click', closeSidebar);
        overlay.addEventListener('click', closeSidebar);

        // --- Menu utilisateur ---
        const userBtn  = document.getElementById('userBtn');
        const userMenu = document.getElementById('userMenu');
        userBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = userMenu.classList.toggle('hidden') === false;
            userBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', (e) => {
            if (!userMenu.contains(e.target)) {
                userMenu.classList.add('hidden');
                userBtn.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { userMenu.classList.add('hidden'); closeSidebar(); }
        });

        // --- Loupe du header : met le focus sur la recherche de la page ---
        document.getElementById('headerSearch').addEventListener('click', () => {
            const field = document.getElementById('tableSearch');
            if (field) { field.focus(); field.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
        });
    </script>
</body>
</html>