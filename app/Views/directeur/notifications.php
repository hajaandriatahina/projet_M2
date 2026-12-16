<?php
// app/Views/directeur/notifications.php
// Layout : app/Views/layouts/directeur_layout.php
// Variable : $notifs (voir App\Libraries\NotificationDirecteur::liste)

$flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<?= $this->extend('layouts/directeur_layout') ?>

<?= $this->section('content') ?>

<div class="mb-5">
    <h1 class="text-2xl font-bold text-slate-800">Notifications</h1>
    <p class="text-sm text-slate-500">
        KPI qui n'atteignent pas leur objectif et KPI non renseignés à la date prévue.
        Une notification disparaît dès que vous cliquez sur « Voir ».
    </p>
</div>

<!-- ============ Filtres ============ -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 p-3 sm:p-4 mb-4 flex flex-wrap items-center gap-3">
    <div id="chips" class="flex flex-wrap items-center gap-2"></div>
    <div class="ml-auto flex items-center gap-2">
        <label for="fDep" class="text-sm font-semibold text-slate-600">Département :</label>
        <select id="fDep" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-violet-400 outline-none"></select>
    </div>
</div>

<!-- ============ Liste ============ -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="font-semibold text-slate-700">À traiter</h2>
        <span id="total" class="text-xs font-semibold px-3 py-1 rounded-full"></span>
    </div>

    <ul id="liste" class="divide-y divide-slate-100 max-h-[640px] overflow-y-auto"></ul>

    <div id="vide" class="hidden py-16 px-6 text-center">
        <div class="mx-auto w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>
        <p class="font-semibold text-slate-700">Aucune notification</p>
        <p class="text-sm text-slate-500">Tous les KPI sont renseignés et respectent leur objectif, ou vous avez tout consulté.</p>
    </div>
</div>

