<?php

namespace Tests\Feature;

use App\Destinations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_can_be_rendered(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_about_page_can_be_rendered(): void
    {
        $response = $this->get('/about');

        $response->assertStatus(200);
    }

    public function test_packages_page_can_be_rendered(): void
    {
        $response = $this->get('/packages');

        $response->assertStatus(200);
    }

    public function test_news_page_can_be_rendered(): void
    {
        $response = $this->get('/news');

        $response->assertStatus(200);
    }

    public function test_contact_page_can_be_rendered(): void
    {
        $response = $this->get('/contact');

        $response->assertStatus(200);
    }

    public function test_checkout_completes_without_payment_details(): void
    {
        Destinations::factory()->create();

        $this->get('/checkout')
            ->assertSee(route('checkout.complete'))
            ->assertDontSee(route('stripe'));

        $this->post(route('checkout.complete'))->assertRedirect('/login');
        $this->assertDatabaseCount('bookings', 0);

        $this->actingAs(\App\User::factory()->create())
            ->followingRedirects()
            ->post(route('checkout.complete'))
            ->assertOk()
            ->assertSee('Checkout complete. No payment was taken.');

        $this->assertDatabaseHas('bookings', ['status' => 'confirmed', 'guests' => 1]);

        $revenue = app(\App\Services\DashboardService::class)->getRevenueSummary();
        $this->assertEquals(Destinations::first()->price, $revenue['total']);
    }

    public function test_old_card_page_redirects_to_checkout(): void
    {
        $this->get('/stripe')->assertRedirect('/checkout');
    }

    public function test_checkout_page_can_be_rendered(): void
    {
        // Checkout page requires a destination in database
        Destinations::factory()->create();

        $response = $this->get('/checkout');

        $response->assertStatus(200);
    }
}
