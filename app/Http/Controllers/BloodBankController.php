<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\BloodBank;

class BloodBankController extends Controller
{
    /**
     * Display a listing of the blood banks.
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $query = BloodBank::query();

            // Scope to assigned blood banks if staff
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id');
                $query->whereIn('id', $assignedBloodBankIds);
            }

            // Demonstrate whereHas: blood banks with at least one refrigerator in Critical status (>8°C)
            if ($request->has('critical')) {
                $query->whereHas('refrigerators.temperatureLogs', function ($q) {
                    $q->where('temperature', '>', 8);
                });
            }

            // Return count of refrigerators with eager loading
            $bloodBanks = $query->withCount('refrigerators')->get();

            return response()->json([
                'success' => true,
                'data' => $bloodBanks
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
     * Display the specified blood bank with nested relationships.
     */
    public function show(Request $request, $id)
    {
        try {
            $user = $request->user();
            
            // Scope check for staff
            if (!$user->hasRole('admin')) {
                $assignedBloodBankIds = $user->bloodBanks()->pluck('blood_banks.id')->toArray();
                if (!in_array($id, $assignedBloodBankIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Forbidden: You do not have access to this blood bank.',
                        'error' => 'Forbidden: Insufficient permissions.'
                    ], 403);
                }
            }

            // Demonstrate nested eager loading: Bank -> Refrigerators -> BloodBags
            $bloodBank = BloodBank::with('refrigerators.bloodBags')->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $bloodBank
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
     * Store a newly created blood bank in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'location' => 'required|string|max:255',
                'contact_number' => 'required|string|max:25',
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

            $bloodBank = BloodBank::create([
                'name' => $request->name,
                'location' => $request->location,
                'contact_number' => $request->contact_number,
                'created_by' => $userId,
                'updated_by' => $userId,
                'verified_by' => $userId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Blood bank created successfully',
                'data' => $bloodBank
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An unexpected error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