<!-- ============ Fenêtre « Voir » ============ -->
<div id="modal" class="hidden fixed inset-0 z-50 bg-black/50 overflow-y-auto p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-auto my-8 overflow-hidden">

        <div class="flex items-center justify-between bg-[#0b3a6e] text-white px-5 py-3.5">
            <h2 id="mTitre" class="flex items-center gap-2 text-lg font-bold">Notification</h2>
            <button type="button" id="mFermer" class="p-1 rounded hover:bg-white/15" aria-label="Fermer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div class="p-5 space-y-4">
            <p id="mPhrase" class="text-slate-800"></p>

            <dl id="mDetails" class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm"></dl>

            <div>
                <p class="text-sm font-semibold text-slate-700 mb-1">E-mail qui sera envoyé au responsable</p>
                <blockquote id="mMail" class="rounded-lg border-l-4 border-blue-600 bg-slate-50 px-4 py-3 text-sm text-slate-700"></blockquote>
            </div>

            <p id="mStatut" class="hidden text-sm rounded-lg px-3 py-2"></p>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 bg-slate-50 px-5 py-3">
            <button type="button" id="mAnnuler" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-100">Fermer</button>
            <button type="button" id="mEnvoyer"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-sm font-semibold">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
                <span id="mEnvoyerTxt">Envoyer l'e-mail</span>
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    let NOTIFS = <?= json_encode($notifs, $flags) ?>;
    const CSRF = {name: <?= json_encode(csrf_token()) ?>, hash: <?= json_encode(csrf_hash()) ?>};
    const URL_VOIR  = <?= json_encode(site_url('directeur/notifications/voir')) ?>;
    const URL_EMAIL = <?= json_encode(site_url('directeur/notifications/email')) ?>;

    const $   = id => document.getElementById(id);
    const esc = s  => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const nf  = v  => new Intl.NumberFormat('fr-FR', {maximumFractionDigits: 2}).format(v);

    const TYPES = {
        hors_objectif: {label: 'KPI hors objectif',    icone: 'bg-rose-100 text-rose-600',   titre: 'KPI qui n\'atteint pas son objectif'},
        non_renseigne: {label: 'KPI non renseignés',   icone: 'bg-amber-100 text-amber-600', titre: 'KPI non renseigné'}
    };
    const ICONE = {
        hors_objectif: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/>',
        non_renseigne: '<circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>'
    };

    const st = {type: '', dep: ''};
    let courant = null;      // notification ouverte dans la fenêtre
    let vue = false;         // marquée « vue » côté serveur ?
    let envoye = false;

    // ---------- Phrases des notifications ----------
    function phrase(n) {
        const u  = n.id_user !== null ? `  ${esc(n.responsable)}` : 'aucun responsable';
        if (n.type === 'hors_objectif') {
            return `Les KPI <strong>${n.nom}</strong> du département <strong>${esc(n.departement)}</strong> `
                 + `qui n'atteignent pas leur objectif doivent être enregistrés avec l'${u} responsable.`;
        }
        return `Le KPI <strong>${esc(n.nom)}</strong> n'a pas été renseigné à la date du <strong>${esc(n.date_fr)}</strong>. `
             + `Qui est le responsable ${u} ?`;
    }

    // ---------- Liste ----------
    function visibles() {
        return NOTIFS.filter(n => (!st.type || n.type === st.type) && (!st.dep || n.departement === st.dep));
    }

    function rendreFiltres() {
        const puce = (val, label, n) => `<button type="button" data-t="${val}" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-sm font-medium border transition
              ${st.type === val ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50'}">
              ${label}<span class="text-xs rounded-full px-2 py-0.5 ${st.type === val ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-600'}">${n}</span></button>`;
        $('chips').innerHTML =
            puce('', 'Toutes', NOTIFS.length) +
            puce('hors_objectif', TYPES.hors_objectif.label, NOTIFS.filter(n => n.type === 'hors_objectif').length) +
            puce('non_renseigne', TYPES.non_renseigne.label, NOTIFS.filter(n => n.type === 'non_renseigne').length);

        const deps = [...new Set(NOTIFS.map(n => n.departement))].sort();
        if (st.dep && !deps.includes(st.dep)) st.dep = '';
        $('fDep').innerHTML = '<option value="">Tous</option>' + deps.map(d => `<option value="${esc(d)}">${esc(d)}</option>`).join('');
        $('fDep').value = st.dep;
    }

    function rendreListe() {
        const rows = visibles();
        $('liste').innerHTML = rows.map(n => `
            <li class="flex flex-wrap sm:flex-nowrap items-start gap-4 p-4 sm:p-5 hover:bg-slate-50">
                <span class="shrink-0 w-10 h-10 rounded-full flex items-center justify-center ${TYPES[n.type].icone}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">${ICONE[n.type]}</svg>
                </span>
                <div class="flex-1 min-w-0">
                    <p class="text-slate-800">${phrase(n)}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        ${esc(n.departement)} · ${esc(n.frequence)} · ${esc(n.date_fr)}
                        ${n.type === 'hors_objectif' ? ` · valeur <span class="font-semibold text-rose-600">${nf(n.valeur)}${n.unite ? ' ' + esc(n.unite) : ''}</span> (objectif ${nf(n.objectif)})` : ''}
                    </p>
                </div>
                <button type="button" data-k="${esc(n.key)}"
                        class="shrink-0 inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg px-5 py-2.5 transition">
                    Voir
                </button>
            </li>`).join('');

        $('vide').classList.toggle('hidden', rows.length > 0);

        const t = $('total');
        t.textContent = `${NOTIFS.length} notification${NOTIFS.length > 1 ? 's' : ''}`;
        t.className = 'text-xs font-semibold px-3 py-1 rounded-full ' + (NOTIFS.length ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700');

        majPastilles();
    }

    // Pastilles rouges du layout (sidebar + cloche) : mises à jour sans recharger la page
    function majPastilles() {
        document.querySelectorAll('a[href$="directeur/notifications"] span.bg-rose-500').forEach(p => {
            if (NOTIFS.length === 0) p.classList.add('hidden');
            else { p.classList.remove('hidden'); p.textContent = NOTIFS.length > 99 ? '99+' : NOTIFS.length; }
        });
    }

    function rendre() { rendreFiltres(); rendreListe(); }

    // ---------- Requêtes (envoyées l'une après l'autre : le jeton CSRF change à chaque requête) ----------
    let file = Promise.resolve();
    function post(url, data) {
        const p = file.then(async () => {
            const fd = new FormData();
            Object.entries(data).forEach(([k, v]) => fd.append(k, v));
            fd.append(CSRF.name, CSRF.hash);
            const r = await fetch(url, {method: 'POST', body: fd, credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}});
            const j = await r.json();
            if (j.csrf) CSRF.hash = j.csrf;
            return j;
        });
        file = p.catch(() => {});
        return p;
    }
    const corps = n => ({type: n.type, id_configuration: n.id_configuration, date: n.date});

    // ---------- Fenêtre « Voir » ----------
    function statut(texte, ok) {
        const s = $('mStatut');
        s.textContent = texte;
        s.className = 'text-sm rounded-lg px-3 py-2 ' + (ok ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200');
    }

    function ouvrir(n) {
        courant = n; vue = false; envoye = false;

        $('mTitre').textContent = TYPES[n.type].titre;
        $('mPhrase').innerHTML = phrase(n);
        $('mMail').textContent = n.mail;
        $('mStatut').className = 'hidden';

        const ligne = (l, v) => `<div><dt class="text-xs font-medium text-slate-500">${l}</dt><dd class="font-medium text-slate-800">${v}</dd></div>`;
        $('mDetails').innerHTML =
            ligne('KPI', esc(n.nom)) +
            ligne('Département', esc(n.departement)) +
            ligne('Fréquence', esc(n.frequence)) +
            ligne('Date', esc(n.date_fr)) +
            ligne('Responsable', n.id_user !== null ? `${esc(n.responsable)} <span class="text-slate-400"> ${n.id_user}</span>` : '—') +
            ligne('Adresse e-mail', n.email ? esc(n.email) : '<span class="text-rose-600">non renseignée</span>') +
            (n.type === 'hors_objectif'
                ? ligne('Valeur saisie', `<span class="text-rose-600">${nf(n.valeur)}${n.unite ? ' ' + esc(n.unite) : ''}</span>`) +
                  ligne('Objectif', `${nf(n.objectif)}${n.unite ? ' ' + esc(n.unite) : ''}`)
                : '');

        const btn = $('mEnvoyer');
        btn.disabled = !n.email;
        $('mEnvoyerTxt').textContent = n.email ? `Envoyer l'e-mail à ${n.responsable}` : "Pas d'adresse e-mail";

        $('modal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        // La notification est marquée « vue » dès l'ouverture : elle ne réapparaîtra plus
        post(URL_VOIR, corps(n)).then(j => { vue = !!j.ok; if (!j.ok) statut(j.message || 'La notification n\'a pas pu être marquée comme vue.', false); })
                                .catch(() => statut('Connexion impossible : la notification n\'a pas pu être marquée comme vue.', false));
    }

    function fermer() {
        $('modal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (courant && vue) {                                   // elle disparaît de la liste
            NOTIFS = NOTIFS.filter(x => x.key !== courant.key);
            rendre();
        }
        courant = null;
    }

    async function envoyer() {
        if (!courant || envoye) return;
        const btn = $('mEnvoyer');
        btn.disabled = true;
        $('mEnvoyerTxt').textContent = 'Envoi en cours…';
        try {
            const j = await post(URL_EMAIL, corps(courant));
            if (j.ok) {
                envoye = true; vue = true;
                statut(j.message, true);
                $('mEnvoyerTxt').textContent = 'E-mail envoyé ✓';
            } else {
                statut(j.message || "L'e-mail n'a pas pu être envoyé.", false);
                btn.disabled = false;
                $('mEnvoyerTxt').textContent = `Envoyer l'e-mail à ${courant.responsable}`;
            }
        } catch (e) {
            statut("Connexion impossible : l'e-mail n'a pas été envoyé.", false);
            btn.disabled = false;
            $('mEnvoyerTxt').textContent = `Envoyer l'e-mail à ${courant.responsable}`;
        }
    }

    // ---------- Évènements ----------
    $('chips').addEventListener('click', e => {
        const b = e.target.closest('button[data-t]');
        if (b) { st.type = b.dataset.t; rendre(); }
    });
    $('fDep').onchange = e => { st.dep = e.target.value; rendreListe(); };
    $('liste').addEventListener('click', e => {
        const b = e.target.closest('button[data-k]');
        if (!b) return;
        const n = NOTIFS.find(x => x.key === b.dataset.k);
        if (n) ouvrir(n);
    });
    $('mFermer').onclick = $('mAnnuler').onclick = fermer;
    $('mEnvoyer').onclick = envoyer;
    $('modal').addEventListener('mousedown', e => { if (e.target === $('modal')) fermer(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('modal').classList.contains('hidden')) fermer(); });

    rendre();
})();
</script>

<?= $this->endSection() ?>