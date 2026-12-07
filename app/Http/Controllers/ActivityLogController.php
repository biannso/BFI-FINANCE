<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(in_array(auth()->user()?->role, ['operational_staff', 'operation_manager'], true), 403);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['all', 'support_staff', 'operational_staff', 'operation_manager', 'vendor'])],
            'period' => ['nullable', 'date_format:Y-m'],
        ]);
        $search = trim($filters['search'] ?? '');
        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->whereHas('user', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('user_name', 'like', '%'.$search.'%')
                ->orWhere('action', 'like', '%'.$search.'%')
                ->orWhere('entity_type', 'like', '%'.$search.'%')))
            ->when(($filters['role'] ?? 'all') !== 'all', fn (Builder $query) => $query->where('user_role', $filters['role']))
            ->when(isset($filters['period']), fn (Builder $query) => $query->whereYear('created_at', substr($filters['period'], 0, 4))->whereMonth('created_at', substr($filters['period'], 5, 2)))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('activity.index', [
            'logs' => $logs,
            'filters' => ['search' => $search, 'role' => $filters['role'] ?? 'all', 'period' => $filters['period'] ?? ''],
        ]);
    }
}
