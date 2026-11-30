
#include <WiFi.h>
#include <HTTPClient.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>
#include <DHT.h>

// ==================================================
// 1. KONFIGURASI WIFI
// ==================================================

const char* ssid = "eaaa";
const char* password = "88888888";

// ==================================================
// KONFIGURASI LARAVEL API
// ==================================================

const char* DEVICE_KEY = "ESP32-01";

// Ganti dengan IP laptop hasil ipconfig
const char* SERVER_URL =
  "http://192.168.1.13:8000/api/telemetry/ESP32-01";

// Masukkan token asli yang kamu buat melalui Tinker.
// Jangan kirim token ini ke chat.
const char* DEVICE_TOKEN = "i5tzjh4m7vsaKkbPcZv3Ux9CWbTnoPqeTTAVcwUW";

const unsigned long INTERVAL_TELEMETRI = 10000;
unsigned long waktuTelemetri = 0;

const unsigned long BATAS_KONEKSI_WIFI = 15000;
const unsigned long INTERVAL_RECONNECT = 10000;

// ==================================================
// 2. KONFIGURASI PIN
// ==================================================

#define SOIL1_PIN 34
#define SOIL2_PIN 35
#define SOIL3_PIN 36

#define DHT_PIN 4
#define DHT_TYPE DHT11

#define FLOAT_ATAS_PIN 18
#define FLOAT_BAWAH_PIN 16

#define RELAY1_PIN 23
#define RELAY2_PIN 33

#define LED_MERAH 25
#define LED_KUNING 26
#define LED_HIJAU 27

#define BUTTON_PIN 32
#define BUZZER_PIN 19

#define SCREEN_WIDTH 128
#define SCREEN_HEIGHT 64
#define OLED_RESET -1

// ==================================================
// 3. KALIBRASI SENSOR
// ==================================================

#define ADC_KERING 4095
#define ADC_BASAH 950

#define BATAS_KERING 3450
#define BATAS_BASAH 1875

// RELAY AKTIF HIGH
#define RELAY_ON HIGH
#define RELAY_OFF LOW

// BUZZER AKTIF HIGH
#define BUZZER_ON HIGH
#define BUZZER_OFF LOW

// ==================================================
// 4. PENGATURAN WAKTU
// ==================================================

// Pompa ON 3 detik, OFF 10 detik
const unsigned long DURASI_MAKS_POMPA = 3000;
const unsigned long JEDA_POMPA = 10000;

const unsigned long INTERVAL_SENSOR = 2000;
const unsigned long INTERVAL_OLED = 3000;
const unsigned long DEBOUNCE_BUTTON = 40;

// Pola buzzer
const unsigned long BUZZER_AIR_ON = 800;
const unsigned long BUZZER_AIR_OFF = 200;

const unsigned long BUZZER_BASAH_ON = 120;
const unsigned long BUZZER_BASAH_OFF = 180;

// ==================================================
// 5. OBJEK
// ==================================================

DHT dht(DHT_PIN, DHT_TYPE);

Adafruit_SSD1306 display(
  SCREEN_WIDTH,
  SCREEN_HEIGHT,
  &Wire,
  OLED_RESET
);

// ==================================================
// 6. VARIABEL SENSOR
// ==================================================

int nilaiADC[3] = {0, 0, 0};
int kelembapan[3] = {0, 0, 0};

String kondisiTanah[3];

float suhu = 0;
float kelembapanUdara = 0;

bool sensorDHTValid = false;

bool airPenuh = false;
bool airTersedia = false;

// ==================================================
// 7. VARIABEL AKTUATOR DAN SISTEM
// ==================================================

bool pompa1Nyala = false;
bool pompa2Nyala = false;

bool tombolDitekan = false;
bool buzzerNyala = false;
bool peringatanBasah = false;

bool oledTersedia = false;

// Pengatur waktu Pompa 1
bool jedaAktif1 = false;
unsigned long mulaiPompa1 = 0;
unsigned long jedaPompa1 = 0;

