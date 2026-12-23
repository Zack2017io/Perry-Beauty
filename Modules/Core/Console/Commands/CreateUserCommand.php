<?php

namespace Modules\Core\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Role;

class CreateUserCommand extends Command
{
    protected $signature = 'user:create';

    protected $description = 'Create a user with full access';

    public function handle(): int
    {
        $role = Role::query()->where('full_access', true)->first();

        $input = [
            'name' => $this->ask('Name'),
            'email' => strtolower(trim((string) $this->ask('Email'))),
            'password' => $this->secret('Password (at least 12 characters, with letters and numbers)'),
            'role' => $role?->name ?? $this->ask('Name for the role with full access'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::default()],
            'role' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($input, $role): void {
            $user = User::query()->create(Arr::only($input, ['name', 'email', 'password']));
            $user->roles()->attach($role ?? Role::query()->forceCreate(['name' => $input['role'], 'full_access' => true]));

            AuditEvent::record('user.created', $user, ['source' => 'console']);
        });

        $this->info('User created. Sign in at '.route('login'));

        return self::SUCCESS;
    }
}
