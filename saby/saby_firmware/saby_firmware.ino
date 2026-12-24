// ===== SABY sensor unit: INMP441 -> Wi-Fi UDP streamer, ESP32-C3 =====
// v4: product name SABY (device IDs SABY-XXXXXX, SABY_DISCOVER/SABY_SERVER,
//     USB frame magic "SABY"); settings saved by v3 (namespace "munder") are migrated on boot
// v2: +18 dB digital gain before sending (for chest / stethoscope recordings)
// v3: TX power applied after Wi-Fi starts (SuperMini antenna fix) + USB commands WIFI|ssid|pass, WIFI_RESET, STATUS
#include <Arduino.h>
#include <WiFi.h>
#include <WiFiUdp.h>
#include <WebServer.h>
#include <DNSServer.h>
#include <Preferences.h>
#include <driver/i2s.h>

// ---------- DEVICE SETTINGS ----------
IPAddress SERVER_IP(172, 20, 10, 2); // default for the current local test
const uint16_t UDP_PORT = 5005;
const uint16_t DISCOVERY_PORT = 5006;
constexpr int  GAIN_SHIFT = 13;                        // 16 = no gain, 14 = +12 dB, 13 = +18 dB, 12 = +24 dB
// -----------------------------------

constexpr gpio_num_t PIN_SCK = GPIO_NUM_4;
constexpr gpio_num_t PIN_WS  = GPIO_NUM_3;
constexpr gpio_num_t PIN_SD  = GPIO_NUM_1;
constexpr uint32_t   SAMPLE_RATE        = 16000;
constexpr uint16_t   SAMPLES_PER_PACKET = 320;         // 20 ms @ 16 kHz
constexpr uint16_t   MAGIC              = 0xA51E;
constexpr uint32_t   USB_FRAME_MAGIC    = 0x59424153;  // bytes "SABY" (little-endian)
const char* const    ID_PREFIX          = "SABY-";
const char* const    LEGACY_ID_PREFIX   = "MUNDER-";     // v3 identities, migrated on boot

struct __attribute__((packed)) AudioPacket {
  uint16_t magic;
  uint16_t rate;
  uint32_t seq;
  int16_t  samples[SAMPLES_PER_PACKET];
};

struct __attribute__((packed)) UsbAudioFrameHeader {
  uint32_t magic;
  uint16_t bytes;
  uint16_t seq;
};

static WiFiUDP           udp;
static Preferences       prefs;
static uint32_t          packetsSent = 0;
static volatile uint32_t sendErrors = 0;
static String            deviceId;
static String            setupApPassword;
static String            pairingToken;
static String            serialLine;
static volatile uint16_t usbPacketsRemaining = 0;
static volatile uint16_t usbPacketSeq = 0;

// ESP32-C3 SuperMini boards drop Wi-Fi at full power; the limit only takes
// effect once the radio is running, so it is applied after begin()/softAP().
static void applyTxPowerLimit() {
  WiFi.setTxPower(WIFI_POWER_8_5dBm);
}

