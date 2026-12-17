<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vendor;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class VendorManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeOperationalStaff();
        $validatedFilters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive', 'pending'])],
        ]);
        $filters = ['search' => trim($validatedFilters['search'] ?? ''), 'status' => $validatedFilters['status'] ?? 'all'];
        $vendors = Vendor::query()
            ->with(['user' => fn (BelongsTo $query) => $query->select('id', 'name', 'username', 'email', 'status')])
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('vendor_code', 'like', '%'.$filters['search'].'%')
                ->orWhere('name', 'like', '%'.$filters['search'].'%')
                ->orWhere('email', 'like', '%'.$filters['search'].'%')
                ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', '%'.$filters['search'].'%')
                    ->orWhere('username', 'like', '%'.$filters['search'].'%'))))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('support.vendors.index', compact('vendors', 'filters'));
    }

    public function create(): View
    {
        $this->authorizeOperationalStaff();

        return view('support.vendors.form', ['vendor' => new Vendor, 'hasLoginAccount' => false]);
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $this->validatedData($request, null, true);
        $vendor = DB::transaction(function () use ($data, $activityLogger): Vendor {
            $user = User::create([
                'name' => trim($data['contact_person'] ?: $data['name']),
                'company_name' => trim($data['name']),
                'username' => Str::lower(trim($data['username'])),
                'email' => Str::lower(trim($data['email'])),
                'password' => $data['password'],
                'role' => 'vendor',
                'status' => 'active',
                'password_reset_required' => true,
            ]);
            $vendor = Vendor::create([
                'vendor_code' => 'TMP-'.Str::upper(Str::random(10)),
                'user_id' => $user->id,
                'name' => trim($data['name']),
                'contact_person' => $data['contact_person'] ? trim($data['contact_person']) : null,
                'email' => Str::lower(trim($data['email'])),
                'phone' => $data['phone'] ? trim($data['phone']) : null,
                'address' => $data['address'] ? trim($data['address']) : null,
                'status' => 'active',
            ]);
            $vendor->update(['vendor_code' => 'VEN-'.str_pad((string) $vendor->id, 5, '0', STR_PAD_LEFT)]);
            $activityLogger->record(auth()->user(), 'vendor_created', $vendor, ['login_account_created' => true]);

            return $vendor;
        });

        return redirect()->route('support.vendors.password.show', $vendor)
            ->with('temporaryVendorId', $vendor->getKey())
            ->with('temporaryPassword', Crypt::encryptString($data['password']))
            ->with('credentialAction', 'created');
    }

    public function edit(Vendor $vendor): View
    {
        $this->authorizeOperationalStaff();
        $vendor->load('user');

        return view('support.vendors.form', ['vendor' => $vendor, 'hasLoginAccount' => $vendor->user !== null]);
    }

    public function update(Request $request, Vendor $vendor, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $this->validatedData($request, $vendor, false);
        $temporaryPassword = $data['password'] ?? null;
        $updatedVendor = DB::transaction(function () use ($vendor, $data, $activityLogger): Vendor {
            $lockedVendor = Vendor::query()->lockForUpdate()->with('user')->findOrFail($vendor->getKey());
            $before = $lockedVendor->only(['name', 'contact_person', 'email', 'phone', 'address']);
            $lockedVendor->fill([
                'name' => trim($data['name']),
                'contact_person' => $data['contact_person'] ? trim($data['contact_person']) : null,
                'email' => Str::lower(trim($data['email'])),
                'phone' => $data['phone'] ? trim($data['phone']) : null,
                'address' => $data['address'] ? trim($data['address']) : null,
            ])->save();

            $accountCreated = false;
            if ($lockedVendor->user) {
                $lockedVendor->user->update([
                    'name' => trim($data['contact_person'] ?: $data['name']),
                    'company_name' => trim($data['name']),
                    'email' => Str::lower(trim($data['email'])),
                    'username' => Str::lower(trim($data['username'])),
                ]);
            } elseif (isset($data['password'])) {
                $user = User::create([
                    'name' => trim($data['contact_person'] ?: $data['name']),
                    'company_name' => trim($data['name']),
                    'username' => Str::lower(trim($data['username'])),
                    'email' => Str::lower(trim($data['email'])),
                    'password' => $data['password'],
                    'role' => 'vendor',
                    'status' => $lockedVendor->status,
                    'password_reset_required' => true,
                ]);
                $lockedVendor->update(['user_id' => $user->id]);
                $accountCreated = true;
            }

            $changes = [];
            foreach ($before as $key => $value) {
                if ($value !== $lockedVendor->getAttribute($key)) {
                    $changes[$key] = ['before' => $value, 'after' => $lockedVendor->getAttribute($key)];
                }
            }
            if ($changes !== [] || $accountCreated) {
                $activityLogger->record(auth()->user(), $accountCreated ? 'vendor_account_created' : 'vendor_updated', $lockedVendor, [...$changes, 'login_account_created' => $accountCreated]);
            }

            return $lockedVendor;
        });

        if (is_string($temporaryPassword)) {
            return redirect()->route('support.vendors.password.show', $updatedVendor)
                ->with('temporaryVendorId', $updatedVendor->getKey())
                ->with('temporaryPassword', Crypt::encryptString($temporaryPassword))
                ->with('credentialAction', 'created');
        }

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
            if ($lockedVendor->user) {
                $lockedVendor->user->forceFill([
                    'status' => $newStatus,
                    ...($newStatus === 'inactive' ? ['remember_token' => Str::random(60)] : []),
                ])->save();
            }
            if ($newStatus === 'inactive' && $lockedVendor->user) {
                $this->revokeSessions($lockedVendor->user);
            }
            $activityLogger->record(auth()->user(), 'vendor_status_changed', $lockedVendor, ['before' => $oldStatus, 'after' => $newStatus]);
        });

        return redirect()->route('support.vendors.index')->with('status', 'Status vendor dan akun login berhasil diperbarui.');
    }

    public function resetPassword(Vendor $vendor, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        abort_unless($vendor->status === 'active' && $vendor->user?->status === 'active', 409, 'Vendor harus aktif dan memiliki akun login untuk mereset kata sandi.');
        $temporaryPassword = 'Vnd-'.Str::random(14).'9A';

        DB::transaction(function () use ($vendor, $temporaryPassword, $activityLogger): void {
            $lockedVendor = Vendor::query()->lockForUpdate()->with('user')->findOrFail($vendor->getKey());
            abort_unless($lockedVendor->status === 'active' && $lockedVendor->user?->role === 'vendor', 409);
            $lockedVendor->user->forceFill([
                'password' => $temporaryPassword,
                'password_reset_required' => true,
                'remember_token' => Str::random(60),
            ])->save();
            $this->revokeSessions($lockedVendor->user);
            $activityLogger->record(auth()->user(), 'vendor_password_reset', $lockedVendor, ['password_reset_required' => true]);
        });

        return redirect()->route('support.vendors.password.show', $vendor)
            ->with('temporaryVendorId', $vendor->getKey())
            ->with('temporaryPassword', Crypt::encryptString($temporaryPassword))
            ->with('credentialAction', 'reset');
    }

    public function showTemporaryPassword(Vendor $vendor): View
    {
        $this->authorizeOperationalStaff();
        abort_unless(session('temporaryVendorId') === $vendor->getKey() && is_string(session('temporaryPassword')), 404);
        $vendor->load('user');

        return view('support.vendors.temporary-password', [
            'vendor' => $vendor,
            'temporaryPassword' => Crypt::decryptString(session('temporaryPassword')),
            'credentialAction' => session('credentialAction'),
        ]);
    }

    public function delete(Vendor $vendor, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $result = DB::transaction(function () use ($vendor, $activityLogger): string {
            $lockedVendor = Vendor::query()->lockForUpdate()->with('user')->findOrFail($vendor->getKey());
            $openOrdersExist = $lockedVendor->purchaseRequests()->whereNotIn('status', ['rejected', 'completed'])->exists();
            if ($openOrdersExist) {
                return 'open_orders';
            }

            foreach ($lockedVendor->purchaseRequests as $purchaseRequest) {
                $purchaseRequest->update([
                    'vendor_name' => $purchaseRequest->vendor_name ?? $lockedVendor->name,
                    'vendor_code' => $purchaseRequest->vendor_code ?? $lockedVendor->vendor_code,
                    'vendor_id' => null,
                ]);
            }

            if ($lockedVendor->user) {
                $vendorUser = $lockedVendor->user;
                $vendorUser->forceFill(['status' => 'inactive', 'remember_token' => Str::random(60)])->save();
                $this->revokeSessions($vendorUser);
                if (! $vendorUser->accountActivities()->exists()) {
                    $vendorUser->delete();
                }
            }
            $vendorDetails = ['vendor_code' => $lockedVendor->vendor_code, 'vendor_name' => $lockedVendor->name];
            $lockedVendor->delete();
            $activityLogger->record(auth()->user(), 'vendor_deleted', $lockedVendor, $vendorDetails);

            return 'deleted';
        });

        if ($result === 'open_orders') {
            return back()->withErrors(['vendor' => 'Vendor masih memiliki pesanan yang belum selesai. Selesaikan atau batalkan pesanan sebelum menghapus vendor.']);
        }

        return redirect()->route('support.vendors.index')->with('status', 'Vendor berhasil dihapus permanen. Riwayat transaksi dan audit akun tetap tersimpan; akses login vendor sudah dicabut.');
    }

    private function authorizeOperationalStaff(): void
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
    }

    /** @return array{name: string, contact_person: ?string, email: string, phone: ?string, address: ?string, username?: string, password?: string, password_confirmation?: string} */
    private function validatedData(Request $request, ?Vendor $vendor, bool $creating): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => Str::lower(trim((string) $request->input('email'))),
            'username' => Str::lower(trim((string) $request->input('username'))),
        ]);
        $needsLoginAccount = $creating || $vendor?->user_id === null;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($vendor?->user_id),
                Rule::unique('vendors', 'email')->ignore($vendor?->getKey()),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:2000'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($vendor?->user_id)],
            'password' => [$needsLoginAccount ? 'required' : 'nullable', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);
    }

    private function revokeSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        }
    }
}
