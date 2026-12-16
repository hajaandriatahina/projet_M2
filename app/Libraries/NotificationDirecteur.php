<?php
// app/Libraries/NotificationDirecteur.php
//
// Notifications du DIRECTEUR, calculées automatiquement (rien à alimenter) :
//   1. hors_objectif : la valeur saisie par un utilisateur n'atteint pas l'objectif ;
//   2. non_renseigne : un KPI (journalier, hebdomadaire ou mensuel) n'a pas été saisi à la date prévue.
// Une notification que le directeur a cliquée (« Voir ») est enregistrée dans notification_directeur
// et n'apparaît plus dans sa liste.

namespace App\Libraries;

class NotificationDirecteur
{
    public const T_HORS = 'hors_objectif';
    public const T_NON  = 'non_renseigne';

    /** hors_objectif : période regardée selon la fréquence du KPI (en mois) */
    private const FENETRE_HORS = ['journalier' => 3, 'hebdomadaire' => 6, 'mensuel' => 12];

    /** non_renseigne : combien de périodes passées on vérifie */
    private const NON_JOURS    = 7;    // journalier : les 7 derniers jours
    private const NON_SEMAINES = 4;    // hebdomadaire : les 4 dernières semaines
    private const NON_MOIS     = 3;    // mensuel : les 3 derniers mois

    private const LIB_FREQ = ['journalier' => 'Journalier', 'hebdomadaire' => 'Hebdomadaire', 'mensuel' => 'Mensuel'];

    public function compter(int $directeurId): int
    {
        return count($this->liste($directeurId));
    }

    /** @return array<int, array<string, mixed>> notifications non vues, les plus récentes d'abord */
    public function liste(int $directeurId): array
    {
        $tout = array_merge($this->horsObjectif($directeurId), $this->nonRenseignes($directeurId));
        usort($tout, static fn ($a, $b) => [$b['date'], $a['type'], $a['nom']] <=> [$a['date'], $b['type'], $b['nom']]);
        return $tout;
    }

    /** Texte EXACT des e-mails automatiques */
    public static function messageEmail(string $type, string $nomKpi, string $dateYmd): string
    {
        $date = date('d/m/Y', strtotime($dateYmd));
        return $type === self::T_HORS
            ? "Quel est la cause de diminution du KPI du {$nomKpi} dans la période du {$date} ?"
            : "Quelle est la raison pour laquelle votre KPI n’a pas été renseigné à la date du {$date} ?";
    }

