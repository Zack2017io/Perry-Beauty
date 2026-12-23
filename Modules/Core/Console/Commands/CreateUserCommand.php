<?php

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Core\Models\Role;
use Modules\Core\Services\UserService;

class CreateUserCommand extends Command
{
    protected $signature = 'user:create';

    protected $description = 'Create a user with full access';

    public function handle(UserService $users): int
    {
        $role = Role::query()->where('full_access', true)->first();
        $input = $this->askForDetails($role);

        if ($errors = $this->validationErrors($input, $role)) {
            array_map($this->error(...), $errors);

            return self::FAILURE;
        }

        $users->createWithFullAccess($input['name'], $input['email'], $input['password'], $input['role']);
        $this->info('User created. Sign in at '.route('login'));

        return self::SUCCESS;
    }

    /** @return array<string, ?string> */
    private function askForDetails(?Role $role): array
    {
        return [
            'name' => $this->ask('Name'),
            'email' => strtolower(trim((string) $this->ask('Email'))),
            'password' => $this->secret('Password (at least 12 characters, with letters and numbers)'),
            'role' => $role?->name ?? $this->ask('Name for the role with full access'),
        ];
    }

    /**
     * @param  array<string, ?string>  $input
     * @return list<string>
     */
    private function validationErrors(array $input, ?Role $role): array
    {
        return Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::default()],
            'role' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role)],
        ])->errors()->all();
    }
}
