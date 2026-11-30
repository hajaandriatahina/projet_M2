<?php
// app/Controllers/User/Profil.php

namespace App\Controllers\User;

use App\Controllers\BaseController;

class Profil extends BaseController
{
    private const BACK    = 'utilisateur/profil';
    private const DOSSIER = 'uploads/profils';          // dans public/
    private const PHOTO_MAX_KO = 2048;                   // 2 Mo
    private const PHOTO_TYPES  = ['image/jpeg', 'image/png', 'image/webp'];

    // =====================================================================
    //  AFFICHAGE
    // =====================================================================
    public function index()
    {
        $userId = (int) session()->get('id');            // toujours l'utilisateur en session
        $db     = db_connect();

        $user = $db->table('users')->where('id', $userId)->get()->getRowArray();
        if (! $user) {
            return redirect()->to(site_url('logout'));
        }
        unset($user['password']);                        // jamais envoyé à la vue

        // Départements de l'utilisateur = départements de ses KPI attribués
        $departements = array_column(
            $db->table('configuration c')
               ->select('n.departement')->distinct()
               ->join('nom_kpi n', 'n.id = c.id_nom')
               ->where('c.id_user', $userId)
               ->orderBy('n.departement')
               ->get()->getResultArray(),
            'departement'
        );

        $nbKpi = $db->table('configuration')->where('id_user', $userId)->countAllResults();

        $nbPlans = $db->table('plan_action p')
            ->join('configuration c', 'c.id = p.id_configuration')
            ->where('c.id_user', $userId)
            ->countAllResults();

        return view('user/profil', [
            'title'        => 'Mon profil',
            'user'         => $user,
            'departements' => $departements,
            'nbKpi'        => $nbKpi,
            'nbPlans'      => $nbPlans,
        ]);
    }

    // =====================================================================
    //  INFORMATIONS PERSONNELLES (poste et rôle restent gérés par l'administrateur)
    // =====================================================================
    public function informations()
    {
        $userId = (int) session()->get('id');
        $db     = db_connect();

        $nom    = trim((string) $this->request->getPost('nom'));
        $prenom = trim((string) $this->request->getPost('prenom'));
        $numero = trim((string) $this->request->getPost('numero'));
        $email  = mb_strtolower(trim((string) $this->request->getPost('email')));

        if ($nom === '' || mb_strlen($nom) > 100)       return $this->retour('error', 'Le nom est obligatoire (100 caractères maximum).');
        if ($prenom === '' || mb_strlen($prenom) > 100) return $this->retour('error', 'Le prénom est obligatoire (100 caractères maximum).');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            return $this->retour('error', "L'adresse e-mail est invalide.");
        }
        if ($numero !== '' && ! preg_match('/^[0-9+\-\s().]{1,30}$/', $numero)) {
            return $this->retour('error', 'Le numéro de téléphone est invalide.');
        }

        // e-mail déjà utilisé par un autre compte ?
        $pris = $db->table('users')->where('email', $email)->where('id !=', $userId)->countAllResults();
        if ($pris) {
            return $this->retour('error', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
        }

        $db->table('users')->where('id', $userId)->update([
            'nom'    => $nom,
            'prenom' => $prenom,
            'numero' => $numero !== '' ? $numero : null,
            'email'  => $email,
        ]);

        // le header (nom, initiales) se met à jour tout de suite
        session()->set(['nom' => $nom, 'prenom' => $prenom, 'email' => $email]);

        return $this->retour('success', 'Vos informations ont été mises à jour.');
    }

    // =====================================================================
    //  PHOTO DE PROFIL (ajout / remplacement / retrait)
    // =====================================================================
    public function photo()
    {
        $userId = (int) session()->get('id');
        $db     = db_connect();

        if (! $db->fieldExists('photo', 'users')) {
            return $this->retour('error', "La colonne « photo » n'existe pas : exécutez database/users_photo.sql.");
        }

        $ancienne = (string) ($db->table('users')->select('photo')->where('id', $userId)->get()->getRow('photo') ?? '');
        $dossier  = FCPATH . self::DOSSIER;

        // ---- Retrait ----
        if ($this->request->getPost('retirer')) {
            $this->supprimerFichier($dossier, $ancienne);
            $db->table('users')->where('id', $userId)->update(['photo' => null]);
            session()->set('photo', null);
            return $this->retour('success', 'Photo supprimée.');
        }

        // ---- Ajout / remplacement ----
        $fichier = $this->request->getFile('photo');
        if (! $fichier || $fichier->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->retour('error', 'Choisissez une image.');
        }
        if (! $fichier->isValid() || $fichier->hasMoved()) {
            return $this->retour('error', "Le téléversement a échoué. Réessayez.");
        }
        if (! in_array($fichier->getMimeType(), self::PHOTO_TYPES, true)) {
            return $this->retour('error', 'Format non accepté (JPG, PNG ou WebP uniquement).');
        }
        if ($fichier->getSize() > self::PHOTO_MAX_KO * 1024) {
            return $this->retour('error', 'Image trop lourde (2 Mo maximum).');
        }

        if (! is_dir($dossier) && ! mkdir($dossier, 0755, true) && ! is_dir($dossier)) {
            return $this->retour('error', "Impossible de créer le dossier des photos.");
        }

        $nom = $fichier->getRandomName();                 // nom aléatoire : jamais le nom envoyé par l'utilisateur
        $fichier->move($dossier, $nom);

        $db->table('users')->where('id', $userId)->update(['photo' => $nom]);
        $this->supprimerFichier($dossier, $ancienne);
        session()->set('photo', $nom);

        return $this->retour('success', 'Photo de profil mise à jour.');
    }

    // =====================================================================
    //  MOT DE PASSE
    // =====================================================================
    public function motDePasse()
    {
        $userId = (int) session()->get('id');
        $db     = db_connect();

        $actuel    = (string) $this->request->getPost('actuel');
        $nouveau   = (string) $this->request->getPost('nouveau');
        $confirmer = (string) $this->request->getPost('confirmer');

        $hash = (string) ($db->table('users')->select('password')->where('id', $userId)->get()->getRow('password') ?? '');

        if ($actuel === '' || ! password_verify($actuel, $hash)) {
            return $this->retour('error', 'Le mot de passe actuel est incorrect.');
        }
        if (mb_strlen($nouveau) < 8) {
            return $this->retour('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
        }
        if ($nouveau !== $confirmer) {
            return $this->retour('error', 'La confirmation ne correspond pas au nouveau mot de passe.');
        }
        if ($nouveau === $actuel) {
            return $this->retour('error', "Le nouveau mot de passe doit être différent de l'actuel.");
        }

        $db->table('users')->where('id', $userId)->update(['password' => password_hash($nouveau, PASSWORD_DEFAULT)]);

        return $this->retour('success', 'Mot de passe modifié.');
    }

    // =====================================================================
    //  OUTILS
    // =====================================================================
    private function supprimerFichier(string $dossier, string $nom): void
    {
        $nom = basename($nom);                            // pas de chemin : uniquement un nom de fichier
        if ($nom !== '' && is_file($dossier . DIRECTORY_SEPARATOR . $nom)) {
            @unlink($dossier . DIRECTORY_SEPARATOR . $nom);
        }
    }

    private function retour(string $type, string $message)
    {
        return redirect()->to(site_url(self::BACK))->with($type, $message);
    }
}