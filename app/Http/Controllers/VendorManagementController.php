<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeOperationalStaff();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive', 'pending'])],
        ]);
        $filters = ['search' => trim($filters['search'] ?? ''), 'status' => $filters['status'] ?? 'all'];
        $vendors = Vendor::query()
            ->with('user:id,name,email,status')
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('vendor_code', 'like', '%'.$filters['search'].'%')
                ->orWhere('name', 'like', '%'.$filters['search'].'%')
                ->orWhere('email', 'like', '%'.$filters['search'].'%')
                ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', '%'.$filters['search'].'%'))))
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('support.vendors.index', compact('vendors', 'filters'));
    }

    public function create(): View
    {
        $this->authorizeOperationalStaff();

        return view('support.vendors.form', ['vendor' => new Vendor]);
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $this->validatedData($request);
        $vendor = DB::transaction(function () use ($data, $activityLogger): Vendor {
            $vendor = Vendor::create([
                ...$data,
                'vendor_code' => 'TMP-'.Str::upper(Str::random(10)),
                'status' => 'active',
            ]);
            $vendor->update(['vendor_code' => 'VEN-'.str_pad((string) $vendor->id, 5, '0', STR_PAD_LEFT)]);
            $activityLogger->record(auth()->user(), 'vendor_created', $vendor);

            return $vendor;
        });

        return redirect()->route('support.vendors.index')->with('status', "Data vendor {$vendor->name} berhasil ditambahkan.");
    }

    public function edit(Vendor $vendor): View
    {
        $this->authorizeOperationalStaff();

        return view('support.vendors.form', compact('vendor'));
    }

    public function update(Request $request, Vendor $vendor, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $this->validatedData($request);
        DB::transaction(function () use ($vendor, $data, $activityLogger): void {
            $before = $vendor->only(['name', 'contact_person', 'email', 'phone', 'address', 'status']);
            $vendor->fill($data)->save();
            $changes = [];
            foreach ($before as $key => $value) {
                if ($value !== $vendor->getAttribute($key)) {
                    $changes[$key] = ['before' => $value, 'after' => $vendor->getAttribute($key)];
                }
            }
            if ($changes !== []) {
                $activityLogger->record(auth()->user(), 'vendor_updated', $vendor, $changes);
            }
        });

        return redirect()->route('support.vendors.index')->with('status', 'Data vendor berhasil diperbarui.');
    }

    public function toggleStatus(Vendor $vendor, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        abort_unless(in_array($vendor->status, ['active', 'inactive'], true), 409, 'Hanya vendor aktif atau tidak aktif yang dapat diubah statusnya.');
        DB::transaction(function () use ($vendor, $activityLogger): void {
            $lockedVendor = Vendor::query()->lockForUpdate()->with('user')->findOrFail($vendor->id);
            abort_unless(in_array($lockedVendor->status, ['active', 'inactive'], true), 409);
            $newStatus = $lockedVendor->status === 'active' ? 'inactive' : 'active';
            $oldStatus = $lockedVendor->status;
            $lockedVendor->update(['status' => $newStatus]);
            $lockedVendor->user?->update(['status' => $newStatus]);
            $activityLogger->record(auth()->user(), 'vendor_status_changed', $lockedVendor, ['before' => $oldStatus, 'after' => $newStatus]);
        });

        return redirect()->route('support.vendors.index')->with('status', 'Status vendor dan akun login berhasil diperbarui.');
    }

    private function authorizeOperationalStaff(): void
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
    }

    /** @return array{name: string, contact_person: ?string, email: ?string, phone: ?string, address: ?string} */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
