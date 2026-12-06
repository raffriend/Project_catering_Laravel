<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogController extends Controller
{
    protected function ensureAuthorizedOwner(): void
    {
        if (!Auth::check() || !Auth::user()->isStrictOwner()) {
            abort(403, 'Akses ditolak. Halaman Activity Monitoring hanya dapat diakses oleh Pemilik (Owner).');
        }
    }

    public function index(Request $request)
    {
        $this->ensureAuthorizedOwner();

        $query = ActivityLog::with('user');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('role')) {
            $query->where('user_role', $request->role);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalLogs = ActivityLog::count();
        $todayLogs = ActivityLog::whereDate('created_at', Carbon::today())->count();
        $authLogs = ActivityLog::where('action', 'like', 'auth.%')->count();
        $changeLogs = ActivityLog::where(function ($q) {
            $q->where('action', 'like', 'staff.%')
                ->orWhere('action', 'like', 'order.%')
                ->orWhere('action', 'like', 'payment.%');
        })->count();

        $availableActions = ActivityLog::ACTION_LABELS;
        $availableRoles = User::ROLE_LABELS;

        return view('admin.activity-logs.index', compact(
            'logs',
            'totalLogs',
            'todayLogs',
            'authLogs',
            'changeLogs',
            'availableActions',
            'availableRoles'
        ));
    }

    public function show(ActivityLog $activityLog)
    {
        $this->ensureAuthorizedOwner();
        $activityLog->load('user');

        return view('admin.activity-logs.show', compact('activityLog'));
    }
}