void processProvisioningCommand() {
  while (Serial.available()) {
    char c = (char)Serial.read();
    if (c == '\r') continue;
    if (c != '\n' && serialLine.length() < 180) {
      serialLine += c;
      continue;
    }
    if (serialLine.startsWith("PROVISION|")) {
      int first = serialLine.indexOf('|', 10);
      int second = serialLine.indexOf('|', first + 1);
      String nextId = serialLine.substring(10, first);
      String nextPassword = serialLine.substring(first + 1, second);
      String nextToken = serialLine.substring(second + 1);
      if (first > 10 && second > first && nextId.startsWith(ID_PREFIX) &&
          nextPassword.length() >= 8 && nextToken.length() >= 16) {
        prefs.putString("device_id", nextId);
        prefs.putString("ap_password", nextPassword);
        prefs.putString("pairing_token", nextToken);
        Serial.printf("PROVISIONED|%s\n", nextId.c_str());
        Serial.flush();
        delay(500);
        ESP.restart();
      } else {
        Serial.println("PROVISION_ERROR|invalid_fields");
      }
    } else if (serialLine.startsWith("WIFI|")) {
      int sep = serialLine.indexOf('|', 5);
      String ssid = sep > 5 ? serialLine.substring(5, sep) : "";
      String pass = sep > 5 ? serialLine.substring(sep + 1) : "";
      if (ssid.isEmpty() || ssid.length() > 32 || (pass.length() > 0 && pass.length() < 8) || pass.length() > 63) {
        Serial.println("WIFI_ERROR|invalid_fields");
      } else {
        prefs.putString("ssid", ssid);
        prefs.putString("password", pass);
        Serial.printf("WIFI_SAVED|%s\n", ssid.c_str());
        Serial.flush();
        delay(500);
        ESP.restart();
      }
    } else if (serialLine == "WIFI_RESET") {
      prefs.remove("ssid");
      prefs.remove("password");
      Serial.println("WIFI_CLEARED");
      Serial.flush();
      delay(500);
      ESP.restart();
    } else if (serialLine == "STATUS") {
      Serial.printf("STATUS|%s|%s|%d|%s|%s|%s\n", deviceId.c_str(),
                    WiFi.status() == WL_CONNECTED ? "connected" : (WiFi.getMode() == WIFI_AP ? "setup_portal" : "disconnected"),
                    WiFi.RSSI(), WiFi.localIP().toString().c_str(), prefs.getString("ssid", "").c_str(),
                    SERVER_IP.toString().c_str());
    } else if (serialLine == "IDENTIFY") {
      Serial.printf("IDENTITY|%s|%s|%s\n", deviceId.c_str(), setupApPassword.c_str(), pairingToken.c_str());
    } else if (serialLine == "USB_TEST" && usbPacketsRemaining == 0) {
      Serial.println("USB_AUDIO_BEGIN|16000|80000");
      Serial.flush();
      usbPacketSeq = 0;
      usbPacketsRemaining = 250;
    }
    serialLine = "";
  }
}

bool connectWifi(const String& ssid, const String& password) {
  if (ssid.isEmpty()) return false;
  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid.c_str(), password.c_str());
  applyTxPowerLimit();
  Serial.printf("Connecting to %s", ssid.c_str());
  uint32_t started = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - started < 20000) {
    delay(400);
    Serial.print(".");
  }
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println(" failed");
    return false;
  }
  Serial.printf("\nConnected: %s, RSSI=%d dBm, server=%s:%u\n",
                WiFi.localIP().toString().c_str(), WiFi.RSSI(),
                SERVER_IP.toString().c_str(), UDP_PORT);
  return true;
}

bool discoverServer() {
  WiFiUDP discovery;
  discovery.begin(5007);
  IPAddress broadcast(255, 255, 255, 255);
  for (int attempt = 0; attempt < 10; attempt++) {
    discovery.beginPacket(broadcast, DISCOVERY_PORT);
    discovery.printf("SABY_DISCOVER|%s|%s", deviceId.c_str(), pairingToken.c_str());
    discovery.endPacket();
    uint32_t started = millis();
    while (millis() - started < 700) {
      int size = discovery.parsePacket();
      if (size) {
        char reply[40] = {0};
        discovery.read((uint8_t*)reply, sizeof(reply) - 1);
        if (String(reply).startsWith("SABY_SERVER")) {
          SERVER_IP = discovery.remoteIP();
          prefs.putString("server", SERVER_IP.toString());
          Serial.printf("Discovered server: %s:%u\n", SERVER_IP.toString().c_str(), UDP_PORT);
          discovery.stop();
          return true;
        }
      }
      delay(20);
    }
  }
  discovery.stop();
  Serial.printf("Server discovery timed out; fallback=%s\n", SERVER_IP.toString().c_str());
  return false;
}

