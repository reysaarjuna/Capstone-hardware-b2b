<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StoreAccountNavigationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_test/store-account-navigation', function () {
            return view('store.partials.account-navigation');
        });

        Route::middleware('web')->get('/_test/store-category-grid', function () {
            return view('store.partials.category-grid', ['containerClass' => 'home-container']);
        });
    }

    public function test_guest_sees_the_login_link(): void
    {
        $response = $this->get('/_test/store-account-navigation');

        $response->assertOk()
            ->assertSee('Masuk / Daftar')
            ->assertSee(route('store.login'));
    }

    public function test_customer_sees_escaped_username_and_customer_actions(): void
    {
        $response = $this->withSession([
            'auth_token' => 'test-token',
            'auth_user' => [
                'name' => '<script>alert(1)</script>',
                'role' => 'customer',
            ],
        ])->get('/_test/store-account-navigation');

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee(route('store.account'))
            ->assertSee(route('store.orders.index'))
            ->assertSee(route('store.logout'))
            ->assertSee('name="_token"', false);
    }

    public function test_admin_sees_admin_dashboard_without_customer_menu(): void
    {
        $response = $this->withSession([
            'auth_token' => 'test-token',
            'auth_user' => [
                'name' => 'Admin DESNET',
                'role' => 'admin',
            ],
        ])->get('/_test/store-account-navigation');

        $response->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee(route('admin.dashboard'))
            ->assertDontSee(route('store.account'))
            ->assertDontSee(route('store.orders.index'))
            ->assertDontSee(route('store.logout'));
    }

    public function test_category_grid_shows_six_cards_linked_to_existing_catalog_filters(): void
    {
        $response = $this->get('/_test/store-category-grid');
        $content = $response->getContent();

        $response->assertOk()
            ->assertSee('JELAJAHI KATALOG')
            ->assertSee('Temukan perangkat yang sesuai dengan infrastruktur Anda.')
            ->assertSee(route('store.catalog', ['category' => 'networking']))
            ->assertSee(route('store.catalog', ['category' => 'server']))
            ->assertSee(route('store.catalog', ['category' => 'accessories']));

        $this->assertSame(6, substr_count($content, 'market-category-card'));
        $this->assertStringContainsString('Router', $content);
        $this->assertStringContainsString('Access Point', $content);
        $this->assertStringContainsString('Kabel &amp; Aksesori', $content);
    }
}
