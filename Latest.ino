// ESP32 Smart Meter - improved POST reliability, NTP time, 2s interval
// + PIR-based auto ON/OFF with 10s stable condition (both directions)
// Relay polarity abstraction added (set RELAY_ACTIVE_LOW accordingly)

#include <WiFi.h>
#include <HTTPClient.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>
#include "PZEM004Tv30.h"
#include "esp_system.h"

// === USER CONFIG: change these ===
const char* WIFI_SSID = "AndroidAP_4650";
const char* WIFI_PASS = "0000000000";
const char* SERVER_IP  = "10.222.146.227"; // <-- set to your PC/XAMPP machine IP (must be reachable)
const int   SERVER_PORT = 80;              // usually 80 for HTTP
const char* ENDPOINT = "/Smart_Meter/save_ndjson.php";
const char* DEVICE_ID = "meter01";
// ==================================

LiquidCrystal_I2C lcd(0x27, 16, 2);

// PZEM serial pins (adjust if you used different pins)
#define PZEM_SERIAL_RX_PIN 16
#define PZEM_SERIAL_TX_PIN 17
HardwareSerial PZEMSerial(2);
PZEM004Tv30 *pzem = nullptr;

// Relay pin (signal)
#define RELAY_PIN 26      // Connect S to this pin. Relay VCC->5V, GND->GND

// PIR power control relay (separate relay module to switch PIR VCC)
#define PIR_POWER_RELAY_PIN 27 // Connect S to this pin for PIR power relay

// Set this to true if PIR power relay is active LOW (LOW -> ON)
const bool PIR_RELAY_ACTIVE_LOW = false;

// Set this to true if your relay module is active LOW (LOW -> ON).
// Set to false if your relay is active HIGH (HIGH -> ON).
const bool RELAY_ACTIVE_LOW = false; // <<-- adjust if needed

// Helper to drive the relay abstractly
void setRelay(bool on) {
  // on==true -> supply power, on==false -> cut power
  if (RELAY_ACTIVE_LOW) {
    digitalWrite(RELAY_PIN, on ? LOW : HIGH);
  } else {
    digitalWrite(RELAY_PIN, on ? HIGH : LOW);
  }
}

// PIR sensor pin
#define PIR_PIN 14        // PIR OUT -> GPIO14

// Timing (ms)
const unsigned long POST_INTERVAL = 2000;       // 2 seconds
const unsigned long DISPLAY_STEP_MS = 2000;
const unsigned long PIR_STABLE_DEBOUNCE = 50;   // short debounce for PIR raw readings

// 10s delay both ways (present->absent, absent->present)
const unsigned long PIR_ABSENCE_DELAY  = 5000UL; // Present -> Absent
const unsigned long PIR_PRESENCE_DELAY = 2000UL; // Absent  -> Present

// PIR raw & debounced state
int pirLastRaw = LOW;              // last raw reading from digitalRead
int pirStable  = LOW;              // debounced raw (0 = no motion, 1 = motion)
unsigned long pirLastChangeMillis = 0;

// Logical occupancy (what we actually use for LCD/POST/relay)
int pirLogical = LOW;              // 0 = Absent, 1 = Present

// Transition timing from pirLogical -> new state
unsigned long pirTransitionStart = 0;  // when potential change began
int pirTargetState = LOW;              // target logical state (0/1)

// Relay logical state
bool relayState = false; // false = OFF (power cut), true = ON (power provided)

// PIR power state (controlled by separate relay) and motion enable flag
bool pirPower = true;       // true = PIR powered
bool motionEnabled = true;  // when false, handlePIR will not change main relay

unsigned long lastRelayCheckMillis = 0;
const unsigned long RELAY_CMD_POLL_MS = 3000;

// Wifi client reuse
WiFiClient globalClient;

unsigned long lastPostMillis = 0;
unsigned long lastDisplayMillis = 0;
int displayState = 0;

float lastV = 0, lastA = 0, lastEnergy = 0;

void ensureWiFi() {
  if (WiFi.status() == WL_CONNECTED) return;
  Serial.println("WiFi disconnected - attempting reconnect...");
  WiFi.disconnect();
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < 10000) {
    delay(250);
    Serial.print(".");
  }
  Serial.println();
  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("Reconnected. IP: "); Serial.println(WiFi.localIP());
  } else {
    Serial.println("WiFi reconnect failed.");
  }
}

