<?php

namespace Modules\Core\Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Core\Enums\CorePermission;
use Modules\Core\Models\AuditEvent;
use Modules\Core\Models\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function fullAccessRole(): Role
    {
        return Role::query()->where('full_access', true)->firstOr(
            fn () => Role::query()->forceCreate(['name' => 'Anything', 'full_access' => true]),
        );
    }

    private function fullAccessUser(): User
    {
        $user = User::factory()->withTwoFactor()->create();
        $user->roles()->attach($this->fullAccessRole());

        return $user;
    }

    private function userWith(CorePermission ...$permissions): User
    {
        $user = User::factory()->withTwoFactor()->create();
        $user->roles()->attach($this->role(...$permissions));

        return $user;
    }

    private function role(CorePermission ...$permissions): Role
    {
        return Role::query()->create(['name' => fake()->unique()->uuid(), 'permissions' => array_column($permissions, 'value')]);
    }

    /** @return array<string, array{string, CorePermission}> */
    public static function protectedPages(): array
    {
        return [
            'users' => ['/admin/users', CorePermission::ViewUsers],
            'add user' => ['/admin/users/create', CorePermission::ManageUsers],
            'roles' => ['/admin/roles', CorePermission::ManageRoles],
            'add role' => ['/admin/roles/create', CorePermission::ManageRoles],
            'audit log' => ['/admin/audit-log', CorePermission::ViewAuditLog],
            'settings' => ['/admin/settings', CorePermission::ManageSettings],
        ];
    }

    #[DataProvider('protectedPages')]
    public function test_each_page_needs_its_own_permission(string $url, CorePermission $permission): void
    {
        $others = array_filter(CorePermission::cases(), fn (CorePermission $case): bool => $case !== $permission);

        $this->actingAs($this->userWith(...$others))->get($url)->assertForbidden();
        $this->actingAs($this->userWith($permission))->get($url)->assertOk();
        $this->actingAs($this->fullAccessUser())->get($url)->assertOk();
    }

    public function test_adding_a_user_sends_an_invitation(): void
    {
        Notification::fake();
        $role = $this->role(CorePermission::ViewUsers);

        $this->actingAs($this->fullAccessUser())->post('/admin/users', [
            'name' => 'New Person', 'email' => 'New@Example.com', 'is_active' => true, 'role_ids' => [$role->id],
        ])->assertRedirect('/admin/users')->assertInertiaFlash('notification.type', 'success');

        $user = User::query()->where('email', 'new@example.com')->sole();
        $this->assertTrue($user->can(CorePermission::ViewUsers));
        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('audit_events', ['event' => 'user.created', 'subject_id' => $user->id]);
    }

    public function test_a_failed_invitation_shows_a_warning(): void
    {
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('Mail server is down'));

        $this->actingAs($this->fullAccessUser())->post('/admin/users', [
            'name' => 'New Person', 'email' => 'new@example.com', 'is_active' => true, 'role_ids' => [],
        ])->assertRedirect('/admin/users')->assertInertiaFlash('notification.type', 'warning');

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    public function test_the_edit_pages_load_the_existing_record(): void
    {
        $user = $this->userWith(CorePermission::ViewUsers);
        $role = $user->roles->sole();
        $this->actingAs($this->fullAccessUser());

        $this->get("/admin/users/{$user->id}/edit")->assertInertia(fn ($page) => $page
            ->component('admin/users/Form')->where('user.id', $user->id)->where('user.roleIds', [$role->id]));
        $this->get("/admin/roles/{$role->id}/edit")->assertInertia(fn ($page) => $page
            ->component('admin/roles/Form')->where('role.id', $role->id)->where('role.permissions', $role->permissions));
    }

    public function test_user_managers_cannot_hand_out_more_access_than_they_have(): void
    {
        $manager = $this->userWith(CorePermission::ManageUsers);
        $input = ['name' => 'X', 'email' => 'x@example.com', 'is_active' => true];

        foreach ([$this->fullAccessRole(), $this->role(CorePermission::ManageSettings)] as $role) {
            $this->actingAs($manager)->post('/admin/users', [...$input, 'role_ids' => [$role->id]])
                ->assertSessionHasErrors('role_ids.0');
        }

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_user_managers_cannot_change_themselves_or_more_powerful_users(): void
    {
        $manager = $this->userWith(CorePermission::ManageUsers);
        $input = ['name' => 'Changed', 'email' => 'changed@example.com', 'is_active' => false, 'role_ids' => []];

        foreach ([$manager, $this->fullAccessUser(), $this->userWith(CorePermission::ManageSettings)] as $target) {
            $this->actingAs($manager)->put("/admin/users/{$target->id}", $input)->assertForbidden();
            $this->actingAs($manager)->delete("/admin/users/{$target->id}/two-factor")->assertForbidden();
        }

        $equal = $this->userWith(CorePermission::ManageUsers);
        $this->actingAs($manager)->put("/admin/users/{$equal->id}", $input)->assertRedirect('/admin/users');
        $this->assertFalse($equal->fresh()->is_active);
    }

    public function test_role_managers_cannot_grant_permissions_they_lack(): void
    {
        $manager = $this->userWith(CorePermission::ManageRoles);

        $this->actingAs($manager)->post('/admin/roles', [
            'name' => 'Sneaky', 'permissions' => [CorePermission::ManageSettings->value],
        ])->assertSessionHasErrors('permissions.0');

        $this->actingAs($manager)->post('/admin/roles', ['name' => 'Unknown', 'permissions' => ['nope']])
            ->assertSessionHasErrors('permissions.0');

        $this->actingAs($manager)->put('/admin/roles/'.$this->fullAccessRole()->id, ['name' => 'Mine', 'permissions' => []])
            ->assertForbidden();

        $stronger = $this->role(CorePermission::ManageSettings);
        $this->actingAs($manager)->put("/admin/roles/{$stronger->id}", ['name' => 'Weak', 'permissions' => []])
            ->assertForbidden();
    }

    public function test_the_full_access_role_can_be_renamed_but_not_weakened_or_deleted(): void
    {
        $admin = $this->fullAccessUser();
        $role = $this->fullAccessRole();

        $this->actingAs($admin)->put("/admin/roles/{$role->id}", ['name' => 'Boss', 'permissions' => [], 'full_access' => false])
            ->assertRedirect('/admin/roles');
        $this->assertSame(['Boss', true], [$role->fresh()->name, $role->fresh()->full_access]);

        $this->delete("/admin/roles/{$role->id}")->assertForbidden();
    }

    public function test_full_access_cannot_be_requested_through_the_role_form(): void
    {
        $this->actingAs($this->userWith(CorePermission::ManageRoles))
            ->post('/admin/roles', ['name' => 'Sneaky', 'permissions' => [], 'full_access' => true]);

        $this->assertFalse(Role::query()->where('name', 'Sneaky')->sole()->full_access);
    }

    public function test_roles_can_be_edited_and_only_deleted_when_unused(): void
    {
        $admin = $this->fullAccessUser();
        $role = $this->role(CorePermission::ViewUsers);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->actingAs($admin)->put("/admin/roles/{$role->id}", [
            'name' => 'Auditor', 'permissions' => [CorePermission::ViewAuditLog->value],
        ])->assertRedirect('/admin/roles');
        $this->assertTrue($user->fresh()->can(CorePermission::ViewAuditLog));
        $this->assertFalse($user->fresh()->can(CorePermission::ViewUsers));

        $this->delete("/admin/roles/{$role->id}")->assertInertiaFlash('notification.type', 'error');
        $user->roles()->detach();
        $this->delete("/admin/roles/{$role->id}")->assertInertiaFlash('notification.type', 'success');
        $this->assertModelMissing($role);
    }

    public function test_a_user_manager_can_reset_a_colleagues_two_factor(): void
    {
        $admin = $this->fullAccessUser();
        $user = User::factory()->withTwoFactor()->create();

        $this->actingAs($admin)->delete("/admin/users/{$user->id}/two-factor")->assertRedirect('/admin/user/confirm-password');
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->delete("/admin/users/{$user->id}/two-factor")->assertRedirect("/admin/users/{$user->id}/edit");

        $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());
        $event = AuditEvent::query()->where('event', 'auth.two_factor_removed')->sole();
        $this->assertSame([$admin->id, $user->id], [$event->user_id, $event->subject_id]);
    }
}
