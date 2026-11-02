<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginSubmissionTest extends TestCase
{
    public function test_login_flow_redirects_admin_to_admin_dashboard(): void
    {
        $email = 'unit_test_admin_' . uniqid() . '@example.com';
        $user = new User();
        $user->name = 'Unit Test Admin';
        $user->email = $email;
        $user->password = Hash::make('secret123');
        $user->user_type = 'admin';
        $user->save();

        try {
            $response = $this->post('/login', [
                'email' => $email,
                'password' => 'secret123',
            ]);

            $response->assertStatus(302);
            $response->assertRedirect('/admin');
            $this->assertAuthenticatedAs($user);
        } finally {
            $user->delete();
        }
    }

    public function test_login_flow_rejects_nonexistent_email(): void
    {
        $response = $this->post('/login', [
            'email' => 'nonexistent_user@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_flow_rejects_incorrect_password_for_existing_user(): void
    {
        $email = 'unit_test_user_' . uniqid() . '@example.com';
        $user = new User();
        $user->name = 'Unit Test User';
        $user->email = $email;
        $user->password = Hash::make('correctpassword');
        $user->user_type = 'customer';
        $user->save();

        try {
            $response = $this->post('/login', [
                'email' => $email,
                'password' => 'wrongpassword',
            ]);

            $response->assertStatus(302);
            $response->assertSessionHasErrors(['password']);
            $this->assertGuest();
        } finally {
            $user->delete();
        }
    }
}
