<?php
// app/Views/directeur/plan_action.php
// Layout : app/Views/layouts/directeur_layout.php
// Variable : $plans (id, id_configuration, nom_kpi, departement, id_user, utilisateur, responsable,
//                    action, observation, echeance, date_kpi, statut)

$flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<?= $this->extend('layouts/directeur_layout') ?>

<?= $this->section('content') ?>

<div class="mb-5">
    <h1 class="text-2xl font-bold text-slate-800">Plans d'action</h1>
    <p class="text-sm text-slate-500">Tous les plans d'action des utilisateurs. Vous choisissez le statut de chaque plan : En attente, En cours ou Terminé.</p>
</div>

<!-- ============ Synthèse par statut ============ -->
<div id="tiles" class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-5"></div>

<!-- ============ Liste ============ -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5">

    <h2 class="flex items-center gap-2 text-xl font-bold text-slate-800 mb-4">
        <svg class="w-6 h-6 text-blue-600" fill="currentColor" viewBox="0 0 24 24"><path d="M3 4h18l-7 8v6l-4 2v-8L3 4z"/></svg>
        Liste des plans d'action
    </h2>

    <!-- Filtres -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 mb-4">
        <div>
            <label for="fDep" class="block text-xs font-medium text-slate-500 mb-1">Département</label>
            <select id="fDep" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-300 outline-none"></select>
        </div>
        <div>
            <label for="fUser" class="block text-xs font-medium text-slate-500 mb-1">Utilisateur</label>
            <select id="fUser" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-300 outline-none"></select>
        </div>
        <div>
            <label for="fKpi" class="block text-xs font-medium text-slate-500 mb-1">KPI</label>
            <select id="fKpi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-300 outline-none"></select>
        </div>
        <div>
            <label for="fStatut" class="block text-xs font-medium text-slate-500 mb-1">Statut</label>
            <select id="fStatut" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-300 outline-none">
                <option value="">Tous</option>
                <option value="en_attente">En attente</option>
                <option value="en_cours">En cours</option>
                <option value="termine">Terminé</option>
                <option value="retard">En retard</option>
            </select>
        </div>
        <div>
            <label for="fMois" class="block text-xs font-medium text-slate-500 mb-1">Échéance (mois)</label>
            <input id="fMois" type="month" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-blue-300 outline-none">
        </div>
        <div class="flex items-end gap-2">
            <div class="flex-1 flex items-center border border-slate-300 rounded-lg overflow-hidden">
                <svg class="w-4 h-4 text-slate-400 ml-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                <input id="fSearch" type="search" placeholder="Rechercher…" class="flex-1 min-w-0 px-2 py-2 text-sm outline-none">
            </div>
            <button id="fReset" type="button" class="px-3 py-2 text-sm rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-600" title="Réinitialiser les filtres">↺</button>
        </div>
    </div>

    <!-- Tableau : le statut est la dernière colonne -->
    <div class="overflow-x-auto border border-slate-200 rounded-lg">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr class="text-left">
                    <th class="p-3 w-12">#</th>
                    <th class="p-3 min-w-[240px]">Action</th>
                    <th class="p-3 min-w-[170px]">Origine (KPI)</th>
                    <th class="p-3">Département</th>
                    <th class="p-3 min-w-[200px]">Observation</th>
                    <th class="p-3 min-w-[150px]">Responsable</th>
                    <th class="p-3">Échéance</th>
                    <th class="p-3 min-w-[150px]">Statut</th>
                </tr>
            </thead>
            <tbody id="tbody" class="divide-y divide-slate-100"></tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
        <p id="info" class="text-sm text-slate-600"></p>
        <div id="pager" class="flex items-center gap-1"></div>
    </div>
</div>

<!-- Message d'information -->
<div id="toast" class="hidden fixed bottom-5 right-5 z-50 max-w-sm rounded-lg px-4 py-3 text-sm shadow-lg"></div>