void setup(){
  Serial.begin(115200);
  delay(200);
  Serial.printf("Reset reason: %d\n", esp_reset_reason());
  Serial.printf("Free heap: %u\n", ESP.getFreeHeap());

  // LCD
  Wire.begin();
  lcd.init();
  lcd.backlight();
  lcd.clear();
  lcd.setCursor(0,0); lcd.print("Smart Meter");
  lcd.setCursor(0,1); lcd.print("Booting...");

  // PZEM serial
  PZEMSerial.begin(9600, SERIAL_8N1, PZEM_SERIAL_RX_PIN, PZEM_SERIAL_TX_PIN);
  delay(100);
  pzem = new PZEM004Tv30(PZEMSerial, PZEM_SERIAL_RX_PIN, PZEM_SERIAL_TX_PIN);

  // Relay setup (Relay1 - main power load)
  pinMode(RELAY_PIN, OUTPUT);
  // force relay OFF briefly at boot
  digitalWrite(RELAY_PIN, RELAY_ACTIVE_LOW ? HIGH : LOW);

  // PIR power relay setup (Relay2 - controls PIR power supply) 
  pinMode(PIR_POWER_RELAY_PIN, OUTPUT);
  // default: power ON at boot (PIR powered and operational)
  digitalWrite(PIR_POWER_RELAY_PIN, PIR_RELAY_ACTIVE_LOW ? LOW : HIGH);
  Serial.println("[Boot] Relay2 (PIR power): initialized to ON");
  Serial.println("[Boot] Relay2 (PIR power) initialized to ON");


  // PIR setup
  pinMode(PIR_PIN, INPUT); // HC-SR501 gives HIGH when motion detected; we'll debounce in software

  // Initial PIR & logical state
  pirLastRaw = digitalRead(PIR_PIN);
  pirStable = pirLastRaw;
  pirLastChangeMillis = millis();

  pirLogical = pirStable;           // logical presence starts equal to sensor
  relayState = true;                // Always start Relay1 (main load) ON at boot
  setRelay(relayState);

  pirTransitionStart = 0;
  pirTargetState = pirLogical;

  Serial.println("[Boot] ===== RELAY STATES AT BOOT =====");
  Serial.print("[Boot] Relay1 (main load): ");
  Serial.println(relayState ? "ON" : "OFF");
  Serial.print("[Boot] Relay2 (PIR power): ");
  Serial.println(pirPower ? "ON (PIR powered)" : "OFF (PIR unpowered)");
  Serial.println("[Boot] Since Relay2 is ON, Relay1 will follow PIR motion detection logic");
  Serial.println("[Boot] =====================================");

  Serial.print("Initial PIR raw: "); Serial.println(pirLastRaw ? "PRESENT" : "ABSENT");
  Serial.print("Initial logical PIR: "); Serial.println(pirLogical ? "PRESENT" : "ABSENT");
  Serial.print("Initial relayState: "); Serial.println(relayState ? "ON" : "OFF");

  // Connect WiFi
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  lcd.clear(); lcd.print("WiFi connecting");
  int tries = 0;
  while (WiFi.status() != WL_CONNECTED && tries < 40) {
    delay(250);
    lcd.print(".");
    tries++;
  }
  lcd.clear();
  if (WiFi.status() == WL_CONNECTED) {
    lcd.setCursor(0,0); lcd.print("IP:");
    lcd.setCursor(3,0); lcd.print(WiFi.localIP());
    Serial.print("WiFi IP: "); Serial.println(WiFi.localIP());
  } else {
    lcd.print("WiFi FAILED");
    Serial.println("WiFi not connected");
  }

  // Setup NTP for real timestamp (optional but helpful)
  configTime(0, 0, "pool.ntp.org", "time.nist.gov");
  unsigned long t0 = millis();
  while (time(nullptr) < 1609459200 && millis() - t0 < 5000) { // up to 5s for NTP
    delay(200);
  }

  lastPostMillis = millis();
  lastDisplayMillis = millis();
}

