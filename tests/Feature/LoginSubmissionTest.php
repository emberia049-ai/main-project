<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginSubmissionTest extends TestCase
{
    public function test_admin_bighouz_account_authenticates_with_plain_password(): void
    {
        $user = User::firstOrNew(['email' => 'admin@bighouz.com']);
        $user->name = 'Mian M Navid';
        $user->username = 'admin';
        $user->user_type = 'admin';
        $user->password = Hash::make('123456');
        $user->save();

        $response = $this->post('/login', [
            'email' => 'admin@bighouz.com',
            'password' => '123456',
        ]);

        $response->assertStatus(302);
        $this->assertAuthenticated();
        $this->assertEquals('admin@bighouz.com', auth()->user()->email);
        $this->assertEquals('admin', auth()->user()->user_type);
    }

    public function test_admin_authenticates_with_username_identifier(): void
    {
        $user = User::firstOrNew(['email' => 'admin@bighouz.com']);
        $user->username = 'admin';
        $user->password = Hash::make('123456');
        $user->user_type = 'admin';
        $user->save();

        $response = $this->post('/login', [
            'email' => 'admin',
            'password' => '123456',
        ]);

        $response->assertStatus(302);
        $this->assertAuthenticated();
        $this->assertEquals('admin@bighouz.com', auth()->user()->email);
    }

    public function test_inertia_request_redirects_admin_via_409_location(): void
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
            ], ['X-Inertia' => 'true']);

            $response->assertStatus(409);
            $response->assertHeader('X-Inertia-Location', route('admin.dashboard'));
            $this->assertAuthenticatedAs($user);
        } finally {
            $user->delete();
        }
    }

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
