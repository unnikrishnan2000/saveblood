<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\BloodBag;
use App\Models\Refrigerator;
use App\Enums\BloodBagStatus;
use Illuminate\Validation\Rules\Enum;

class BloodBagController extends Controller
{
    /**
     * Display a listing of the blood bags.
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $query = BloodBag::query()->select([
                'id', 'refrigerator_id', 'bag_number', 'blood_group', 
                'donor_name', 'collection_date', 'expiry_date', 
                'quantity_ml', 'status', 'created_at'
            ]);

            // Role-based scoping
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id');
                $query->whereHas('refrigerator', function ($q) use ($assignedBloodBankIds) {
                    $q->whereIn('blood_bank_id', $assignedBloodBankIds);
                });
            }

            // Filters
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }
            if ($request->has('blood_group')) {
                $query->where('blood_group', strtoupper($request->blood_group));
            }
            if ($request->has('refrigerator_id')) {
                $query->where('refrigerator_id', $request->refrigerator_id);
            }

            return response()->json([
                'success' => true,
                'data' => $query->paginate(15)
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
     * Store a newly created blood bag in storage.
     */
    public function store(Request $request)
    {
        try {
            $user = $request->user();

            $validator = Validator::make($request->all(), [
                'refrigerator_id' => 'required|exists:refrigerators,id',
                'bag_number' => 'required|string|max:255|unique:blood_bags,bag_number',
                'blood_group' => 'required|string|max:10',
                'donor_name' => 'required|string|max:255',
                'collection_date' => 'required|date',
                'expiry_date' => 'required|date|after_or_equal:collection_date',
                'quantity_ml' => 'required|integer|min:1',
                'status' => ['required', new Enum(BloodBagStatus::class)],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'data' => $validator->errors(),
                    'error' => 'Validation Error'
                ], 422);
            }

            $refrigerator = Refrigerator::findOrFail($request->refrigerator_id);

            // Scope check for staff
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id')->toArray();
                if (!in_array($refrigerator->blood_bank_id, $assignedBloodBankIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Forbidden: You are not assigned to the blood bank for this refrigerator.',
                        'error' => 'Forbidden: Insufficient permissions.'
                    ], 403);
                }
            }

            $bloodBag = BloodBag::create([
                'refrigerator_id' => $request->refrigerator_id,
                'bag_number' => $request->bag_number,
                'blood_group' => $request->blood_group,
                'donor_name' => $request->donor_name,
                'collection_date' => $request->collection_date,
                'expiry_date' => $request->expiry_date,
                'quantity_ml' => $request->quantity_ml,
                'status' => $request->status,
                'created_by' => $user->id,
                'updated_by' => $user->id,
                'verified_by' => $user->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Blood bag created successfully',
                'data' => $bloodBag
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
     * Display the specified blood bag.
     */
    public function show(Request $request, $id)
    {
        try {
            $user = $request->user();
            $bloodBag = BloodBag::with('refrigerator.bloodBank')->findOrFail($id);

            // Scope check for staff
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id')->toArray();
                if (!in_array($bloodBag->refrigerator->blood_bank_id, $assignedBloodBankIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Forbidden: You do not have access to this blood bank.',
                        'error' => 'Forbidden: Insufficient permissions.'
                    ], 403);
                }
            }

            return response()->json([
                'success' => true,
                'data' => $bloodBag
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
     * Update the specified blood bag in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $user = $request->user();
            $bloodBag = BloodBag::findOrFail($id);

            // Scope check for staff
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id')->toArray();
                if (!in_array($bloodBag->refrigerator->blood_bank_id, $assignedBloodBankIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Forbidden: You do not have access to this blood bank.',
                        'error' => 'Forbidden: Insufficient permissions.'
                    ], 403);
                }
            }

            $validator = Validator::make($request->all(), [
                'refrigerator_id' => 'sometimes|required|exists:refrigerators,id',
                'bag_number' => 'sometimes|required|string|max:255|unique:blood_bags,bag_number,' . $id,
                'blood_group' => 'sometimes|required|string|max:10',
                'donor_name' => 'sometimes|required|string|max:255',
                'collection_date' => 'sometimes|required|date',
                'expiry_date' => 'sometimes|required|date|after_or_equal:collection_date',
                'quantity_ml' => 'sometimes|required|integer|min:1',
                'status' => ['sometimes', 'required', new Enum(BloodBagStatus::class)],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'data' => $validator->errors(),
                    'error' => 'Validation Error'
                ], 422);
            }

            // If refrigerator_id is being updated, verify access to target refrigerator
            if ($request->has('refrigerator_id')) {
                $newRefrigerator = Refrigerator::findOrFail($request->refrigerator_id);
                if (!$user->hasRole('admin')) {
                    $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id')->toArray();
                    if (!in_array($newRefrigerator->blood_bank_id, $assignedBloodBankIds)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Forbidden: You do not have access to target refrigerator\'s blood bank.',
                            'error' => 'Forbidden: Insufficient permissions.'
                        ], 403);
                    }
                }
            }

            $bloodBag->fill($request->all());
            $bloodBag->updated_by = $user->id;
            $bloodBag->save();

            return response()->json([
                'success' => true,
                'message' => 'Blood bag updated successfully',
                'data' => $bloodBag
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
     * Remove the specified blood bag from storage.
     */
    public function destroy(Request $request, $id)
    {
        try {
            $user = $request->user();
            $bloodBag = BloodBag::findOrFail($id);

            // Scope check for staff
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id')->toArray();
                if (!in_array($bloodBag->refrigerator->blood_bank_id, $assignedBloodBankIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Forbidden: You do not have access to this blood bank.',
                        'error' => 'Forbidden: Insufficient permissions.'
                    ], 403);
                }
            }

            $bloodBag->delete();

            return response()->json([
                'success' => true,
                'message' => 'Blood bag deleted successfully'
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
     * Display a listing of blood bags expiring within 24h.
     */
    public function expiringSoon(Request $request)
    {
        try {
            $user = $request->user();
            $query = BloodBag::query()
                ->where('status', '!=', BloodBagStatus::Expired)
                ->whereBetween('expiry_date', [now(), now()->addDay()]);

            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id');
                $query->whereHas('refrigerator', function ($q) use ($assignedBloodBankIds) {
                    $q->whereIn('blood_bank_id', $assignedBloodBankIds);
                });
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
     * Display a listing of expired blood bags.
     */
    public function expired(Request $request)
    {
        try {
            $user = $request->user();
            $query = BloodBag::query()
                ->where(function ($q) {
                    $q->where('expiry_date', '<', now())
                      ->orWhere('status', BloodBagStatus::Expired);
                });

            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id');
                $query->whereHas('refrigerator', function ($q) use ($assignedBloodBankIds) {
                    $q->whereIn('blood_bank_id', $assignedBloodBankIds);
                });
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
     * Calculate and return near-risk inventory percentage.
     */
    public function nearRiskPercentage(Request $request)
    {
        try {
            $user = $request->user();
            
            $totalQuery = BloodBag::query()->where('status', '!=', BloodBagStatus::Expired);
            $expiringSoonQuery = BloodBag::query()
                ->where('status', '!=', BloodBagStatus::Expired)
                ->whereBetween('expiry_date', [now(), now()->addDay()]);

            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id');
                
                $totalQuery->whereHas('refrigerator', function ($q) use ($assignedBloodBankIds) {
                    $q->whereIn('blood_bank_id', $assignedBloodBankIds);
                });
                $expiringSoonQuery->whereHas('refrigerator', function ($q) use ($assignedBloodBankIds) {
                    $q->whereIn('blood_bank_id', $assignedBloodBankIds);
                });
            }

            $totalActiveCount = $totalQuery->count();
            $expiringSoonCount = $expiringSoonQuery->count();
            $percentage = $totalActiveCount > 0 ? round(($expiringSoonCount / $totalActiveCount) * 100, 2) : 0;

            return response()->json([
                'success' => true,
                'data' => [
                    'expiring_soon_count' => $expiringSoonCount,
                    'active_count' => $totalActiveCount,
                    'percentage' => $percentage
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
