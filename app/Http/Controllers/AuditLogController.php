<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $auditLogsQuery = AuditLog::query()->with('user');

        if ($request->filled('user_id')) {
            $auditLogsQuery->where('user_id', $request->query('user_id'));
        }

        if ($request->filled('date_from')) {
            $auditLogsQuery->whereDate('created_at', '>=', $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $auditLogsQuery->whereDate('created_at', '<=', $request->query('date_to'));
        }

        $sortId = strtolower((string) $request->query('sort_id', ''));
        if (in_array($sortId, ['asc', 'desc'], true)) {
            $auditLogsQuery->orderBy('id', $sortId);
        } else {
            $auditLogsQuery
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        }

        $auditLogs = $auditLogsQuery->paginate(10)->withQueryString();
        $users = User::query()->orderBy('name')->get();

        return view('audit-logs.index', compact('auditLogs', 'users'));
    }
}
