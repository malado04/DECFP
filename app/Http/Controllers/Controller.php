<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Vérifie que l'utilisateur connecté a accès au centre donné (403 sinon).
     */
    protected function authorizeCentre($centreId): void
    {
        $this->authorize('access-centre', $centreId);
    }
}
