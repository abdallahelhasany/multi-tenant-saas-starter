<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_with_an_organisation_name_makes_the_user_its_owner(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Rana', 'email' => 'Rana@Example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
            'organisation' => 'Rana Studio',
        ]);

        $user = User::where('email', 'rana@example.com')->firstOrFail();
        $membership = $user->memberships()->with('tenant')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('owner', $membership->role);
        $response->assertRedirect('/');
        $this->get('/')->assertRedirect(route('dashboard', $membership->tenant));
    }

    public function test_the_same_email_cannot_register_twice(): void
    {
        User::factory()->create(['email' => 'rana@example.com']);

        $this->post(route('register'), [
            'name' => 'Other', 'email' => 'RANA@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_and_logout(): void
    {
        $user = User::factory()->create(['email' => 'lee@example.com', 'password' => 'secret-pass']);

        $this->post(route('login'), ['email' => 'lee@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['email' => 'LEE@example.com', 'password' => 'secret-pass'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
