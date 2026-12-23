<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginRoleRedirectTest extends TestCase
{
    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $this->fakeLoginResponse('admin');

        $this->withSession([
            'url.intended' => route('store.account'),
        ])->post(route('store.login.submit'), [
            'email' => 'admin@example.test',
            'password' => 'correct-password',
        ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('auth_user.role', 'admin')
            ->assertSessionMissing('url.intended');
    }

    public function test_customer_login_ignores_an_admin_intended_url_and_form_role(): void
    {
        $this->fakeLoginResponse('customer');

        $this->withSession([
            'url.intended' => route('admin.dashboard'),
        ])->post(route('store.login.submit'), [
            'email' => 'customer@example.test',
            'password' => 'correct-password',
            'role' => 'admin',
        ])
            ->assertRedirect(route('store.account'))
            ->assertSessionHas('auth_user.role', 'customer')
            ->assertSessionMissing('url.intended');
    }

    public function test_existing_admin_session_visiting_login_is_sent_to_admin_dashboard(): void
    {
        $this->withSession([
            'auth_token' => 'admin-token',
            'auth_user' => ['role' => 'admin'],
        ])->get(route('store.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_existing_customer_session_visiting_login_is_sent_to_account(): void
    {
        $this->withSession([
            'auth_token' => 'customer-token',
            'auth_user' => ['role' => 'customer'],
        ])->get(route('store.login'))
            ->assertRedirect(route('store.account'));
    }

    public function test_guest_is_redirected_to_login_from_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('store.login'));
    }

    public function test_customer_is_forbidden_from_admin_dashboard(): void
    {
        $this->withSession([
            'auth_token' => 'customer-token',
            'auth_user' => [
                'id' => 10,
                'name' => 'Test Customer',
                'email' => 'customer@example.test',
                'role' => 'customer',
            ],
        ])->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_session_can_open_admin_dashboard(): void
    {
        $this->withSession([
            'auth_token' => 'admin-token',
            'auth_user' => [
                'id' => 1,
                'name' => 'Test Admin',
                'email' => 'admin@example.test',
                'role' => 'admin',
            ],
        ])->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        config(['services.desnet.api_url' => 'https://api.desnet.test']);
        Http::fake();

        $this->withSession([
            'auth_token' => 'customer-token',
            'auth_user' => [
                'id' => 10,
                'name' => 'Test Customer',
                'email' => 'customer@example.test',
                'role' => 'customer',
            ],
        ])->post(route('store.logout'))
            ->assertRedirect(route('store.login'))
            ->assertSessionMissing('auth_token')
            ->assertSessionMissing('auth_user');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://api.desnet.test/api/v1/auth/logout'
        );
    }

    private function fakeLoginResponse(string $role): void
    {
        config(['services.desnet.api_url' => 'https://api.desnet.test']);
        Http::fake([
            'https://api.desnet.test/api/v1/auth/login' => Http::response([
                'data' => [
                    'user' => [
                        'id' => 10,
                        'name' => 'Test User',
                        'email' => 'user@example.test',
                        'role' => $role,
                    ],
                    'token' => 'sanctum-test-token',
                    'token_type' => 'Bearer',
                ],
            ]),
        ]);
    }
}
