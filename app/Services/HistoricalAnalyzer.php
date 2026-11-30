<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;

class HistoricalAnalyzer
{
    public function __construct(
        private readonly int $minimumSamples = 10,
        private readonly int $maximumSamples = 30,
        private readonly int $predictionMinutes = 30,
    ) {
    }

    /**
     * Analyze one soil sensor's most recent valid readings.
     *
     * Each reading must contain "moisture" (0..100) and "recorded_at".
     * The caller is responsible for limiting the query to the latest
     * maximumSamples readings for the selected sensor and device.
     */
    public function analyze(array $readings): array
    {
        $valid = [];

        foreach ($readings as $reading) {
            $moisture = $reading['moisture'] ?? null;
            $recordedAt = $reading['recorded_at'] ?? null;

            if (!is_numeric($moisture) || !is_string($recordedAt) && !($recordedAt instanceof DateTimeInterface)) {
                continue;
            }

            $moisture = (float) $moisture;
            if (!is_finite($moisture) || $moisture < 0 || $moisture > 100) {
                continue;
            }

            try {
                $time = $recordedAt instanceof DateTimeInterface
                    ? DateTimeImmutable::createFromInterface($recordedAt)
                    : new DateTimeImmutable($recordedAt);
            } catch (\Throwable) {
                continue;
            }

            $valid[] = ['moisture' => $moisture, 'timestamp' => (float) $time->format('U.u')];
        }

        // Oldest-to-newest, then collapse duplicate timestamps.
        usort($valid, fn ($a, $b) => $a['timestamp'] <=> $b['timestamp']);
        $deduplicated = [];
        foreach ($valid as $point) {
            $deduplicated[(string) $point['timestamp']] = $point;
        }
        $points = array_values($deduplicated);
        $points = array_slice($points, -$this->maximumSamples);

        $count = count($points);
        $base = [
            'sample_count' => $count,
            'minimum_samples_for_prediction' => $this->minimumSamples,
            'maximum_samples_used' => $this->maximumSamples,
            'prediction_horizon_minutes' => $this->predictionMinutes,
            'average_moisture' => null,
            'latest_moisture' => $count ? round($points[$count - 1]['moisture'], 2) : null,
            'minimum_moisture' => null,
            'maximum_moisture' => null,
            'trend' => 'insufficient_data',
            'slope_percent_per_minute' => null,
            'predicted_moisture' => null,
            'prediction_available' => false,
            'status_message' => 'Data valid belum mencukupi untuk analisis tren.',
        ];

        if ($count === 0) {
            return $base;
        }

        $values = array_column($points, 'moisture');
        $average = array_sum($values) / $count;
        $base['average_moisture'] = round($average, 2);
        $base['minimum_moisture'] = round(min($values), 2);
        $base['maximum_moisture'] = round(max($values), 2);

        if ($count < 2) {
            $base['status_message'] = 'Satu data valid tersedia; tren dan prediksi belum dapat dihitung.';
            return $base;
        }

        // Linear regression using actual elapsed minutes, not assumed intervals.
        $origin = $points[0]['timestamp'];
        $xs = array_map(fn ($p) => ($p['timestamp'] - $origin) / 60.0, $points);
        $ys = $values;
        $meanX = array_sum($xs) / $count;
        $meanY = $average;
        $numerator = 0.0;
        $denominator = 0.0;

        foreach ($points as $i => $_) {
            $dx = $xs[$i] - $meanX;
            $numerator += $dx * ($ys[$i] - $meanY);
            $denominator += $dx * $dx;
        }

        if ($denominator <= 0.0) {
            $base['status_message'] = 'Timestamp tidak memiliki rentang waktu yang memadai untuk analisis tren.';
            return $base;
        }

        $slope = $numerator / $denominator;
        $intercept = $meanY - ($slope * $meanX);
        $latestX = $xs[$count - 1];
        $prediction = $intercept + ($slope * ($latestX + $this->predictionMinutes));

        $base['slope_percent_per_minute'] = round($slope, 4);
        $base['trend'] = $slope > 0.01 ? 'increasing' : ($slope < -0.01 ? 'decreasing' : 'stable');

        if ($count < $this->minimumSamples) {
            $base['status_message'] = 'Data belum mencapai minimum untuk prediksi. Rata-rata dan tren ditampilkan dari data yang tersedia.';
            return $base;
        }

        $base['predicted_moisture'] = round(max(0.0, min(100.0, $prediction)), 2);
        $base['prediction_available'] = true;
        $base['status_message'] = 'Prediksi tersedia berdasarkan regresi linear dari pembacaan valid terakhir.';
        return $base;
    }
}
