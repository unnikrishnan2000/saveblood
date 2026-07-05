<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\BloodBank;
use App\Models\Refrigerator;
use App\Models\BloodBag;
use App\Models\TemperatureLog;
use App\Enums\BloodBagStatus;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BloodBagModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $staffUser;
    protected User $monitorUser;
    protected BloodBank $bank1;
    protected BloodBank $bank2;
    protected Refrigerator $fridge1;
    protected Refrigerator $fridge2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        // Roles
        $adminRole = Role::where('slug', 'admin')->first();
        $staffRole = Role::where('slug', 'staff')->first();
        $userRole = Role::where('slug', 'user')->first(); // monitoring user

        // Users
        $this->adminUser = User::factory()->create();
        $this->adminUser->roles()->attach($adminRole);

        $this->staffUser = User::factory()->create();
        $this->staffUser->roles()->attach($staffRole);

        $this->monitorUser = User::factory()->create();
        $this->monitorUser->roles()->attach($userRole);

        // Blood Banks
        $this->bank1 = BloodBank::create([
            'name' => 'City Central Blood Bank', 'location' => 'Main St', 'contact_number' => '111',
            'created_by' => $this->adminUser->id, 'updated_by' => $this->adminUser->id, 'verified_by' => $this->adminUser->id
        ]);
        $this->bank2 = BloodBank::create([
            'name' => 'Metro Blood Bank', 'location' => 'Sub St', 'contact_number' => '222',
            'created_by' => $this->adminUser->id, 'updated_by' => $this->adminUser->id, 'verified_by' => $this->adminUser->id
        ]);

        // Assign staff to Bank 1 ONLY
        $this->staffUser->bloodBanks()->attach($this->bank1, [
            'created_by' => $this->adminUser->id,
            'updated_by' => $this->adminUser->id,
            'verified_by' => $this->adminUser->id,
        ]);

        // Refrigerators
        $this->fridge1 = Refrigerator::create([
            'blood_bank_id' => $this->bank1->id, 'name' => 'SafeSafe-01', 'code' => 'FRG01', 'min_safe_temp' => 2, 'max_safe_temp' => 6,
            'created_by' => $this->adminUser->id, 'updated_by' => $this->adminUser->id, 'verified_by' => $this->adminUser->id
        ]);
        $this->fridge2 = Refrigerator::create([
            'blood_bank_id' => $this->bank2->id, 'name' => 'SafeSafe-02', 'code' => 'FRG02', 'min_safe_temp' => 2, 'max_safe_temp' => 6,
            'created_by' => $this->adminUser->id, 'updated_by' => $this->adminUser->id, 'verified_by' => $this->adminUser->id
        ]);
    }

    public function test_accessor_and_mutators_on_blood_bag(): void
    {
        $bag = BloodBag::create([
            'refrigerator_id' => $this->fridge1->id,
            'bag_number' => 'BAG-X100',
            'blood_group' => 'a-', // Lowercase input
            'donor_name' => 'Donor A',
            'collection_date' => now()->subDays(5),
            'expiry_date' => now()->addDays(20),
            'quantity_ml' => 450,
            'status' => BloodBagStatus::Available,
            'created_by' => $this->adminUser->id,
            'updated_by' => $this->adminUser->id,
            'verified_by' => $this->adminUser->id
        ]);

        // Check blood_group is mutated to uppercase
        $this->assertEquals('A-', $bag->blood_group);

        // Check daysUntilExpiry accessor
        $this->assertEquals(20, $bag->days_until_expiry);
    }

    public function test_temperature_log_status_accessor(): void
    {
        $logSafe = new TemperatureLog(['temperature' => 4.5]);
        $logWarning = new TemperatureLog(['temperature' => 7.2]);
        $logCritical = new TemperatureLog(['temperature' => 9.0]);

        $this->assertEquals('safe', $logSafe->status);
        $this->assertEquals('warning', $logWarning->status);
        $this->assertEquals('critical', $logCritical->status);
    }

    public function test_eager_loading_and_with_count_on_refrigerators(): void
    {
        // Create blood bags in fridge 1
        BloodBag::create([
            'refrigerator_id' => $this->fridge1->id, 'bag_number' => 'BAG-001', 'blood_group' => 'O+', 'donor_name' => 'Jane',
            'collection_date' => now(), 'expiry_date' => now()->addDays(35), 'quantity_ml' => 450, 'status' => BloodBagStatus::Available,
            'created_by' => $this->adminUser->id, 'updated_by' => $this->adminUser->id, 'verified_by' => $this->adminUser->id
        ]);
        BloodBag::create([
            'refrigerator_id' => $this->fridge1->id, 'bag_number' => 'BAG-002', 'blood_group' => 'O+', 'donor_name' => 'Jane',
            'collection_date' => now(), 'expiry_date' => now()->addDays(35), 'quantity_ml' => 450, 'status' => BloodBagStatus::Reserved,
            'created_by' => $this->adminUser->id, 'updated_by' => $this->adminUser->id, 'verified_by' => $this->adminUser->id
        ]);

        Sanctum::actingAs($this->adminUser);

        $response = $this->getJson('/api/refrigerators');
        $response->assertStatus(200);

        // Verify available_bags_count is 1 (only BAG-001 is available)
        $data = $response->json('data');
        $this->assertEquals(1, $data[0]['available_bags_count']);
        $this->assertCount(2, $data[0]['blood_bags']); // Eager loaded relation
    }

    public function test_where_has_critical_status_blood_banks(): void
    {
        // Add critical temperature to fridge 1
        TemperatureLog::create([
            'refrigerator_id' => $this->fridge1->id,
            'temperature' => 9.5,
            'recorded_at' => now(),
        ]);

        Sanctum::actingAs($this->adminUser);

        // Filter blood banks by critical status
        $response = $this->getJson('/api/blood-banks?critical=1');
        $response->assertStatus(200);

        $data = $response->json('data');
        // Only bank 1 should be returned because only fridge 1 has a temperature log > 8
        $this->assertCount(1, $data);
        $this->assertEquals('City Central Blood Bank', $data[0]['name']);
    }

    public function test_scoping_for_staff_user(): void
    {
        Sanctum::actingAs($this->staffUser);

        // Staff should only see bank 1 (not bank 2)
        $response = $this->getJson('/api/blood-banks');
        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('City Central Blood Bank', $response->json('data.0.name'));

        // Staff trying to view bank 2 directly should receive 403
        $response = $this->getJson("/api/blood-banks/{$this->bank2->id}");
        $response->assertStatus(403);
    }

    public function test_blood_bag_crud_and_validation(): void
    {
        Sanctum::actingAs($this->staffUser);

        // Create blood bag in fridge 1 (success)
        $response = $this->postJson('/api/blood-bags', [
            'refrigerator_id' => $this->fridge1->id,
            'bag_number' => 'BAG-S01',
            'blood_group' => 'B+',
            'donor_name' => 'Alice',
            'collection_date' => '2026-07-01',
            'expiry_date' => '2026-08-01',
            'quantity_ml' => 500,
            'status' => 'available',
        ]);
        $response->assertStatus(201);

        // Create blood bag in fridge 2 (fails with 403 because staff is not assigned to Bank 2)
        $response = $this->postJson('/api/blood-bags', [
            'refrigerator_id' => $this->fridge2->id,
            'bag_number' => 'BAG-S02',
            'blood_group' => 'B+',
            'donor_name' => 'Alice',
            'collection_date' => '2026-07-01',
            'expiry_date' => '2026-08-01',
            'quantity_ml' => 500,
            'status' => 'available',
        ]);
        $response->assertStatus(403);
    }

    public function test_refrigerator_analytics_endpoint(): void
    {
        // Create 3 logs: 2 unsafe (>6), 1 safe (<=6)
        TemperatureLog::create(['refrigerator_id' => $this->fridge1->id, 'temperature' => 4.0, 'recorded_at' => now()->subMinutes(10)]);
        TemperatureLog::create(['refrigerator_id' => $this->fridge1->id, 'temperature' => 7.0, 'recorded_at' => now()->subMinutes(5)]);
        TemperatureLog::create(['refrigerator_id' => $this->fridge1->id, 'temperature' => 8.5, 'recorded_at' => now()->subMinutes(1)]);

        Sanctum::actingAs($this->adminUser);

        $response = $this->getJson("/api/refrigerators/{$this->fridge1->id}/analytics");
        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertEquals(6.5, $data['avg_temp']); // (4 + 7 + 8.5) / 3 = 6.5
        $this->assertEquals(8.5, $data['max_temp']);
        $this->assertEquals(4.0, $data['min_temp']);
        $this->assertEquals(3, $data['total_minutes']);
        $this->assertEquals(2, $data['unsafe_minutes']); // 7.0 and 8.5 are > 6
        $this->assertEquals(66.67, $data['risk_percentage']); // (2 / 3) * 100
    }

    public function test_expiry_sweep_artisan_command(): void
    {
        // Create a blood bag that has expired
        $bag = BloodBag::create([
            'refrigerator_id' => $this->fridge1->id,
            'bag_number' => 'BAG-EXPIRED',
            'blood_group' => 'AB+',
            'donor_name' => 'Bob',
            'collection_date' => now()->subDays(40),
            'expiry_date' => now()->subDays(5), // Expired 5 days ago
            'quantity_ml' => 450,
            'status' => BloodBagStatus::Available,
            'created_by' => $this->adminUser->id,
            'updated_by' => $this->adminUser->id,
            'verified_by' => $this->adminUser->id
        ]);

        $this->assertEquals(BloodBagStatus::Available, $bag->fresh()->status);

        // Run sweep command
        $this->artisan('blood-bags:sweep-expired');

        // Check if status flipped to expired
        $this->assertEquals(BloodBagStatus::Expired, $bag->fresh()->status);
    }

    public function test_dashboard_endpoint(): void
    {
        // Create some blood bags
        BloodBag::create([
            'refrigerator_id' => $this->fridge1->id, 'bag_number' => 'BAG-D1', 'blood_group' => 'O+', 'donor_name' => 'Alice',
            'collection_date' => now(), 'expiry_date' => now()->addDays(35), 'quantity_ml' => 450, 'status' => BloodBagStatus::Available,
            'created_by' => $this->adminUser->id, 'updated_by' => $this->adminUser->id, 'verified_by' => $this->adminUser->id
        ]);
        
        // Critical log
        TemperatureLog::create([
            'refrigerator_id' => $this->fridge1->id,
            'temperature' => 9.5,
            'recorded_at' => now(),
        ]);

        Sanctum::actingAs($this->adminUser);

        $response = $this->getJson('/api/dashboard');
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'total_blood_bags',
                         'available_stock_by_blood_group',
                         'refrigerator_health_score',
                         'critical_temperature_alerts',
                         'average_temperature_for_today',
                         'total_expired_bags',
                         'active_refrigerators',
                     ]
                 ]);

        $data = $response->json('data');
        $this->assertEquals(1, $data['total_blood_bags']);
        $this->assertEquals(2, $data['active_refrigerators']);
        $this->assertCount(1, $data['critical_temperature_alerts']);
    }
}