// Pengatur waktu Pompa 2
bool jedaAktif2 = false;
unsigned long mulaiPompa2 = 0;
unsigned long jedaPompa2 = 0;

// Push button debounce
bool statusButtonTerakhir = HIGH;
bool statusButtonStabil = HIGH;
unsigned long waktuDebounce = 0;
bool permintaanManual = false;

// Buzzer
unsigned long waktuBuzzer = 0;
bool statusBunyiBuzzer = false;
bool modeBuzzerAir = false;

// Waktu sistem
unsigned long waktuOLED = 0;
unsigned long waktuSensor = 0;
unsigned long waktuReconnect = 0;

int halamanOLED = 0;

// ==================================================
// 8. KONEKSI WIFI
// ==================================================

void koneksiWiFi() {

  Serial.println();
  Serial.println("================================");
  Serial.println("       KONEKSI WIFI GLOW        ");
  Serial.println("================================");

  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);

  Serial.print("SSID: ");
  Serial.println(ssid);

  Serial.print("Menghubungkan");

  unsigned long waktuMulai = millis();

  while (
    WiFi.status() != WL_CONNECTED &&
    millis() - waktuMulai < BATAS_KONEKSI_WIFI
  ) {

    Serial.print(".");
    delay(500);
  }

  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {

    Serial.println("STATUS WIFI: TERHUBUNG");

    Serial.print("IP ADDRESS: ");
    Serial.println(WiFi.localIP());

    Serial.print("SIGNAL RSSI: ");
    Serial.print(WiFi.RSSI());
    Serial.println(" dBm");

  }
  else {

    Serial.println("STATUS WIFI: GAGAL TERHUBUNG");
    Serial.println("Sistem lokal tetap berjalan.");

  }

  Serial.println("================================");
}

// ==================================================
// 9. TES KONEKSI INTERNET
// ==================================================

void tesInternet() {

  Serial.println();
  Serial.println("================================");
  Serial.println("       TES KONEKSI INTERNET     ");
  Serial.println("================================");

  if (WiFi.status() != WL_CONNECTED) {

    Serial.println("Wi-Fi belum terhubung.");
    Serial.println("Internet tidak dapat diuji.");
    Serial.println("================================");

    return;
  }

  WiFiClient client;
  client.setTimeout(5000);

  Serial.println("Menghubungi example.com...");

  if (client.connect("example.com", 80)) {

    Serial.println("Koneksi internet BERHASIL!");
    client.stop();

  }
  else {

    Serial.println("Koneksi internet GAGAL!");
    Serial.println("Periksa internet hotspot HP.");

  }

  Serial.println("================================");
}

// ==================================================
// 10. WIFI RECONNECT
// ==================================================

void cekKoneksiWiFi() {

  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  unsigned long sekarang = millis();

  if (sekarang - waktuReconnect >= INTERVAL_RECONNECT) {

    waktuReconnect = sekarang;

    Serial.println();
    Serial.println("Wi-Fi terputus!");
    Serial.println("Mencoba menghubungkan kembali...");

    WiFi.disconnect();
    WiFi.begin(ssid, password);
  }
}

// ==================================================
// KIRIM DATA ESP32 KE LARAVEL
// ==================================================

