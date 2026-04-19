<?php

namespace App\Http\Controllers;

use App\Models\PayCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PayCardController extends Controller
{
    /**
     * Display the pay cards management page
     */
    public function index()
    {
        $payCards = PayCard::where('is_active', true)->get();
        return view('admin.pay-cards.index', compact('payCards'));
    }

    /**
     * Get pay cards via API
     */
    public function api()
    {
        $payCards = PayCard::where('is_active', true)->get();

        return response()->json([
            'success' => true,
            'data' => $payCards
        ]);
    }

    /**
     * Update a pay card
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'round_name' => 'required|string|max:255',
            'postable' => 'required|numeric|min:0|max:99.99',
            'small_packet' => 'required|numeric|min:0|max:99.99',
            'packet' => 'required|numeric|min:0|max:99.99',
            'standard' => 'required|numeric|min:0|max:99.99',
            'heavy' => 'nullable|numeric|min:0|max:99.99',
            'collections' => 'required|numeric|min:0|max:99.99',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $payCard = PayCard::findOrFail($id);
        $payCard->update($request->only([
            'round_name', 'postable', 'small_packet', 'packet',
            'standard', 'heavy', 'collections'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Pay card updated successfully',
            'data' => $payCard
        ]);
    }

    /**
     * Create a new pay card
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'round_number' => 'required|string|unique:pay_cards,round_number',
            'round_name' => 'required|string|max:255',
            'postable' => 'required|numeric|min:0|max:99.99',
            'small_packet' => 'required|numeric|min:0|max:99.99',
            'packet' => 'required|numeric|min:0|max:99.99',
            'standard' => 'required|numeric|min:0|max:99.99',
            'heavy' => 'nullable|numeric|min:0|max:99.99',
            'collections' => 'required|numeric|min:0|max:99.99',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $payCard = PayCard::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Pay card created successfully',
            'data' => $payCard
        ]);
    }

    /**
     * Calculate earnings for a test scenario
     */
    public function calculateTest(Request $request, $id)
    {
        $payCard = PayCard::findOrFail($id);

        $parcels = $request->input('parcels', []);
        $testParcels = [];

        // Convert simple counts to parcel array
        foreach ($parcels as $type => $count) {
            for ($i = 0; $i < $count; $i++) {
                $testParcels[] = ['type' => $type];
            }
        }

        $result = PayCard::calculateManifestEarnings($payCard->round_number, $testParcels);

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }
}