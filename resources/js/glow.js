import Chart from 'chart.js/auto';

const app = document.getElementById('glowApp');

if (app) {
    const $ = id => document.getElementById(id);

    let device = app.dataset.defaultDevice || 'ESP32-01';
    let range = '24h';
    let chart = null;
    let toastTimer = null;
    let dashboardBusy = false;
    let historyBusy = false;
    let latestDashboard = null;
    let latestExpertAnalysis = null;
    let expertBusy = false;

    const colors = ['#166534', '#0F766E', '#8A9A45'];

    const ruleDescriptions = {
        R1: 'Kelembapan tanah berada pada kondisi kering.',
        R2: 'Kelembapan tanah berada dalam rentang normal.',
        R3: 'Kelembapan tanah berada pada kondisi terlalu basah.',
        R4: 'Tren kelembapan tanah mengalami penurunan.',
        R5: 'Prediksi menunjukkan potensi tanah menjadi kering.',
        R6: 'Suhu lingkungan tergolong tinggi.',
        R7: 'Kelembapan udara tergolong rendah.',
        R8: 'Suhu lingkungan tergolong rendah.',
        R9: 'Kelembapan udara tergolong tinggi.'
    };

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    function toast(message) {
        const el = $('toast');

        if (!el) return;

        el.textContent = message;
        el.classList.add('show');

        clearTimeout(toastTimer);

        toastTimer = setTimeout(() => {
            el.classList.remove('show');
        }, 4200);
    }

    function formatTime(value) {
        if (!value) return '—';

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) return '—';

        return new Intl.DateTimeFormat('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            timeZone: 'Asia/Jakarta'
        }).format(date) + ' WIB';
    }

    function updateLiveClock() {
        const clock = $('liveClock');

        if (!clock) return;

        clock.textContent = new Intl.DateTimeFormat('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            timeZone: 'Asia/Jakarta'
        }).format(new Date()) + ' WIB';
    }

    updateLiveClock();
    setInterval(updateLiveClock, 1000);

    function state(status) {
        if (status === 'dry') {
            return ['Kering', 'danger', 'Di Bawah Ambang'];
        }

        if (status === 'wet') {
            return ['Terlalu Basah', 'warning', 'Potensi Genangan Air'];
        }

        if (status === 'normal') {
            return ['Kelembapan Cukup', 'success', 'Kondisi Normal'];
        }

        return ['Data Tidak Tersedia', 'muted', 'Periksa sensor'];
    }

    function renderCards(list) {
        const container = $('soilCards');

        if (!container) return;

        if (!Array.isArray(list) || list.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    Belum ada data sensor Soil Moisture.
                </div>
            `;
            return;
        }

        container.innerHTML = list.map((sensor, index) => {
            const status = state(sensor.status);

            const moisture = sensor.moisture === null ||
                sensor.moisture === undefined
                ? null
                : Number(sensor.moisture);

            const value = moisture === null || Number.isNaN(moisture)
                ? '—'
                : moisture.toFixed(1);

            const width = moisture === null || Number.isNaN(moisture)
                ? 0
                : Math.max(0, Math.min(100, moisture));

            const trend = sensor.trend === null ||
                sensor.trend === undefined
                ? '—'
                : `${Number(sensor.trend) > 0 ? '+' : ''}${Number(sensor.trend).toFixed(1)}%`;

            return `
                <article class="soil-card ${status[1]}">
                    <div class="soil-card-top">
                        <span class="sensor-name">
                            ${escapeHTML(sensor.name || `Sensor ${index + 1}`)}
                        </span>
                        <span class="condition-pill ${status[1]}">
                            ${status[0]}
                        </span>
                    </div>

                    <div class="soil-reading">
                        <strong>${value}<small>%</small></strong>
                        <span class="trend">${trend}</span>
                    </div>

                    <div class="progress-track">
                        <span style="width:${width}%"></span>
                    </div>

                    <div class="soil-card-bottom">
                        <span>ADC Raw: <b>${escapeHTML(sensor.adc_raw ?? '—')}</b></span>
                        <span class="soil-note">${status[2]}</span>
                    </div>
                </article>
            `;
        }).join('');
    }

    // =========================================================
    // HELPER: FORMAT DATA HISTORIS / PREDIKSI
    // =========================================================

    function getHistoricalData(sensor) {
        return sensor?.historical ||
            sensor?.historical_analysis ||
            sensor?.prediction ||
            sensor?.history ||
            null;
    }

    function getPredictedMoisture(sensor) {
        const historical = getHistoricalData(sensor);

        const candidates = [
            sensor?.predicted_moisture,
            sensor?.prediction_moisture,
            sensor?.moisture_prediction,
            historical?.predicted_moisture,
            historical?.prediction,
            historical?.predicted_value,
            historical?.forecast
        ];

        for (const value of candidates) {
            if (value !== null && value !== undefined && !Number.isNaN(Number(value))) {
                return Number(value);
            }
        }

        return null;
    }

    function getTrendValue(sensor) {
        const historical = getHistoricalData(sensor);

        const candidates = [
            sensor?.trend,
            sensor?.moisture_trend,
            historical?.trend,
            historical?.trend_value,
            historical?.slope
        ];

        for (const value of candidates) {
            if (value !== null && value !== undefined && !Number.isNaN(Number(value))) {
                return Number(value);
            }
        }

        return null;
    }

    function getHistoricalMessage(sensor) {
        const historical = getHistoricalData(sensor);

        if (!historical) return null;

        if (typeof historical === 'string') {
            return historical;
        }

        return historical.message ||
            historical.description ||
            historical.analysis ||
            historical.summary ||
            null;
    }

    function getRuleId(value) {
        if (!value) return null;

        const match = String(value).match(/\bR[1-9]\b/i);

        return match ? match[0].toUpperCase() : null;
    }

    // =========================================================
    // HISTORICAL ANALYSIS
    // =========================================================

    function renderHistoricalAnalysis(sensors, analysis) {
        const container = $('aiHistoricalAnalysis');

        if (!container) return;

        if (!Array.isArray(sensors) || sensors.length === 0) {
            container.innerHTML = `
                <p>Belum tersedia data sensor untuk analisis historis.</p>
            `;
            return;
        }

        const entries = sensors.map(sensor => {
            const historical = getHistoricalData(sensor);
            const predicted = getPredictedMoisture(sensor);
            const trend = getTrendValue(sensor);
            const message = getHistoricalMessage(sensor);

            const historicalRules = Array.isArray(sensor.historical_rules)
                ? sensor.historical_rules
                : [];

            const available =
                historical !== null ||
                predicted !== null ||
                trend !== null ||
                historicalRules.length > 0;

            if (!available) {
                return `
                    <div class="ai-rule-item">
                        <strong>${escapeHTML(sensor.name || sensor.sensor_key || 'Sensor')}</strong>
                        <p>Data analisis historis belum tersedia.</p>
                    </div>
                `;
            }

            let trendText = 'Tren belum tersedia';

            if (trend !== null) {
                trendText = trend > 0
                    ? `Tren meningkat (${trend.toFixed(2)})`
                    : trend < 0
                        ? `Tren menurun (${trend.toFixed(2)})`
                        : 'Tren stabil';
            }

            return `
                <div class="ai-rule-item">
                    <strong>${escapeHTML(sensor.name || sensor.sensor_key || 'Sensor')}</strong>

                    <p>
                        Kelembapan saat ini:
                        ${sensor.moisture == null
                            ? '—'
                            : escapeHTML(Number(sensor.moisture).toFixed(1) + '%')}
                    </p>

                    <p>${escapeHTML(trendText)}</p>

                    <p>
                        Prediksi kelembapan:
                        ${
                            predicted !== null
                                ? escapeHTML(predicted.toFixed(1) + '%')
                                : 'Belum tersedia'
                        }
                    </p>

                    ${
                        message
                            ? `<small>${escapeHTML(message)}</small>`
                            : ''
                    }

                    ${
                        historicalRules.length > 0
                            ? `<p><small>Aturan historis: ${escapeHTML(historicalRules.join(', '))}</small></p>`
                            : ''
                    }
                </div>
            `;
        });

        container.innerHTML = entries.join('');
    }

    // =========================================================
    // RULE TRIGGER DISPLAY: R1-R9
    // =========================================================

    function renderTriggeredRules(analysis, sensors, environmentAlerts) {
        const container = $('aiTriggeredRules');

        if (!container) return;

        const triggered = new Map();

        function addRule(id, description, source) {
            if (!id) return;

            if (!triggered.has(id)) {
                triggered.set(id, {
                    id,
                    description: description || ruleDescriptions[id] || '',
                    sources: []
                });
            }

            if (source && !triggered.get(id).sources.includes(source)) {
                triggered.get(id).sources.push(source);
            }
        }

        // Rule dari working memory
        sensors.forEach(sensor => {
            const matched = sensor.matched_rule;
            const id = getRuleId(matched);

            if (id) {
                addRule(
                    id,
                    ruleDescriptions[id],
                    sensor.name || sensor.sensor_key || 'Sensor tanah'
                );
            }

            // Rule historis
            if (Array.isArray(sensor.historical_rules)) {
                sensor.historical_rules.forEach(rule => {
                    const historicalId = getRuleId(rule);

                    if (historicalId) {
                        addRule(
                            historicalId,
                            ruleDescriptions[historicalId],
                            sensor.name || sensor.sensor_key || 'Sensor tanah'
                        );
                    }
                });
            }
        });

        // Rule lingkungan dari environment alerts
        environmentAlerts.forEach(alert => {
            const id = getRuleId(alert.rule || alert.id);

            if (id) {
                addRule(
                    id,
                    alert.message || ruleDescriptions[id],
                    'DHT11'
                );
            }
        });

        // Jika API menyediakan daftar triggered rules eksplisit
        const explicitRules = analysis?.triggered_rules ||
            analysis?.activated_rules ||
            analysis?.fired_rules ||
            [];

        if (Array.isArray(explicitRules)) {
            explicitRules.forEach(rule => {
                const id = getRuleId(
                    typeof rule === 'string'
                        ? rule
                        : rule.id || rule.rule || rule.name
                );

                if (id) {
                    addRule(
                        id,
                        typeof rule === 'object'
                            ? rule.message || rule.description || ruleDescriptions[id]
                            : ruleDescriptions[id],
                        typeof rule === 'object'
                            ? rule.sensor || rule.source || ''
                            : ''
                    );
                }
            });
        }

        if (triggered.size === 0) {
            container.innerHTML = `
                <p>
                    Belum ada aturan R1–R9 yang teridentifikasi
                    terpicu pada hasil analisis saat ini.
                </p>
            `;
            return;
        }

        container.innerHTML = [...triggered.values()]
            .sort((a, b) => a.id.localeCompare(b.id))
            .map(rule => `
                <div class="ai-rule-item">
                    <strong>${escapeHTML(rule.id)}</strong>
                    <p>${escapeHTML(rule.description)}</p>

                    ${
                        rule.sources.length > 0
                            ? `<small>Teridentifikasi pada: ${escapeHTML(rule.sources.join(', '))}</small>`
                            : ''
                    }
                </div>
            `)
            .join('');
    }

    // =========================================================
    // ENVIRONMENT ANALYSIS DISPLAY
    // =========================================================

    function renderEnvironmentDetails(environmentFacts, environmentAlerts) {
        const statusContainers = [
            $('aiEnvironmentStatus'),
            $('aiEnvironmentStatusDetail')
        ].filter(Boolean);

        const alertContainers = [
            $('aiEnvironmentAlerts'),
            $('aiEnvironmentAlertsDetail')
        ].filter(Boolean);

        if (
            environmentFacts.temperature == null ||
            environmentFacts.air_humidity == null
        ) {
            statusContainers.forEach(container => {
                container.textContent = 'Data DHT11 belum tersedia.';
            });

            alertContainers.forEach(container => {
                container.innerHTML = '<p>Belum ada data untuk dianalisis.</p>';
            });

            return;
        }

        const statusText =
            `Suhu ${Number(environmentFacts.temperature).toFixed(1)} °C • ` +
            `Kelembapan ${Number(environmentFacts.air_humidity).toFixed(1)}% RH`;

        statusContainers.forEach(container => {
            container.textContent = statusText;
        });

        const alertHTML = environmentAlerts.length > 0
            ? environmentAlerts.map(alert => `
                <div class="ai-rule-item">
                    <strong>${escapeHTML(alert.rule || 'Aturan DHT11')}</strong>
                    <p>${escapeHTML(alert.message || 'Peringatan lingkungan.')}</p>
                </div>
            `).join('')
            : '<p>Kondisi suhu dan kelembapan berada dalam rentang operasional.</p>';

        alertContainers.forEach(container => {
            container.innerHTML = alertHTML;
        });
    }

    // =========================================================
    // MAIN AI RENDER
    // =========================================================

    function renderAI(data, analysis) {
        const sensors = analysis?.working_memory || [];
        const environment = data?.environment;
        const reservoir = data?.reservoir;

        const $set = (id, value) => {
            const element = $(id);

            if (element) {
                element.textContent = value;
            }
        };

        if (!analysis) {
            $set('aiModeBadge', '● Expert System — Menunggu analisis');
            $set('aiAlertBadge', 'Belum tersedia');
            $set('aiDecisionBadge', 'Menunggu data');
            $set('aiReasoning', 'Menunggu respons dari API Expert System.');
            $set('aiRecommendation', 'Analisis belum tersedia.');

            const historicalContainer = $('aiHistoricalAnalysis');
            const triggeredContainer = $('aiTriggeredRules');

            if (historicalContainer) {
                historicalContainer.innerHTML =
                    '<p>Menunggu hasil analisis historis.</p>';
            }

            if (triggeredContainer) {
                triggeredContainer.innerHTML =
                    '<p>Menunggu hasil aktivasi aturan.</p>';
            }

            return;
        }

        const drySensors = sensors.filter(s => s.status === 'dry');
        const wetSensors = sensors.filter(s => s.status === 'wet');
        const normalSensors = sensors.filter(s => s.status === 'normal');
        const unavailableSensors = sensors.filter(s => s.status === 'unavailable');

        const criticalSensors = [...drySensors, ...wetSensors];

        const decisions = {
            watering_recommended: 'Penyiraman Direkomendasikan',
            watering_not_recommended: 'Penyiraman Tidak Diperlukan',
            watering_blocked: 'Penyiraman Diblokir',
            insufficient_data: 'Data Belum Mencukupi',
            monitoring: 'Pemantauan Kondisi Normal'
        };

        const decision =
            decisions[analysis.decision] ||
            analysis.decision ||
            'Tidak diketahui';

        $set('aiModeBadge', '● Rule-Based Expert System — Forward Chaining');
        $set('aiDecisionBadge', decision);
        $set('aiReasoning', analysis.reasoning || 'Tidak ada penjelasan inferensi.');

        const decisionPanel = document.querySelector('.ai-decision-panel');

        if (decisionPanel) {
            decisionPanel.classList.remove(
                'decision-warning',
                'decision-danger',
                'decision-success'
            );

            if (
                analysis.decision === 'watering_blocked' ||
                analysis.decision === 'insufficient_data'
            ) {
                decisionPanel.classList.add('decision-danger');
            } else if (analysis.decision === 'watering_recommended') {
                decisionPanel.classList.add('decision-warning');
            } else {
                decisionPanel.classList.add('decision-success');
            }
        }

        const alert = $('aiAlertBadge');

        if (alert) {
            alert.className = 'ai-status-badge';

            if (
                criticalSensors.length > 0 ||
                analysis.decision === 'watering_blocked'
            ) {
                alert.textContent = '● Perlu Perhatian';
                alert.classList.add('alert');
            } else {
                alert.textContent = '● Kondisi Terpantau';
            }
        }

        // ZONA KRITIS
        if (drySensors.length > 0) {
            const names = drySensors.map(s => s.name).join(', ');

            $set('aiCriticalTitle', 'Zona Kering Terdeteksi');
            $set(
                'aiCriticalText',
                `${names} memiliki kelembapan di bawah atau sama dengan ambang kering.`
            );
            $set('aiCriticalBadge', `${drySensors.length} Sensor Kering`);
            $set('aiCriticalSensor', names);

        } else if (wetSensors.length > 0) {
            const names = wetSensors.map(s => s.name).join(', ');

            $set('aiCriticalTitle', 'Kelembapan Terlalu Tinggi');
            $set(
                'aiCriticalText',
                `${names} memiliki kelembapan di atas atau sama dengan ambang basah.`
            );
            $set('aiCriticalBadge', `${wetSensors.length} Sensor Basah`);
            $set('aiCriticalSensor', names);

        } else {
            $set('aiCriticalTitle', 'Tidak Ada Zona Kritis');
            $set('aiCriticalText', 'Tidak ditemukan sensor kering atau terlalu basah.');
            $set('aiCriticalBadge', 'Stabil');
            $set('aiCriticalSensor', 'Tidak ada');
        }

        // ZONA NORMAL
        $set('aiSafeTitle', `${normalSensors.length} Sensor dalam Kondisi Normal`);

        $set(
            'aiSafeText',
            `${normalSensors.length} dari ${sensors.length} sensor memiliki kelembapan dalam rentang normal.`
        );

        $set('aiSafeBadge', `${normalSensors.length} Sensor Normal`);

        $set(
            'aiCanopyFactor',
            environment
                ? `${Number(environment.temperature).toFixed(1)} °C • RH ${Number(environment.air_humidity).toFixed(1)}%`
                : 'Data DHT11 belum tersedia'
        );

        // REKOMENDASI
        $set(
            'aiRecommendation',
            analysis.recommendation || 'Tidak ada rekomendasi.'
        );

        $set(
            'aiEvaluation',
            `Keputusan: ${decision}. Evaluasi menggunakan ${sensors.length} sensor tanah. Data tidak tersedia: ${unavailableSensors.length} sensor.`
        );

        // RESERVOIR
        if (analysis.reservoir_available) {
            $set('aiWaterStatus', 'Pasokan air tersedia berdasarkan Float Switch.');

            $set(
                'aiWaterRecommendation',
                'Air tersedia. Firmware ESP32 tetap bertanggung jawab atas validasi keselamatan pompa.'
            );
        } else {
            $set('aiWaterStatus', 'Reservoir terdeteksi tidak tersedia atau kosong.');

            $set(
                'aiWaterRecommendation',
                'Periksa dan isi reservoir. Penyiraman harus ditahan sampai ketersediaan air terkonfirmasi.'
            );
        }

        // WORKING MEMORY
        const memory = $('aiWorkingMemory');

        if (memory) {
            memory.innerHTML = sensors.map(sensor => `
                <div class="ai-rule-item">
                    <strong>${escapeHTML(sensor.name || sensor.sensor_key || 'Sensor')}</strong>

                    <p>
                        Kelembapan:
                        ${sensor.moisture === null || sensor.moisture === undefined
                            ? '—'
                            : escapeHTML(sensor.moisture + '%')}
                        • Kondisi:
                        ${escapeHTML(sensor.status || 'unavailable')}
                    </p>

                    <small>
                        Aturan cocok:
                        ${escapeHTML(sensor.matched_rule || 'Tidak ada')}
                    </small>
                </div>
            `).join('') || '<p>Belum ada fakta sensor.</p>';
        }

        // KNOWLEDGE BASE
        const rules = $('aiRuleList');

        if (rules) {
            const knowledge = Array.isArray(analysis.knowledge_base)
                ? analysis.knowledge_base
                : Object.values(analysis.knowledge_base || {});

            rules.innerHTML = knowledge.map(rule => `
                <div class="ai-rule-item">
                    <strong>${escapeHTML(rule.id || 'Rule')}</strong>
                    <p>${escapeHTML(rule.name || '')}</p>
                    <p>IF: ${escapeHTML(rule.condition || '—')}</p>
                    <p>THEN: ${escapeHTML(rule.conclusion || '—')}</p>
                    <small>${escapeHTML(rule.message || '')}</small>
                </div>
            `).join('') || '<p>Knowledge Base belum tersedia.</p>';
        }

        // ANALISIS LINGKUNGAN DHT11: R6-R9
        const environmentFacts = analysis.environment_facts || {};

        const environmentAlerts = Array.isArray(analysis.environment_alerts)
            ? analysis.environment_alerts
            : [];

        renderEnvironmentDetails(environmentFacts, environmentAlerts);

        // ANALISIS HISTORIS / PREDIKSI
        renderHistoricalAnalysis(sensors, analysis);

        // ATURAN TERPICU
        renderTriggeredRules(analysis, sensors, environmentAlerts);
    }

    // =========================================================
    // DASHBOARD RENDER
    // =========================================================

    function render(data) {
        latestDashboard = data;

        const deviceData = data.device || {};
        const reservoir = data.reservoir;

        $('onlineBadge').className =
            'pill ' + (deviceData.online ? 'pill-online' : 'pill-offline');

        $('onlineBadge').innerHTML =
            `<i></i> ${deviceData.online ? 'ONLINE' : 'OFFLINE'}`;

        $('lastUpdate').textContent = formatTime(deviceData.last_seen_at);

        $('footerStatus').innerHTML =
            `<i></i> ${deviceData.online ? 'Sistem Terhubung' : 'Perangkat Tidak Terhubung'} (${escapeHTML(deviceData.device_key || device)})`;

        const expertSensors = latestExpertAnalysis?.working_memory || [];

        const sensorStatusMap = new Map(
            expertSensors.map(sensor => [sensor.sensor_key, sensor.status])
        );

        const displaySensors = (data.soil_sensors || []).map(sensor => ({
            ...sensor,
            status: sensorStatusMap.get(sensor.sensor_key) || sensor.status
        }));

        renderCards(displaySensors);

        const environment = data.environment;

        $('temperatureValue').innerHTML = environment
            ? `${Number(environment.temperature).toFixed(1)} <small>°C</small>`
            : '— <small>°C</small>';

        $('humidityValue').innerHTML = environment
            ? `${Number(environment.air_humidity).toFixed(1)} <small>% RH</small>`
            : '— <small>% RH</small>';

        $('pumpStatus').textContent =
            deviceData.pump_is_on ? '● ON' : '● OFF (Siaga)';

        $('pumpNote').textContent =
            deviceData.pump_is_on
                ? 'Pompa sedang berjalan'
                : 'Pompa tidak aktif';

        $('modeStatus').textContent =
            deviceData.irrigation_mode === 'manual'
                ? '● Manual'
                : '● Otomatis';

        $('reservoirStatus').textContent = reservoir
            ? (reservoir.available ? '● Tersedia' : '● Air Rendah/Kosong')
            : 'Belum diketahui';

        $('reservoirNote').textContent = reservoir
            ? 'Float Switch terdeteksi'
            : 'Menunggu data Float Switch';

        $('connectionStatus').textContent =
            deviceData.online ? '● Online' : '● Offline';

        $('rssiStatus').textContent =
            deviceData.rssi !== null && deviceData.rssi !== undefined
                ? `RSSI ${deviceData.rssi} dBm`
                : 'RSSI belum tersedia';

        $('thresholdLabel').textContent =
            `${data.thresholds?.dry ?? 45}%`;

        if (data.demo_mode) {
            $('controlNotice').textContent =
                'Mode demo aktif. Permintaan hanya dicatat sebagai simulasi dan tidak mengaktifkan pompa fisik.';
        } else {
            $('controlNotice').textContent =
                'Kontrol website memerlukan perangkat online, reservoir tersedia, dan validasi keselamatan firmware ESP32.';
        }

        renderAI(data, latestExpertAnalysis);
    }

    // =========================================================
    // DASHBOARD API
    // =========================================================

    async function dashboard() {
        if (dashboardBusy) return;

        dashboardBusy = true;

        try {
            const response = await fetch(
                `/api/dashboard/${encodeURIComponent(device)}`,
                {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                }
            );

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            render(data);

        } catch (error) {
            console.error('Dashboard error:', error);

            $('onlineBadge').className = 'pill pill-offline';
            $('onlineBadge').innerHTML = '<i></i> DATA ERROR';
            $('footerStatus').textContent = 'Tidak dapat memuat data dashboard';

        } finally {
            dashboardBusy = false;
        }
    }

    // =========================================================
    // EXPERT SYSTEM API
    // =========================================================

    async function expertAnalysis() {
        if (expertBusy) return;

        expertBusy = true;

        try {
            const response = await fetch(
                `/api/expert-analysis/${encodeURIComponent(device)}`,
                {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                }
            );

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();

            latestExpertAnalysis = result.analysis || null;

            if (latestDashboard) {
                renderAI(latestDashboard, latestExpertAnalysis);

                const expertSensors =
                    latestExpertAnalysis?.working_memory || [];

                const sensorStatusMap = new Map(
                    expertSensors.map(sensor => [
                        sensor.sensor_key,
                        sensor.status
                    ])
                );

                const displaySensors =
                    (latestDashboard.soil_sensors || []).map(sensor => ({
                        ...sensor,
                        status:
                            sensorStatusMap.get(sensor.sensor_key) ||
                            sensor.status
                    }));

                renderCards(displaySensors);
            }

        } catch (error) {
            console.error('Expert System error:', error);

            const badge = $('aiModeBadge');

            if (badge) {
                badge.textContent = '● Expert System — API tidak tersedia';
            }

            const reasoning = $('aiReasoning');

            if (reasoning) {
                reasoning.textContent =
                    'Gagal mengambil hasil analisis. Periksa endpoint Expert System.';
            }

        } finally {
            expertBusy = false;
        }
    }

    // =========================================================
    // SENSOR HISTORY API / CHART
    // =========================================================

    async function history() {
        if (historyBusy) return;

        historyBusy = true;

        try {
            const response = await fetch(
                `/api/history/${encodeURIComponent(device)}?range=${range}`,
                {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                }
            );

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (chart) {
                chart.destroy();
            }

            const datasets = (data.datasets || []).map((set, index) => ({
                label: set.label,
                data: set.data,
                borderColor: colors[index % colors.length],
                backgroundColor: colors[index % colors.length],
                borderWidth: 2.5,
                pointRadius: 0,
                pointHoverRadius: 5,
                tension: 0.28,
                spanGaps: true
            }));

            datasets.push({
                label: `Ambang Kering (${data.threshold}%)`,
                data: (data.labels || []).map(() => data.threshold),
                borderColor: '#A87917',
                borderDash: [5, 5],
                borderWidth: 1.5,
                pointRadius: 0
            });

            chart = new Chart($('soilChart'), {
                type: 'line',

                data: {
                    labels: data.labels || [],
                    datasets
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    interaction: {
                        mode: 'index',
                        intersect: false
                    },

                    plugins: {
                        legend: { display: false },

                        tooltip: {
                            backgroundColor: '#18372a',
                            titleColor: '#fff',
                            bodyColor: '#e8f5ec',
                            padding: 12,

                            callbacks: {
                                label: context => {
                                    const value = context.parsed.y;

                                    return `${context.dataset.label}: ${
                                        value === null
                                            ? '—'
                                            : value.toFixed(1) + '%'
                                    }`;
                                }
                            }
                        }
                    },

                    scales: {
                        x: {
                            grid: { display: false },

                            ticks: {
                                color: '#65756c',
                                maxTicksLimit: 8,
                                maxRotation: 0
                            }
                        },

                        y: {
                            min: 0,
                            max: 100,

                            ticks: {
                                stepSize: 20,
                                color: '#65756c',
                                callback: value => `${value}%`
                            },

                            grid: {
                                color: '#e3eee7'
                            }
                        }
                    }
                }
            });

        } catch (error) {
            console.error('History error:', error);
            toast('Riwayat sensor belum dapat dimuat.');

        } finally {
            historyBusy = false;
        }
    }

    // =========================================================
    // DEVICE LIST API
    // =========================================================

    async function devices() {
        try {
            const response = await fetch('/api/devices', {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();
            const list = result.data || [];

            if (list.length > 0) {
                $('deviceSelect').innerHTML = list.map(item => `
                    <option value="${escapeHTML(item.device_key)}">
                        ${escapeHTML(item.name)}
                    </option>
                `).join('');

                if (list.some(item => item.device_key === device)) {
                    $('deviceSelect').value = device;
                } else {
                    device = list[0].device_key;
                    $('deviceSelect').value = device;
                }
            }

        } catch (error) {
            console.error('Device list error:', error);
        }
    }

    // =========================================================
    // DEVICE SWITCH
    // =========================================================

    $('deviceSelect').addEventListener('change', async event => {
        device = event.target.value;

        latestExpertAnalysis = null;

        await dashboard();
        await history();
        await expertAnalysis();
    });

    // =========================================================
    // CHART RANGE SWITCH
    // =========================================================

    document.querySelectorAll('.range-button').forEach(button => {
        button.addEventListener('click', async () => {
            document.querySelectorAll('.range-button').forEach(item => {
                item.classList.remove('active');
            });

            button.classList.add('active');

            range = button.dataset.range;

            await history();
        });
    });

    // =========================================================
    // THEME
    // =========================================================

    try {
        if (localStorage.getItem('glow-theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }
    } catch (error) {
        console.warn('Theme preference unavailable.');
    }

    $('themeToggle').addEventListener('click', () => {
        document.body.classList.toggle('dark-mode');

        try {
            localStorage.setItem(
                'glow-theme',
                document.body.classList.contains('dark-mode')
                    ? 'dark'
                    : 'light'
            );
        } catch (error) {
            console.warn('Theme preference could not be saved.');
        }
    });

    // =========================================================
    // INITIALIZATION & AUTO REFRESH
    // =========================================================

    (async () => {
        await devices();
        await dashboard();
        await history();
        await expertAnalysis();

        window.setInterval(dashboard, 5000);
        window.setInterval(expertAnalysis, 10000);
        window.setInterval(history, 60000);
    })();
}