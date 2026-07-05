<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\BloodBank;
use App\Models\Refrigerator;
use App\Models\TemperatureLog;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TemperatureLogApiTest extends TestCase
{
    use RefreshDatabase;

    protected Refrigerator $refrigerator;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed roles and permissions
        $this->seed(RoleSeeder::class);

        // Create dependencies
        $adminUser = User::factory()->create();
        $bloodBank = BloodBank::create([
            'name' => 'Main Blood Bank',
            'location' => 'Main Wing',
            'contact_number' => '9999999999',
            'created_by' => $adminUser->id,
            'updated_by' => $adminUser->id,
            'verified_by' => $adminUser->id,
        ]);

        $this->refrigerator = Refrigerator::create([
            'blood_bank_id' => $bloodBank->id,
            'name' => 'FRIDGE-01',
            'code' => 'RFG01',
            'min_safe_temp' => 2,
            'max_safe_temp' => 6,
            'created_by' => $adminUser->id,
            'updated_by' => $adminUser->id,
            'verified_by' => $adminUser->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_log_temperature(): void
    {
        $response = $this->postJson('/api/temperature-logs', [
            'refrigerator_id' => $this->refrigerator->id,
            'temperature' => 4.5,
        ]);

        $response->assertStatus(401);
    }

    public function test_user_without_permission_cannot_log_temperature(): void
    {
        $user = User::factory()->create();
        $userRole = Role::where('slug', 'user')->first();
        $user->roles()->attach($userRole);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/temperature-logs', [
            'refrigerator_id' => $this->refrigerator->id,
            'temperature' => 4.5,
        ]);

        $response->assertStatus(403)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Forbidden: Insufficient permissions.',
                     'error' => 'Forbidden: Insufficient permissions.'
                 ]);
    }

    public function test_user_with_permission_can_log_temperature(): void
    {
        $user = User::factory()->create();
        $staffRole = Role::where('slug', 'staff')->first();
        $user->roles()->attach($staffRole);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/temperature-logs', [
            'refrigerator_id' => $this->refrigerator->id,
            'temperature' => 4.5,
        ]);

        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Temperature log created successfully',
                 ]);

        $this->assertDatabaseHas('temperature_logs', [
            'refrigerator_id' => $this->refrigerator->id,
            'temperature' => 4.5,
        ]);
    }

    public function test_validation_errors_for_temperature_logging(): void
    {
        $user = User::factory()->create();
        $staffRole = Role::where('slug', 'staff')->first();
        $user->roles()->attach($staffRole);

        Sanctum::actingAs($user);

        // Test missing fields
        $response = $this->postJson('/api/temperature-logs', []);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Validation failed',
                     'error' => 'Validation Error'
                 ]);

        // Test non-existent refrigerator
        $response = $this->postJson('/api/temperature-logs', [
            'refrigerator_id' => 99999,
            'temperature' => 4.5,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['refrigerator_id'], 'data');

        // Test non-numeric temperature
        $response = $this->postJson('/api/temperature-logs', [
            'refrigerator_id' => $this->refrigerator->id,
            'temperature' => 'not-a-number',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['temperature'], 'data');
    }
}
