<?php
// app/Controllers/Directeur/PlanAction.php

namespace App\Controllers\Directeur;

use App\Controllers\BaseController;

class PlanAction extends BaseController
{
    private const STATUTS = ['en_attente', 'en_cours', 'termine'];

    // =====================================================================
    //  AFFICHAGE : tous les plans d'action de tous les utilisateurs
    // =====================================================================
    public function index()
    {
        $plans = db_connect()->table('plan_action p')
            ->select('p.id, p.id_configuration, p.observation, p.action, p.responsable, p.echeance, p.date_kpi, p.statut,
                      n.nom AS nom_kpi, n.departement, c.id_user, u.prenom AS u_prenom, u.nom AS u_nom')
            ->join('configuration c', 'c.id = p.id_configuration')
            ->join('nom_kpi n', 'n.id = c.id_nom')
            ->join('users u', 'u.id = c.id_user', 'left')
            ->orderBy('p.echeance', 'ASC')
            ->orderBy('p.id', 'ASC')
            ->get()->getResultArray();

        foreach ($plans as &$p) {
            $p['utilisateur'] = trim(($p['u_prenom'] ?? '') . ' ' . ($p['u_nom'] ?? '')) ?: '—';
            $p['statut']      = in_array($p['statut'], self::STATUTS, true) ? $p['statut'] : 'en_attente';
            unset($p['u_prenom'], $p['u_nom']);
        }
        unset($p);

        return view('directeur/plan_action', [
            'title' => "Plans d'action",
            'plans' => $plans,
        ]);
    }

    // =====================================================================
    //  Le directeur change le statut d'un plan d'action
    // =====================================================================
    public function statut()
    {
        $id     = (int) $this->request->getPost('id');
        $statut = (string) $this->request->getPost('statut');

        if ($id <= 0 || ! in_array($statut, self::STATUTS, true)) {
            return $this->json(false, 'Requête invalide.');
        }

        $db = db_connect();
        if (! $db->table('plan_action')->where('id', $id)->countAllResults()) {
            return $this->json(false, "Plan d'action introuvable.");
        }

        $db->table('plan_action')->where('id', $id)->update(['statut' => $statut]);
        return $this->json(true, 'Statut mis à jour.');
    }

    private function json(bool $ok, string $message)
    {
        return $this->response->setJSON(['ok' => $ok, 'message' => $message, 'csrf' => csrf_hash()]);
    }
}