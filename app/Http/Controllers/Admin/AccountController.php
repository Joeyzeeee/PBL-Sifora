<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\SystemRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AccountController extends Controller
{
    private const ROLES = SystemRoles::CORE;

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $users = User::query()->with('roles')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('login_id', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.accounts.index', compact('users', 'search'));
    }

    public function history(User $user)
    {
        abort_if($user->hasRole('external'), 403);

        $logs = ActivityLog::query()->with('user')
            ->where('subject_type', User::class)->where('subject_id', $user->id)
            ->orderByDesc('created_at')->paginate(20);

        return view('admin.accounts.history', compact('user', 'logs'));
    }

    public function store(Request $request)
    {
        $this->normalizeIdentity($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login_id' => ['required', 'string', 'max:80', 'not_regex:/[\s@]/', 'unique:users,login_id', $this->uniqueIdentity('login_id')],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email', $this->uniqueIdentity('email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $user = User::create([
                'name' => $data['name'],
                'login_id' => $data['login_id'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'account_status' => 'active',
                'must_change_password' => true,
            ]);
            $user->syncRoles([Role::findOrCreate($data['role'], 'web')]);
            $this->recordChange($request, $user, 'account.created', "Role: {$data['role']}. Status: aktif.");
        });

        return redirect()->route('admin.accounts.index')->with('status', 'Akun dibuat. Berikan kredensial awal melalui saluran yang aman; pengguna wajib mengganti kata sandi saat login.');
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->hasRole('external'), 403);
        $this->normalizeIdentity($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login_id' => ['required', 'string', 'max:80', 'not_regex:/[\s@]/', Rule::unique('users', 'login_id')->ignore($user->id), $this->uniqueIdentity('login_id', $user)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id), $this->uniqueIdentity('email', $user)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(self::ROLES)],
            'account_status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);
        if ($user->is($request->user()) && ($data['role'] !== 'bau' || $data['account_status'] !== 'active')) {
            throw ValidationException::withMessages(['role' => 'Anda tidak dapat mencabut akses BAU akun sendiri.']);
        }

        DB::transaction(function () use ($request, $user, $data): void {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->hasRole('bau') && ($data['role'] !== 'bau' || $data['account_status'] !== 'active')
                && User::role('bau')->where('account_status', 'active')->where('id', '!=', $locked->id)->count() === 0) {
                throw ValidationException::withMessages(['role' => 'Minimal satu akun BAU aktif harus tetap tersedia.']);
            }
            $locked->fill([
                'name' => $data['name'], 'login_id' => $data['login_id'],
                'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
                'account_status' => $data['account_status'],
            ]);
            if (! empty($data['password'])) {
                $locked->password = $data['password'];
                $locked->must_change_password = true;
            }
            $locked->save();
            $locked->syncRoles([Role::findOrCreate($data['role'], 'web')]);
            $this->recordChange($request, $locked, 'account.updated', "Role: {$data['role']}. Status: {$data['account_status']}."
                .(! empty($data['password']) ? ' Kata sandi awal diatur ulang.' : ''));
        });

        return redirect()->route('admin.accounts.index')->with('status', 'Akun diperbarui.');
    }

    private function normalizeIdentity(Request $request): void
    {
        $request->merge([
            'login_id' => trim((string) $request->input('login_id', '')),
            'email' => ($email = trim((string) $request->input('email', ''))) === '' ? null : Str::lower($email),
        ]);
    }

    private function uniqueIdentity(string $field, ?User $except = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($field, $except): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            $query = User::query()->whereRaw("LOWER({$field}) = ?", [Str::lower($value)]);
            if ($except) {
                $query->whereKeyNot($except->id);
            }
            if ($query->exists()) {
                $fail('Identitas ini sudah digunakan oleh akun lain.');
            }
        };
    }

    private function recordChange(Request $request, User $account, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id, 'action' => $action,
            'subject_type' => User::class, 'subject_id' => $account->id,
            'description' => $description, 'ip_address' => $request->ip(),
        ]);
    }
}