void startProvisioningPortal() {
  String apName = deviceId.isEmpty() ? "SABY-Setup" : String(ID_PREFIX) + deviceId.substring(deviceId.indexOf('-') + 1);
  String apPassword = setupApPassword.isEmpty() ? "SABYSetup" : setupApPassword;
  WiFi.mode(WIFI_AP);
  WiFi.softAP(apName.c_str(), apPassword.c_str());
  applyTxPowerLimit();
  IPAddress apIp = WiFi.softAPIP();
  DNSServer dns;
  WebServer web(80);
  dns.start(53, "*", apIp);

  web.on("/", HTTP_GET, [&]() {
    String html = "<!doctype html><meta charset=utf-8><meta name=viewport content='width=device-width,initial-scale=1'>"
      "<style>body{font-family:system-ui;max-width:520px;margin:40px auto;padding:20px}input,button{box-sizing:border-box;width:100%;padding:12px;margin:7px 0}button{background:#000;color:#fff;border:0}</style>"
      "<h2>SABY Wi-Fi Setup</h2><p>Device: " + deviceId + "</p>"
      "<form method=post action=/save><input name=ssid placeholder='Wi-Fi name' required>"
      "<input name=password type=password placeholder='Wi-Fi password'>"
      "<button>Save and connect</button></form>";
    web.send(200, "text/html; charset=utf-8", html);
  });
  web.on("/save", HTTP_POST, [&]() {
    String ssid = web.arg("ssid");
    String password = web.arg("password");
    if (ssid.isEmpty()) {
      web.send(400, "text/plain", "Invalid Wi-Fi name");
      return;
    }
    prefs.putString("ssid", ssid);
    prefs.putString("password", password);
    web.send(200, "text/html; charset=utf-8", "<h2>Saved. Device is restarting...</h2>");
    delay(1200);
    ESP.restart();
  });
  web.onNotFound([&]() { web.sendHeader("Location", String("http://") + apIp.toString(), true); web.send(302, "text/plain", ""); });
  web.begin();
  Serial.printf("Setup portal: Wi-Fi '%s', open http://%s\n", apName.c_str(), apIp.toString().c_str());
  while (true) {
    processProvisioningCommand();
    dns.processNextRequest();
    web.handleClient();
    delay(2);
  }
}

void audioTask(void*) {
  static int32_t raw[SAMPLES_PER_PACKET];
  static AudioPacket pkt;
  uint32_t seq = 0;
  for (;;) {
    size_t br = 0;
    esp_err_t e = i2s_read(I2S_NUM_0, raw, sizeof(raw), &br, portMAX_DELAY);
    if (e != ESP_OK || br < sizeof(raw)) continue;

    pkt.magic = MAGIC;
    pkt.rate  = (uint16_t)SAMPLE_RATE;
    pkt.seq   = seq++;
    for (uint16_t i = 0; i < SAMPLES_PER_PACKET; i++) {
      int32_t v = raw[i] >> GAIN_SHIFT;                  // digital gain
      if (v > 32767) v = 32767;
      else if (v < -32768) v = -32768;
      pkt.samples[i] = (int16_t)v;
    }
    if (usbPacketsRemaining > 0) {
      UsbAudioFrameHeader usbHeader = {USB_FRAME_MAGIC, sizeof(pkt.samples), usbPacketSeq++};
      Serial.write((const uint8_t*)&usbHeader, sizeof(usbHeader));
      Serial.write((const uint8_t*)pkt.samples, sizeof(pkt.samples));
      usbPacketsRemaining--;
      if (usbPacketsRemaining == 0) {
        Serial.print("USB_AUDIO_END\n");
        Serial.flush();
      }
    }
    // Send from the capture task so a queue cannot build up and create
    // seconds of latency or drop nearly every packet.
    if (WiFi.status() == WL_CONNECTED) {
      if (!udp.beginPacket(SERVER_IP, UDP_PORT) ||
          udp.write((const uint8_t*)&pkt, sizeof(pkt)) != sizeof(pkt) ||
          !udp.endPacket()) {
        sendErrors++;
      } else {
        packetsSent++;
      }
    }
  }
}