<script>
(function () {
    let PLANS = <?= json_encode($plans, $flags) ?>;
    const CSRF = {name: <?= json_encode(csrf_token()) ?>, hash: <?= json_encode(csrf_hash()) ?>};
    const URL_STATUT = <?= json_encode(site_url('directeur/plan-action/statut')) ?>;
    const PAR_PAGE = 10;

    const STATUTS = {
        en_attente: {label: 'En attente', cls: 'bg-amber-100 text-amber-800 border-amber-300'},
        en_cours:   {label: 'En cours',   cls: 'bg-blue-100 text-blue-800 border-blue-300'},
        termine:    {label: 'Terminé',    cls: 'bg-emerald-100 text-emerald-800 border-emerald-300'}
    };

    const $   = id => document.getElementById(id);
    const esc = s  => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const fmtDate = d => d ? d.split('-').reverse().join('/') : '—';
    const uniq = a => [...new Set(a)];
    const t = new Date();
    const today = `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`;
    const enRetard = p => p.statut !== 'termine' && p.echeance < today;

    const st = {dep: '', user: '', kpi: '', statut: '', mois: '', q: '', page: 1};

    // ---------- Filtres en cascade : Département -> Utilisateur -> KPI ----------
    function remplirFiltres() {
        const deps = uniq(PLANS.map(p => p.departement)).sort();
        if (st.dep && !deps.includes(st.dep)) st.dep = '';

        const parDep = PLANS.filter(p => !st.dep || p.departement === st.dep);
        const users = uniq(parDep.map(p => p.utilisateur)).sort();
        if (st.user && !users.includes(st.user)) st.user = '';

        const parUser = parDep.filter(p => !st.user || p.utilisateur === st.user);
        const kpis = uniq(parUser.map(p => p.nom_kpi)).sort();
        if (st.kpi && !kpis.includes(st.kpi)) st.kpi = '';

        const opts = (tous, liste) => `<option value="">${tous}</option>` + liste.map(v => `<option value="${esc(v)}">${esc(v)}</option>`).join('');
        $('fDep').innerHTML  = opts('Tous', deps);   $('fDep').value  = st.dep;
        $('fUser').innerHTML = opts('Tous', users);  $('fUser').value = st.user;
        $('fKpi').innerHTML  = opts('Tous', kpis);   $('fKpi').value  = st.kpi;
        $('fStatut').value = st.statut;
    }

    // « base » : filtres sans le statut (sert aux compteurs) ; « rows » : base + statut
    function base() {
        const q = st.q.trim().toLowerCase();
        return PLANS.filter(p =>
            (!st.dep  || p.departement === st.dep) &&
            (!st.user || p.utilisateur === st.user) &&
            (!st.kpi  || p.nom_kpi === st.kpi) &&
            (!st.mois || p.echeance.slice(0, 7) === st.mois) &&
            (!q || [p.action, p.observation, p.responsable, p.nom_kpi, p.utilisateur].join(' ').toLowerCase().includes(q)));
    }
    function lignes() {
        return base().filter(p => !st.statut || (st.statut === 'retard' ? enRetard(p) : p.statut === st.statut));
    }

    // ---------- Synthèse ----------
    function rendreTiles(b) {
        const n = k => b.filter(p => p.statut === k).length;
        const defs = [
            ['',           'Total',      b.length,                      'text-slate-800',   'border-slate-200'],
            ['en_attente', 'En attente', n('en_attente'),               'text-amber-600',   'border-amber-200'],
            ['en_cours',   'En cours',   n('en_cours'),                 'text-blue-600',    'border-blue-200'],
            ['termine',    'Terminé',    n('termine'),                  'text-emerald-600', 'border-emerald-200'],
            ['retard',     'En retard',  b.filter(enRetard).length,     'text-rose-600',    'border-rose-200']
        ];
        $('tiles').innerHTML = defs.map(([k, label, nb, txt, bord]) => `
            <button type="button" data-s="${k}" class="text-left bg-white rounded-xl shadow-sm border ${bord} p-4 transition hover:shadow-md ${st.statut === k ? 'ring-2 ring-blue-400' : ''}">
                <p class="text-3xl font-extrabold ${txt}">${nb}</p>
                <p class="text-sm text-slate-500">${label}</p>
            </button>`).join('');
    }

    // ---------- Tableau ----------
    function selectStatut(p) {
        const opts = Object.entries(STATUTS).map(([k, s]) => `<option value="${k}" ${p.statut === k ? 'selected' : ''}>${s.label}</option>`).join('');
        return `<select data-id="${p.id}" class="statut w-full rounded-full border px-3 py-1.5 text-xs font-semibold outline-none cursor-pointer ${STATUTS[p.statut].cls}">${opts}</select>`;
    }

    function rendre() {
        remplirFiltres();
        const b = base(), rows = lignes();
        rendreTiles(b);

        const pages = Math.max(1, Math.ceil(rows.length / PAR_PAGE));
        if (st.page > pages) st.page = pages;
        const debut = (st.page - 1) * PAR_PAGE;
        const vue = rows.slice(debut, debut + PAR_PAGE);

        $('tbody').innerHTML = vue.map((p, i) => `<tr class="hover:bg-slate-50 align-top">
            <td class="p-3 text-slate-500">${debut + i + 1}</td>
            <td class="p-3 font-medium text-slate-800">${esc(p.action)}</td>
            <td class="p-3 text-slate-700">${esc(p.nom_kpi)}${p.date_kpi ? `<span class="block text-xs text-slate-400">du ${fmtDate(p.date_kpi)}</span>` : ''}</td>
            <td class="p-3 text-slate-600">${esc(p.departement)}</td>
            <td class="p-3 text-slate-600">${esc(p.observation) || '<span class="text-slate-300">—</span>'}</td>
            <td class="p-3 text-slate-700">${esc(p.responsable)}<span class="block text-xs text-slate-400">Utilisateur : ${esc(p.utilisateur)}</span></td>
            <td class="p-3 whitespace-nowrap ${enRetard(p) ? 'text-rose-600 font-semibold' : 'text-slate-700'}" ${enRetard(p) ? 'title="Échéance dépassée"' : ''}>${fmtDate(p.echeance)}</td>
            <td class="p-3">${selectStatut(p)}</td>
        </tr>`).join('') || `<tr><td colspan="8" class="p-10 text-center text-slate-400">Aucun plan d'action</td></tr>`;

        $('info').textContent = rows.length
            ? `Affichage de ${debut + 1} à ${debut + vue.length} sur ${rows.length} entrée${rows.length > 1 ? 's' : ''}`
            : 'Aucune entrée';

        const btn = (label, p, actif, off) =>
            `<button type="button" data-p="${p}" ${off ? 'disabled' : ''}
               class="min-w-[32px] h-8 px-2 rounded border text-sm ${actif ? 'bg-blue-600 border-blue-600 text-white' : 'border-slate-300 text-slate-600 hover:bg-slate-50'} ${off ? 'opacity-40 cursor-not-allowed' : ''}">${label}</button>`;
        let h = btn('‹', st.page - 1, false, st.page === 1);
        const a = Math.max(1, st.page - 2), z = Math.min(pages, a + 4);
        for (let p = Math.max(1, z - 4); p <= z; p++) h += btn(p, p, p === st.page, false);
        h += btn('›', st.page + 1, false, st.page === pages);
        $('pager').innerHTML = pages > 1 ? h : '';
    }

    // ---------- Message ----------
    let minuterie;
    function toast(texte, ok) {
        const el = $('toast');
        el.textContent = texte;
        el.className = 'fixed bottom-5 right-5 z-50 max-w-sm rounded-lg px-4 py-3 text-sm shadow-lg ' + (ok ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white');
        clearTimeout(minuterie);
        minuterie = setTimeout(() => el.classList.add('hidden'), 3500);
    }

    // ---------- Changement de statut (requêtes envoyées l'une après l'autre : jeton CSRF) ----------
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

    async function changerStatut(sel) {
        const p = PLANS.find(x => String(x.id) === sel.dataset.id);
        if (!p) return;
        const ancien = p.statut, nouveau = sel.value;
        sel.disabled = true;
        try {
            const j = await post(URL_STATUT, {id: p.id, statut: nouveau});
            if (j.ok) { p.statut = nouveau; toast(`Statut : ${STATUTS[nouveau].label}`, true); }
            else      { sel.value = ancien; toast(j.message || 'Modification impossible.', false); }
        } catch (e) {
            sel.value = ancien;
            toast('Connexion impossible : le statut n\'a pas été modifié.', false);
        }
        rendre();
    }

    // ---------- Évènements ----------
    $('tbody').addEventListener('change', e => { if (e.target.classList.contains('statut')) changerStatut(e.target); });
    $('tiles').addEventListener('click', e => {
        const b = e.target.closest('button[data-s]');
        if (b) { st.statut = st.statut === b.dataset.s ? '' : b.dataset.s; st.page = 1; rendre(); }
    });
    $('pager').addEventListener('click', e => {
        const b = e.target.closest('button[data-p]');
        if (b && !b.disabled) { st.page = +b.dataset.p; rendre(); }
    });
    $('fDep').onchange    = e => { st.dep = e.target.value;    st.page = 1; rendre(); };
    $('fUser').onchange   = e => { st.user = e.target.value;   st.page = 1; rendre(); };
    $('fKpi').onchange    = e => { st.kpi = e.target.value;    st.page = 1; rendre(); };
    $('fStatut').onchange = e => { st.statut = e.target.value; st.page = 1; rendre(); };
    $('fMois').onchange   = e => { st.mois = e.target.value;   st.page = 1; rendre(); };
    $('fSearch').oninput  = e => { st.q = e.target.value;      st.page = 1; rendre(); };
    $('fReset').onclick   = () => {
        Object.assign(st, {dep: '', user: '', kpi: '', statut: '', mois: '', q: '', page: 1});
        $('fMois').value = ''; $('fSearch').value = '';
        rendre();
    };

    rendre();
})();
</script>

<?= $this->endSection() ?>