// Drive PIR power relay
void setPirPower(bool on) {
  pirPower = on;
  motionEnabled = on;

  int pinState = (PIR_RELAY_ACTIVE_LOW) ? (on ? LOW : HIGH) : (on ? HIGH : LOW);
  digitalWrite(PIR_POWER_RELAY_PIN, pinState);
  
  Serial.print("[PIR] Relay2 control: setting GPIO27 to ");
  Serial.print(pinState == HIGH ? "HIGH" : "LOW");
  Serial.print(" (Relay2 = ");
  Serial.println(on ? "ON/powered)" : "OFF/unpowered)");

  if (!on) {
    // When PIR powered off, clear any pending transitions and mark logical absent
    pirStable = LOW;
    pirLogical = LOW;
    pirTransitionStart = 0;
    relayState = true; // Keep Relay1 ON when PIR not powered
    setRelay(relayState);
    Serial.println("[PIR] Relay2 is OFF -> Relay1 forced to ON (always powered, ignoring PIR)");
  } else {
    // When powering on, sample sensor to initialize state
    delay(100);
    int raw = digitalRead(PIR_PIN);
    pirLastRaw = raw;
    pirStable = raw;
    pirLogical = pirStable;
    pirLastChangeMillis = millis();
    pirTransitionStart = 0;
    Serial.print("[PIR] Relay2 is ON -> PIR reinitalized, initial sensor: ");
    Serial.println(raw == HIGH ? "PRESENT (motion detected)" : "ABSENT (no motion)");
    Serial.println("[PIR] Relay1 will now follow PIR motion detection logic");
  }
}

// Poll server for relay commands written by set_relay_command.php
void checkRelayCommands() {
  if (WiFi.status() != WL_CONNECTED) return;
  unsigned long now = millis();
  if (now - lastRelayCheckMillis < RELAY_CMD_POLL_MS) return;
  lastRelayCheckMillis = now;

  String url = String("http://") + SERVER_IP + String("/Smart_Meter/get_relay_command.php");
  Serial.print("[Relay] Polling: ");
  Serial.println(url);
  
  HTTPClient http;
  WiFiClient client;
  if (!http.begin(client, url)) {
    Serial.println("[Relay] http.begin() failed");
    http.end();
    return;
  }
  http.setTimeout(3000);
  int code = http.GET();
  Serial.print("[Relay] HTTP code: ");
  Serial.println(code);
  
  if (code == 200) {
    String body = http.getString();
    Serial.print("[Relay] Response: ");
    Serial.println(body);
    
    // parse simple JSON for {"command":"pir_on"} or {"command":"power_on"}
    if (body.length() > 0) {
      // look for pir_on or pir_off (Relay2 - PIR power control)
      if (body.indexOf("\"command\":\"pir_on\"") >= 0) {
        Serial.println("[Relay] Command RECEIVED: pir_on -> calling setPirPower(true)");
        setPirPower(true);
      } else if (body.indexOf("\"command\":\"pir_off\"") >= 0) {
        Serial.println("[Relay] Command RECEIVED: pir_off -> calling setPirPower(false)");
        setPirPower(false);
      }
      // look for power_on or power_off (Relay1 - direct load power control)
      else if (body.indexOf("\"command\":\"power_on\"") >= 0) {
        Serial.println("[Relay] Command RECEIVED: power_on -> setting Relay1 to ON");
        relayState = true;
        setRelay(relayState);
        Serial.println("[Power] Relay1 turned ON via control button");
      } else if (body.indexOf("\"command\":\"power_off\"") >= 0) {
        Serial.println("[Relay] Command RECEIVED: power_off -> setting Relay1 to OFF");
        relayState = false;
        setRelay(relayState);
        Serial.println("[Power] Relay1 turned OFF via control button");
      } else {
        Serial.println("[Relay] No command found in response");
      }
    }
  } else {
    Serial.print("[Relay] HTTP error: ");
    Serial.println(code);
  }
  http.end();
  client.stop();
}