void kirimTelemetri() {

  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("Telemetri dilewati: Wi-Fi terputus");
    return;
  }

  HTTPClient http;
  WiFiClient client;

  http.begin(client, SERVER_URL);

  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-DEVICE-TOKEN", DEVICE_TOKEN);

  String json = "{";

  json += "\"soil_sensors\":[";

  for (int i = 0; i < 3; i++) {

    if (i > 0) json += ",";

    json += "{";
    json += "\"sensor_key\":\"SM-0" + String(i + 1) + "\",";
    json += "\"adc_raw\":" + String(nilaiADC[i]) + ",";
    json += "\"moisture\":" + String(kelembapan[i]);
    json += "}";

  }

  json += "],";

  json += "\"environment\":{";

  if (sensorDHTValid) {
    json += "\"temperature\":" + String(suhu, 1) + ",";
    json += "\"air_humidity\":" + String(kelembapanUdara, 1);
  }
  else {
    json += "\"temperature\":null,";
    json += "\"air_humidity\":null";
  }

  json += "},";

  json += "\"reservoir\":{";
  json += "\"available\":";
  json += (airTersedia ? "true" : "false");
  json += "},";

  json += "\"actuator\":{";

  json += "\"pump_on\":";
  json += ((pompa1Nyala || pompa2Nyala) ? "true" : "false");
  json += ",";

  json += "\"mode\":\"automatic\",";
  json += "\"rssi\":" + String(WiFi.RSSI());

  json += "}";

  json += "}";

  Serial.println();
  Serial.println("===== KIRIM TELEMETRI GLOW =====");
  Serial.println(json);

  int httpCode = http.POST(json);

  Serial.print("HTTP RESPONSE: ");
  Serial.println(httpCode);

  if (httpCode > 0) {
    Serial.println(http.getString());
  }
  else {
    Serial.print("Gagal mengirim: ");
    Serial.println(http.errorToString(httpCode));
  }

  http.end();

  Serial.println("===============================");
}

// ==================================================
// 11. MEMBACA SOIL MOISTURE
// ==================================================

int bacaRataADC(int pin) {

  long total = 0;

  for (int i = 0; i < 10; i++) {

    total += analogRead(pin);
    delay(5);

  }

  return total / 10;
}

void bacaSoilMoisture() {

  int pinSensor[3] = {
    SOIL1_PIN,
    SOIL2_PIN,
    SOIL3_PIN
  };

  for (int i = 0; i < 3; i++) {

    nilaiADC[i] = bacaRataADC(pinSensor[i]);

    if (nilaiADC[i] < 50) {

      kelembapan[i] = 0;
      kondisiTanah[i] = "TIDAK VALID";

      continue;
    }

    kelembapan[i] = map(
      nilaiADC[i],
      ADC_KERING,
      ADC_BASAH,
      0,
      100
    );

    kelembapan[i] = constrain(
      kelembapan[i],
      0,
      100
    );

    if (nilaiADC[i] > BATAS_KERING) {

      kondisiTanah[i] = "KERING";

    }
    else if (nilaiADC[i] >= BATAS_BASAH) {

      kondisiTanah[i] = "LEMBAP";

    }
    else {

      kondisiTanah[i] = "TERLALU BASAH";

    }
  }
}

// ==================================================
// 12. MEMBACA DHT11
// ==================================================

void bacaDHT() {

  suhu = dht.readTemperature();
  kelembapanUdara = dht.readHumidity();

  sensorDHTValid =
    !isnan(suhu) && !isnan(kelembapanUdara);
}

// ==================================================
// 13. MEMBACA FLOAT SWITCH
// ==================================================

void bacaFloatSwitch() {

  bool statusAtas = digitalRead(FLOAT_ATAS_PIN);
  bool statusBawah = digitalRead(FLOAT_BAWAH_PIN);

  // HIGH = float terbuka / naik
  // LOW = float tertutup / turun

  airPenuh = (statusAtas == HIGH);
  airTersedia = (statusBawah == HIGH);
}

// ==================================================
// 14. MEMBACA PUSH BUTTON
// ==================================================

void bacaButton() {

  bool pembacaan = digitalRead(BUTTON_PIN);

  if (pembacaan != statusButtonTerakhir) {

    waktuDebounce = millis();
    statusButtonTerakhir = pembacaan;

  }

  if (millis() - waktuDebounce >= DEBOUNCE_BUTTON) {

    if (pembacaan != statusButtonStabil) {

      statusButtonStabil = pembacaan;

      if (statusButtonStabil == LOW) {

        tombolDitekan = true;

        bool adaTanahKering = false;

        for (int i = 0; i < 3; i++) {

          if (
            nilaiADC[i] >= 50 &&
            nilaiADC[i] > BATAS_KERING
          ) {

            adaTanahKering = true;

          }
        }

        if (!airTersedia) {

          Serial.println(
            "Manual ditolak: reservoir kosong"
          );

        }
        else if (adaTanahKering) {

          permintaanManual = true;

          Serial.println(
            "Permintaan penyiraman manual diterima"
          );

        }
        else {

          Serial.println(
            "Manual ditolak: tanah tidak kering"
          );

        }
      }
      else {

        tombolDitekan = false;

      }
    }
  }

  tombolDitekan = (statusButtonStabil == LOW);
}

