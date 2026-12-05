<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>GLOW — Greenhouse Life Observation & Watering</title>

    <meta name="description" content="GLOW (Greenhouse Life Observation & Watering) merupakan sistem monitoring greenhouse berbasis IoT untuk memantau kelembapan tanah, suhu, kelembapan udara, dan penyiraman otomatis tanaman pakcoy.">

    <meta name="robots" content="index, follow">

    <link rel="canonical" href="https://glowhouse.my.id/">

    <meta property="og:type" content="website">
    <meta property="og:title" content="GLOW — Greenhouse Life Observation & Watering">
    <meta property="og:description" content="Sistem monitoring greenhouse berbasis IoT untuk memantau kondisi lingkungan dan penyiraman otomatis tanaman pakcoy.">
    <meta property="og:url" content="https://glowhouse.my.id/">
    <meta property="og:locale" content="id_ID">

    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="GLOW — Greenhouse Life Observation & Watering">
    <meta name="twitter:description" content="Monitoring kondisi greenhouse dan penyiraman otomatis berbasis IoT.">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>

<!--
    GLOW DASHBOARD
    Halaman utama sistem Greenhouse Life Observation & Watering.
    Dashboard menampilkan data monitoring greenhouse, status perangkat,
    riwayat kelembapan tanah, dan hasil analisis sistem pakar.
-->

