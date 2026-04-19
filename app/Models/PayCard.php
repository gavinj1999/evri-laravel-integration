<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayCard extends Model
{
    protected $fillable = [
        'round_number',
        'round_name',
        'postable',
        'small_packet',
        'packet',
        'standard',
        'heavy',
        'collections',
        'is_active'
    ];

    protected $casts = [
        'postable' => 'decimal:2',
        'small_packet' => 'decimal:2',
        'packet' => 'decimal:2',
        'standard' => 'decimal:2',
        'heavy' => 'decimal:2',
        'collections' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Calculate earning for a specific parcel type
     */
    public function calculateParcelEarning($type): float
    {
        $type = strtolower(trim($type));

        switch ($type) {
            case 'postable':
                return (float) $this->postable;
            case 'small packet':
            case 'small_packet':
                return (float) $this->small_packet;
            case 'packet':
                return (float) $this->packet;
            case 'standard':
            case 'parcels':
            case 'standard/parcels':
                return (float) $this->standard;
            case 'heavy':
                return (float) ($this->heavy ?? $this->standard);
            case 'collection':
            case 'collections':
                return (float) $this->collections;
            default:
                return (float) $this->standard; // Default to standard rate
        }
    }

    /**
     * Get active pay card for a round
     */
    public static function getRatesForRound($roundNumber)
    {
        return static::where('round_number', $roundNumber)
                    ->where('is_active', true)
                    ->first();
    }

    /**
     * Calculate total earnings for a set of parcels
     */
    public static function calculateManifestEarnings($roundNumber, $parcels)
    {
        $payCard = static::getRatesForRound($roundNumber);

        if (!$payCard) {
            // Fallback to default rates if pay card not found
            return [
                'total' => count($parcels) * 1.00,
                'breakdown' => ['default' => count($parcels) * 1.00],
                'pay_card' => null
            ];
        }

        $totalEarnings = 0;
        $breakdown = [];

        foreach ($parcels as $parcel) {
            $type = $parcel['type'] ?? 'standard';
            $earning = $payCard->calculateParcelEarning($type);
            $totalEarnings += $earning;

            $breakdown[$type] = ($breakdown[$type] ?? 0) + $earning;
        }

        return [
            'total' => round($totalEarnings, 2),
            'breakdown' => $breakdown,
            'pay_card' => $payCard
        ];
    }
}