// ==================================================
// 15. KONTROL LED
// Mengikuti Soil 1
// ==================================================

void kontrolLED() {

  if (nilaiADC[0] < 50) {

    digitalWrite(LED_MERAH, LOW);
    digitalWrite(LED_KUNING, LOW);
    digitalWrite(LED_HIJAU, LOW);

  }
  else if (nilaiADC[0] > BATAS_KERING) {

    digitalWrite(LED_MERAH, HIGH);
    digitalWrite(LED_KUNING, LOW);
    digitalWrite(LED_HIJAU, LOW);

  }
  else if (nilaiADC[0] >= BATAS_BASAH) {

    digitalWrite(LED_MERAH, LOW);
    digitalWrite(LED_KUNING, LOW);
    digitalWrite(LED_HIJAU, HIGH);

  }
  else {

    digitalWrite(LED_MERAH, LOW);
    digitalWrite(LED_KUNING, HIGH);
    digitalWrite(LED_HIJAU, LOW);

  }
}

// ==================================================
// 16. FUNGSI PENGENDALI SATU POMPA
// OFF 10 DETIK, ON 3 DETIK
// ==================================================

void prosesPompa(
  bool permintaan,
  bool sensorValid,
  int pinRelay,
  bool &statusPompa,
  bool &jedaAktif,
  unsigned long &waktuMulai,
  unsigned long &waktuJeda
) {

  unsigned long sekarang = millis();

  // Pengaman reservoir dan validitas sensor
  if (!airTersedia || !sensorValid) {

    if (statusPompa) {

      statusPompa = false;
      waktuJeda = sekarang;
      jedaAktif = true;

    }

    digitalWrite(pinRelay, RELAY_OFF);
    return;
  }

  // Jika tanah tidak lagi kering
  if (!permintaan) {

    if (statusPompa) {

      statusPompa = false;
      waktuJeda = sekarang;
      jedaAktif = false;

    }

    digitalWrite(pinRelay, RELAY_OFF);
    return;
  }

  // Jika pompa sedang ON
  if (statusPompa) {

    if (sekarang - waktuMulai >= DURASI_MAKS_POMPA) {

      statusPompa = false;
      waktuJeda = sekarang;
      jedaAktif = true;

      digitalWrite(pinRelay, RELAY_OFF);
      return;
    }

    digitalWrite(pinRelay, RELAY_ON);
    return;
  }

  // Jeda OFF 10 detik
  if (jedaAktif) {

    if (sekarang - waktuJeda < JEDA_POMPA) {

      digitalWrite(pinRelay, RELAY_OFF);
      return;
    }

    jedaAktif = false;
  }

  // Pompa ON kembali
  statusPompa = true;
  waktuMulai = sekarang;

  digitalWrite(pinRelay, RELAY_ON);
}

// ==================================================
// 17. KONTROL DUA POMPA
// ==================================================

void kontrolPompa() {

  bool soil1Valid = nilaiADC[0] >= 50;
  bool soil2Valid = nilaiADC[1] >= 50;
  bool soil3Valid = nilaiADC[2] >= 50;

  // Pompa 1 mengikuti Soil 1
  bool permintaanPompa1 =
    soil1Valid &&
    nilaiADC[0] > BATAS_KERING;

  // Pompa 2 mengikuti Soil 2 ATAU Soil 3
  bool permintaanPompa2 =
    (soil2Valid && nilaiADC[1] > BATAS_KERING) ||
    (soil3Valid && nilaiADC[2] > BATAS_KERING);

  // Pompa 1 memerlukan Soil 1 valid
  prosesPompa(
    permintaanPompa1,
    soil1Valid,
    RELAY1_PIN,
    pompa1Nyala,
    jedaAktif1,
    mulaiPompa1,
    jedaPompa1
  );

  // Pompa 2 memerlukan kedua sensor valid
  prosesPompa(
    permintaanPompa2,
    soil2Valid && soil3Valid,
    RELAY2_PIN,
    pompa2Nyala,
    jedaAktif2,
    mulaiPompa2,
    jedaPompa2
  );

  if (permintaanManual) {
    permintaanManual = false;
  }
}

