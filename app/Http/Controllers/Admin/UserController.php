<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 0 WHEN 'admin' THEN 1 WHEN 'editor' THEN 2 WHEN 'author' THEN 3 WHEN 'subscriber' THEN 4 ELSE 5 END")
            ->orderBy('name');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('display_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = trim((string) $request->input('role'))) {
            $query->where('role', $role);
        }

        $perPage = \App\Support\AdminScreenOptions::perPage($request, 'users', 15, 1, 200);
        $users = $query->paginate($perPage)->withQueryString();
        $modules = User::AVAILABLE_MODULES;

        return view('admin.users.index', compact('users', 'modules'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:120',
            'last_name' => 'required|string|max:120',
            'username' => ['required', 'string', 'max:80', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:superadmin,admin,editor',
            'status' => 'required|in:active,inactive',
            'phone' => 'nullable|string|max:50',
            'job_title' => 'nullable|string|max:120',
            'bio' => 'nullable|string',
        ]);

        $fullName = trim($validated['first_name'] . ' ' . $validated['last_name']);
        $validated['username'] = strtolower(trim($validated['username']));
        $validated['password'] = Hash::make($validated['password']);
        $validated['name'] = $fullName;
        $validated['display_name'] = $fullName;

        $user = User::create($validated);
        return redirect()->route('admin.users.index')->with('success', 'User "' . $user->name . '" created successfully.');
    }

    public function edit(Request $request, User $user)
    {
        $permissionGroups = User::allPermissionGroups();
        $canManageModules = $request->user()?->isSuperAdmin()
            && $user->id !== $request->user()->id
            && !$user->isSuperAdmin();

        return view('admin.users.edit', compact('user', 'permissionGroups', 'canManageModules'));
    }

    public function update(Request $request, User $user)
    {
        if ($request->has('theme') || $request->has('display_mode')) {
            $themes = array_merge(...array_values(config('admin-themes')));
            $appearanceValidated = $request->validate([
                'theme' => ['required_without:display_mode', 'string', Rule::in([...array_keys($themes), 'custom'])],
                'display_mode' => ['required_without:theme', Rule::in(['light', 'dark'])],
                'colors' => ['required_if:theme,custom', 'array:body,surface,button,text'],
                'colors.body' => ['required_with:colors', 'regex:/^#[0-9a-f]{6}$/i'],
                'colors.surface' => ['required_with:colors', 'regex:/^#[0-9a-f]{6}$/i'],
                'colors.button' => ['required_with:colors', 'regex:/^#[0-9a-f]{6}$/i'],
                'colors.text' => ['required_with:colors', 'regex:/^#[0-9a-f]{6}$/i'],
            ]);

            if (isset($appearanceValidated['theme'])) {
                $user->theme_preference = $appearanceValidated['theme'];
            }
            if (isset($appearanceValidated['display_mode'])) {
                $user->display_mode = $appearanceValidated['display_mode'];
            }
            if (isset($appearanceValidated['colors'])) {
                $user->custom_admin_colors = $appearanceValidated['colors'];
            }
            $user->save();

            return redirect()
                ->route('admin.users.edit', ['user' => $user, 'tab' => 'appearance'])
                ->with('success', 'User appearance saved.');
        }

        if ($request->boolean('save_modules_only')) {
            abort_unless($request->user()?->isSuperAdmin() && $user->id !== $request->user()->id && !$user->isSuperAdmin(), 403);
            $user->update(['module_permissions' => $this->extractGranularPermissions($request, $user->role)]);

            return redirect()
                ->route('admin.users.edit', ['user' => $user, 'tab' => 'modules'])
                ->with('success', 'Module access permissions updated for "' . ($user->display_name ?? $user->name) . '".');
        }

        $allowedRoles = 'superadmin,admin,editor';

        $validated = $request->validate([
            'first_name' => 'required_without:name|nullable|string|max:120',
            'last_name' => 'required_without:name|nullable|string|max:120',
            'name' => 'required_without:first_name|nullable|string|max:255',
            'display_name' => 'nullable|string|max:120',
            'username' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => 'required|in:' . $allowedRoles,
            'status' => 'required|in:active,inactive',
            'phone' => 'nullable|string|max:50',
            'job_title' => 'nullable|string|max:120',
            'website' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'avatar' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'new_password' => 'nullable|string|min:8|confirmed',
        ]);

        $firstName = trim((string) ($validated['first_name'] ?? ''));
        $lastName = trim((string) ($validated['last_name'] ?? ''));
        $fullName = $firstName !== '' || $lastName !== ''
            ? trim($firstName . ' ' . $lastName)
            : trim((string) ($validated['name'] ?? $user->name));

        $data = collect($validated)->except(['new_password'])->all();
        if (empty($data['email'])) {
            unset($data['email']);
        }
        if (empty($data['username'])) {
            unset($data['username']);
        } else {
            $data['username'] = strtolower(trim($data['username']));
        }
        $data['name'] = $fullName;
        $data['display_name'] = trim((string) ($validated['display_name'] ?? '')) ?: $fullName;
        if (!empty($validated['new_password'])) {
            $data['password'] = Hash::make($validated['new_password']);
        }

        if ($user->id === $request->user()?->id) {
            $data['role'] = $user->role;
            $data['status'] = $user->status;
        }

        $user->update($data);

        return redirect()->route('admin.users.edit', $user)->with('success', 'User updated successfully.');
    }

    public function bulkAction(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'action' => 'required|in:active,inactive,delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:users,id',
        ]);

        $targetQuery = User::whereIn('id', $validated['ids'])
            ->where('id', '!=', $request->user()->id)
            ->where('role', '!=', 'superadmin');

        $count = (clone $targetQuery)->count();
        if ($count === 0) {
            return back()->with('warning', 'No eligible users were selected (Superadmin and your own account cannot be modified).');
        }

        if ($validated['action'] === 'delete') {
            $targetQuery->delete();
            return back()->with('success', "{$count} user(s) deleted.");
        }

        $targetQuery->update(['status' => $validated['action']]);
        $label = $validated['action'] === 'active' ? 'activated' : 'suspended (set to inactive)';

        return back()->with('success', "{$count} user(s) {$label}.");
    }

    private function extractGranularPermissions(Request $request, string $targetRole): array
    {
        $rawPerms = (array) $request->input('permissions', []);
        $granular = [];

        foreach (User::allPermissionGroups() as $group) {
            foreach ($group['modules'] as $modKey => $meta) {
                if ($targetRole === 'author' && !in_array($modKey, ['dashboard', 'blog'], true)) {
                    continue;
                }
                $modInput = (array) ($rawPerms[$modKey] ?? []);
                $modFlags = [];
                $hasAny = false;
                foreach ($meta['actions'] as $act) {
                    $flag = !empty($modInput[$act]);
                    $modFlags[$act] = $flag;
                    if ($flag) {
                        $hasAny = true;
                    }
                }
                if ($hasAny || !empty($meta['parent'])) {
                    $granular[$modKey] = $modFlags;
                }
            }
        }

        return $granular;
    }
}

