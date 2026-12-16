<?php
/**
 * app/Views/layouts/user_layout.php
 * Layout de l'interface UTILISATEUR (Sidebar + Header) — CodeIgniter 4
 * Sidebar : logo Socolait (image) — Header : logo BASAN (image) — aucun CDN
 *
 * Variables attendues (envoyées par le contrôleur) :
 *   $title        : titre de la page
 * Variables de session attendues (remplies au login) :
 *   id, nom, prenom, departement, photo (optionnel)
 *
 * Le nombre de notifications est calculé ici à chaque page (App\Libraries\NotificationKpi) :
 * il reste donc affiché partout (tableau de bord, Mes KPI, Plan d'action, Rapport…),
 * quelle que soit la valeur « notifCount » envoyée par le contrôleur.
 *
 * Utilisation dans une vue :
 *   <?= $this->extend('layouts/user_layout') ?>
 *   <?= $this->section('content') ?> ... <?= $this->endSection() ?>
 */

$session     = session();
$nom         = $session->get('nom') ?? '';
$prenom      = $session->get('prenom') ?? '';
$fullName    = trim($prenom . ' ' . $nom) ?: 'Utilisateur';
$departement = $session->get('departement') ?? 'Non défini';
$photo       = $session->get('photo');
$email       = (string) ($session->get('email') ?? '');
$initiales   = strtoupper(mb_substr($prenom ?: $nom ?: 'U', 0, 1) . mb_substr($nom ?: '', 0, 1));

// Images (dossier public/assets/images/)
$logoSocolait = base_url('assets/images/logo-socolait.png');
$logoBasan    = base_url('assets/images/logo-basan.png');

// Nombre de notifications KPI à traiter (valeur hors objectif sans plan d'action) — affiché sur toutes les pages
try {
    $notifCount = (new \App\Libraries\NotificationKpi())->compter((int) $session->get('id'));
} catch (\Throwable $e) {
    log_message('error', 'Layout notifications : ' . $e->getMessage());
    $notifCount = 0;   // une erreur de calcul ne doit jamais bloquer l'affichage de la page
}

// Menu latéral
$uri = service('uri');
$seg = $uri->getTotalSegments() >= 2 ? $uri->getSegment(2) : '';