// ==================================================
// 18. KONTROL BUZZER
// ==================================================

void kontrolBuzzer() {

  peringatanBasah = false;

  for (int i = 0; i < 3; i++) {

    if (
      nilaiADC[i] >= 50 &&
      nilaiADC[i] < BATAS_BASAH
    ) {

      peringatanBasah = true;

    }
  }

  // Reservoir kosong menjadi alarm prioritas
  bool alarmAir = !airTersedia;
  bool alarmBasah = peringatanBasah;

  if (!alarmAir && !alarmBasah) {

    buzzerNyala = false;
    statusBunyiBuzzer = false;

    digitalWrite(BUZZER_PIN, BUZZER_OFF);
    return;
  }

  // Jika jenis alarm berubah
  if (alarmAir != modeBuzzerAir) {

    modeBuzzerAir = alarmAir;
    waktuBuzzer = millis();
    statusBunyiBuzzer = false;

  }

  unsigned long sekarang = millis();

  unsigned long durasiON;
  unsigned long durasiOFF;

  if (alarmAir) {

    durasiON = BUZZER_AIR_ON;
    durasiOFF = BUZZER_AIR_OFF;

  }
  else {

    durasiON = BUZZER_BASAH_ON;
    durasiOFF = BUZZER_BASAH_OFF;

  }

  unsigned long durasiSekarang =
    statusBunyiBuzzer ? durasiON : durasiOFF;

  if (sekarang - waktuBuzzer >= durasiSekarang) {

    waktuBuzzer = sekarang;
    statusBunyiBuzzer = !statusBunyiBuzzer;

  }

  buzzerNyala = statusBunyiBuzzer;

  digitalWrite(
    BUZZER_PIN,
    buzzerNyala ? BUZZER_ON : BUZZER_OFF
  );
}

// ==================================================
// 19. SERIAL MONITOR
// ==================================================

void tampilkanData() {

  Serial.println();
  Serial.println("========== DATA GLOW ==========");

  for (int i = 0; i < 3; i++) {

    Serial.print("Soil ");
    Serial.print(i + 1);

    Serial.print(" | ADC: ");
    Serial.print(nilaiADC[i]);

    Serial.print(" | Kelembapan: ");
    Serial.print(kelembapan[i]);

    Serial.print("% | Kondisi: ");
    Serial.println(kondisiTanah[i]);

  }

  Serial.println();

  if (sensorDHTValid) {

    Serial.print("Suhu: ");
    Serial.print(suhu);
    Serial.println(" C");

    Serial.print("Kelembapan Udara: ");
    Serial.print(kelembapanUdara);
    Serial.println("%");

  }
  else {

    Serial.println("DHT11: TIDAK VALID");

  }

  Serial.println();

  Serial.print("Air Penuh: ");
  Serial.println(airPenuh ? "YA" : "TIDAK");

  Serial.print("Air Tersedia: ");
  Serial.println(airTersedia ? "YA" : "TIDAK");

  Serial.println();

  Serial.print("Pompa 1: ");
  Serial.println(pompa1Nyala ? "ON" : "OFF");

  Serial.print("Pompa 2: ");
  Serial.println(pompa2Nyala ? "ON" : "OFF");

  Serial.print("Jeda P1: ");
  Serial.println(jedaAktif1 ? "AKTIF" : "TIDAK");

  Serial.print("Jeda P2: ");
  Serial.println(jedaAktif2 ? "AKTIF" : "TIDAK");

  Serial.print("Push Button: ");
  Serial.println(tombolDitekan ? "DITEKAN" : "LEPAS");

  Serial.print("Permintaan Manual: ");
  Serial.println(permintaanManual ? "YA" : "TIDAK");

  Serial.print("Peringatan Tanah: ");
  Serial.println(
    peringatanBasah ? "TERLALU BASAH" : "NORMAL"
  );

  Serial.print("Buzzer: ");
  Serial.println(buzzerNyala ? "ON" : "OFF");

  Serial.print("Wi-Fi: ");
  Serial.println(
    WiFi.status() == WL_CONNECTED ?
    "TERHUBUNG" : "TERPUTUS"
  );

  Serial.println("===============================");
}

