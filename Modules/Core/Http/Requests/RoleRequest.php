<?php

namespace Modules\Core\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\DTOs\RoleData;
use Modules\Core\Enums\CorePermission;
use Modules\Core\Services\PermissionRegistry;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->route('role');

        return $role ? $this->user()->can('update', $role) : $this->user()->can(CorePermission::ManageRoles);
    }

    /** @return array<string, mixed> */
    public function rules(PermissionRegistry $permissions): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('roles')->ignore($this->route('role'))],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['bail', 'string', 'distinct', Rule::in($permissions->values()), function (string $attribute, string $value, Closure $fail): void {
                if (! $this->user()->holdsPermissions([$value])) {
                    $fail('You can only grant permissions that you have.');
                }
            }],
        ];
    }

    public function toData(): RoleData
    {
        return new RoleData($this->validated('name'), array_values($this->validated('permissions')));
    }
}