    // =====================================================================
    //  1. Valeur sous / au-dessus de l'objectif
    // =====================================================================
    private function horsObjectif(int $directeurId): array
    {
        $db   = db_connect();
        $sens = $db->fieldExists('sens', 'nom_kpi') ? 'n.sens' : "'max'";
        $dep  = static fn (string $f) => date('Y-m-d', strtotime('-' . self::FENETRE_HORS[$f] . ' month'));

        $sql = "SELECT s.id_configuration, s.date_saisie, s.valeur, c.id_user,
                       n.nom, n.departement, n.unite, n.frequence, {$sens} AS sens,
                       u.nom AS u_nom, u.prenom AS u_prenom, u.email AS u_email,
                       COALESCE(
                         (SELECT o.valeur FROM saisie_kpi o
                           WHERE o.id_configuration = s.id_configuration AND o.type = 'objectif'
                             AND o.date_saisie <= s.date_saisie
                           ORDER BY o.date_saisie DESC LIMIT 1),
                         (SELECT o.valeur FROM saisie_kpi o
                           WHERE o.id_configuration = s.id_configuration AND o.type = 'objectif'
                             AND o.date_saisie > s.date_saisie
                           ORDER BY o.date_saisie ASC LIMIT 1)
                       ) AS objectif
                FROM saisie_kpi s
                JOIN configuration c ON c.id = s.id_configuration
                JOIN nom_kpi n       ON n.id = c.id_nom
                LEFT JOIN users u    ON u.id = c.id_user
                WHERE s.type = 'valeur'
                  AND s.date_saisie >= CASE
                        WHEN LOWER(n.frequence) LIKE 'mens%'  THEN CAST(? AS date)
                        WHEN LOWER(n.frequence) LIKE 'hebdo%' THEN CAST(? AS date)
                        ELSE CAST(? AS date) END
                  AND NOT EXISTS (SELECT 1 FROM notification_directeur nd
                                   WHERE nd.type = 'hors_objectif'
                                     AND nd.id_configuration = s.id_configuration
                                     AND nd.date_kpi = s.date_saisie
                                     AND nd.id_directeur = ?)
                ORDER BY s.date_saisie DESC, n.nom ASC";

        $rows = $db->query($sql, [$dep('mensuel'), $dep('hebdomadaire'), $dep('journalier'), $directeurId])->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            if ($r['objectif'] === null) continue;                 // pas d'objectif -> rien à comparer

            $v   = (float) $r['valeur'];
            $o   = (float) $r['objectif'];
            $min = strtolower(trim((string) $r['sens'])) === 'min';
            if (! ($min ? $v > $o : $v < $o)) continue;

            $out[] = $this->item(self::T_HORS, $r, $r['date_saisie'], [
                'valeur'      => $v,
                'objectif'    => $o,
                'comparaison' => $min ? 'supérieur' : 'inférieur',
            ]);
        }
        return $out;
    }

    // =====================================================================
    //  2. KPI non renseigné à la date prévue (journalier, hebdomadaire, mensuel)
    // =====================================================================
    private function nonRenseignes(int $directeurId): array
    {
        $db = db_connect();

        // Si configuration a une date de création, on ne réclame pas les périodes d'avant l'attribution du KPI
        $cree = $db->fieldExists('date_creation', 'configuration') ? 'c.date_creation' : 'CAST(NULL AS date)';

        $debutJour    = date('Y-m-d', strtotime('-' . self::NON_JOURS . ' day'));
        $debutSemaine = date('Y-m-d', strtotime('-' . (self::NON_SEMAINES * 7) . ' day'));
        $debutMois    = date('Y-m-d', strtotime('-' . self::NON_MOIS . ' month'));

        // Dates attendues générées par fréquence, uniquement des périodes TERMINÉES :
        //   journalier -> chaque jour jusqu'à hier ; hebdomadaire -> lundi de chaque semaine terminée ;
        //   mensuel -> 1er de chaque mois terminé.
        $sql = "WITH cfg AS (
                    SELECT c.id AS id_configuration, c.id_user, n.nom, n.departement, n.unite,
                           {$cree} AS cree_le,
                           CASE WHEN LOWER(n.frequence) LIKE 'mens%'  THEN 'mensuel'
                                WHEN LOWER(n.frequence) LIKE 'hebdo%' THEN 'hebdomadaire'
                                ELSE 'journalier' END AS freq
                    FROM configuration c
                    JOIN nom_kpi n ON n.id = c.id_nom
                ), attendues AS (
                    SELECT cfg.*, CAST(g AS date) AS date_attendue
                      FROM cfg CROSS JOIN LATERAL generate_series(
                           CAST(? AS timestamp), CAST(current_date - 1 AS timestamp), interval '1 day') AS g
                     WHERE cfg.freq = 'journalier'
                    UNION ALL
                    SELECT cfg.*, CAST(g AS date)
                      FROM cfg CROSS JOIN LATERAL generate_series(
                           date_trunc('week', CAST(? AS timestamp)), CAST(current_date - 7 AS timestamp), interval '7 day') AS g
                     WHERE cfg.freq = 'hebdomadaire'
                    UNION ALL
                    SELECT cfg.*, CAST(g AS date)
                      FROM cfg CROSS JOIN LATERAL generate_series(
                           date_trunc('month', CAST(? AS timestamp)), date_trunc('month', current_date - interval '1 month'), interval '1 month') AS g
                     WHERE cfg.freq = 'mensuel'
                )
                SELECT a.id_configuration, a.id_user, a.nom, a.departement, a.unite, a.freq, a.date_attendue,
                       u.nom AS u_nom, u.prenom AS u_prenom, u.email AS u_email
                FROM attendues a
                LEFT JOIN users u ON u.id = a.id_user
                WHERE (a.cree_le IS NULL OR a.date_attendue >= CAST(a.cree_le AS date))
                  AND NOT EXISTS (SELECT 1 FROM saisie_kpi s
                                   WHERE s.id_configuration = a.id_configuration
                                     AND s.type = 'valeur'
                                     AND s.date_saisie = a.date_attendue)
                  AND NOT EXISTS (SELECT 1 FROM notification_directeur nd
                                   WHERE nd.type = 'non_renseigne'
                                     AND nd.id_configuration = a.id_configuration
                                     AND nd.date_kpi = a.date_attendue
                                     AND nd.id_directeur = ?)
                ORDER BY a.date_attendue DESC, a.nom ASC";

        $rows = $db->query($sql, [$debutJour, $debutSemaine, $debutMois, $directeurId])->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $r['frequence'] = $r['freq'];
            $out[] = $this->item(self::T_NON, $r, $r['date_attendue'], []);
        }
        return $out;
    }

    // =====================================================================
    //  Format commun d'une notification (envoyé à la vue)
    // =====================================================================
    private function item(string $type, array $r, string $dateYmd, array $extra): array
    {
        $f    = $this->freq((string) $r['frequence']);
        $resp = trim(($r['u_prenom'] ?? '') . ' ' . ($r['u_nom'] ?? ''));

        return array_merge([
            'key'              => $type . '|' . $r['id_configuration'] . '|' . $dateYmd,
            'type'             => $type,
            'id_configuration' => (int) $r['id_configuration'],
            'date'             => $dateYmd,
            'date_fr'          => date('d/m/Y', strtotime($dateYmd)),
            'nom'              => $r['nom'],
            'departement'      => $r['departement'],
            'unite'            => $r['unite'],
            'frequence'        => self::LIB_FREQ[$f],
            'id_user'          => $r['id_user'] !== null ? (int) $r['id_user'] : null,
            'responsable'      => $resp !== '' ? $resp : '—',
            'email'            => (string) ($r['u_email'] ?? ''),
            'mail'             => self::messageEmail($type, (string) $r['nom'], $dateYmd),
        ], $extra);
    }

    private function freq(string $frequence): string
    {
        $f = mb_strtolower(trim($frequence));
        if (str_starts_with($f, 'hebdo')) return 'hebdomadaire';
        if (str_starts_with($f, 'mens'))  return 'mensuel';
        return 'journalier';
    }
}