<div class="app-shell" id="glowApp" data-default-device="ESP32-01">

    <header class="topbar">
        <a class="brand" href="/">
            <span class="brand-mark">✿</span>
            <span>GLOW</span>
        </a>

        <div class="topbar-tools">
            <select id="deviceSelect" class="device-select" aria-label="Pilih perangkat">
                <option value="ESP32-01">ESP32-01 (Blok A)</option>
            </select>
            <span id="onlineBadge" class="pill pill-muted"><i></i> Memuat...</span>
            <span class="update-text">
                <span id="liveClock">Memuat jam...</span>
                <span style="margin: 0 5px;">|</span>
                ◷ Update: <b id="lastUpdate">—</b>
            </span>
            <button id="themeToggle" class="theme-button" aria-label="Ganti tema">☼</button>
        </div>
    </header>

    <!-- AREA KONTEN UTAMA DASHBOARD -->
    <main class="page-content">

        <section class="intro">
            <h1>Greenhouse Life Observation &amp; Watering</h1>
            <p>
                Sistem pemantauan telemetri kelembapan tanah, mikroklimat lingkungan,
                dan irigasi cerdas tanaman pakcoy secara terintegrasi.
            </p>
        </section>

        <!-- SOIL MONITORING -->
        <section class="monitoring-section">
            <div class="section-heading">
                <div>
                    <h2><span class="heading-icon">◉</span> Monitoring Kelembapan Tanah</h2>
                    <p>Pemantauan kondisi kelembapan tanah dari tiga sensor Soil Moisture secara berkala.</p>
                </div>
            </div>

            <div id="soilCards" class="soil-grid">
                <div class="soil-card skeleton"></div>
                <div class="soil-card skeleton"></div>
                <div class="soil-card skeleton"></div>
            </div>
        </section>

        <!-- CHART AND ENVIRONMENT -->
        <section class="main-grid">

            <article class="panel chart-panel">
                <div class="panel-heading chart-heading">
                    <div>
                        <h2><span class="heading-icon">⌁</span> Riwayat Kelembapan Tanah</h2>
                        <p>Grafik komparasi tiga sensor terhadap batas kritis <span id="thresholdLabel">45%</span>.</p>
                    </div>

                    <div class="range-switch">
                        <button class="range-button active" data-range="24h">24 Jam (Aktif)</button>
                        <button class="range-button" data-range="7d">7 Hari</button>
                        <button class="range-button" data-range="30d">30 Hari</button>
                    </div>
                </div>

                <div class="chart-legend">
                    <span><i class="legend-line line-one"></i> Sensor 01</span>
                    <span><i class="legend-line line-two"></i> Sensor 02</span>
                    <span><i class="legend-line line-three"></i> Sensor 03</span>
                    <span class="threshold-legend"><i></i> Ambang Batas Kering (45%)</span>
                </div>

                <div class="chart-wrap">
                    <canvas id="soilChart" aria-label="Grafik riwayat kelembapan tanah"></canvas>
                </div>
            </article>

            <aside class="side-column">

                <article class="panel environment-panel">
                    <div class="panel-heading compact-heading">
                        <h2><span class="heading-icon">♨</span> Kondisi Lingkungan (DHT11)</h2>
                        <span class="micro-badge">CANOPY MICRO</span>
                    </div>

                    <div class="environment-grid">
                        <div class="metric-box">
                            <span class="metric-label">SUHU UDARA</span>
                            <span class="metric-icon">♟</span>
                            <strong id="temperatureValue">— <small>°C</small></strong>
                            <small class="metric-note">◎ Normal Pakcoy (22–32°C)</small>
                        </div>

                        <div class="metric-box">
                            <span class="metric-label">KELEMBAPAN</span>
                            <span class="metric-icon">♧</span>
                            <strong id="humidityValue">— <small>% RH</small></strong>
                            <small class="metric-note">⌁ Kelembapan udara</small>
                        </div>
                    </div>
                </article>

                <article class="panel irrigation-panel">
                    <div class="panel-heading compact-heading">
                        <div>
                            <h2><span class="control-icon">⚑</span> Status &amp; Kontrol Irigasi</h2>
                            <p>Monitoring dan kendali sistem penyiraman</p>
                        </div>
                    </div>

                    <div class="control-readonly">
                        <strong>● Mode Otomatis — Dikendalikan ESP32</strong>
                        <span>
                            Penyiraman, relay, dan pompa dikendalikan langsung oleh
                            program Arduino IDE. Website hanya menampilkan status perangkat.
                        </span>
                    </div>

                    <div class="status-grid">
                        <div class="status-box">
                            <span>POMPA AIR</span>
                            <strong id="pumpStatus">—</strong>
                            <small id="pumpNote">Status perangkat</small>
                        </div>

                        <div class="status-box">
                            <span>MODE IRIGASI</span>
                            <strong id="modeStatus">—</strong>
                            <small>Logika perangkat</small>
                        </div>

                        <div class="status-box">
                            <span>RESERVOIR AIR</span>
                            <strong id="reservoirStatus">—</strong>
                            <small id="reservoirNote">Float Switch</small>
                        </div>

                        <div class="status-box">
                            <span>KONEKSI ESP32</span>
                            <strong id="connectionStatus">—</strong>
                            <small id="rssiStatus">Status koneksi</small>
                        </div>
                    </div>

                    <p id="controlNotice" class="control-notice">
                        Menunggu informasi perangkat.
                    </p>
                </article>

            </aside>
        </section>

        <!-- AI MODULE: RULE-BASED EXPERT SYSTEM -->
        <section class="ai-section panel">

            <div class="ai-heading">
                <div>
                    <h2>
                        <span class="heading-icon">♙</span>
                        Analisis Kondisi Tanah (Expert System)
                    </h2>
                    <p>
                        Analisis kondisi tanah menggunakan Knowledge Base,
                        Working Memory, dan Forward Chaining.
                    </p>
                </div>

                <span class="ai-mode-badge" id="aiModeBadge">
                    ● Expert System — Memuat analisis
                </span>
            </div>

            <div class="ai-alert-panel">

                <div class="ai-alert-heading">
                    <div>
                        <h3>◉ Hasil Inferensi Sistem Pakar</h3>
                        <p>
                            Keputusan berdasarkan pembacaan sensor dan aturan IF-THEN.
                        </p>
                    </div>

                    <span id="aiAlertBadge" class="ai-status-badge">
                        Menunggu analisis
                    </span>
                </div>

                <div class="ai-decision-panel">
                    <span class="ai-decision-label">KEPUTUSAN SISTEM</span>
                    <strong id="aiDecisionBadge">Menunggu data</strong>
                    <p id="aiReasoning">
                        Hasil penalaran akan ditampilkan setelah analisis diterima.
                    </p>
                </div>

                <div class="ai-analysis-grid">

                    <article class="ai-analysis-card critical-card">
                        <div class="ai-card-heading">
                            <strong>ANALISIS ZONA KRITIS</strong>
                            <span id="aiCriticalBadge" class="ai-small-badge">—</span>
                        </div>

                        <h3 id="aiCriticalTitle">Menunggu data sensor</h3>

                        <p id="aiCriticalText">
                            Kondisi tanah akan dievaluasi oleh sistem pakar.
                        </p>

                        <div class="ai-card-footer">
                            <span>Sensor yang perlu perhatian</span>
                            <strong id="aiCriticalSensor">—</strong>
                        </div>
                    </article>

                    <article class="ai-analysis-card safe-card">
                        <div class="ai-card-heading">
                            <strong>ANALISIS ZONA TERPANTAU</strong>
                            <span id="aiSafeBadge" class="ai-small-badge">—</span>
                        </div>

                        <h3 id="aiSafeTitle">Menunggu data sensor</h3>

                        <p id="aiSafeText">
                            Kondisi sensor akan ditampilkan setelah analisis.
                        </p>

                        <div class="ai-card-footer">
                            <span>Kondisi lingkungan</span>
                            <strong id="aiCanopyFactor">—</strong>
                        </div>
                    </article>

                </div>
            </div>

            <!-- RECOMMENDATION, WATER & ENVIRONMENT -->
            <div class="ai-detail-grid">

                <article class="ai-detail-card">
                    <h3>☷ Rekomendasi dan Evaluasi</h3>

                    <div class="recommendation-item">
                        <strong>♧ Rekomendasi Irigasi</strong>
                        <p id="aiRecommendation">
                            Menunggu hasil keputusan sistem pakar.
                        </p>
                    </div>

                    <div class="recommendation-item">
                        <strong>◷ Evaluasi Kondisi</strong>
                        <p id="aiEvaluation">
                            Evaluasi mengikuti data sensor terbaru.
                        </p>
                    </div>

                    <div class="recommendation-note">
                        <strong>ⓘ Penjelasan Metode</strong>
                        <p>
                            Sistem menggunakan Rule-Based Expert System
                            dengan metode Forward Chaining. Sistem bukan
                            model Machine Learning yang dilatih.
                        </p>
                    </div>
                </article>

                <article class="ai-detail-card">
                    <h3>♧ Ketersediaan Pasokan Air</h3>

                    <div class="recommendation-item">
                        <strong>◎ Status Reservoir</strong>
                        <p id="aiWaterStatus">Menunggu data Float Switch.</p>
                    </div>

                    <div class="recommendation-item">
                        <strong>♧ Rekomendasi Cadangan</strong>
                        <p id="aiWaterRecommendation">
                            Informasi ketersediaan air akan ditampilkan setelah data diterima.
                        </p>
                    </div>

                    <div class="recommendation-note">
                        <strong>⌁ Catatan Teknis</strong>
                        <p>
                            Float Switch menunjukkan status ketersediaan air
                            berdasarkan posisi sakelar, bukan pengukuran volume liter.
                        </p>
                    </div>
                </article>

                <!-- ENVIRONMENT ANALYSIS -->
                <article class="ai-detail-card">
                    <h3>🌡️ Analisis Lingkungan (DHT11)</h3>

                    <div class="recommendation-item">
                        <strong>☀️ Kondisi Suhu dan Kelembapan</strong>
                        <p id="aiEnvironmentStatus">
                            Menunggu data analisis lingkungan.
                        </p>
                    </div>

                    <div class="recommendation-item">
                        <strong>ⓘ Rekomendasi Lingkungan</strong>
                        <div id="aiEnvironmentAlerts">
                            <p>Menunggu hasil inferensi DHT11.</p>
                        </div>
                    </div>

                    <div class="recommendation-note">
                        <strong>Catatan</strong>
                        <p>
                            DHT11 digunakan untuk memantau kondisi lingkungan
                            greenhouse. Rekomendasi ini tidak mengendalikan pompa
                            atau sistem penyiraman otomatis.
                        </p>
                    </div>
                </article>

            </div>

            <!-- AI REASONING DETAIL -->
            <details class="ai-reasoning-details">
                <summary>🧠 Detail Penalaran AI</summary>

                <!-- WORKING MEMORY & KNOWLEDGE BASE -->
                <div class="ai-detail-grid">

                    <article class="ai-detail-card">
                        <h3>🧠 Working Memory — Fakta Sensor</h3>
                        <p class="ai-section-description">
                            Fakta kelembapan yang digunakan dalam proses inferensi.
                        </p>

                        <div id="aiWorkingMemory" class="ai-rule-list">
                            <p>Menunggu data sensor.</p>
                        </div>
                    </article>

                    <article class="ai-detail-card">
                        <h3>📚 Knowledge Base — Aturan IF-THEN</h3>
                        <p class="ai-section-description">
                            Aturan pengetahuan yang tersedia dalam sistem pakar.
                        </p>

                        <div id="aiRuleList" class="ai-rule-list">
                            <p>Menunggu aturan sistem.</p>
                        </div>
                    </article>

                </div>

                <!-- HISTORICAL ANALYSIS & PREDICTION -->
                <div class="ai-detail-grid">

                    <article class="ai-detail-card">
                        <h3>📈 Analisis Historis &amp; Prediksi Tanah</h3>
                        <p class="ai-section-description">
                            Analisis tren kelembapan dan estimasi kelembapan
                            tanah 30 menit ke depan menggunakan regresi linear.
                        </p>

                        <div id="aiHistoricalAnalysis" class="ai-rule-list">
                            <p>Menunggu analisis historis.</p>
                        </div>
                    </article>

                    <article class="ai-detail-card">
                        <h3>🌡️ Analisis Aturan Lingkungan R6–R9</h3>
                        <p class="ai-section-description">
                            Evaluasi kondisi suhu dan kelembapan udara
                            berdasarkan aturan sistem pakar.
                        </p>

                        <div id="aiEnvironmentStatusDetail">
                            <p>Menunggu data DHT11.</p>
                        </div>

                        <div id="aiEnvironmentAlertsDetail" class="ai-rule-list">
                            <p>Menunggu analisis lingkungan.</p>
                        </div>
                    </article>

                </div>

                <!-- TRIGGERED RULES -->
                <article class="ai-detail-card">
                    <h3>🧩 Rule yang Terpicu</h3>
                    <p class="ai-section-description">
                        Aturan IF-THEN yang aktif berdasarkan fakta sensor
                        dan hasil analisis historis.
                    </p>

                    <div id="aiTriggeredRules" class="ai-rule-list">
                        <p>Menunggu hasil inferensi.</p>
                    </div>
                </article>

                <div class="architecture-note">
                    <strong>✣ Arsitektur Expert System GLOW</strong>
                    <span>
                        ESP32 mengirim telemetri melalui REST API Laravel.
                        Laravel mengambil fakta sensor, mencocokkannya dengan
                        Knowledge Base menggunakan Forward Chaining, lalu
                        mengirim hasil keputusan ke dashboard.
                    </span>
                </div>

            </details>

        </section>

    </main>
    <!-- FOOTER: INFORMASI VERSI DAN STATUS DASHBOARD -->
    <footer class="footer">
        <span>GLOW — Greenhouse Life Observation &amp; Watering • Versi v1.2.0 • Monitoring &amp; Otomasi Irigasi Pakcoy</span>
        <span id="footerStatus" class="footer-status"><i></i> Menyiapkan dashboard</span>
    </footer>

</div>

<div id="toast" class="toast" role="status" aria-live="polite"></div>

</body>
</html>
