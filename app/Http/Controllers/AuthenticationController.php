<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Enum;
use App\Models\User;
use App\Models\Role;
use App\Enums\UserRole;

class AuthenticationController extends Controller
{
    //
    public function registration(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|string|unique:users,email',
                'password' => 'required|min:8',
                'role' => ['required', new Enum(UserRole::class)],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'data' => $validator->errors(),
                    'error' => 'Validation Error'
                ], 422);
            }

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),

            ]);
            $role = Role::where('slug', $request->role)->first();
            $user->roles()->attach($role);

            $token = $user->createToken('auth_token')->plainTextToken;
            return response()->json([
                'token' => $token,
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function login(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|string|email|exists:users,email',
                'password' => 'required|min:8',
                'role' => ['required', new Enum(UserRole::class)],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'data' => $validator->errors(),
                    'error' => 'Validation Error'
                ], 422);
            }

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                    'data' => null,
                    'error' => 'User Not Found'
                ], 404);
            }

            if (!Hash::check($request->password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid password',
                    'data' => null,
                    'error' => 'Invalid Password'
                ], 401);
            }

            $role = Role::where('slug', $request->role)->first();

            if (!$role) {
                return response()->json([
                    'success' => false,
                    'message' => 'Role not found',
                    'data' => null,
                    'error' => 'Role Not Found'
                ], 404);
            }

            if (!$user->hasRole($role->slug)) {
                return response()->json([
                    'success' => false,
                    'message' => 'User does not have the specified role',
                    'data' => null,
                    'error' => 'Unauthorized'
                ], 403);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'token' => $token,
                    'user' => $user,
                    'role' => $role
                ],
                'error' => null
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function dashboard(Request $request) {
        try {
            $user = $request->user();
            if (!$user) {
                $user = auth('sanctum')->user() ?: auth('web')->user();
            }

            $isAdmin = !$user || $user->hasRole('admin');
            $assignedBankIds = [];
            if ($user && !$isAdmin) {
                $assignedBankIds = $user->bloodBanks()->pluck('blood_banks.id')->toArray();
            }

            // 1. Active refrigerators count
            $fridgeQuery = \App\Models\Refrigerator::query();
            if (!$isAdmin) {
                $fridgeQuery->whereIn('blood_bank_id', $assignedBankIds);
            }
            $activeFridgesCount = $fridgeQuery->count();
            $fridgeIds = $fridgeQuery->pluck('id')->toArray();

            // 2. Total blood bags & Expired bags
            $bagQuery = \App\Models\BloodBag::query();
            if (!$isAdmin) {
                $bagQuery->whereIn('refrigerator_id', $fridgeIds);
            }
            $totalBloodBags = $bagQuery->count();

            // Expired count
            $expiredBagsCount = (clone $bagQuery)->where(function ($q) {
                $q->where('status', \App\Enums\BloodBagStatus::Expired)
                  ->orWhere('expiry_date', '<', now());
            })->count();

            // 3. Available stock by blood group
            $stockQuery = (clone $bagQuery)
                ->where('status', \App\Enums\BloodBagStatus::Available)
                ->groupBy('blood_group')
                ->selectRaw('blood_group, SUM(quantity_ml) as total_ml, COUNT(*) as count')
                ->get()
                ->mapWithKeys(function ($item) {
                    return [$item->blood_group => [
                        'quantity_ml' => (int) $item->total_ml,
                        'count' => (int) $item->count
                    ]];
                })->toArray();

            // Ensure all major blood groups have at least 0 values for presentation
            $bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
            $availableStock = [];
            foreach ($bloodGroups as $bg) {
                $availableStock[$bg] = $stockQuery[$bg] ?? ['quantity_ml' => 0, 'count' => 0];
            }

            // 4. Average temperature for today
            $logQuery = \App\Models\TemperatureLog::whereIn('refrigerator_id', $fridgeIds)
                ->whereDate('recorded_at', today());
            $avgTempToday = $logQuery->avg('temperature');
            $avgTempToday = $avgTempToday ? round((float)$avgTempToday, 2) : null;

            // 5. Critical temperature alerts today
            $criticalAlerts = \App\Models\TemperatureLog::with('refrigerator.bloodBank')
                ->whereIn('refrigerator_id', $fridgeIds)
                ->where('temperature', '>', 8)
                ->whereDate('recorded_at', today())
                ->orderBy('recorded_at', 'desc')
                ->get()
                ->map(function ($log) {
                    return [
                        'refrigerator_id' => $log->refrigerator_id,
                        'refrigerator_name' => $log->refrigerator->name,
                        'blood_bank_name' => $log->refrigerator->bloodBank->name,
                        'temperature' => (float) $log->temperature,
                        'recorded_at' => $log->recorded_at->toDateTimeString(),
                    ];
                })->toArray();

            // 6. Refrigerator health score today
            $fridgeScores = [];
            foreach ($fridgeIds as $fid) {
                $fridgeLogs = \App\Models\TemperatureLog::where('refrigerator_id', $fid)
                    ->whereDate('recorded_at', today())
                    ->get();
                
                if ($fridgeLogs->isEmpty()) {
                    $fridgeScores[] = 100.0;
                } else {
                    $safeLogsCount = $fridgeLogs->filter(fn($l) => $l->temperature <= 6)->count();
                    $fridgeScores[] = ($safeLogsCount / $fridgeLogs->count()) * 100;
                }
            }
            $refrigeratorHealthScore = count($fridgeScores) > 0 ? round(array_sum($fridgeScores) / count($fridgeScores), 2) : 100.0;

            $dashboardData = [
                'total_blood_bags' => $totalBloodBags,
                'available_stock_by_blood_group' => $availableStock,
                'refrigerator_health_score' => $refrigeratorHealthScore,
                'critical_temperature_alerts' => $criticalAlerts,
                'average_temperature_for_today' => $avgTempToday,
                'total_expired_bags' => $expiredBagsCount,
                'active_refrigerators' => $activeFridgesCount,
            ];

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'data' => $dashboardData
                ]);
            }

            return view("dashboard", $dashboardData);
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'An unexpected error occurred while processing your request.',
                    'error' => $e->getMessage()
                ], 500);
            }
            return response()->view('errors.500', ['exception' => $e], 500);
        }
    }
}
