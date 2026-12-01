<?php

namespace Tests\Feature;

use App\Models\Role;

class RoleAccessTest extends InklusiaTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_each_role_reaches_only_its_dashboard(): void
    {
        $map = [
            Role::ADMIN => '/admin',
            Role::TEACHER => '/teacher',
            Role::PARENT => '/parent',
            Role::STUDENT => '/student',
        ];

        foreach ($map as $role => $own) {
            $user = $this->makeUser($role);
            $this->actingAs($user)->get($own)->assertOk();

            foreach ($map as $otherRole => $other) {
                if ($otherRole !== $role) {
                    $this->actingAs($user)->get($other)->assertForbidden();
                }
            }
        }
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        foreach (['admin.users.index', 'admin.schools.index',
            'admin.categories.index', 'admin.learning-needs.index', 'admin.materials.index',
            'admin.assignments.index', 'admin.contents.index', 'admin.logs.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_suspended_account_is_logged_out(): void
    {
        $user = $this->makeUser(Role::PARENT, ['status' => 'suspended']);

        $this->actingAs($user)->get('/parent')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