void loop(){
  // maintain WiFi
  if (WiFi.status() != WL_CONNECTED) {
    ensureWiFi();
  }

  // Poll server for any relay commands (pir_on / pir_off)
  checkRelayCommands();

  // Read PZEM
  float V = NAN, A = NAN, kWh = NAN;
  if (pzem) {
    V = pzem->voltage();
    A = pzem->current();
    kWh = pzem->energy();
  }

  if (isnan(V) || V <= 0) V = lastV; else lastV = V;
  if (isnan(A) || A < 0) A = lastA; else lastA = A;
  if (isnan(kWh) || kWh < 0) kWh = lastEnergy; else lastEnergy = kWh;

  unsigned long now = millis();

  // rotate LCD
  if (now - lastDisplayMillis >= DISPLAY_STEP_MS) {
    displayState = (displayState + 1) % 4; // added 4th view for PIR/Relay status
    lastDisplayMillis = now;
    updateLCD(displayState, V, A, kWh);
  }

  // Handle PIR state machine (non-blocking, with 10s delay both ways)
  handlePIR(now);

  // Post every POST_INTERVAL
  if (now - lastPostMillis >= POST_INTERVAL) {
    lastPostMillis = now;
    postJSON(V, A, kWh);
  }

  delay(40);
}

void updateLCD(int state, float V, float A, float kWh){
  lcd.clear();
  if (state == 0){
    lcd.setCursor(0,0); lcd.print("Voltage:");
    lcd.setCursor(0,1); lcd.print(V,1); lcd.print(" V");
  } else if (state == 1){
    lcd.setCursor(0,0); lcd.print("Current:");
    lcd.setCursor(0,1); lcd.print(A,3); lcd.print(" A");
  } else if (state == 2) {
    lcd.setCursor(0,0); lcd.print("Energy:");
    lcd.setCursor(0,1); lcd.print(kWh,3); lcd.print(" kWh");
  } else {
    //lcd.setCursor(0,0); lcd.print("PIR:");
    //lcd.setCursor(5,0); lcd.print(pirLogical ? "Present" : "Absent");
    //lcd.setCursor(0,1); lcd.print("Power:");
    //lcd.setCursor(6,1); lcd.print(relayState ? "ON " : "OFF");
  }
}

void handlePIR(unsigned long now) {
  // If motion detection disabled (PIR power cut), skip processing
  if (!motionEnabled) return;
  // === 1) Debounce raw PIR reading ===
  int raw = digitalRead(PIR_PIN); // HIGH = motion (presence)
  if (raw != pirLastRaw) {
    pirLastChangeMillis = now;
    pirLastRaw = raw;
  } else {
    if ((now - pirLastChangeMillis) >= PIR_STABLE_DEBOUNCE) {
      if (raw != pirStable) {
        pirStable = raw;
        Serial.print("PIR stable (raw) -> ");
        Serial.println(pirStable ? "PRESENT" : "ABSENT");

        // When raw stable changes, set up or cancel logical transition
        if (pirStable == pirLogical) {
          // Back to our logical state -> no change pending
          pirTransitionStart = 0;
        } else {
          // Different than logical -> start (or restart) countdown
          pirTargetState = pirStable;
          pirTransitionStart = now;
        }
      }
    }
  }

  // === 2) Handle pending logical state change with 10s timer ===
  if (pirTransitionStart != 0 && (pirStable == pirTargetState) && (pirTargetState != pirLogical)) {
    unsigned long elapsed = now - pirTransitionStart;
    unsigned long needed = (pirTargetState == HIGH) ? PIR_PRESENCE_DELAY : PIR_ABSENCE_DELAY;
    long remaining = (long)((needed - elapsed) / 1000);

    if (elapsed >= needed) {
      // Time completed -> commit logical change
      pirLogical = pirTargetState;
      // Relay1 depends on Relay2 power: only follow PIR if Relay2 is ON
      if (pirPower) {
        relayState = (pirLogical == HIGH);
      } else {
        relayState = true; // PIR not powered -> keep Relay1 ON
      }
      setRelay(relayState);

      Serial.print("Logical PIR -> ");
      Serial.print(pirLogical ? "PRESENT" : "ABSENT");
      Serial.print(" | Relay -> ");
      Serial.println(relayState ? "ON (power ON)" : "OFF (power OFF)");

      pirTransitionStart = 0;
    } else {
      // Debug countdown
      Serial.print("PIR transition to ");
      Serial.print(pirTargetState ? "PRESENT" : "ABSENT");
      Serial.print(" in ");
      Serial.print(remaining);
      Serial.println("s if stable...");
    }
  }

  // If raw snaps back to current logical state while timer is running, cancel it
  if (pirTransitionStart != 0 && pirStable == pirLogical) {
    Serial.println("PIR transition cancelled (returned to logical state)");
    pirTransitionStart = 0;
  }
}

