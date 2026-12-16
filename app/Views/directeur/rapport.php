<?php
/**
 * app/Views/directeur/rapport.php
 * Page RAPPORT du directeur : il voit les données de TOUS les utilisateurs.
 * Onglets Mensuel / Hebdomadaire / Journalier, filtres en cascade, cartes de synthèse,
 * graphique d'un seul KPI, tableau par utilisateur, observations + plans d'action, export PDF.
 * CSS intégré (préfixe rp-), aucun CDN. Chart.js en local : public/assets/js/chart.umd.min.js
 *
 * Variables envoyées par App\Controllers\Directeur\Rapport :
 *   $title, $frequence ('mensuel'|'hebdomadaire'|'journalier')
 *   $filtres      : departement, sqcdp, kpi, user, mois, annee
 *   $departements : ['PRODUCTION', ...]      $kpis : [['id','nom'], ...]
 *   $utilisateurs : [['id','nom','prenom'], ...]      $annees : [2025, 2026]
 *   $periodes     : [['cle','label','passe'], ...]
 *   $lignes       : [['user','poste','departement','sqcdp','kpi','unite','objectif','sens','valeurs'=>[cle=>val]], ...]
 *   $graphique    : ['titre','sous_titre','unite','labels'=>[],'valeurs'=>[],'objectif'] ou null
 *   $plans        : [['kpi','departement','responsable','observation','action','echeance'], ...]
 */
$moisNoms  = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
$onglets   = ['mensuel' => 'Mensuel', 'hebdomadaire' => 'Hebdomadaire', 'journalier' => 'Journalier'];
$f         = $filtres ?? [];
$lignes    = $lignes ?? [];
$periodes  = $periodes ?? [];
$plans     = $plans ?? [];
$graphique = $graphique ?? null;

$lien = function (array $extra = []) use ($f, $frequence) {
    $p = array_merge([
        'frequence'   => $frequence,
        'departement' => $f['departement'] ?? '',
        'sqcdp'       => $f['sqcdp'] ?? '',
        'user'        => $f['user'] ?? '',
        'mois'        => $f['mois'] ?? '',
        'annee'       => $f['annee'] ?? '',
    ], $extra);
    return '?' . http_build_query(array_filter($p, fn($v) => $v !== '' && $v !== null));
};
$fmt = function ($v) {
    if ($v === null || $v === '') return '—';
    $s = number_format((float) $v, 2, ',', ' ');
    return rtrim(rtrim($s, '0'), ',');
};
$etat = function ($v, $obj, $sens) {
    if ($v === null || $v === '') return 'vide';
    if ($obj === null || $obj === '') return 'neutre';
    $atteint = ($sens === 'inf') ? ((float) $v <= (float) $obj) : ((float) $v >= (float) $obj);
    return $atteint ? 'ok' : 'ko';
};

// Synthèse
$nbOk = $nbKo = $nbSaisis = $nbManquants = 0;
foreach ($lignes as $l) {
    foreach ($periodes as $p) {
        $v = $l['valeurs'][$p['cle']] ?? null;
        if ($v === null || $v === '') { if (!empty($p['passe'])) $nbManquants++; continue; }
        $nbSaisis++;
        $e = $etat($v, $l['objectif'] ?? null, $l['sens'] ?? 'sup');
        if ($e === 'ok') $nbOk++; elseif ($e === 'ko') $nbKo++;
    }
}
$aujourdhui = date('Y-m-d');
?>
<?= $this->extend('layouts/directeur_layout') ?>

