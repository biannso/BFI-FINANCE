<?php

namespace App\Http\Controllers;

use App\Models\AtkItem;
use App\Models\NeedRequest;
use App\Models\NeedRequestItem;
use App\Models\PurchaseRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const ROLE_PATHS = [
        'admin' => 'admin',
        'support_staff' => 'support',
        'operational_staff' => 'operational',
        'operation_manager' => 'manager',
        'vendor' => 'vendor',
    ];

    public function index(): RedirectResponse
    {
        if (auth()->user()->role === 'operation_manager') {
            return redirect()->route('manager.dashboard');
        }

        if (auth()->user()->role === 'support_staff') {
            return redirect()->route('dashboard.role', ['role' => 'support']);
        }

        if (auth()->user()->role === 'vendor') {
            return redirect()->route('vendor.dashboard');
        }

        if (! in_array(auth()->user()->role, ['operational_staff', 'support_staff'], true)) {
            return redirect()->route('needs.create');
        }

        return redirect()->route('dashboard.role', ['role' => 'operational']);
    }

    public function role(string $role): View|RedirectResponse
    {
        $path = array_search($role, self::ROLE_PATHS, true);
        abort_unless($path !== false, 404);
        abort_unless(auth()->user()->role === $path, 403);

        if ($path === 'operation_manager') {
            return redirect()->route('manager.dashboard');
        }

        if ($path === 'support_staff') {
            return view('support.staff-dashboard', [
                'requests' => NeedRequest::query()->with('items')->where('user_id', auth()->id())->latest()->take(6)->get(),
                'requestCount' => NeedRequest::query()->where('user_id', auth()->id())->count(),
                'pendingCount' => NeedRequest::query()->where('user_id', auth()->id())->whereIn('status', ['submitted', 'revision'])->count(),
                'itemCount' => NeedRequestItem::query()->whereHas('needRequest', fn ($query) => $query->where('user_id', auth()->id()))->sum('quantity'),
            ]);
        }

        if ($path === 'vendor') {
            return redirect()->route('vendor.dashboard');
        }

        abort_unless($path === 'operational_staff', 403);

        $requests = NeedRequest::query()
            ->with('items')
            ->where('user_id', auth()->id())
            ->latest()
            ->take(5)
            ->get();

        $branchNeeds = NeedRequest::query()->whereHas('user', fn ($query) => $query
            ->where('role', 'support_staff')
            ->where('company_name', auth()->user()->company_name));

        return view('support.dashboard', [
            'requests' => (clone $branchNeeds)->with(['user', 'items'])->latest()->take(6)->get(),
            'requestCount' => (clone $branchNeeds)->count(),
            'pendingCount' => (clone $branchNeeds)->whereIn('inspection_status', ['pending', 'needs_revision'])->where('status', 'submitted')->count(),
            'itemCount' => AtkItem::query()->where('status', 'active')->count(),
            'lowStockCount' => AtkItem::query()->where('status', 'active')->whereColumn('stock', '<=', 'minimum_stock')->count(),
            'purchaseRequestCount' => PurchaseRequest::query()->whereHas('needRequest.user', fn ($query) => $query
                ->where('role', 'support_staff')
                ->where('company_name', auth()->user()->company_name))->count(),
        ]);

        return view('dashboard', [
            'role' => $path,
            'requests' => $requests,
            'requestCount' => NeedRequest::where('user_id', auth()->id())->count(),
            'pendingCount' => NeedRequest::where('user_id', auth()->id())->where('status', 'submitted')->count(),
            'itemCount' => NeedRequestItem::whereHas('needRequest', fn ($query) => $query->where('user_id', auth()->id()))->sum('quantity'),
            'activeAtkItems' => AtkItem::query()->where('status', 'active')->count(),
            'lowStockCount' => AtkItem::query()->where('status', 'active')->whereColumn('stock', '<=', 'minimum_stock')->count(),
            'inspectionCount' => NeedRequest::query()->where('status', 'submitted')->whereHas('user', fn ($query) => $query->where('company_name', auth()->user()->company_name))->count(),
            'purchaseRequestCount' => PurchaseRequest::query()->where('submitted_by', auth()->id())->count(),
        ]);
    }

    public function needs(): View
    {
        abort_unless(auth()->user()?->role === 'support_staff', 403);

        return view('needs.create', [
            'role' => auth()->user()->role,
            'requests' => NeedRequest::with('items')->where('user_id', auth()->id())->latest()->take(5)->get(),
            'catalog' => AtkItem::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'unit']),
        ]);
    }
}
