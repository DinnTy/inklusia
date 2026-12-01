<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;

class AuthenticationTest extends InklusiaTestCase
{
    public function test_parent_can_register_and_reach_dashboard(): void
    {
        $response = $this->post('/register', [
            'role' => 'parent',
            'name' => 'Orang Tua Uji',
            'email' => 'ortu@uji.test',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $user = User::where('email', 'ortu@uji.test')->first();
        $this->assertTrue($user->isParent());
        $this->assertNotNull($user->parentProfile);
        $this->assertNotNull($user->accessibilityPreference);

        $this->get(route('dashboard'))->assertRedirect(route('parent.dashboard'));
        $this->get(route('parent.dashboard'))->assertOk();
    }

    public function test_registered_teacher_waits_for_admin_activation(): void
    {
        $this->post('/register', [
            'role' => 'teacher',
            'name' => 'Guru Uji',
            'email' => 'guru@uji.test',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame('pending', User::where('email', 'guru@uji.test')->value('status'));

        $this->post('/login', ['email' => 'guru@uji.test', 'password' => 'Rahasia123']);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cannot_register_as_admin(): void
    {
        $this->post('/register', [
            'role' => 'admin', 'name' => 'X', 'email' => 'x@uji.test',
            'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123', 'terms' => '1',
        ])->assertSessionHasErrors('role');
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $user = $this->makeUser(Role::PARENT);

        $this->post('/login', ['email' => $user->email, 'password' => 'salah-sekali'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = $this->makeUser(Role::TEACHER);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_password_is_hashed(): void
    {
        $user = $this->makeUser(Role::PARENT);
        $this->assertNotSame('password', $user->password);
    }
}