// ==================================================
// 20. OLED HALAMAN 1 - SOIL
// ==================================================

void halamanSoil() {

  display.clearDisplay();

  display.setTextSize(1);
  display.setTextColor(SSD1306_WHITE);

  display.setCursor(0, 0);
  display.println("GLOW - SOIL MONITOR");

  display.println("--------------------");

  for (int i = 0; i < 3; i++) {

    display.print("S");
    display.print(i + 1);
    display.print(": ");

    if (nilaiADC[i] < 50) {

      display.println("INVALID");

    }
    else {

      display.print(kelembapan[i]);
      display.print("% ");
      display.println(kondisiTanah[i]);

    }
  }

  display.display();
}

// ==================================================
// 21. OLED HALAMAN 2 - LINGKUNGAN
// ==================================================

void halamanLingkungan() {

  display.clearDisplay();

  display.setTextSize(1);
  display.setTextColor(SSD1306_WHITE);

  display.setCursor(0, 0);
  display.println("GLOW - LINGKUNGAN");

  display.println("--------------------");

  if (sensorDHTValid) {

    display.print("Suhu: ");
    display.print(suhu);
    display.println(" C");

    display.print("Udara: ");
    display.print(kelembapanUdara);
    display.println("%");

  }
  else {

    display.println("DHT11 ERROR");

  }

  display.println();

  display.print("Air Penuh: ");
  display.println(airPenuh ? "YA" : "TIDAK");

  display.print("Air Ada: ");
  display.println(airTersedia ? "YA" : "TIDAK");

  display.display();
}

// ==================================================
// 22. OLED HALAMAN 3 - AKTUATOR
// ==================================================

void halamanAktuator() {

  display.clearDisplay();

  display.setTextSize(1);
  display.setTextColor(SSD1306_WHITE);

  display.setCursor(0, 0);
  display.println("GLOW - AKTUATOR");

  display.println("--------------------");

  display.print("Pompa 1: ");
  display.println(pompa1Nyala ? "ON" : "OFF");

  display.print("Pompa 2: ");
  display.println(pompa2Nyala ? "ON" : "OFF");

  display.print("P1 Jeda: ");
  display.println(jedaAktif1 ? "AKTIF" : "TIDAK");

  display.print("P2 Jeda: ");
  display.println(jedaAktif2 ? "AKTIF" : "TIDAK");

  display.print("Buzzer: ");
  display.println(buzzerNyala ? "ON" : "OFF");

  display.display();
}

// ==================================================
// 23. UPDATE OLED
// ==================================================

void perbaruiOLED() {

  if (!oledTersedia) return;

  unsigned long sekarang = millis();

  if (sekarang - waktuOLED >= INTERVAL_OLED) {

    waktuOLED = sekarang;

    halamanOLED++;

    if (halamanOLED > 2) {
      halamanOLED = 0;
    }

    if (halamanOLED == 0) {

      halamanSoil();

    }
    else if (halamanOLED == 1) {

      halamanLingkungan();

    }
    else {

      halamanAktuator();

    }
  }
}

// ==================================================
// 24. SETUP
// ==================================================

