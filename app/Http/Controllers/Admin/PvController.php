<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;

class PvController extends Controller
{
    /**
     * Liste des sessions accessibles, avec accès au PV de chacune.
     */
    public function index()
    {
        $sessions = ExamSession::accessibleBy(auth()->user())
            ->with(['exam', 'centre'])
            ->withCount('candidates')
            ->orderByDesc('start_date')
            ->paginate(25);

        return view('admin.pv.index', compact('sessions'));
    }
}
