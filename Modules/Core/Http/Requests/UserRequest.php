<?php

namespace Modules\Core\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Core\DTOs\UserData;
use Modules\Core\Enums\CorePermission;
use Modules\Core\Models\Role;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user ? $this->user()->can('update', $user) : $this->user()->can(CorePermission::ManageUsers);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower($this->email)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'is_active' => ['required', 'boolean'],
            'role_ids' => ['present', 'array'],
            'role_ids.*' => ['integer', 'distinct', function (string $attribute, mixed $value, Closure $fail): void {
                $role = Role::query()->find($value);

                if (! $role || ! $this->user()->can('assign', $role)) {
                    $fail('You cannot assign one of the selected roles.');
                }
            }],
        ];
    }

    public function toData(): UserData
    {
        return new UserData(
            name: $this->validated('name'),
            email: $this->validated('email'),
            isActive: $this->boolean('is_active'),
            roleIds: array_map(intval(...), $this->validated('role_ids')),
        );
    }
}
