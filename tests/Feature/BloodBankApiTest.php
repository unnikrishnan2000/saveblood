<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\BloodBank;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BloodBankApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed roles and permissions
        $this->seed(RoleSeeder::class);
    }

    public function test_unauthenticated_user_cannot_create_blood_bank(): void
    {
        $response = $this->postJson('/api/blood-banks', [
            'name' => 'City Hospital Blood Bank',
            'location' => 'Building A, 1st Floor',
            'contact_number' => '1234567890',
        ]);

        $response->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_blood_bank(): void
    {
        $user = User::factory()->create();
        $userRole = Role::where('slug', 'user')->first();
        $user->roles()->attach($userRole);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/blood-banks', [
            'name' => 'City Hospital Blood Bank',
            'location' => 'Building A, 1st Floor',
            'contact_number' => '1234567890',
        ]);

        $response->assertStatus(403)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Forbidden: Insufficient permissions.',
                     'error' => 'Forbidden: Insufficient permissions.'
                 ]);
    }

    public function test_user_with_permission_can_create_blood_bank(): void
    {
        $user = User::factory()->create();
        $staffRole = Role::where('slug', 'staff')->first();
        $user->roles()->attach($staffRole);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/blood-banks', [
            'name' => 'City Hospital Blood Bank',
            'location' => 'Building A, 1st Floor',
            'contact_number' => '1234567890',
        ]);

        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Blood bank created successfully',
                 ]);

        $this->assertDatabaseHas('blood_banks', [
            'name' => 'City Hospital Blood Bank',
            'location' => 'Building A, 1st Floor',
            'contact_number' => '1234567890',
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'verified_by' => $user->id,
        ]);
    }

    public function test_validation_errors_for_blood_bank_creation(): void
    {
        $user = User::factory()->create();
        $staffRole = Role::where('slug', 'staff')->first();
        $user->roles()->attach($staffRole);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/blood-banks', []);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Validation failed',
                     'error' => 'Validation Error'
                 ]);
    }
}
