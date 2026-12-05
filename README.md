# GLOW — Greenhouse Life Observation & Watering

**Website Performance Optimization**

Website GLOW merupakan sistem monitoring greenhouse berbasis Internet of Things (IoT) yang dirancang untuk memantau kondisi lingkungan greenhouse dan mendukung penyiraman otomatis tanaman pakcoy.

**Website:** https://glowhouse.my.id/

## 1. Project Overview

Proyek ini berfokus pada pengujian dan optimasi performa website GLOW untuk meningkatkan kualitas pengalaman pengguna, kecepatan akses, serta optimasi mesin pencari (SEO).

Pengujian dilakukan menggunakan Lighthouse dan k6 dengan membandingkan hasil Lighthouse sebelum dan sesudah optimasi.

## 2. Technologies Used

- Laravel — Web application framework.
- PHP — Backend programming language.
- MySQL — Database management system.
- HTML, CSS, JavaScript — Frontend development.
- Google Lighthouse — Website performance auditing.
- Grafana k6 — Load testing.

## 3. Website Optimization

Beberapa aspek yang menjadi fokus optimasi:

- **Browser Caching:** Mengoptimalkan penyimpanan cache pada file CSS dan JavaScript untuk mengurangi proses pengunduhan ulang.
- **Render-Blocking CSS:** Evaluasi pemuatan CSS yang dapat memengaruhi proses rendering halaman.
- **Forced Reflow:** Evaluasi proses rendering dan perubahan layout pada browser.
- **SEO Optimization:** Menambahkan metadata SEO, meta description, robots, canonical URL, Open Graph, dan Twitter Card.

### SEO Metadata

Metadata yang diterapkan meliputi:

- Meta description.
- Robots: index, follow.
- Canonical URL.
- Open Graph metadata.
- Twitter Card metadata.

## 4. Testing Methodology

### A. Lighthouse Testing

Pengujian Lighthouse dilakukan pada website yang telah di-hosting menggunakan HTTPS.

URL pengujian: https://glowhouse.my.id/

Pengujian dilakukan sebanyak tiga kali pada masing-masing perangkat:

- Mobile: 3 pengujian.
- Desktop: 3 pengujian.

Kategori dan metrik yang diamati:

- Performance.
- Accessibility.
- Best Practices.
- SEO.
- First Contentful Paint (FCP).
- Largest Contentful Paint (LCP).
- Total Blocking Time (TBT).
- Cumulative Layout Shift (CLS).
- Speed Index.

### B. Load Testing with k6

Load testing dilakukan menggunakan Grafana k6 dengan mengakses halaman utama website.

Skenario pengujian:
- Virtual Users: 5 VUs.
- Durasi: 30 detik.
- Target: https://glowhouse.my.id/
- HTTP method: GET.
- Validasi: HTTP status 200 dan konten respons tersedia.

Perintah menjalankan pengujian:

```bash
k6 run tests/performance/glow-load-test.js
```

## 5. Lighthouse Results

### A. Baseline — Before Optimization

Rata-rata hasil pengujian sebelum optimasi:

| Metric | Mobile | Desktop |
|---|---:|---:|
| Performance | 99 | 99.67 |
| Accessibility | 100 | 100 |
| Best Practices | 100 | 100 |
| SEO | 91 | 91 |
| FCP | 1.60 s | 0.60 s |
| LCP | 1.60 s | 0.60 s |
| TBT | 23.33 ms | 0 ms |
| CLS | 0 | 0 |
| Speed Index | 1.97 s | 0.93 s |

### B. After Optimization

Rata-rata hasil pengujian setelah optimasi:

| Metric | Mobile | Desktop |
|---|---:|---:|
| Performance | 99.33 | 99.33 |
| Accessibility | 100 | 100 |
| Best Practices | 100 | 100 |
| SEO | 100 | 100 |
| FCP | 1.67 s | 0.67 s |
| LCP | 1.67 s | 0.67 s |
| TBT | 10 ms | 0 ms |
| CLS | 0 | 0 |
| Speed Index | 1.90 s | 0.80 s |

### C. Performance Analysis

Hasil pengujian menunjukkan bahwa skor SEO meningkat dari 91 menjadi 100 pada perangkat Mobile maupun Desktop.

Skor Performance tetap berada pada kategori sangat baik, dengan rata-rata 99.33 pada kedua perangkat setelah optimasi.

Nilai CLS tetap 0, sedangkan TBT mengalami penurunan pada pengujian Mobile dan tetap 0 pada Desktop.

## 6. Load Testing Results

Hasil load testing k6 yang tersimpan:

| Metric | Result |
|---|---:|
| Virtual Users | 5 |
| Duration | 30 seconds |
| HTTP Requests | 97 |
| Average Response Time | 579.43 ms |
| Minimum Response Time | 272.36 ms |
| Median Response Time | 478.17 ms |
| Maximum Response Time | 1.24 s |
| P90 | 1.00 s |
| P95 | 1.20 s |
| HTTP Request Failed | 0% |
| Checks Succeeded | 194/194 (100%) |

**Testing limitation:** Load testing k6 sebelum optimasi belum dilakukan. Oleh karena itu, hasil tersebut merupakan pengujian kondisi website saat ini dan belum dapat digunakan sebagai perbandingan kuantitatif before-after.

## 7. Repository Branches

Repository menggunakan dua branch utama untuk membedakan kondisi website:

| Branch | Description |
|---|---|
| `baseline` | Versi awal website sebelum optimasi. |
| `optimized` | Versi website setelah optimasi dan penambahan file pengujian performa. |

## 8. Project Structure

```text
greenhouse_life_observation-watering/
│
├── app/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
│   └── views/
│       └── dashboard.blade.php
├── routes/
├── tests/
│   └── performance/
│       ├── glow-load-test.js
│       └── results/
│           └── load-test-current.json
│
├── README.md
├── composer.json
└── package.json
```

## 9. Conclusion

Berdasarkan hasil pengujian, optimasi website GLOW menunjukkan peningkatan pada aspek SEO, sementara performa website tetap berada pada kategori sangat baik.

Pengujian Lighthouse memberikan gambaran kualitas website sebelum dan sesudah optimasi, sedangkan k6 digunakan untuk mengamati respons server terhadap sejumlah permintaan secara bersamaan.

Pengujian load testing sebelum optimasi belum tersedia sehingga perbandingan kuantitatif untuk aspek tersebut belum dapat dilakukan.