void setup() {

  // Serial dimulai terlebih dahulu
  Serial.begin(115200);
  delay(1000);

  Serial.println();
  Serial.println("================================");
  Serial.println("       GLOW SYSTEM START        ");
  Serial.println("================================");

  // Soil Moisture
  pinMode(SOIL1_PIN, INPUT);
  pinMode(SOIL2_PIN, INPUT);
  pinMode(SOIL3_PIN, INPUT);

  // DHT11
  dht.begin();

  // Float Switch
  pinMode(FLOAT_ATAS_PIN, INPUT_PULLUP);
  pinMode(FLOAT_BAWAH_PIN, INPUT_PULLUP);

  // Relay
  pinMode(RELAY1_PIN, OUTPUT);
  pinMode(RELAY2_PIN, OUTPUT);

  // Pastikan relay OFF saat awal
  digitalWrite(RELAY1_PIN, RELAY_OFF);
  digitalWrite(RELAY2_PIN, RELAY_OFF);

  // LED
  pinMode(LED_MERAH, OUTPUT);
  pinMode(LED_KUNING, OUTPUT);
  pinMode(LED_HIJAU, OUTPUT);

  digitalWrite(LED_MERAH, LOW);
  digitalWrite(LED_KUNING, LOW);
  digitalWrite(LED_HIJAU, LOW);

  // Button dan buzzer
  pinMode(BUTTON_PIN, INPUT_PULLUP);
  pinMode(BUZZER_PIN, OUTPUT);

  digitalWrite(BUZZER_PIN, BUZZER_OFF);

  // OLED
  Wire.begin(21, 22);

  byte alamatOLED = 0;

  Wire.beginTransmission(0x3C);

  if (Wire.endTransmission() == 0) {

    alamatOLED = 0x3C;

  }
  else {

    Wire.beginTransmission(0x3D);

    if (Wire.endTransmission() == 0) {

      alamatOLED = 0x3D;

    }
  }

  if (alamatOLED != 0) {

    if (display.begin(
      SSD1306_SWITCHCAPVCC,
      alamatOLED
    )) {

      oledTersedia = true;

      display.clearDisplay();
      display.setTextSize(1);
      display.setTextColor(SSD1306_WHITE);
      display.setCursor(0, 15);

      display.println("GLOW SYSTEM");
      display.println("Starting...");

      display.display();

      Serial.print("OLED terdeteksi: 0x");
      Serial.println(alamatOLED, HEX);

    }
  }

  if (!oledTersedia) {

    Serial.println("OLED tidak terdeteksi");

  }

  // Koneksi Wi-Fi
  koneksiWiFi();

  // Tes internet
  tesInternet();

  // Pembacaan awal
  bacaSoilMoisture();
  bacaDHT();
  bacaFloatSwitch();
  bacaButton();

  // Kontrol awal
  kontrolLED();
  kontrolPompa();
  kontrolBuzzer();

  tampilkanData();

  if (oledTersedia) {

    halamanOLED = 0;
    halamanSoil();

    waktuOLED = millis();

  }

  waktuSensor = millis();
  waktuReconnect = millis();

  Serial.println();
  Serial.println("GLOW SYSTEM SIAP");
}

// ==================================================
// 25. LOOP UTAMA
// ==================================================


void loop() {

  unsigned long sekarang = millis();

  // Periksa koneksi Wi-Fi
  cekKoneksiWiFi();

  // Membaca tombol terus-menerus
  bacaButton();

  // Pembacaan sensor setiap 2 detik
  if (sekarang - waktuSensor >= INTERVAL_SENSOR) {

    waktuSensor = sekarang;

    bacaSoilMoisture();
    bacaDHT();
    bacaFloatSwitch();

    kontrolLED();

    tampilkanData();
  }

  // Pemeriksaan pompa setiap putaran loop
  kontrolPompa();

  // Update buzzer
  kontrolBuzzer();

  // Update OLED
  perbaruiOLED();

  // Kirim telemetri setiap 10 detik
  if (millis() - waktuTelemetri >= INTERVAL_TELEMETRI) {

    waktuTelemetri = millis();

    kirimTelemetri();
  }
}


