<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_customer_cannot_open_admin_dashboard(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => Hash::make('StrongPassword123'),
            'is_admin' => false,
        ]);

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_open_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Store Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('StrongPassword123'),
            'is_admin' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Dashboard');
    }
}
