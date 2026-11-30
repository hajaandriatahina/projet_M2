<?php
// app/Libraries/NotificationKpi.php
//
// Notifications KPI calculées automatiquement (aucune table à alimenter) :
// une notification existe tant que  [valeur saisie hors objectif]  ET  [aucun plan d'action pour ce KPI à cette date].
// -> elle disparaît toute seule quand un plan d'action est créé depuis « Résoudre ce problème »,
//    ou si la valeur ne dépasse plus l'objectif.

namespace App\Libraries;

class NotificationKpi
{
    /** Période regardée selon la fréquence du KPI (en mois) : un KPI mensuel garde toute l'année */
    private const FENETRE_MOIS = ['journalier' => 3, 'hebdomadaire' => 6, 'mensuel' => 12];

    private const MOIS_L = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

    public function compter(int $userId): int
    {
        return count($this->liste($userId));
    }

    /** Directeur : nombre de notifications de TOUS les utilisateurs */
    public function compterTous(): int
    {
        return count($this->liste(null));
    }

    /**
     * @return array<int, array<string, mixed>> notifications, les plus récentes d'abord
     */
    public function liste(?int $userId): array   // null = tous les utilisateurs (directeur)
    {
        $db = db_connect();

        // « sens » : 'min' = plus bas est mieux (notification si la valeur est SUPÉRIEURE à l'objectif).
        // Sans colonne sens dans nom_kpi, tous les KPI sont considérés « plus haut est mieux ».
        $sens = $db->fieldExists('sens', 'nom_kpi') ? 'n.sens' : "'max'";

        // Utilisateur : seulement ses KPI ; directeur ($userId = null) : tous les KPI
        $filtreUser = $userId !== null ? 'AND c.id_user = ?' : '';
        $params     = $userId !== null ? [$userId] : [];

        $depuis = static fn (string $f) => date('Y-m-d', strtotime('-' . self::FENETRE_MOIS[$f] . ' month'));

        // Objectif applicable = celui de la période (ou le dernier saisi avant) ;
        // s'il n'y en a aucun avant cette date, le premier objectif saisi après.
        $sql = "SELECT s.id_configuration, s.date_saisie, s.valeur,
                       n.nom, n.departement, n.unite, n.frequence, {$sens} AS sens,
                       COALESCE(
                         (SELECT o.valeur FROM saisie_kpi o
                           WHERE o.id_configuration = s.id_configuration
                             AND o.type = 'objectif'
                             AND o.date_saisie <= s.date_saisie
                           ORDER BY o.date_saisie DESC LIMIT 1),
                         (SELECT o.valeur FROM saisie_kpi o
                           WHERE o.id_configuration = s.id_configuration
                             AND o.type = 'objectif'
                             AND o.date_saisie > s.date_saisie
                           ORDER BY o.date_saisie ASC LIMIT 1)
                       ) AS objectif
                FROM saisie_kpi s
                JOIN configuration c ON c.id = s.id_configuration
                JOIN nom_kpi n       ON n.id = c.id_nom
                WHERE s.type = 'valeur'
                  {$filtreUser}
                  AND s.date_saisie >= CASE
                        WHEN LOWER(n.frequence) LIKE 'mens%'  THEN CAST(? AS date)
                        WHEN LOWER(n.frequence) LIKE 'hebdo%' THEN CAST(? AS date)
                        ELSE CAST(? AS date) END
                  AND NOT EXISTS (SELECT 1 FROM plan_action p
                                   WHERE p.id_configuration = s.id_configuration
                                     AND p.date_kpi = s.date_saisie)
                ORDER BY s.date_saisie DESC, n.nom ASC";

        $rows = $db->query($sql, array_merge($params, [
            $depuis('mensuel'),
            $depuis('hebdomadaire'),
            $depuis('journalier'),
        ]))->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            if ($r['objectif'] === null) continue;            // aucun objectif saisi pour ce KPI -> rien à comparer

            $v   = (float) $r['valeur'];
            $o   = (float) $r['objectif'];
            $min = strtolower(trim((string) $r['sens'])) === 'min';

            $probleme = $min ? $v > $o : $v < $o;
            if (! $probleme) continue;

            $ts = strtotime($r['date_saisie']);
            $out[] = [
                'id_configuration' => (int) $r['id_configuration'],
                'date'             => $r['date_saisie'],          // Y-m-d (envoyée au Plan d'action)
                'nom'              => $r['nom'],
                'departement'      => $r['departement'],
                'unite'            => $r['unite'],
                'valeur'           => $v,
                'objectif'         => $o,
                'comparaison'      => $min ? 'supérieur' : 'inférieur',
                'periode'          => $this->libellePeriode((string) $r['frequence'], $ts),
            ];
        }
        return $out;
    }

    private function libellePeriode(string $frequence, int $ts): string
    {
        $f = mb_strtolower(trim($frequence));
        if (str_starts_with($f, 'hebdo')) return 'Hebdomadaire · S' . date('W', $ts);
        if (str_starts_with($f, 'mens'))  return 'Mensuel · ' . self::MOIS_L[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
        return 'Journalier';
    }
}