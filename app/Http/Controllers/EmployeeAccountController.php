<?php

namespace App\Http\Controllers;

use App\Models\AccountActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class EmployeeAccountController extends Controller
{
    private const EMPLOYEE_ROLES = ['support_staff', 'operational_staff', 'operation_manager'];

    public function index(Request $request): View
    {
        $this->authorizeManager();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['all', ...self::EMPLOYEE_ROLES])],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive', 'pending', 'suspended'])],
        ]);
        $filters = [
            'search' => trim($filters['search'] ?? ''),
            'role' => $filters['role'] ?? 'all',
            'status' => $filters['status'] ?? 'all',
        ];

        $baseQuery = User::query()->whereIn('role', self::EMPLOYEE_ROLES);
        $employees = (clone $baseQuery)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = $filters['search'];
                $query->where(function (Builder $nestedQuery) use ($search): void {
                    $nestedQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['role'] !== 'all', fn (Builder $query) => $query->where('role', $filters['role']))
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $roleCounts = [];
        foreach (self::EMPLOYEE_ROLES as $role) {
            $roleCounts[$role] = (clone $baseQuery)->where('role', $role)->count();
        }

        return view('manager.accounts.index', [
            'employees' => $employees,
            'filters' => $filters,
            'totalAccounts' => (clone $baseQuery)->count(),
            'pendingVendorCount' => User::query()->where('role', 'vendor')->where('status', 'pending')->count(),
            'pendingVendors' => User::query()->where('role', 'vendor')->where('status', 'pending')->count(),
            'roleCounts' => $roleCounts,
            'activities' => AccountActivity::with(['manager', 'targetUser'])->latest()->limit(8)->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorizeManager();

        return view('manager.accounts.create', ['roles' => self::EMPLOYEE_ROLES]);
    }

    public function vendorVerifications(): View
    {
        $this->authorizeManager();
        $vendors = User::query()->where('role', 'vendor')->where('status', 'pending')->orderBy('created_at')->paginate(12);
        $pendingVendorCount = User::query()->where('role', 'vendor')->where('status', 'pending')->count();

        return view('manager.accounts.vendors', ['vendors' => $vendors, 'pendingVendorCount' => $pendingVendorCount, 'pendingVendors' => $pendingVendorCount]);
    }

    public function reviewVendor(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeManager();
        abort_unless($employee->role === 'vendor', 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($data['decision'] === 'reject' && mb_strlen(trim($data['review_note'] ?? '')) < 5) {
            return back()->withErrors(['review_note' => 'Alasan penolakan wajib diisi minimal 5 karakter.'])->withInput();
        }

        $updated = DB::transaction(function () use ($employee, $data): bool {
            $vendor = User::query()->lockForUpdate()->findOrFail($employee->getKey());
            if ($vendor->role !== 'vendor' || $vendor->status !== 'pending') {
                return false;
            }
            $vendor->status = $data['decision'] === 'approve' ? 'active' : 'inactive';
            $vendor->save();
            $vendor->vendorProfile()->update(['status' => $vendor->status]);
            $this->recordActivity($vendor, $data['decision'] === 'approve' ? 'vendor_approved' : 'vendor_rejected', [
                'status' => ['before' => 'pending', 'after' => $vendor->status],
                'review_note' => trim($data['review_note'] ?? '') ?: null,
            ]);

            return true;
        });

        if (! $updated) {
            return redirect()->route('manager.accounts.vendors')->withErrors(['status' => 'Pendaftaran Vendor ini sudah ditinjau. Muat ulang daftar.']);
        }

        $message = $data['decision'] === 'approve' ? 'Vendor disetujui dan dapat login.' : 'Pendaftaran Vendor ditolak.';

        return redirect()->route('manager.accounts.vendors')->with('status', $message);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManager();
        $request->merge($this->normalizedIdentity($request));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'company_name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(self::EMPLOYEE_ROLES)],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        DB::transaction(function () use ($data): void {
            $employee = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'company_name' => $data['company_name'],
                'role' => $data['role'],
                'status' => 'active',
                'password' => $data['password'],
                'password_reset_required' => true,
            ]);

            $this->recordActivity($employee, 'created', [
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'company_name' => $employee->company_name,
                'role' => $employee->role,
                'status' => $employee->status,
            ]);
        });

        return redirect()->route('manager.accounts.index')->with('status', 'Akun pegawai berhasil dibuat. Pegawai wajib mengganti kata sandi setelah login pertama.');
    }

    public function edit(User $employee): View
    {
        $this->authorizeManager();
        $this->authorizeEmployee($employee);

        return view('manager.accounts.edit', ['employee' => $employee, 'roles' => self::EMPLOYEE_ROLES]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeManager();
        $this->authorizeEmployee($employee);
        $request->merge($this->normalizedIdentity($request));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($employee)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee)],
            'company_name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(self::EMPLOYEE_ROLES)],
        ]);

        $result = DB::transaction(function () use ($employee, $data): array {
            $lockedEmployee = User::query()->lockForUpdate()->findOrFail($employee->getKey());
            if ($this->wouldRemoveLastActiveManager($lockedEmployee, $data['role'], $lockedEmployee->status)) {
                return ['error' => 'Role Manager aktif terakhir tidak dapat diubah. Tetapkan Manager aktif lain terlebih dahulu.'];
            }

            $before = $lockedEmployee->only(['name', 'username', 'email', 'company_name', 'role']);
            $lockedEmployee->fill($data);
            $lockedEmployee->save();
            $changes = $this->changedFields($before, $lockedEmployee->only(array_keys($before)));
            if ($changes !== []) {
                $this->recordActivity($lockedEmployee, 'updated', $changes);
            }

            return ['employee' => $lockedEmployee];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['role' => $result['error']])->withInput();
        }

        return redirect()->route('manager.accounts.index')->with('status', 'Perubahan akun pegawai berhasil disimpan.');
    }

    public function toggleStatus(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeManager();
        $this->authorizeEmployee($employee);
        $data = $request->validate(['action' => ['required', Rule::in(['activate', 'deactivate'])]]);

        $result = DB::transaction(function () use ($employee, $data): array {
            $lockedEmployee = User::query()->lockForUpdate()->findOrFail($employee->getKey());
            $targetStatus = $data['action'] === 'deactivate' ? 'inactive' : 'active';

            if ($lockedEmployee->status === $targetStatus) {
                return ['error' => 'Status akun sudah berubah. Muat ulang daftar akun.'];
            }

            if ($data['action'] === 'deactivate' && $this->wouldRemoveLastActiveManager($lockedEmployee, $lockedEmployee->role, $targetStatus)) {
                return ['error' => 'Manager aktif terakhir tidak dapat dinonaktifkan. Tetapkan Manager aktif lain terlebih dahulu.'];
            }

            $previousStatus = $lockedEmployee->status;
            $lockedEmployee->status = $targetStatus;
            if ($targetStatus === 'inactive') {
                $lockedEmployee->setRememberToken(Str::random(60));
            }
            $lockedEmployee->save();

            $this->recordActivity($lockedEmployee, $data['action'] === 'deactivate' ? 'deactivated' : 'activated', [
                'status' => ['before' => $previousStatus, 'after' => $targetStatus],
            ]);

            if ($targetStatus === 'inactive') {
                $this->revokeSessions($lockedEmployee);
            }

            return ['employee' => $lockedEmployee];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['status' => $result['error']]);
        }

        $message = $data['action'] === 'deactivate' ? 'Akun pegawai dinonaktifkan.' : 'Akun pegawai diaktifkan kembali.';

        return redirect()->route('manager.accounts.index')->with('status', $message);
    }

    public function resetPassword(User $employee): View|RedirectResponse
    {
        $this->authorizeManager();
        $this->authorizeEmployee($employee);
        $temporaryPassword = 'BFI-'.Str::random(14).'8A';
        $result = DB::transaction(function () use ($employee, $temporaryPassword): array {
            $lockedEmployee = User::query()->lockForUpdate()->findOrFail($employee->getKey());
            if ($lockedEmployee->status !== 'active') {
                return ['error' => 'Aktifkan akun sebelum mereset kata sandi.'];
            }
            $lockedEmployee->forceFill([
                'password' => $temporaryPassword,
                'password_reset_required' => true,
                'remember_token' => Str::random(60),
            ])->save();

            $this->recordActivity($lockedEmployee, 'password_reset', ['password_reset_required' => true]);
            if ($lockedEmployee->isNot(auth()->user())) {
                $this->revokeSessions($lockedEmployee);
            }

            return [];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['password' => $result['error']]);
        }

        if ($employee->is(auth()->user())) {
            return view('manager.accounts.temporary-password', [
                'employee' => $employee,
                'temporaryPassword' => $temporaryPassword,
                'isOwnAccount' => true,
            ]);
        }

        return redirect()->route('manager.accounts.password.show', $employee)
            ->with('temporaryPassword', Crypt::encryptString($temporaryPassword))
            ->with('temporaryAccountId', $employee->getKey());
    }

    public function showTemporaryPassword(User $employee): View
    {
        $this->authorizeManager();
        $this->authorizeEmployee($employee);
        abort_unless(session('temporaryAccountId') === $employee->getKey() && is_string(session('temporaryPassword')), 404);

        return view('manager.accounts.temporary-password', [
            'employee' => $employee,
            'temporaryPassword' => Crypt::decryptString(session('temporaryPassword')),
            'isOwnAccount' => false,
        ]);
    }

    private function authorizeManager(): void
    {
        abort_unless(auth()->user()?->role === 'operation_manager', 403);
    }

    private function authorizeEmployee(User $employee): void
    {
        abort_unless(in_array($employee->role, self::EMPLOYEE_ROLES, true), 404);
    }

    /** @return array{name: string, username: string, email: string} */
    private function normalizedIdentity(Request $request): array
    {
        return [
            'name' => trim((string) $request->input('name')),
            'username' => Str::lower(trim((string) $request->input('username'))),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ];
    }

    private function wouldRemoveLastActiveManager(User $employee, string $role, string $status): bool
    {
        if ($employee->role !== 'operation_manager' || $employee->status !== 'active') {
            return false;
        }

        if ($role === 'operation_manager' && $status === 'active') {
            return false;
        }

        return User::query()
            ->where('role', 'operation_manager')
            ->where('status', 'active')
            ->whereKeyNot($employee->getKey())
            ->doesntExist();
    }

    /** @param array<string, mixed> $changes */
    private function recordActivity(User $employee, string $action, array $changes): void
    {
        AccountActivity::create([
            'manager_id' => auth()->id(),
            'target_user_id' => $employee->getKey(),
            'action' => $action,
            'changes' => $changes,
        ]);
    }

    /** @param array<string, mixed> $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{before: mixed, after: mixed}>
     */
    private function changedFields(array $before, array $after): array
    {
        $changes = [];
        foreach ($before as $field => $oldValue) {
            if ($oldValue !== $after[$field]) {
                $changes[$field] = ['before' => $oldValue, 'after' => $after[$field]];
            }
        }

        return $changes;
    }

    private function revokeSessions(User $employee): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $employee->getKey())->delete();
        }
    }
}
