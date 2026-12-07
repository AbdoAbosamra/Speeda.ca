<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoleOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_in_admins_list_is_not_admin_without_role(): void
    {
        config(['auth.admins' => ['owner@example.com']]);
        $user = User::factory()->create(['email' => 'owner@example.com', 'role' => 'client']);
        $this->assertFalse($user->isAdmin());
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_role_admin_still_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->assertTrue($admin->isAdmin());
    }
}
