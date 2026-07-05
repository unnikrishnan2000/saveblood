<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\BloodBank;
use App\Models\Refrigerator;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RefrigeratorApiTest extends TestCase
{
    use RefreshDatabase;

    protected BloodBank $bloodBank;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed roles and permissions
        $this->seed(RoleSeeder::class);

        // Create a blood bank to link refrigerator
        $adminUser = User::factory()->create();
        $this->bloodBank = BloodBank::create([
            'name' => 'Main Blood Bank',
            'location' => 'Main Wing',
            'contact_number' => '9999999999',
            'created_by' => $adminUser->id,
            'updated_by' => $adminUser->id,
            'verified_by' => $adminUser->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_create_refrigerator(): void
    {
        $response = $this->postJson('/api/refrigerators', [
            'blood_bank_id' => $this->bloodBank->id,
            'name' => 'FRIDGE-01',
            'code' => 'RFG01',
            'min_safe_temp' => 2,
            'max_safe_temp' => 6,
        ]);

        $response->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_refrigerator(): void
    {
        $user = User::factory()->create();
        $userRole = Role::where('slug', 'user')->first();
        $user->roles()->attach($userRole);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/refrigerators', [
            'blood_bank_id' => $this->bloodBank->id,
            'name' => 'FRIDGE-01',
            'code' => 'RFG01',
            'min_safe_temp' => 2,
            'max_safe_temp' => 6,
        ]);

        $response->assertStatus(403)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Forbidden: Insufficient permissions.',
                     'error' => 'Forbidden: Insufficient permissions.'
                 ]);
    }

    public function test_user_with_permission_can_create_refrigerator(): void
    {
        $user = User::factory()->create();
        $staffRole = Role::where('slug', 'staff')->first();
        $user->roles()->attach($staffRole);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/refrigerators', [
            'blood_bank_id' => $this->bloodBank->id,
            'name' => 'FRIDGE-01',
            'code' => 'RFG01',
            'min_safe_temp' => 2,
            'max_safe_temp' => 6,
        ]);

        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Refrigerator created successfully',
                 ]);

        $this->assertDatabaseHas('refrigerators', [
            'blood_bank_id' => $this->bloodBank->id,
            'name' => 'FRIDGE-01',
            'code' => 'RFG01',
            'min_safe_temp' => 2,
            'max_safe_temp' => 6,
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'verified_by' => $user->id,
        ]);
    }

    public function test_validation_errors_for_refrigerator_creation(): void
    {
        $user = User::factory()->create();
        $staffRole = Role::where('slug', 'staff')->first();
        $user->roles()->attach($staffRole);

        Sanctum::actingAs($user);

        // Test missing fields
        $response = $this->postJson('/api/refrigerators', []);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Validation failed',
                     'error' => 'Validation Error'
                 ]);

        // Test non-existent blood bank ID
        $response = $this->postJson('/api/refrigerators', [
            'blood_bank_id' => 99999,
            'name' => 'FRIDGE-01',
            'code' => 'RFG01',
            'min_safe_temp' => 2,
            'max_safe_temp' => 6,
        ]);

        $response->assertStatus(422);

        // Test max_safe_temp less than min_safe_temp
        $response = $this->postJson('/api/refrigerators', [
            'blood_bank_id' => $this->bloodBank->id,
            'name' => 'FRIDGE-01',
            'code' => 'RFG01',
            'min_safe_temp' => 6,
            'max_safe_temp' => 2,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['max_safe_temp'], 'data');
    }
}
