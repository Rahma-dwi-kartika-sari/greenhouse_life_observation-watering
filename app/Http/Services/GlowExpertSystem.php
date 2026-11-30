<?php

namespace App\Services;

class GlowExpertSystem
{
    /**
     * KNOWLEDGE BASE
     * Kumpulan aturan IF-THEN sistem pakar GLOW.
     */
    private array $rules = [
        [
            'id' => 'R1',
            'name' => 'Tanah Kering',
            'condition' => 'dry',
            'conclusion' => 'dry',
            'message' => 'Kelembapan tanah berada di bawah ambang kering.',
        ],
        [
            'id' => 'R2',
            'name' => 'Tanah Normal',
            'condition' => 'normal',
            'conclusion' => 'normal',
            'message' => 'Kelembapan tanah berada dalam rentang normal.',
        ],
        [
            'id' => 'R3',
            'name' => 'Tanah Terlalu Basah',
            'condition' => 'wet',
            'conclusion' => 'wet',
            'message' => 'Kelembapan tanah melebihi ambang basah.',
        ],
    ];

    /**
     * INFERENCE ENGINE
     * Penalaran maju (Forward Chaining).
     */
    public function analyze(
        array $sensors,
        ?array $environment,
        ?array $reservoir,
        bool $deviceOnline,
        float $dryThreshold,
        float $wetThreshold
    ): array {
        // WORKING MEMORY: fakta aktual dari ESP32.
        $workingMemory = [];

        foreach ($sensors as $sensor) {
            $moisture = $sensor['moisture'];
            $status = 'unavailable';
            $ruleMatched = null;

            if ($moisture !== null) {
                $moisture = (float) $moisture;
                if ($moisture <= $dryThreshold) {
                    $status = 'dry';
                    $ruleMatched = 'R1';
                } elseif ($moisture >= $wetThreshold) {
                    $status = 'wet';
                    $ruleMatched = 'R3';
                } else {
                    $status = 'normal';
                    $ruleMatched = 'R2';
                }
            }

            $workingMemory[] = [
                'sensor_key' => $sensor['sensor_key'],
                'name' => $sensor['name'],
                'moisture' => $moisture,
                'status' => $status,
                'matched_rule' => $ruleMatched,
            ];
        }

        $drySensors = array_filter(
            $workingMemory,
            fn($item) => $item['status'] === 'dry'
        );
        $wetSensors = array_filter(
            $workingMemory,
            fn($item) => $item['status'] === 'wet'
        );
        $normalSensors = array_filter(
            $workingMemory,
            fn($item) => $item['status'] === 'normal'
        );
        $availableSensors = array_filter(
            $workingMemory,
            fn($item) => $item['status'] !== 'unavailable'
        );

        // Penarikan kesimpulan.
        if (count($availableSensors) === 0) {
            $condition = 'unknown';
            $decision = 'insufficient_data';
            $recommendation = 'Data sensor belum mencukupi untuk analisis.';
        } elseif (count($drySensors) > 0) {
            $condition = 'dry';
            $decision = 'watering_evaluation_required';
            $recommendation = 'Terdapat zona tanah kering. Evaluasi ketersediaan air dan keamanan perangkat sebelum penyiraman.';
        } elseif (count($wetSensors) > 0) {
            $condition = 'wet';
            $decision = 'watering_not_recommended';
            $recommendation = 'Terdapat zona terlalu basah. Hindari penyiraman tambahan.';
        } else {
            $condition = 'normal';
            $decision = 'monitoring';
            $recommendation = 'Kondisi tanah terpantau normal. Lanjutkan pemantauan berkala.';
        }

        // Pemeriksaan kondisi keselamatan.
        $reservoirAvailable = $reservoir['available'] ?? null;
        if ($decision === 'watering_evaluation_required') {
            if (!$deviceOnline) {
                $decision = 'watering_blocked_offline';
                $recommendation = 'Penyiraman ditahan karena ESP32 sedang offline.';
            } elseif ($reservoirAvailable !== true) {
                $decision = 'watering_blocked_reservoir';
                $recommendation = 'Penyiraman ditahan karena reservoir kosong atau status air belum diketahui.';
            } else {
                $decision = 'watering_recommended';
                $recommendation = 'Penyiraman direkomendasikan untuk zona kering. Eksekusi tetap memerlukan validasi keselamatan ESP32.';
            }
        }

        return [
            'method' => 'Rule-Based Expert System',
            'reasoning' => 'Forward Chaining',
            'condition' => $condition,
            'decision' => $decision,
            'recommendation' => $recommendation,
            'summary' => [
                'dry' => count($drySensors),
                'normal' => count($normalSensors),
                'wet' => count($wetSensors),
                'unavailable' => count($workingMemory) - count($availableSensors),
            ],
            'thresholds' => [
                'dry' => $dryThreshold,
                'wet' => $wetThreshold,
            ],
            'working_memory' => $workingMemory,
            'knowledge_base' => $this->rules,
            'device_online' => $deviceOnline,
            'reservoir_available' => $reservoirAvailable,
        ];
    }
}