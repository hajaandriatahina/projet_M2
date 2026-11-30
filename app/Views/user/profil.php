<?php
// app/Views/user/profil.php
// Layout : app/Views/layouts/user_layout.php
// Variables : $user (id, nom, prenom, numero, poste_travail, role, email, statut, date_creation, photo?) — $departements — $nbKpi — $nbPlans

$nom      = (string) ($user['nom'] ?? '');
$prenom   = (string) ($user['prenom'] ?? '');
$full     = trim($prenom . ' ' . $nom) ?: 'Utilisateur';
$initiales = strtoupper(mb_substr($prenom ?: $nom ?: 'U', 0, 1) . mb_substr($nom ?: '', 0, 1));
$photo    = $user['photo'] ?? null;
$actif    = in_array($user['statut'] ?? true, [true, 't', 'true', '1', 1, 'actif', 'Actif'], true);
$depuis   = ! empty($user['date_creation']) ? date('d/m/Y', strtotime($user['date_creation'])) : '—';

$champ = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-violet-300 focus:border-violet-400 outline-none';
$lecture = 'w-full rounded-lg border border-slate-200 bg-slate-50 text-slate-600 px-3 py-2 text-sm';
?>
<?= $this->extend('layouts/user_layout') ?>

<?= $this->section('content') ?>

