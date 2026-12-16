<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->filled('type'), fn ($q) => $q->where('auditable_type', $request->input('type')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $types = AuditLog::query()->distinct()->orderBy('auditable_type')->pluck('auditable_type')->filter();

        return view('admin.audit.index', compact('logs', 'types'));
    }

    public function show(AuditLog $audit)
    {
        return view('admin.audit.show', compact('audit'));
    }
}