<?= $this->section('content') ?>
<style>
    .rp-tete{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:18px}
    .rp-tete h1{font-size:24px;font-weight:800;color:#1e3a8a}
    .rp-tete p{margin-top:2px;font-size:14px;color:#64748b}
    .rp-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border:0;border-radius:10px;background:#1e3a8a;color:#fff;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 4px 10px rgba(30,58,138,.2)}
    .rp-btn:hover{background:#1e40af}
    .rp-btn svg{width:18px;height:18px}
    .rp-onglets{display:inline-flex;gap:4px;padding:4px;margin-bottom:16px;background:#e2e8f0;border-radius:12px}
    .rp-onglets a{padding:8px 18px;border-radius:9px;font-size:14px;font-weight:600;color:#475569;text-decoration:none}
    .rp-onglets a.actif{background:#fff;color:#1e3a8a;box-shadow:0 1px 3px rgba(0,0,0,.12)}
    .rp-carte{background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
    .rp-filtres{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;padding:16px;margin-bottom:16px;align-items:end}
    .rp-filtres label{display:block;margin-bottom:5px;font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.03em}
    .rp-filtres select{width:100%;height:42px;padding:0 10px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;font-size:14px;color:#1e293b}
    .rp-filtres select:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
    .rp-reset{display:inline-flex;align-items:center;justify-content:center;height:42px;border-radius:10px;border:1px solid #cbd5e1;color:#475569;font-size:14px;font-weight:600;text-decoration:none}
    .rp-reset:hover{background:#f1f5f9}
    .rp-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:16px}
    .rp-stat{padding:16px;border-left:4px solid #2563eb}
    .rp-stat b{display:block;font-size:28px;font-weight:800;color:#0f172a;line-height:1.1}
    .rp-stat span{font-size:13px;color:#64748b}
    .rp-stat.vert{border-left-color:#16a34a}.rp-stat.rouge{border-left-color:#dc2626}.rp-stat.gris{border-left-color:#94a3b8}
    .rp-titre{padding:14px 16px;border-bottom:1px solid #e2e8f0;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px}
    .rp-titre h2{font-size:16px;font-weight:700;color:#1e3a8a}
    .rp-titre small{display:block;font-size:12px;color:#64748b;font-weight:400;margin-top:2px}
    .rp-graph{padding:16px;margin-bottom:16px}
    .rp-graph .zone{position:relative;height:300px}
    .rp-vide{padding:36px 16px;text-align:center;color:#94a3b8;font-size:14px}
    .rp-recherche{height:38px;padding:0 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;min-width:220px}
    .rp-recherche:focus{outline:none;border-color:#2563eb}
    .rp-tableau{overflow:auto;max-height:560px}
    .rp-tableau table{border-collapse:separate;border-spacing:0;width:100%;font-size:13px}
    .rp-tableau th,.rp-tableau td{padding:9px 12px;border-bottom:1px solid #eef2f7;white-space:nowrap;text-align:center}
    .rp-tableau thead th{position:sticky;top:0;z-index:2;background:#eff6ff;color:#1e3a8a;font-weight:700;font-size:12px;text-transform:uppercase}
    .rp-tableau .g{text-align:left}
    .rp-tableau .col1{position:sticky;left:0;z-index:1;background:#fff;box-shadow:1px 0 0 #e2e8f0}
    .rp-tableau thead .col1{z-index:3;background:#eff6ff}
    .rp-tableau tbody tr:hover td{background:#f8fafc}
    .rp-tableau tbody tr:hover td.col1{background:#f8fafc}
    .rp-nom b{display:block;color:#0f172a}
    .rp-nom small{color:#64748b}
    .rp-sq{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#dbeafe;color:#1e3a8a;font-weight:800;font-size:12px}
    .rp-c-ok{background:#dcfce7;color:#166534;font-weight:600}
    .rp-c-ko{background:#fee2e2;color:#b91c1c;font-weight:600}
    .rp-c-vide{color:#cbd5e1}
    .rp-c-futur{color:#e2e8f0;background:#fafafa}
    .rp-legende{display:flex;flex-wrap:wrap;gap:14px;padding:10px 16px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b}
    .rp-legende i{display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:5px;vertical-align:-2px}
    .rp-plans{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px;padding:16px;max-height:520px;overflow:auto}
    .rp-plan{border:1px solid #e2e8f0;border-radius:12px;padding:14px;background:#f8fafc}
    .rp-plan h3{font-size:14px;font-weight:700;color:#1e3a8a}
    .rp-plan .meta{margin:2px 0 10px;font-size:12px;color:#64748b}
    .rp-plan dt{font-size:11px;font-weight:700;text-transform:uppercase;color:#94a3b8;margin-top:8px}
    .rp-plan dd{font-size:13px;color:#1e293b}
    .rp-badge{display:inline-block;padding:2px 9px;border-radius:99px;font-size:11px;font-weight:700;background:#e0e7ff;color:#1e3a8a}
    .rp-badge.retard{background:#fee2e2;color:#b91c1c}
    @media print{
        #sidebar,#overlay,header,.rp-noprint,footer{display:none!important}
        body>div{margin-left:0!important}
        .rp-tableau,.rp-plans{max-height:none!important;overflow:visible!important}
        .rp-carte{break-inside:avoid;box-shadow:none}
        body{background:#fff!important}
    }
</style>

<div class="rp-tete">
    <div>
        <h1>Rapport</h1>
        <p>Données saisies par tous les utilisateurs — <?= esc($onglets[$frequence] ?? '') ?></p>
    </div>
    <button type="button" class="rp-btn rp-noprint" onclick="window.print()">
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
        Exporter en PDF
    </button>
</div>

<!-- Onglets de fréquence -->
<div class="rp-onglets rp-noprint">
    <?php foreach ($onglets as $cle => $label): ?>
        <a href="<?= $lien(['frequence' => $cle, 'mois' => '']) ?>" class="<?= $frequence === $cle ? 'actif' : '' ?>"><?= esc($label) ?></a>
    <?php endforeach; ?>
</div>

<!-- Filtres (actualisés automatiquement) -->
<form method="get" id="formFiltres" class="rp-carte rp-filtres rp-noprint">
    <input type="hidden" name="frequence" value="<?= esc($frequence) ?>">

    <div>
        <label for="fDep">Département</label>
        <select id="fDep" name="departement">
            <option value="">Tous les départements</option>
            <?php foreach (($departements ?? []) as $d): ?>
                <option value="<?= esc($d) ?>" <?= ($f['departement'] ?? '') === $d ? 'selected' : '' ?>><?= esc($d) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="fSq">SQCDP</label>
        <select id="fSq" name="sqcdp">
            <option value="">Tous</option>
            <?php foreach (['S', 'Q', 'C', 'D', 'P'] as $s): ?>
                <option value="<?= $s ?>" <?= ($f['sqcdp'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="fKpi">Nom du KPI</label>
        <select id="fKpi" name="kpi">
            <option value="">Tous les KPI</option>
            <?php foreach (($kpis ?? []) as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= (string) ($f['kpi'] ?? '') === (string) $k['id'] ? 'selected' : '' ?>><?= esc($k['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="fUser">Responsable</label>
        <select id="fUser" name="user">
            <option value="">Tous les utilisateurs</option>
            <?php foreach (($utilisateurs ?? []) as $u): ?>
                <option value="<?= (int) $u['id'] ?>" <?= (string) ($f['user'] ?? '') === (string) $u['id'] ? 'selected' : '' ?>><?= esc(trim($u['prenom'] . ' ' . $u['nom'])) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($frequence !== 'mensuel'): ?>
    <div>
        <label for="fMois">Mois</label>
        <select id="fMois" name="mois">
            <?php foreach ($moisNoms as $n => $nom): ?>
                <option value="<?= $n ?>" <?= (int) ($f['mois'] ?? date('n')) === $n ? 'selected' : '' ?>><?= $nom ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
    <div>
        <label for="fAnnee">Année</label>
        <select id="fAnnee" name="annee">
            <?php foreach (($annees ?? [date('Y')]) as $a): ?>
                <option value="<?= (int) $a ?>" <?= (int) ($f['annee'] ?? date('Y')) === (int) $a ? 'selected' : '' ?>><?= (int) $a ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <a class="rp-reset" href="?frequence=<?= esc($frequence) ?>">Réinitialiser</a>
    </div>
</form>

<!-- Synthèse -->
<div class="rp-stats">
    <div class="rp-carte rp-stat"><b><?= count($lignes) ?></b><span>KPI suivis</span></div>
    <div class="rp-carte rp-stat gris"><b><?= $nbSaisis ?></b><span>Valeurs saisies</span></div>
    <div class="rp-carte rp-stat vert"><b><?= $nbOk ?></b><span>Objectif atteint</span></div>
    <div class="rp-carte rp-stat rouge"><b><?= $nbKo ?></b><span>Hors objectif</span></div>
    <div class="rp-carte rp-stat gris"><b><?= $nbManquants ?></b><span>Non renseignées</span></div>
</div>

<!-- Graphique d'un seul KPI -->
<div class="rp-carte rp-graph">
    <div class="rp-titre" style="margin:-16px -16px 12px">
        <h2>
            <?= $graphique ? esc($graphique['titre']) : 'Évolution du KPI' ?>
            <?php if ($graphique && !empty($graphique['sous_titre'])): ?><small><?= esc($graphique['sous_titre']) ?></small><?php endif; ?>
        </h2>
    </div>
    <?php if ($graphique && !empty($graphique['labels'])): ?>
        <div class="zone"><canvas id="graphKpi"></canvas></div>
    <?php else: ?>
        <div class="rp-vide">Aucune donnée à afficher pour ces filtres.</div>
    <?php endif; ?>
</div>

<!-- Tableau : données de tous les utilisateurs -->
<div class="rp-carte" style="margin-bottom:16px">
    <div class="rp-titre">
        <h2>Données par utilisateur<small><?= count($lignes) ?> ligne(s) — du <?= esc($periodes ? $periodes[0]['label'] : '') ?> au <?= esc($periodes ? end($periodes)['label'] : '') ?></small></h2>
        <input type="search" id="tableSearch" class="rp-recherche rp-noprint" placeholder="Rechercher un utilisateur, un KPI…">
    </div>
    <?php if ($lignes): ?>
    <div class="rp-tableau">
        <table id="tableRapport">
            <thead>
                <tr>
                    <th class="g col1">Responsable</th>
                    <th class="g">Département</th>
                    <th>SQCDP</th>
                    <th class="g">Nom du KPI</th>
                    <th>Objectif</th>
                    <?php foreach ($periodes as $p): ?><th><?= esc($p['label']) ?></th><?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($lignes as $l): $unite = $l['unite'] ?? ''; ?>
                <tr>
                    <td class="g col1 rp-nom"><b><?= esc($l['user']) ?></b><small><?= esc($l['poste'] ?? '') ?></small></td>
                    <td class="g"><?= esc($l['departement']) ?></td>
                    <td><span class="rp-sq"><?= esc($l['sqcdp']) ?></span></td>
                    <td class="g"><?= esc($l['kpi']) ?><?= $unite !== '' ? ' <small style="color:#94a3b8">(' . esc($unite) . ')</small>' : '' ?></td>
                    <td><b><?= $fmt($l['objectif'] ?? null) ?></b></td>
                    <?php foreach ($periodes as $p):
                        $v = $l['valeurs'][$p['cle']] ?? null;
                        $e = $etat($v, $l['objectif'] ?? null, $l['sens'] ?? 'sup');
                        $cls = $e === 'ok' ? 'rp-c-ok' : ($e === 'ko' ? 'rp-c-ko' : (empty($p['passe']) ? 'rp-c-futur' : 'rp-c-vide'));
                    ?>
                        <td class="<?= $cls ?>"><?= $fmt($v) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="rp-legende">
        <span><i style="background:#dcfce7"></i>Objectif atteint</span>
        <span><i style="background:#fee2e2"></i>Hors objectif</span>
        <span><i style="background:#f1f5f9"></i>Non renseigné (—)</span>
    </div>
    <?php else: ?>
        <div class="rp-vide">Aucun KPI ne correspond aux filtres choisis.</div>
    <?php endif; ?>
</div>

<!-- Observations + plans d'action -->
<div class="rp-carte">
    <div class="rp-titre">
        <h2>Observations et plans d'action<small><?= count($plans) ?> plan(s) pour la période filtrée</small></h2>
    </div>
    <?php if ($plans): ?>
    <div class="rp-plans">
        <?php foreach ($plans as $pl):
            $retard = !empty($pl['echeance']) && $pl['echeance'] < $aujourdhui; ?>
            <article class="rp-plan">
                <h3><?= esc($pl['kpi']) ?></h3>
                <p class="meta"><?= esc($pl['departement']) ?></p>
                <dl>
                    <dt>Observation</dt><dd><?= nl2br(esc($pl['observation'] ?? '—')) ?></dd>
                    <dt>Action</dt><dd><?= nl2br(esc($pl['action'] ?? '—')) ?></dd>
                    <dt>Responsable</dt><dd><?= esc($pl['responsable'] ?? '—') ?></dd>
                    <dt>Échéance</dt>
                    <dd>
                        <?= !empty($pl['echeance']) ? esc(date('d/m/Y', strtotime($pl['echeance']))) : '—' ?>
                        <?php if ($retard): ?><span class="rp-badge retard">En retard</span><?php endif; ?>
                    </dd>
                </dl>
            </article>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="rp-vide">Aucun plan d'action pour cette période.</div>
    <?php endif; ?>
</div>

<script src="<?= base_url('assets/js/chart.umd.min.js') ?>"></script>
<script>
    // Filtres : actualisation automatique
    const formFiltres = document.getElementById('formFiltres');
    formFiltres.querySelectorAll('select').forEach(s => s.addEventListener('change', () => {
        // un changement de département / SQCDP / responsable remet le KPI à zéro (liste en cascade)
        if (['fDep', 'fSq', 'fUser'].includes(s.id)) document.getElementById('fKpi').value = '';
        formFiltres.submit();
    }));

    // Recherche dans le tableau
    const champ = document.getElementById('tableSearch');
    if (champ) champ.addEventListener('input', () => {
        const q = champ.value.trim().toLowerCase();
        document.querySelectorAll('#tableRapport tbody tr').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });

    // Graphique du KPI
    const donnees = <?= json_encode($graphique, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const canvas = document.getElementById('graphKpi');
    if (canvas && donnees) {
        if (typeof Chart === 'undefined') {
            canvas.parentElement.innerHTML = '<div class="rp-vide">Chart.js est introuvable : placez chart.umd.min.js dans public/assets/js/.</div>';
        } else {
            const jeux = [{
                label: donnees.titre + (donnees.unite ? ' (' + donnees.unite + ')' : ''),
                data: donnees.valeurs, borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.12)',
                fill: true, tension: .3, pointRadius: 4, pointBackgroundColor: '#2563eb', spanGaps: false
            }];
            if (donnees.objectif !== null && donnees.objectif !== undefined) {
                jeux.push({
                    label: 'Objectif', data: donnees.labels.map(() => donnees.objectif),
                    borderColor: '#dc2626', borderDash: [6, 6], pointRadius: 0, fill: false
                });
            }
            new Chart(canvas, {
                type: 'line', data: { labels: donnees.labels, datasets: jeux },
                options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                           plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
            });
        }
    }
</script>
<?= $this->endSection() ?>