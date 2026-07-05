<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\TemperatureLog;

class TemperatureLogController extends Controller
{
    /**
     * Store a newly created temperature log in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'refrigerator_id' => 'required|exists:refrigerators,id',
                'temperature' => 'required|numeric',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'data' => $validator->errors(),
                    'error' => 'Validation Error'
                ], 422);
            }

            $temperatureLog = TemperatureLog::create([
                'refrigerator_id' => $request->refrigerator_id,
                'temperature' => $request->temperature,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Temperature log created successfully',
                'data' => $temperatureLog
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
