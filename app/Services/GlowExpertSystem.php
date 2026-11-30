<?php

namespace App\Services;

class GlowExpertSystem
{
    /**
     * KNOWLEDGE BASE
     * Aturan IF-THEN sistem pakar GLOW.
     */
    private array $rules = [
        [
            'id' => 'R1',
            'name' => 'Tanah Kering',
            'condition' => 'dry',
            'conclusion' => 'dry',
            'message' => 'Kelembapan tanah berada di bawah atau sama dengan ambang kering.',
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
            'message' => 'Kelembapan tanah berada di atas atau sama dengan ambang basah.',
        ],
        [
            'id' => 'R4',
            'name' => 'Tren Kelembapan Menurun',
            'condition' => 'decreasing',
            'conclusion' => 'declining_moisture',
            'message' => 'Tren kelembapan tanah menunjukkan penurunan.',
        ],
        [
            'id' => 'R5',
            'name' => 'Prediksi Tanah Menuju Kering',
            'condition' => 'predicted_dry',
            'conclusion' => 'potentially_dry',
            'message' => 'Prediksi kelembapan menunjukkan potensi kondisi tanah kering.',
        ],
        [
            'id' => 'R6',
            'name' => 'Suhu Lingkungan Tinggi',
            'condition' => 'temperature_high',
            'conclusion' => 'high_temperature',
            'message' => 'Suhu udara greenhouse melebihi rentang operasional 26–30°C.',
        ],
        [
            'id' => 'R7',
            'name' => 'Kelembapan Udara Rendah',
            'condition' => 'humidity_low',
            'conclusion' => 'low_air_humidity',
            'message' => 'Kelembapan udara berada di bawah rentang operasional 82–89%.',
        ],
        [
            'id' => 'R8',
            'name' => 'Suhu Lingkungan Rendah',
            'condition' => 'temperature_low',
            'conclusion' => 'low_temperature',
            'message' => 'Suhu udara greenhouse berada di bawah rentang operasional 26–30°C.',
        ],
        [
            'id' => 'R9',
            'name' => 'Kelembapan Udara Tinggi',
            'condition' => 'humidity_high',
            'conclusion' => 'high_air_humidity',
            'message' => 'Kelembapan udara berada di atas rentang operasional 82–89%.',
        ],
    ];

    /**
     * INFERENCE ENGINE
     * Forward Chaining.
     */
    public function analyze(
        array $sensors,
        ?array $environment,
        ?array $reservoir,
        bool $deviceOnline,
        float $dryThreshold,
        float $wetThreshold,
        array $historical = []
    ): array {

        // WORKING MEMORY: fakta aktual dan historis.
        $workingMemory = [];
        $alerts = [];

        foreach ($sensors as $sensor) {
            $sensorKey = $sensor['sensor_key'];
            $moisture = $sensor['moisture'] ?? null;
            $history = $historical[$sensorKey] ?? null;

            $status = 'unavailable';
            $matchedRule = null;

            // R1, R2, R3: kondisi kelembapan aktual.
            if ($moisture !== null && is_numeric($moisture)) {
                $moisture = (float) $moisture;

                if ($moisture <= $dryThreshold) {
                    $status = 'dry';
                    $matchedRule = 'R1';
                } elseif ($moisture >= $wetThreshold) {
                    $status = 'wet';
                    $matchedRule = 'R3';
                } else {
                    $status = 'normal';
                    $matchedRule = 'R2';
                }
            }


            $historicalRules = [];

            // R4: tren kelembapan menurun.
            if (($history['trend'] ?? null) === 'decreasing') {
                $historicalRules[] = 'R4';

                $alerts[] = [
                    'sensor_key' => $sensorKey,
                    'rule' => 'R4',
                    'type' => 'declining_moisture',
                    'message' => 'Kelembapan tanah menunjukkan tren menurun.',
                ];
            }

            // R5: tanah masih normal tetapi diprediksi menjadi kering.
            if (
                $status === 'normal'
                && ($history['prediction_available'] ?? false) === true
                && isset($history['predicted_moisture'])
                && $history['predicted_moisture'] <= $dryThreshold
            ) {
                $historicalRules[] = 'R5';

                $alerts[] = [
                    'sensor_key' => $sensorKey,
                    'rule' => 'R5',
                    'type' => 'potentially_dry',
                    'message' => 'Tanah masih dalam kondisi normal, tetapi diprediksi mencapai kondisi kering dalam 30 menit.',
                ];
            }

            // Masukkan fakta sensor ke Working Memory.
            $workingMemory[] = [
                'sensor_key' => $sensorKey,
                'name' => $sensor['name'],
                'moisture' => $moisture,
                'status' => $status,
                'matched_rule' => $matchedRule,
                'historical' => $history,
                'historical_rules' => $historicalRules,
            ];

            } // Penutup foreach sensor

        // Pengelompokan fakta aktual.
        $drySensors = array_filter(
            $workingMemory,
            fn ($item) => $item['status'] === 'dry'
        );

        $wetSensors = array_filter(
            $workingMemory,
            fn ($item) => $item['status'] === 'wet'
        );

        $normalSensors = array_filter(
            $workingMemory,
            fn ($item) => $item['status'] === 'normal'
        );

        $availableSensors = array_filter(
            $workingMemory,
            fn ($item) => $item['status'] !== 'unavailable'
        );

        // Penarikan kesimpulan kondisi aktual.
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

        // Pemeriksaan keselamatan.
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

        // WORKING MEMORY: fakta lingkungan DHT11.
        $environmentFacts = [
            'temperature' => $environment['temperature'] ?? null,
            'air_humidity' => $environment['air_humidity'] ?? null,
            'recorded_at' => $environment['recorded_at'] ?? null,
        ];

        // INFERENCE ENGINE: aturan lingkungan R6-R9.
        $environmentAlerts = [];

        $temperature = $environmentFacts['temperature'];
        $airHumidity = $environmentFacts['air_humidity'];

        // R6: suhu terlalu tinggi.
        if ($temperature !== null && $temperature > 30) {
            $environmentAlerts[] = [
                'rule' => 'R6',
                'type' => 'high_temperature',
                'message' => 'Suhu udara greenhouse melebihi 30°C. Periksa sirkulasi udara.',
            ];
        }

        // R7: kelembapan udara terlalu rendah.
        if ($airHumidity !== null && $airHumidity < 82) {
            $environmentAlerts[] = [
                'rule' => 'R7',
                'type' => 'low_air_humidity',
                'message' => 'Kelembapan udara di bawah 82%. Pantau kondisi kelembapan lingkungan.',
            ];
        }

        // R8: suhu terlalu rendah.
        if ($temperature !== null && $temperature < 26) {
            $environmentAlerts[] = [
                'rule' => 'R8',
                'type' => 'low_temperature',
                'message' => 'Suhu udara greenhouse di bawah 26°C. Pantau perubahan suhu lingkungan.',
            ];
        }

        // R9: kelembapan udara terlalu tinggi.
        if ($airHumidity !== null && $airHumidity > 89) {
            $environmentAlerts[] = [
                'rule' => 'R9',
                'type' => 'high_air_humidity',
                'message' => 'Kelembapan udara di atas 89%. Perhatikan ventilasi greenhouse.',
            ];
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
            'environment_facts' => $environmentFacts,
            'historical_alerts' => $alerts,
            'environment_alerts' => $environmentAlerts,
            'knowledge_base' => $this->rules,

            'device_online' => $deviceOnline,
            'reservoir_available' => $reservoirAvailable,
        ];
    }
}
