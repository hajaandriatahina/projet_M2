<?php
// app/Controllers/Directeur/Notifications.php

namespace App\Controllers\Directeur;

use App\Controllers\BaseController;
use App\Libraries\NotificationDirecteur;

class Notifications extends BaseController
{
    // =====================================================================
    //  AFFICHAGE
    // =====================================================================
    public function index()
    {
        $directeurId = (int) session()->get('id');            // toujours le directeur en session
        $notifs      = (new NotificationDirecteur())->liste($directeurId);

        return view('directeur/notifications', [
            'title'  => 'Notifications',
            'notifs' => $notifs,
        ]);
    }

    // =====================================================================
    //  « Voir » : la notification est marquée comme vue -> elle n'apparaîtra plus
    // =====================================================================
    public function voir()
    {
        $p = $this->params();
        if (! $p) return $this->json(false, 'Requête invalide.');

        $this->marquer($p, (int) session()->get('id'), false);
        return $this->json(true, 'ok');
    }

    // =====================================================================
    //  Envoi automatique de l'e-mail au responsable du KPI
    // =====================================================================
    public function email()
    {
        $p = $this->params();
        if (! $p) return $this->json(false, 'Requête invalide.');

        $db          = db_connect();
        $directeurId = (int) session()->get('id');

        // KPI + utilisateur responsable (jamais d'adresse envoyée par le navigateur)
        $row = $db->table('configuration c')
            ->select('c.id_user, n.nom, u.email, u.prenom, u.nom AS u_nom')
            ->join('nom_kpi n', 'n.id = c.id_nom')
            ->join('users u', 'u.id = c.id_user', 'left')
            ->where('c.id', $p['id_configuration'])
            ->get()->getRowArray();

        if (! $row || empty($row['id_user'])) {
            return $this->json(false, "Aucun responsable n'est rattaché à ce KPI.");
        }
        if (! filter_var((string) $row['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->json(false, "Ce responsable n'a pas d'adresse e-mail valide.");
        }

        // L'alerte doit être réelle : valeur absente (non renseigné) ou présente (hors objectif)
        $existe = $db->table('saisie_kpi')
            ->where('id_configuration', $p['id_configuration'])
            ->where('type', 'valeur')
            ->where('date_saisie', $p['date'])
            ->countAllResults();
        if ($p['type'] === NotificationDirecteur::T_NON && $existe) {
            return $this->json(false, 'Une valeur a été saisie entre-temps pour cette date.');
        }
        if ($p['type'] === NotificationDirecteur::T_HORS && ! $existe) {
            return $this->json(false, 'Aucune valeur trouvée pour cette date.');
        }

        // Déjà envoyé ?
        $deja = $db->table('notification_directeur')
            ->select('email_envoye_le')
            ->where('type', $p['type'])
            ->where('id_configuration', $p['id_configuration'])
            ->where('date_kpi', $p['date'])
            ->where('id_directeur', $directeurId)
            ->get()->getRowArray();
        if (! empty($deja['email_envoye_le'])) {
            return $this->json(false, 'E-mail déjà envoyé le ' . date('d/m/Y à H:i', strtotime($deja['email_envoye_le'])) . '.');
        }

        // Message EXACT, sans aucune modification
        $message = NotificationDirecteur::messageEmail($p['type'], (string) $row['nom'], $p['date']);

        try {
            $cfg   = config('Email');
            $email = service('email');
            $email->setMailType('text');
            $email->setFrom($cfg->fromEmail ?: 'noreply@socolait.local', $cfg->fromName ?: 'Socolait KPI');
            $email->setTo($row['email']);

            // la réponse de l'utilisateur arrive directement chez le directeur
            $dir = $db->table('users')->select('email')->where('id', $directeurId)->get()->getRow('email');
            if ($dir && filter_var($dir, FILTER_VALIDATE_EMAIL)) {
                $email->setReplyTo($dir);
            }

            $email->setSubject('Socolait KPI — Question du directeur');
            $email->setMessage($message);

            if (! $email->send(false)) {
                log_message('error', 'Notifications directeur : e-mail non envoyé — ' . $email->printDebugger(['headers']));
                return $this->json(false, "L'e-mail n'a pas pu être envoyé. Vérifiez la configuration du serveur de messagerie.");
            }
        } catch (\Throwable $e) {
            log_message('error', 'Notifications directeur : ' . $e->getMessage());
            return $this->json(false, "L'e-mail n'a pas pu être envoyé. Vérifiez la configuration du serveur de messagerie.");
        }

        $this->marquer($p, $directeurId, true);
        return $this->json(true, 'E-mail envoyé à ' . trim($row['prenom'] . ' ' . $row['u_nom']) . '.');
    }

    // =====================================================================
    //  OUTILS
    // =====================================================================

    /** Paramètres : type, id_configuration, date (Y-m-d) — null si invalides */
    private function params(): ?array
    {
        $type = (string) $this->request->getPost('type');
        $id   = (int) $this->request->getPost('id_configuration');
        $date = (string) $this->request->getPost('date');

        if (! in_array($type, [NotificationDirecteur::T_HORS, NotificationDirecteur::T_NON], true)) return null;
        if ($id <= 0 || ! $this->dateValide($date)) return null;

        $existe = db_connect()->table('configuration')->where('id', $id)->countAllResults();
        return $existe ? ['type' => $type, 'id_configuration' => $id, 'date' => $date] : null;
    }

    /** Enregistre la notification comme vue (et, si besoin, la date d'envoi de l'e-mail) */
    private function marquer(array $p, int $directeurId, bool $emailEnvoye): void
    {
        $sql = 'INSERT INTO notification_directeur (type, id_configuration, date_kpi, id_directeur, email_envoye_le)
                VALUES (?, ?, ?, ?, ' . ($emailEnvoye ? 'now()' : 'NULL') . ')
                ON CONFLICT (type, id_configuration, date_kpi, id_directeur) DO '
             . ($emailEnvoye ? 'UPDATE SET email_envoye_le = now()' : 'NOTHING');

        db_connect()->query($sql, [$p['type'], $p['id_configuration'], $p['date'], $directeurId]);
    }

    private function json(bool $ok, string $message)
    {
        return $this->response->setJSON(['ok' => $ok, 'message' => $message, 'csrf' => csrf_hash()]);
    }

    private function dateValide(string $d): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) return false;
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}