$menu = [
    ['key' => 'dashboard',   'label' => 'Tableau de bord',  'url' => site_url('utilisateur/dashboard'),   'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
    ['key' => 'mes-kpi',     'label' => 'Mes KPI, Objectif', 'url' => site_url('utilisateur/mes-kpi'),     'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
    ['key' => 'plan-action', 'label' => "Plan d'action",     'url' => site_url('utilisateur/plan-action'), 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
    ['key' => 'rapport',     'label' => 'Rapport',           'url' => site_url('utilisateur/rapport'),     'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
    ['key' => 'profil',      'label' => 'Mon profil',        'url' => site_url('utilisateur/profil'),      'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Socolait KPI') ?> | Socolait KPI</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <style>
        /* Couleurs Socolait (remplacent la config Tailwind du CDN) */
        .bg-sidebar      { background: linear-gradient(180deg, #ffffff 0%, #f1f6ff 100%); border-right: 1px solid #e2e8f0; }
        .sb-texte        { color: #475569; }
        .sb-texte:hover  { background-color: #eaf2ff; color: #1e3a8a; }
        .sb-actif        { background: linear-gradient(135deg, #2563eb, #1e40af); color: #fff; box-shadow: 0 4px 10px rgba(37,99,235,.25); }
        .sb-actif svg    { color: #fff; }
        .sb-logout       { color: #64748b; }
        .sb-logout:hover { background-color: #fee2e2; color: #dc2626; }
        .text-brand      { color: #0d1b4a; }
        .bg-brand        { background-color: #151c6b; }
        .ring-brand      { box-shadow: 0 0 0 2px #e0e7ff; }
        .hover-brand:hover { background-color: #eef2ff; color: #0d1b4a; }
        .hover-icone:hover { color: #0d1b4a; }
        .badge-role      { background-color: #e0e7ff; color: #1e3a8a; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">

<!-- Overlay mobile -->
<div id="overlay" class="fixed inset-0 bg-black/40 z-30 hidden lg:hidden"></div>

<!-- ===================== SIDEBAR ===================== -->
<aside id="sidebar"
       class="bg-sidebar fixed inset-y-0 left-0 z-40 w-64 text-slate-700
              flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 shadow-lg">

    <!-- Logo Socolait (image) -->
    <div class="px-4 pt-3 pb-4">
        <a href="<?= site_url('utilisateur/dashboard') ?>" class="block">
            <img src="<?= $logoSocolait ?>" alt="Socolait" class="block mx-auto w-20 h-20">
        </a>
        <p class="mt-2 text-center text-[11px] text-slate-500 font-medium tracking-wide">
            Groupe BASAN · KPI
        </p>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 px-3 py-2 space-y-1 overflow-y-auto">
        <?php foreach ($menu as $item): ?>
            <?php $active = ($seg === $item['key']) || ($item['key'] === 'dashboard' && $seg === ''); ?>
            <a href="<?= $item['url'] ?>"
               class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition
                      <?= $active
                          ? 'sb-actif'
                          : 'sb-texte' ?>">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="<?= $item['icon'] ?>"/>
                </svg>
                <span class="flex-1"><?= $item['label'] ?></span>
                <?php if ($item['key'] === 'notifications' && $notifCount > 0): ?>
                    <span class="text-xs font-semibold bg-rose-500 text-white rounded-full px-2 py-0.5">
                        <?= $notifCount > 99 ? '99+' : $notifCount ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Déconnexion -->
    <div class="px-3 pb-5 border-t border-slate-200 pt-4">
        <a href="<?= site_url('logout') ?>"
           class="sb-logout flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Déconnexion
        </a>
    </div>
</aside>

<!-- ===================== CONTENU ===================== -->
<div class="lg:ml-64 min-h-screen flex flex-col">

    <!-- ===================== HEADER ===================== -->
    <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shadow-sm">

        <!-- Gauche : burger (mobile) + logo BASAN -->
        <div class="flex items-center gap-3">
            <button id="btnMenu" class="lg:hidden p-2 rounded-lg hover:bg-slate-100 text-slate-600" aria-label="Ouvrir le menu">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <!-- Logo BASAN (image) -->
            <a href="<?= site_url('utilisateur/dashboard') ?>" class="flex items-center">
                <img src="<?= $logoBasan ?>" alt="BASAN" class="block h-11 w-auto">
            </a>
        </div>

        <!-- Droite : notifications + compte -->
        <div class="flex items-center gap-2 sm:gap-4">

            <!-- Notifications -->
            <a href="<?= site_url('utilisateur/notifications') ?>"
               class="hover-icone relative p-2 rounded-full text-slate-500 hover:bg-slate-100 transition"
               aria-label="Notifications">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <?php if ($notifCount > 0): ?>
                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 text-[10px] font-bold bg-rose-500 text-white rounded-full flex items-center justify-center">
                        <?= $notifCount > 99 ? '99+' : $notifCount ?>
                    </span>
                <?php endif; ?>
            </a>

            <!-- Menu du compte -->
            <div class="relative">
                <button id="btnAccount" type="button" aria-haspopup="true" aria-expanded="false" aria-label="Menu du compte"
                        class="flex items-center gap-1.5 rounded-full p-0.5 pr-1.5 hover:bg-slate-100 transition">
                    <?php if ($photo): ?>
                        <img src="<?= base_url('uploads/profils/' . esc($photo, 'url')) ?>" alt="Photo de profil"
                             class="h-9 w-9 rounded-full object-cover">
                    <?php else: ?>
                        <span class="bg-brand flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold text-white">
                            <?= esc($initiales) ?>
                        </span>
                    <?php endif; ?>
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div id="accountMenu"
                     class="absolute right-0 z-50 mt-2 hidden w-72 rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                    <div class="flex items-center gap-3 rounded-lg bg-slate-50 p-3">
                        <?php if ($photo): ?>
                            <img src="<?= base_url('uploads/profils/' . esc($photo, 'url')) ?>" alt="Photo de profil"
                                 class="h-11 w-11 shrink-0 rounded-full object-cover">
                        <?php else: ?>
                            <span class="bg-brand flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-base font-bold text-white">
                                <?= esc($initiales) ?>
                            </span>
                        <?php endif; ?>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900"><?= esc($fullName) ?></p>
                            <?php if ($email !== ''): ?>
                                <p class="truncate text-xs text-slate-500"><?= esc($email) ?></p>
                            <?php endif; ?>
                            <span class="badge-role mt-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold">
                                <?= esc($departement) ?>
                            </span>
                        </div>
                    </div>

                    <a href="<?= site_url('logout') ?>"
                       class="mt-2 flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        Se déconnecter
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Messages flash -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="mx-4 sm:mx-6 mt-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="mx-4 sm:mx-6 mt-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <!-- Contenu de la page -->
    <main class="flex-1 p-4 sm:p-6">
        <?= $this->renderSection('content') ?>
    </main>
</div>

<script>
    // Sidebar mobile
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    document.getElementById('btnMenu').addEventListener('click', () => {
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    });
    overlay.addEventListener('click', () => {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    });

    // Menu du compte
    const btnAccount = document.getElementById('btnAccount');
    const accountMenu = document.getElementById('accountMenu');
    btnAccount.addEventListener('click', (e) => {
        e.stopPropagation();
        const ouvert = accountMenu.classList.toggle('hidden') === false;
        btnAccount.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    });
    document.addEventListener('click', (e) => {
        if (!accountMenu.contains(e.target)) {
            accountMenu.classList.add('hidden');
            btnAccount.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') accountMenu.classList.add('hidden');
    });
</script>
</body>
</html>