void startAudioCapture() {
  i2s_config_t i2sConfig = {
    .mode = (i2s_mode_t)(I2S_MODE_MASTER | I2S_MODE_RX),
    .sample_rate = SAMPLE_RATE,
    .bits_per_sample = I2S_BITS_PER_SAMPLE_32BIT,
    .channel_format = I2S_CHANNEL_FMT_ONLY_LEFT,
    .communication_format = I2S_COMM_FORMAT_STAND_I2S,
    .intr_alloc_flags = ESP_INTR_FLAG_LEVEL1,
    .dma_buf_count = 8,
    .dma_buf_len = SAMPLES_PER_PACKET,
    .use_apll = false,
    .tx_desc_auto_clear = false,
    .fixed_mclk = 0,
    .mclk_multiple = I2S_MCLK_MULTIPLE_DEFAULT,
    .bits_per_chan = I2S_BITS_PER_CHAN_DEFAULT,
  };
  i2s_pin_config_t pinConfig = {
    .mck_io_num = I2S_PIN_NO_CHANGE,
    .bck_io_num = PIN_SCK,
    .ws_io_num = PIN_WS,
    .data_out_num = I2S_PIN_NO_CHANGE,
    .data_in_num = PIN_SD,
  };
  ESP_ERROR_CHECK(i2s_driver_install(I2S_NUM_0, &i2sConfig, 0, nullptr));
  ESP_ERROR_CHECK(i2s_set_pin(I2S_NUM_0, &pinConfig));
  ESP_ERROR_CHECK(i2s_zero_dma_buffer(I2S_NUM_0));
  xTaskCreate(audioTask, "audio", 6144, nullptr, 6, nullptr);
}

// v3 stored everything under the "munder" namespace with IDs "MUNDER-XXXXXX".
// Copy it once into "saby", keeping the same suffix, password, token and Wi-Fi.
void migrateLegacySettings() {
  if (!prefs.getString("device_id", "").isEmpty()) return;
  Preferences legacy;
  if (!legacy.begin("munder", false)) return;
  String legacyId = legacy.getString("device_id", "");
  if (legacyId.startsWith(LEGACY_ID_PREFIX)) {
    prefs.putString("device_id", String(ID_PREFIX) + legacyId.substring(strlen(LEGACY_ID_PREFIX)));
    const char* keys[] = {"ap_password", "pairing_token", "ssid", "password", "server"};
    for (const char* key : keys) {
      if (legacy.isKey(key)) prefs.putString(key, legacy.getString(key, ""));
    }
    legacy.clear();
    Serial.println("MIGRATED|" + prefs.getString("device_id", ""));
  }
  legacy.end();
}

void setup() {
  Serial.begin(115200);
  delay(1000);
  Serial.printf("Reset reason: %d\n", (int)esp_reset_reason());

  prefs.begin("saby", false);
  migrateLegacySettings();
  deviceId = prefs.getString("device_id", "");
  setupApPassword = prefs.getString("ap_password", "");
  pairingToken = prefs.getString("pairing_token", "");
  startAudioCapture();
  Serial.println("SABY_READY|" + deviceId);
  uint32_t usbWindow = millis();
  while (millis() - usbWindow < 3000) {
    processProvisioningCommand();
    delay(5);
  }
  String savedSsid = prefs.getString("ssid", "");
  String savedPassword = prefs.getString("password", "");
  String savedServer = prefs.getString("server", "172.20.10.2");
  SERVER_IP.fromString(savedServer);
  WiFi.setSleep(false);
  WiFi.setAutoReconnect(true);
  if (!connectWifi(savedSsid, savedPassword)) startProvisioningPortal();
  discoverServer();
  udp.begin(UDP_PORT);

  Serial.println("Streaming started.");
}

void loop() {
  static uint32_t lastWifiCheck = 0, lastStat = 0;
  processProvisioningCommand();   // USB commands work at any time, not only during boot
  uint32_t now = millis();
  bool wifiOk = (WiFi.status() == WL_CONNECTED);

  if (!wifiOk && now - lastWifiCheck > 15000) {
    lastWifiCheck = now;
    Serial.println("WiFi lost, reconnecting...");
    WiFi.disconnect(false);
    delay(100);
    String ssid = prefs.getString("ssid", "");
    String password = prefs.getString("password", "");
    WiFi.begin(ssid.c_str(), password.c_str());
    applyTxPowerLimit();
  }

  if (now - lastStat > 2000) {
    lastStat = now;
        Serial.printf("sent=%lu send_errors=%lu RSSI=%d dBm up=%lus\n",
                  (unsigned long)packetsSent, (unsigned long)sendErrors, WiFi.RSSI(),
                  (unsigned long)(millis() / 1000));
  }
}
