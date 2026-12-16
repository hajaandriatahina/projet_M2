<?php

namespace App\Controllers\Directeur;

use App\Controllers\BaseController;

/**
 * app/Controllers/Directeur/Rapport.php
 * Page Rapport du directeur : données de TOUS les utilisateurs (lecture seule).
 *
 * >>> ADAPTER si besoin les noms de tables / colonnes dans les constantes ci-dessous. <<<
 */
class Rapport extends BaseController
{
    // Table des valeurs saisies et colonnes
    private const T_SAISIE   = 'saisie_kpi';       // id_configuration, valeur, date_saisie
    private const C_SAIS_DATE = 'date_saisie';
    // Table des objectifs (un objectif par configuration et par date)
    private const T_OBJECTIF = 'objectif_kpi';     // id_configuration, valeur, date_objectif
    private const C_OBJ_DATE = 'date_objectif';

    private const FREQ_BD = ['mensuel' => 'Mensuel', 'hebdomadaire' => 'Hebdo', 'journalier' => 'Journ'];
    private const MOIS_ABR = [1 => 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

    public function index()
    {
        $db = db_connect();

        // ---------- Filtres ----------
        $frequence = (string) $this->request->getGet('frequence');
        if (! isset(self::FREQ_BD[$frequence])) {
            $frequence = 'mensuel';
        }
        $annee = (int) ($this->request->getGet('annee') ?: date('Y'));
        $mois  = max(1, min(12, (int) ($this->request->getGet('mois') ?: date('n'))));
        $f = [
            'departement' => trim((string) $this->request->getGet('departement')),
            'sqcdp'       => strtoupper(trim((string) $this->request->getGet('sqcdp'))),
            'kpi'         => (int) $this->request->getGet('kpi') ?: '',
            'user'        => (int) $this->request->getGet('user') ?: '',
            'mois'        => $mois,
            'annee'       => $annee,
        ];

        // ---------- Périodes (colonnes du tableau) ----------
        [$periodes, $debut, $fin, $formatSql] = $this->periodes($frequence, $annee, $mois);

        // ---------- KPI et responsables (tous les utilisateurs) ----------
        $base = $db->table('configuration c')
            ->join('users u', 'u.id = c.id_user')
            ->join('nom_kpi k', 'k.id = c.id_nom')
            ->where('k.frequence', self::FREQ_BD[$frequence]);
        if ($f['departement'] !== '') $base->where('k.departement', $f['departement']);
        if ($f['sqcdp'] !== '')       $base->where('k.sqcdp', $f['sqcdp']);

        // Liste du filtre « Nom du KPI » (en cascade : département + SQCDP + fréquence)
        $kpis = (clone $base)->select('k.id, k.nom')->distinct()->orderBy('k.nom')->get()->getResultArray();

        if ($f['kpi'] !== '')  $base->where('k.id', $f['kpi']);
        if ($f['user'] !== '') $base->where('u.id', $f['user']);

        $configs = $base->select('c.id AS cfg, u.nom, u.prenom, u.poste_travail, k.id AS id_kpi,
                                  k.nom AS kpi, k.departement, k.sqcdp, k.unite')
            ->orderBy('k.departement')->orderBy('k.nom')->orderBy('u.nom')
            ->get()->getResultArray();
        $ids = array_column($configs, 'cfg');

        // ---------- Valeurs saisies ----------
        $valeurs = [];
        if ($ids && $db->tableExists(self::T_SAISIE)) {
            $d = self::C_SAIS_DATE;
            $rows = $db->query(
                "SELECT id_configuration AS cfg, TO_CHAR($d, ?) AS cle, AVG(valeur) AS valeur
                   FROM " . self::T_SAISIE . "
                  WHERE id_configuration IN ? AND $d BETWEEN ? AND ?
               GROUP BY 1, 2",
                [$formatSql, $ids, $debut, $fin]
            )->getResultArray();
            foreach ($rows as $r) {
                $valeurs[$r['cfg']][$r['cle']] = (float) $r['valeur'];
            }
        }

        // ---------- Objectifs (le plus récent avant la fin de période) ----------
        $objectifs = [];
        if ($ids && $db->tableExists(self::T_OBJECTIF)) {   // si la table n'existe pas, la page s'affiche sans objectif
            $od = self::C_OBJ_DATE;
            $rows = $db->table(self::T_OBJECTIF)->select("id_configuration AS cfg, valeur")
                ->whereIn('id_configuration', $ids)->where("$od <=", $fin)
                ->orderBy($od, 'DESC')->get()->getResultArray();
            foreach ($rows as $r) {
                $objectifs[$r['cfg']] ??= (float) $r['valeur'];
            }
        }

        // ---------- Lignes du tableau ----------
        $lignes = [];
        foreach ($configs as $c) {
            $lignes[] = [
                'cfg'         => $c['cfg'],
                'user'        => trim($c['prenom'] . ' ' . $c['nom']),
                'poste'       => $c['poste_travail'],
                'departement' => $c['departement'],
                'sqcdp'       => $c['sqcdp'],
                'kpi'         => $c['kpi'],
                'unite'       => $c['unite'],
                'objectif'    => $objectifs[$c['cfg']] ?? null,
                'sens'        => 'sup',   // 'sup' : valeur >= objectif | 'inf' : valeur <= objectif (ex. taux de déchets)
                'valeurs'     => $valeurs[$c['cfg']] ?? [],
            ];
        }

        // ---------- Graphique : un seul KPI ----------
        $graphique = null;
        if ($lignes) {
            $l = $lignes[0];
            $graphique = [
                'titre'      => $l['kpi'],
                'sous_titre' => $l['departement'] . ' — ' . $l['user'],
                'unite'      => $l['unite'],
                'labels'     => array_column($periodes, 'label'),
                'valeurs'    => array_map(fn($p) => $l['valeurs'][$p['cle']] ?? null, $periodes),
                'objectif'   => $l['objectif'],
            ];
        }

        // ---------- Observations + plans d'action ----------
        $plans = [];
        if ($ids) {
            $q = $db->table('plan_action p')
                ->select('p.observation, p.action, p.responsable, p.echeance, k.nom AS kpi, k.departement')
                ->join('configuration c', 'c.id = p.id_configuration')
                ->join('nom_kpi k', 'k.id = c.id_nom')
                ->whereIn('p.id_configuration', $ids)
                ->where('EXTRACT(YEAR FROM p.echeance) =', $annee, false);
            if ($frequence !== 'mensuel') {
                $q->where('EXTRACT(MONTH FROM p.echeance) =', $mois, false);
            }
            $plans = $q->orderBy('p.echeance')->get()->getResultArray();
        }

        return view('directeur/rapport', [
            'title'        => 'Rapport',
            'frequence'    => $frequence,
            'filtres'      => $f,
            'departements' => array_column($db->table('nom_kpi')->select('departement')->distinct()->orderBy('departement')->get()->getResultArray(), 'departement'),
            'kpis'         => $kpis,
            'utilisateurs' => $db->table('users')->select('id, nom, prenom')->where('role', 'Utilisateur')->orderBy('nom')->get()->getResultArray(),
            'annees'       => range((int) date('Y') - 2, (int) date('Y') + 1),
            'periodes'     => $periodes,
            'lignes'       => $lignes,
            'graphique'    => $graphique,
            'plans'        => $plans,
        ]);
    }

    /** Colonnes du tableau : [périodes, date début, date fin, format TO_CHAR PostgreSQL] */
    private function periodes(string $frequence, int $annee, int $mois): array
    {
        $aujourdhui = strtotime('today');
        $p = [];

        if ($frequence === 'mensuel') {                         // Janvier → Décembre
            for ($m = 1; $m <= 12; $m++) {
                $t = mktime(0, 0, 0, $m, 1, $annee);
                $p[] = ['cle' => date('Y-m', $t), 'label' => self::MOIS_ABR[$m], 'passe' => $t <= $aujourdhui];
            }
            return [$p, "$annee-01-01", "$annee-12-31", 'YYYY-MM'];
        }

        if ($frequence === 'hebdomadaire') {                    // semaines des 3 mois (mois choisi et 2 précédents)
            $debut = strtotime(date('Y-m-01', mktime(0, 0, 0, $mois - 2, 1, $annee)));
            $fin   = strtotime(date('Y-m-t', mktime(0, 0, 0, $mois, 1, $annee)));
            for ($t = strtotime('monday this week', $debut); $t <= $fin; $t = strtotime('+1 week', $t)) {
                $p[] = ['cle' => date('o-W', $t), 'label' => 'S' . date('W', $t), 'passe' => $t <= $aujourdhui];
            }
            return [$p, date('Y-m-d', $debut), date('Y-m-d', $fin), 'IYYY-IW'];
        }

        $nb = (int) date('t', mktime(0, 0, 0, $mois, 1, $annee));   // journalier : 1 → dernier jour du mois
        for ($j = 1; $j <= $nb; $j++) {
            $t = mktime(0, 0, 0, $mois, $j, $annee);
            $p[] = ['cle' => date('d', $t), 'label' => (string) $j, 'passe' => $t <= $aujourdhui];
        }
        return [$p, sprintf('%04d-%02d-01', $annee, $mois), sprintf('%04d-%02d-%02d', $annee, $mois, $nb), 'DD'];
    }
}