void postJSON(float V, float A, float kWh){
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi disconnected, skipping post");
    return;
  }

  Serial.print("Free heap before POST: "); Serial.println(ESP.getFreeHeap());

  // build URL (avoid :80 when port==80)
  String url;
  if (SERVER_PORT == 80) url = String("http://") + SERVER_IP + String(ENDPOINT);
  else url = String("http://") + SERVER_IP + ":" + String(SERVER_PORT) + String(ENDPOINT);

  Serial.print("POST -> "); Serial.println(url);

  HTTPClient http;
  WiFiClient &client = globalClient; // reuse global client to avoid ephemeral client races

  if (!http.begin(client, url)) {
    Serial.println("http.begin() failed");
    if (client.connected()) client.stop();
    return;
  }
  http.addHeader("Content-Type", "application/json");
  http.setTimeout(10000); // 10s

  // timestamp using NTP if available, fallback to millis/1000
  unsigned long ts = (unsigned long) time(nullptr);
  if (ts == 0) ts = millis() / 1000;

  // Build NDJSON payload safely in a fixed buffer
  char buf[512];
  int len = snprintf(buf, sizeof(buf),
    "{\"device_id\":\"%s\",\"timestamp\":%lu,\"voltage\":%.3f,\"current\":%.6f,\"energy\":%.6f",
    DEVICE_ID, ts, V, A, kWh);

  // append optional fields safely if there's room
  if (pzem && len > 0 && len < (int)sizeof(buf) - 32) {
    float pf = pzem->pf();
    if (!isnan(pf)) {
      len += snprintf(buf + len, sizeof(buf) - len, ",\"pf\":%.3f", pf);
    }
  }
  if (pzem && len > 0 && len < (int)sizeof(buf) - 32) {
    float power = pzem->power();
    if (!isnan(power)) {
      // use a different key name so "power" is reserved for relay state
      len += snprintf(buf + len, sizeof(buf) - len, ",\"pzem_power\":%.3f", power);
    }
  }
  if (pzem && len > 0 && len < (int)sizeof(buf) - 32) {
    float freq = pzem->frequency();
    if (!isnan(freq)) {
      len += snprintf(buf + len, sizeof(buf) - len, ",\"freq\":%.3f", freq);
    }
  }

  // include PIR/relay status: pirLogical (0/1) and relayState (0/1)
  if (len > 0 && len < (int)sizeof(buf) - 64) {
    len += snprintf(buf + len, sizeof(buf) - len,
      ",\"pir\":%d,\"power\":%d",
      pirLogical ? 1 : 0,
      relayState ? 1 : 0
    );
  }

  // include PIR power relay state
  if (len > 0 && len < (int)sizeof(buf) - 32) {
    len += snprintf(buf + len, sizeof(buf) - len, ",\"pir_power\":%d", pirPower ? 1 : 0);
  }

  // finalize NDJSON
  if (len > 0 && len < (int)sizeof(buf) - 2) {
    len += snprintf(buf + len, sizeof(buf) - len, "}\n");
  } else {
    buf[sizeof(buf)-1] = '\0';
    len = strlen(buf);
  }

  // Send the POST (raw buffer)
  int code = http.POST((uint8_t*)buf, (size_t)len);

  if (code > 0) {
    String resp = http.getString();
    Serial.printf("HTTP %d -> %s\n", code, resp.c_str());
  } else {
    Serial.printf("POST failed: %d\n", code);
    if (!client.connected()) Serial.println("TCP client not connected at POST time.");
  }

  http.end();
  if (client.connected()) client.stop();

  Serial.print("Free heap after POST: "); Serial.println(ESP.getFreeHeap());
}
