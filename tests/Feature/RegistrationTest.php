<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Restaurant;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;
public function test_user_can_register_with_a_new_restaurant(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sharayu Test',
            'email' => 'sharayu-test@example.com',
            'restaurant_name' => 'Test Restaurant',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $response->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();

        $this->assertDatabaseHas('restaurants', [
            'name' => 'Test Restaurant',
            'currency' => 'GBP',
            'timezone' => 'Europe/London',
        ]);

        $user = User::where(
            'email',
            'sharayu-test@example.com'
        )->firstOrFail();

        $restaurant = Restaurant::where(
            'name',
            'Test Restaurant'
        )->firstOrFail();

        $this->assertEquals(
            $restaurant->id,
            $user->restaurant_id
        );

        $this->assertEquals(
            $restaurant->id,
            $user->restaurant->id
        );
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $response = $this->post('/register', [
            'name' => 'Another User',
            'email' => 'existing@example.com',
            'restaurant_name' => 'Another Restaurant',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->assertDatabaseMissing('restaurants', [
            'name' => 'Another Restaurant',
        ]);
    }

    public function test_registration_requires_matching_password_confirmation(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'restaurant_name' => 'New Restaurant',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'DifferentPassword123!',
        ]);

        $response->assertSessionHasErrors('password');

        $this->assertGuest();

        $this->assertDatabaseMissing('users', [
            'email' => 'newuser@example.com',
        ]);

        $this->assertDatabaseMissing('restaurants', [
            'name' => 'New Restaurant',
        ]);
    }
}
