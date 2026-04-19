<?php
// ADD THESE ROUTES TO YOUR EXISTING routes/api.php FILE

use App\Http\Controllers\PayCardController;
use App\Models\PayCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

// Pay Cards API Routes
Route::get('/pay-cards', [PayCardController::class, 'api']);
Route::post('/pay-cards', [PayCardController::class, 'store']);
Route::put('/pay-cards/{id}', [PayCardController::class, 'update']);
Route::post('/pay-cards/{id}/calculate', [PayCardController::class, 'calculateTest']);

// UPDATED: Enhanced manifest upload with pay card integration
Route::post('/manifest-upload', function(Request $request) {
    try {
        // Validate request data
        $validator = Validator::make($request->all(), [
            'round' => 'required|string',
            'date' => 'required|date',
            'parcels' => 'required|array',
            'parcels.*.barcode' => 'required|string',
            'parcels.*.status' => 'required|string',
            'parcels.*.address' => 'required|string',
            'parcels.*.postcode' => 'nullable|string',
            'parcels.*.type' => 'nullable|string',
            'parcels.*.sender' => 'nullable|string',
            'parcels.*.flag' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        $roundNumber = $request->input('round');
        $date = $request->input('date');
        $parcels = $request->input('parcels');

        // Get pay card for this round
        $payCard = PayCard::getRatesForRound($roundNumber);

        if (!$payCard) {
            return response()->json([
                'success' => false,
                'message' => "No active pay card found for round {$roundNumber}"
            ], 400);
        }

        // Calculate accurate earnings using pay card
        $totalEarnings = 0;
        $typeBreakdown = [];
        $validParcels = [];

        foreach ($parcels as $parcel) {
            // Skip parcels with missing required data
            if (empty($parcel['barcode']) || empty($parcel['status'])) {
                continue;
            }

            $type = strtolower(trim($parcel['type'] ?? 'standard'));
            $earning = $payCard->calculateParcelEarning($type);

            $totalEarnings += $earning;

            // Track breakdown
            if (!isset($typeBreakdown[$type])) {
                $typeBreakdown[$type] = ['count' => 0, 'earnings' => 0];
            }
            $typeBreakdown[$type]['count']++;
            $typeBreakdown[$type]['earnings'] += $earning;

            $validParcels[] = $parcel;
        }

        $totalEarnings = round($totalEarnings, 2);

        // Calculate delivery metrics
        $completedCount = count(array_filter($validParcels, function($parcel) {
            return $parcel['status'] === 'Delivered/collected';
        }));

        $completionRate = count($validParcels) > 0
            ? round(($completedCount / count($validParcels)) * 100, 1)
            : 0;

        // Calculate multi-drop efficiency
        $multiDropData = calculateMultiDropEfficiency($validParcels);

        // Start database transaction
        DB::beginTransaction();

        try {
            // Check if manifest already exists
            $existingManifest = DB::table('manifests')
                ->where('round_number', $roundNumber)
                ->where('date', $date)
                ->first();

            if ($existingManifest) {
                // Update existing manifest
                DB::table('manifests')
                    ->where('id', $existingManifest->id)
                    ->update([
                        'parcels' => count($validParcels),
                        'completed' => $completedCount,
                        'earnings' => $totalEarnings,
                        'completion_rate' => $completionRate,
                        'multi_drop_groups' => $multiDropData['groups'],
                        'efficiency' => $multiDropData['efficiency'],
                        'updated_at' => now(),
                    ]);

                $manifestId = $existingManifest->id;

                // Delete existing parcels for this manifest
                DB::table('parcels')
                    ->where('manifest_id', $manifestId)
                    ->delete();
            } else {
                // Create new manifest
                $manifestId = DB::table('manifests')->insertGetId([
                    'round_number' => $roundNumber,
                    'date' => $date,
                    'parcels' => count($validParcels),
                    'completed' => $completedCount,
                    'earnings' => $totalEarnings,
                    'completion_rate' => $completionRate,
                    'multi_drop_groups' => $multiDropData['groups'],
                    'efficiency' => $multiDropData['efficiency'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Insert parcels with individual earnings
            $parcelData = [];
            foreach ($validParcels as $parcel) {
                $type = strtolower(trim($parcel['type'] ?? 'standard'));
                $earning = $payCard->calculateParcelEarning($type);

                $parcelData[] = [
                    'manifest_id' => $manifestId,
                    'round_number' => $roundNumber,
                    'date' => $date,
                    'barcode' => $parcel['barcode'],
                    'status' => $parcel['status'],
                    'address' => $parcel['address'],
                    'postcode' => $parcel['postcode'] ?? '',
                    'type' => $parcel['type'] ?? 'Standard',
                    'sender' => $parcel['sender'] ?? '',
                    'flag' => $parcel['flag'] ?? '',
                    'individual_earning' => $earning,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (!empty($parcelData)) {
                // Insert parcels in batches
                $chunks = array_chunk($parcelData, 500);
                foreach ($chunks as $chunk) {
                    DB::table('parcels')->insert($chunk);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Manifest uploaded successfully with accurate earnings',
                'data' => [
                    'manifest_id' => $manifestId,
                    'parcels_processed' => count($validParcels),
                    'earnings' => $totalEarnings,
                    'accurate_calculation' => true,
                    'pay_card_used' => [
                        'round' => $payCard->round_number,
                        'name' => $payCard->round_name
                    ],
                    'earnings_breakdown' => $typeBreakdown,
                    'completion_rate' => $completionRate,
                    'multi_drop_groups' => $multiDropData['groups'],
                    'efficiency' => $multiDropData['efficiency'],
                    'date' => $date
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Error processing manifest: ' . $e->getMessage()
        ], 500);
    }
});

/**
 * Calculate multi-drop efficiency from parcels
 */
function calculateMultiDropEfficiency($parcels) {
    $addressGroups = [];

    // Group parcels by address/postcode
    foreach ($parcels as $parcel) {
        $key = trim($parcel['address'] ?? '') . '|' . trim($parcel['postcode'] ?? '');
        if (!isset($addressGroups[$key])) {
            $addressGroups[$key] = [];
        }
        $addressGroups[$key][] = $parcel;
    }

    // Count multi-drop groups (addresses with more than 1 parcel)
    $multiDropGroups = 0;
    $parcelsInGroups = 0;

    foreach ($addressGroups as $parcelsAtAddress) {
        if (count($parcelsAtAddress) > 1) {
            $multiDropGroups++;
            $parcelsInGroups += count($parcelsAtAddress);
        }
    }

    $efficiency = count($parcels) > 0
        ? round(($parcelsInGroups / count($parcels)) * 100, 1)
        : 0;

    return [
        'groups' => $multiDropGroups,
        'parcels_in_groups' => $parcelsInGroups,
        'efficiency' => $efficiency
    ];
}

// UPDATED: Enhanced dashboard data with accurate earnings
Route::get('/dashboard-data', function() {
    try {
        // Get recent rounds with accurate earnings
        $recentRounds = DB::table('manifests')
            ->select([
                'id',
                'round_number',
                'date',
                'parcels',
                'completed',
                'earnings',
                'completion_rate',
                'multi_drop_groups',
                'efficiency'
            ])
            ->orderBy('date', 'desc')
            ->orderBy('round_number', 'asc')
            ->limit(30)
            ->get();

        // Calculate earnings summary with accurate data
        $thisWeekStart = now()->startOfWeek();
        $thisMonthStart = now()->startOfMonth();
        $lastMonthStart = now()->subMonth()->startOfMonth();
        $lastMonthEnd = now()->subMonth()->endOfMonth();

        $earningsSummary = [
            'this_week' => DB::table('manifests')
                ->where('date', '>=', $thisWeekStart)
                ->sum('earnings'),
            'this_month' => DB::table('manifests')
                ->where('date', '>=', $thisMonthStart)
                ->sum('earnings'),
            'last_month' => DB::table('manifests')
                ->whereBetween('date', [$lastMonthStart, $lastMonthEnd])
                ->sum('earnings'),
            'total' => DB::table('manifests')->sum('earnings')
        ];

        // Format earnings as strings with 2 decimal places
        foreach ($earningsSummary as $key => $value) {
            $earningsSummary[$key] = number_format($value, 2, '.', '');
        }

        // Multi-drop efficiency
        $multiDropEfficiency = [
            'average_efficiency' => round(DB::table('manifests')->avg('efficiency') ?? 0, 1),
            'total_groups' => DB::table('manifests')->sum('multi_drop_groups'),
            'parcels_in_groups' => DB::table('manifests')
                ->selectRaw('SUM(ROUND(parcels * efficiency / 100)) as total')
                ->value('total') ?? 0
        ];

        // Status breakdown
        $statusBreakdown = DB::table('parcels')
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return response()->json([
            'success' => true,
            'data' => [
                'recent_rounds' => $recentRounds,
                'earnings_summary' => $earningsSummary,
                'multi_drop_efficiency' => $multiDropEfficiency,
                'status_breakdown' => $statusBreakdown
            ]
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Error loading dashboard data: ' . $e->getMessage()
        ], 500);
    }
});

// Get detailed parcel data for a specific date
Route::get('/parcels-by-date', function(Request $request) {
    $date = $request->query('date');

    if (!$date) {
        return response()->json([
            'success' => false,
            'message' => 'Date parameter is required'
        ], 400);
    }

    try {
        // Get all parcels for the specified date with individual earnings
        $parcels = DB::table('parcels')
            ->where('date', $date)
            ->orderBy('round_number')
            ->orderBy('barcode')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'parcels' => $parcels->toArray(),
                'total_count' => $parcels->count(),
                'total_earnings' => $parcels->sum('individual_earning')
            ]
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Error fetching parcels: ' . $e->getMessage()
        ], 500);
    }
});
?>