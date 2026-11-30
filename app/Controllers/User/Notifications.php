<?php
// app/Controllers/User/Notifications.php

namespace App\Controllers\User;

use App\Controllers\BaseController;
use App\Libraries\NotificationKpi;

class Notifications extends BaseController
{
    public function index()
    {
        $userId = (int) session()->get('id');          // toujours l'utilisateur en session
        $notifs = (new NotificationKpi())->liste($userId);

        return view('user/notifications', [
            'title'      => 'Notifications',
            'notifCount' => count($notifs),
            'notifs'     => $notifs,
        ]);
    }
}