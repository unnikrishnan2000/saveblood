<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Refrigerator;
use App\Models\TemperatureLog;

class RefrigeratorController extends Controller
{
    /**
     * Display a listing of the refrigerators.
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            
            // Base query withCount of available bags (to demonstrate withCount)
            $query = Refrigerator::query()
                ->withCount(['bloodBags as available_bags_count' => function ($q) {
                    $q->where('status', \App\Enums\BloodBagStatus::Available);
                }]);

            // Eager load relationships to demonstrate N+1 avoidance
            $query->with(['bloodBags', 'temperatureLogs']);

            // Scope to assigned blood banks if staff
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id');
                $query->whereIn('blood_bank_id', $assignedBloodBankIds);
            }

            return response()->json([
                'success' => true,
                'data' => $query->get()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created refrigerator in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'blood_bank_id' => 'required|exists:blood_banks,id',
                'name' => 'required|string|max:255',
                'code' => 'required|string|max:255|unique:refrigerators,code',
                'min_safe_temp' => 'required|integer',
                'max_safe_temp' => 'required|integer|gte:min_safe_temp',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'data' => $validator->errors(),
                    'error' => 'Validation Error'
                ], 422);
            }

            $userId = $request->user()->id;

            $refrigerator = Refrigerator::create([
                'blood_bank_id' => $request->blood_bank_id,
                'name' => $request->name,
                'code' => $request->code,
                'min_safe_temp' => $request->min_safe_temp,
                'max_safe_temp' => $request->max_safe_temp,
                'created_by' => $userId,
                'updated_by' => $userId,
                'verified_by' => $userId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Refrigerator created successfully',
                'data' => $refrigerator
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display temperature analytics for the refrigerator.
     */
    public function analytics(Request $request, $id)
    {
        try {
            $user = $request->user();
            $refrigerator = Refrigerator::findOrFail($id);

            // Scope check for staff
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id')->toArray();
                if (!in_array($refrigerator->blood_bank_id, $assignedBloodBankIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Forbidden: You do not have access to this refrigerator.',
                        'error' => 'Forbidden: Insufficient permissions.'
                    ], 403);
                }
            }

            // Time window filters (default to past 24 hours)
            $start = $request->input('start_date', now()->subDay()->toDateTimeString());
            $end = $request->input('end_date', now()->toDateTimeString());

            // Optimized single round-trip DB aggregation query
            $metrics = TemperatureLog::where('refrigerator_id', $id)
                ->whereBetween('recorded_at', [$start, $end])
                ->selectRaw('
                    AVG(temperature) as avg_temp,
                    MAX(temperature) as max_temp,
                    MIN(temperature) as min_temp,
                    COUNT(*) as total_minutes,
                    SUM(CASE WHEN temperature > 6 THEN 1 ELSE 0 END) as unsafe_minutes
                ')
                ->first();

            $totalMinutes = (int) $metrics->total_minutes;
            $unsafeMinutes = (int) $metrics->unsafe_minutes;
            $riskPercentage = $totalMinutes > 0 ? round(($unsafeMinutes / $totalMinutes) * 100, 2) : 0;

            return response()->json([
                'success' => true,
                'data' => [
                    'refrigerator_id' => $refrigerator->id,
                    'start_date' => $start,
                    'end_date' => $end,
                    'avg_temp' => $metrics->avg_temp ? round((float)$metrics->avg_temp, 2) : null,
                    'max_temp' => $metrics->max_temp ? round((float)$metrics->max_temp, 2) : null,
                    'min_temp' => $metrics->min_temp ? round((float)$metrics->min_temp, 2) : null,
                    'total_minutes' => $totalMinutes,
                    'unsafe_minutes' => $unsafeMinutes,
                    'risk_percentage' => $riskPercentage,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
