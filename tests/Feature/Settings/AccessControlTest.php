<?php
namespace Tests\Feature\Settings;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makeUser(string $email, string $role): User
    {
        $user = User::create([
            'name' => ucfirst($role) . ' Test',
            'email' => $email,
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $user->assignRole($role);
        return $user;
    }

    public function test_admin_cannot_create_superadmin(): void
    {
        $admin = $this->makeUser('admin-role@test.local', 'admin');
        $before = User::count();

        $this->actingAs($admin)->post('/settings/users', [
            'name' => 'New Super', 'email' => 'new-super@test.local',
            'password' => 'password123', 'role' => 'superadmin',
        ])->assertForbidden();

        $this->assertSame($before, User::count());
        $this->assertDatabaseMissing('users', ['email' => 'new-super@test.local']);
    }

    public function test_admin_can_create_non_superadmin_user(): void
    {
        $admin = $this->makeUser('admin-create@test.local', 'admin');
        $this->actingAs($admin)->post('/settings/users', [
            'name' => 'New Kasir', 'email' => 'new-kasir@test.local',
            'password' => 'password123', 'role' => 'kasir',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $created = User::where('email', 'new-kasir@test.local')->firstOrFail();
        $this->assertTrue($created->hasRole('kasir'));
        $this->assertFalse($created->hasRole('superadmin'));
    }

    public function test_admin_cannot_promote_user_to_superadmin(): void
    {
        $admin = $this->makeUser('admin-promote@test.local', 'admin');
        $target = $this->makeUser('promote-target@test.local', 'staff');

        $this->actingAs($admin)->post("/settings/users/{$target->id}/role", ['role' => 'superadmin'])
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasRole('superadmin'));
        $this->assertTrue($target->fresh()->hasRole('staff'));
    }

    public function test_admin_cannot_change_existing_superadmin_role(): void
    {
        $admin = $this->makeUser('admin-demote@test.local', 'admin');
        $super = User::where('email', 'admin@ipos.local')->firstOrFail();

        $this->actingAs($admin)->post("/settings/users/{$super->id}/role", ['role' => 'kasir'])
            ->assertForbidden();

        $this->assertTrue($super->fresh()->hasRole('superadmin'));
    }

    public function test_superadmin_can_create_and_promote_superadmin(): void
    {
        $super = User::where('email', 'admin@ipos.local')->firstOrFail();
        $this->actingAs($super)->post('/settings/users', [
            'name' => 'Second Super', 'email' => 'second-super@test.local',
            'password' => 'password123', 'role' => 'superadmin',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $second = User::where('email', 'second-super@test.local')->firstOrFail();
        $this->assertTrue($second->hasRole('superadmin'));

        $staff = $this->makeUser('staff-promote@test.local', 'staff');
        $this->actingAs($super)->post("/settings/users/{$staff->id}/role", ['role' => 'superadmin'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($staff->fresh()->hasRole('superadmin'));
    }

    public function test_last_superadmin_cannot_be_demoted(): void
    {
        $super = User::where('email', 'admin@ipos.local')->firstOrFail();
        $this->actingAs($super)->post("/settings/users/{$super->id}/role", ['role' => 'admin'])
            ->assertSessionHasErrors('role');
        $this->assertTrue($super->fresh()->hasRole('superadmin'));
    }

    public function test_role_change_without_settings_users_permission_forbidden(): void
    {
        Role::findOrCreate('viewer_only')->syncPermissions(['master.view']);
        $viewer = $this->makeUser('viewer@test.local', 'viewer_only');
        $target = $this->makeUser('target-role@test.local', 'staff');

        $this->actingAs($viewer)->post('/settings/users', [
            'name' => 'No Access', 'email' => 'no-access@test.local',
            'password' => 'password123', 'role' => 'kasir',
        ])->assertForbidden();
        $this->actingAs($viewer)->post("/settings/users/{$target->id}/role", ['role' => 'admin'])
            ->assertForbidden();
        $this->assertTrue($target->fresh()->hasRole('staff'));
    }

    public function test_admin_cannot_download_or_restore_backup(): void
    {
        $admin = $this->makeUser('admin-backup@test.local', 'admin');

        $this->actingAs($admin)->get('/settings/backup/download')->assertForbidden();
        $this->actingAs($admin)->post('/settings/backup/restore', ['confirm' => 'RESTORE'])->assertForbidden();
    }

    public function test_superadmin_can_download_backup_and_web_restore_remains_denied(): void
    {
        $super = User::where('email', 'admin@ipos.local')->firstOrFail();
        $res = $this->actingAs($super)->get('/settings/backup/download');
        $res->assertOk();
        $this->assertStringContainsString('CREATE TABLE `items`', $res->streamedContent());

        $this->actingAs($super)->post('/settings/backup/restore', ['confirm' => 'RESTORE'])
            ->assertRedirect()->assertSessionHas('message.type', 'error');
    }
}