<div class="mb-5">
    <h1 class="text-2xl font-bold text-slate-800">Mon profil</h1>
    <p class="text-sm text-slate-500">Gérez vos informations personnelles, votre photo et votre mot de passe.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    <!-- ============ Colonne gauche : carte profil + photo ============ -->
    <div class="space-y-5">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="h-20 bg-gradient-to-r from-violet-600 to-violet-800"></div>

            <div class="px-5 pb-5 -mt-12 text-center">
                <?php if ($photo): ?>
                    <img id="avatarImg" src="<?= base_url('uploads/profils/' . esc($photo, 'url')) ?>" alt="Photo de profil"
                         class="mx-auto w-24 h-24 rounded-full object-cover ring-4 ring-white shadow">
                <?php else: ?>
                    <span id="avatarInit" class="mx-auto w-24 h-24 rounded-full bg-violet-600 text-white text-3xl font-bold flex items-center justify-center ring-4 ring-white shadow">
                        <?= esc($initiales) ?>
                    </span>
                    <img id="avatarImg" alt="Aperçu de la photo" class="hidden mx-auto w-24 h-24 rounded-full object-cover ring-4 ring-white shadow">
                <?php endif; ?>

                <h2 class="mt-3 text-lg font-bold text-slate-800"><?= esc($full) ?></h2>
                <p class="text-sm text-slate-500"><?= esc($user['poste_travail'] ?? '') ?: 'Poste non défini' ?></p>

                <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                    <?php if (! empty($user['role'])): ?>
                        <span class="text-xs font-semibold px-3 py-1 rounded-full bg-violet-100 text-violet-700"><?= esc($user['role']) ?></span>
                    <?php endif; ?>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full <?= $actif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' ?>">
                        <?= $actif ? 'Compte actif' : 'Compte inactif' ?>
                    </span>
                </div>

                <!-- Photo -->
                <form method="post" action="<?= site_url('utilisateur/profil/photo') ?>" enctype="multipart/form-data" class="mt-5 text-left">
                    <?= csrf_field() ?>
                    <input type="file" name="photo" id="inPhoto" accept="image/jpeg,image/png,image/webp" class="hidden">
                    <div class="flex items-center gap-2">
                        <label for="inPhoto"
                               class="flex-1 text-center cursor-pointer px-3 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Choisir une photo
                        </label>
                        <button type="submit" id="btnPhoto" disabled
                                class="px-4 py-2 rounded-lg bg-violet-600 hover:bg-violet-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-semibold">
                            Enregistrer
                        </button>
                    </div>
                    <p id="nomFichier" class="mt-2 text-xs text-slate-400">JPG, PNG ou WebP — 2 Mo maximum.</p>
                </form>

                <?php if ($photo): ?>
                    <form method="post" action="<?= site_url('utilisateur/profil/photo') ?>" class="mt-2 text-left"
                          onsubmit="return confirm('Supprimer votre photo de profil ?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="retirer" value="1">
                        <button type="submit" class="text-xs text-rose-600 hover:underline">Supprimer la photo</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Résumé -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-700 mb-3">Mon activité</h3>
            <div class="grid grid-cols-2 gap-3 text-center">
                <div class="rounded-lg bg-violet-50 py-3">
                    <p class="text-2xl font-bold text-violet-700"><?= (int) $nbKpi ?></p>
                    <p class="text-xs text-slate-500">KPI attribués</p>
                </div>
                <div class="rounded-lg bg-blue-50 py-3">
                    <p class="text-2xl font-bold text-blue-700"><?= (int) $nbPlans ?></p>
                    <p class="text-xs text-slate-500">Plans d'action</p>
                </div>
            </div>

            <p class="mt-4 text-xs font-medium text-slate-500 mb-1.5">Département<?= count($departements) > 1 ? 's' : '' ?></p>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($departements as $d): ?>
                    <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-slate-100 text-slate-700"><?= esc($d) ?></span>
                <?php endforeach; ?>
                <?php if (empty($departements)): ?>
                    <span class="text-xs text-slate-400">Aucun KPI attribué</span>
                <?php endif; ?>
            </div>

            <p class="mt-4 text-xs text-slate-400">Compte créé le <?= esc($depuis) ?></p>
        </div>
    </div>

    <!-- ============ Colonne droite : informations + mot de passe ============ -->
    <div class="lg:col-span-2 space-y-5">

        <!-- Informations personnelles -->
        <form method="post" action="<?= site_url('utilisateur/profil/informations') ?>" autocomplete="off"
              class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <?= csrf_field() ?>
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-700">Informations personnelles</h3>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pNom" class="block text-sm font-semibold text-slate-700 mb-1">Nom <span class="text-red-500">*</span></label>
                    <input id="pNom" name="nom" type="text" required maxlength="100" value="<?= esc($nom, 'attr') ?>" class="<?= $champ ?>">
                </div>
                <div>
                    <label for="pPrenom" class="block text-sm font-semibold text-slate-700 mb-1">Prénom <span class="text-red-500">*</span></label>
                    <input id="pPrenom" name="prenom" type="text" required maxlength="100" value="<?= esc($prenom, 'attr') ?>" class="<?= $champ ?>">
                </div>
                <div>
                    <label for="pEmail" class="block text-sm font-semibold text-slate-700 mb-1">Adresse e-mail <span class="text-red-500">*</span></label>
                    <input id="pEmail" name="email" type="email" required maxlength="150" value="<?= esc($user['email'] ?? '', 'attr') ?>" class="<?= $champ ?>">
                </div>
                <div>
                    <label for="pNumero" class="block text-sm font-semibold text-slate-700 mb-1">Téléphone</label>
                    <input id="pNumero" name="numero" type="text" inputmode="tel" maxlength="30" value="<?= esc($user['numero'] ?? '', 'attr') ?>" class="<?= $champ ?>">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Poste de travail</label>
                    <input type="text" readonly tabindex="-1" value="<?= esc($user['poste_travail'] ?? '', 'attr') ?>" class="<?= $lecture ?>">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Rôle</label>
                    <input type="text" readonly tabindex="-1" value="<?= esc($user['role'] ?? '', 'attr') ?>" class="<?= $lecture ?>">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-3">
                <p class="text-xs text-slate-500">Le poste et le rôle sont gérés par l'administrateur.</p>
                <button type="submit" class="px-5 py-2 rounded-lg bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold">
                    Enregistrer les modifications
                </button>
            </div>
        </form>

        <!-- Mot de passe -->
        <form id="formMdp" method="post" action="<?= site_url('utilisateur/profil/mot-de-passe') ?>" autocomplete="off"
              class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <?= csrf_field() ?>
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-semibold text-slate-700">Sécurité — mot de passe</h3>
                <button type="button" id="btnVoir" class="text-xs text-violet-700 hover:underline">Afficher les mots de passe</button>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="mActuel" class="block text-sm font-semibold text-slate-700 mb-1">Mot de passe actuel</label>
                    <input id="mActuel" name="actuel" type="password" required autocomplete="current-password" class="<?= $champ ?> mdp">
                </div>
                <div>
                    <label for="mNouveau" class="block text-sm font-semibold text-slate-700 mb-1">Nouveau mot de passe</label>
                    <input id="mNouveau" name="nouveau" type="password" required minlength="8" autocomplete="new-password" class="<?= $champ ?> mdp">
                </div>
                <div>
                    <label for="mConfirmer" class="block text-sm font-semibold text-slate-700 mb-1">Confirmer</label>
                    <input id="mConfirmer" name="confirmer" type="password" required minlength="8" autocomplete="new-password" class="<?= $champ ?> mdp">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-3">
                <p id="msgMdp" class="text-xs text-slate-500">8 caractères minimum, différent de l'actuel.</p>
                <button type="submit" class="px-5 py-2 rounded-lg bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold">
                    Changer le mot de passe
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    // ---- Aperçu de la photo avant enregistrement ----
    const inPhoto = document.getElementById('inPhoto');
    inPhoto.addEventListener('change', () => {
        const f = inPhoto.files[0];
        const nomF = document.getElementById('nomFichier');
        const btn  = document.getElementById('btnPhoto');
        if (!f) { btn.disabled = true; return; }

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) {
            nomF.textContent = 'Format non accepté (JPG, PNG ou WebP).'; nomF.className = 'mt-2 text-xs text-rose-600';
            inPhoto.value = ''; btn.disabled = true; return;
        }
        if (f.size > 2 * 1024 * 1024) {
            nomF.textContent = 'Image trop lourde (2 Mo maximum).'; nomF.className = 'mt-2 text-xs text-rose-600';
            inPhoto.value = ''; btn.disabled = true; return;
        }

        nomF.textContent = f.name; nomF.className = 'mt-2 text-xs text-slate-500';
        btn.disabled = false;

        const img = document.getElementById('avatarImg');
        img.src = URL.createObjectURL(f);
        img.classList.remove('hidden');
        const init = document.getElementById('avatarInit');
        if (init) init.classList.add('hidden');
    });

    // ---- Mot de passe : afficher / masquer + vérification avant envoi ----
    const champs = document.querySelectorAll('.mdp');
    document.getElementById('btnVoir').addEventListener('click', e => {
        const voir = champs[0].type === 'password';
        champs.forEach(c => c.type = voir ? 'text' : 'password');
        e.target.textContent = voir ? 'Masquer les mots de passe' : 'Afficher les mots de passe';
    });

    document.getElementById('formMdp').addEventListener('submit', e => {
        const msg = document.getElementById('msgMdp');
        const [actuel, nouveau, confirmer] = [...champs].map(c => c.value);
        let erreur = '';
        if (nouveau.length < 8)        erreur = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        else if (nouveau !== confirmer) erreur = 'La confirmation ne correspond pas au nouveau mot de passe.';
        else if (nouveau === actuel)    erreur = "Le nouveau mot de passe doit être différent de l'actuel.";
        if (erreur) {
            e.preventDefault();
            msg.textContent = erreur; msg.className = 'text-xs text-rose-600';
        }
    });
})();
</script>

<?= $this->endSection() ?>