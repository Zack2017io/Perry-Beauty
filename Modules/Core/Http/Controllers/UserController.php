<?php

namespace Modules\Core\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Http\Requests\UserRequest;
use Modules\Core\Models\Role;
use Modules\Core\Services\Notify;
use Modules\Core\Services\UserService;

class UserController
{
    public function __construct(private readonly UserService $userService) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/users/Index', [
            'users' => User::query()->with('roles')->orderBy('name')->orderBy('id')->paginate(25)
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'isActive' => $user->is_active,
                    'hasTwoFactor' => $user->hasEnabledTwoFactorAuthentication(),
                    'roles' => $user->roles->pluck('name'),
                    'canUpdate' => $request->user()->can('update', $user),
                ]),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/users/Form', [
            'user' => null,
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->userService->create($request->toData());

        if ($this->userService->invite($user)) {
            Notify::success("{$user->name} was added and invited by email.");
        } else {
            Notify::warning("{$user->name} was added, but the invitation email could not be sent. Ask them to use \"Forgot password\" on the sign-in page.");
        }

        return to_route('admin.users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        return Inertia::render('admin/users/Form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'isActive' => $user->is_active,
                'hasTwoFactor' => $user->hasEnabledTwoFactorAuthentication(),
                'roleIds' => $user->roles->pluck('id'),
            ],
            'roles' => $this->assignableRoles($request->user()),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->userService->update($user, $request->toData());

        Notify::success("{$user->name} was updated.");

        return to_route('admin.users.index');
    }

    /** @return list<array{id: int, name: string}> */
    private function assignableRoles(User $user): array
    {
        return Role::query()->orderBy('name')->get()
            ->filter(fn (Role $role): bool => $user->can('assign', $role))
            ->map(fn (Role $role): array => $role->only(['id', 'name']))
            ->values()->all();
    }
}
