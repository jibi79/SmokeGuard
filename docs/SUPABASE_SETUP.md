# Supabase setup

SmokeGuard uses Supabase Auth for accounts and Supabase Postgres for each user's emergency contacts and alert history.

1. Create a Supabase project and open its SQL Editor.
2. Run the contents of `../supabase/schema.sql` to create the tables and row-level security policies.
3. In Supabase Auth's URL Configuration, allow your local and deployed login callback URLs (for example, `http://localhost:3000/login.html` and `https://YOUR_DOMAIN/login.html`) under Redirect URLs.
4. Copy the project's URL and its publishable key (or legacy `anon` key) into the root `.env` file:

   ```dotenv
   SUPABASE_URL=https://YOUR_PROJECT_ID.supabase.co
   SUPABASE_PUBLISHABLE_KEY=YOUR_PUBLISHABLE_KEY
   ```

   The publishable key is intended for browser use; the database policies restrict rows to the signed-in user. Never put a secret/service-role key in browser code or on the ESP32. The older `SUPABASE_ANON_KEY` variable is also accepted.
5. Install Node.js dependencies with `npm install`, set the required variables in `.env` for local development (or in your hosting provider's environment settings), then run `npm start`. On Windows, `start.bat` is also available for local use. Open `http://localhost:3000/login.html`. The Node server provides Supabase configuration, serves the HTML app, and protects dashboard pages with a Supabase-verified HTTP-only session cookie that expires after four hours of inactivity; no PHP runtime, XAMPP, or Apache is required. Use HTTPS in production so the cookie is Secure. Supabase row-level security protects account data; keep `SUPABASE_SERVICE_ROLE_KEY` and email credentials server-side only.
6. SmokeGuard sends email notifications only; SMS is not supported. The dashboard sends email through the Node `/api/notify-contacts` endpoint using `SMOKE_ALERT_SCRIPT_URL` and `SMOKE_ALERT_SCRIPT_TOKEN`, or SendGrid if configured. Dashboard requests send real email, so test with controlled contact addresses. Device-event notifications are simulated by default; after testing, set `NOTIFICATIONS_SIMULATED=false` to enable real delivery to saved email contacts. Apps Script quotas and limits apply.
7. In Supabase Auth's password-security settings, require at least 12 characters and enable leaked-password protection if it is available for your plan. This server-side Supabase policy is authoritative; the registration page also checks for 12 characters and allows passphrases without requiring specific symbol types. Existing accounts are not automatically changed. Register with an email and password; if email confirmation is enabled, confirm the email before signing in. The phone number is saved as profile metadata; sign-in uses email and password.
8. For an existing Supabase project, run `../supabase/device_registry_migration.sql` in the SQL Editor before using sensor management; it creates the device registry and live sensor-status table. Fresh projects get these tables from `../supabase/schema.sql`. Keep `SUPABASE_SERVICE_ROLE_KEY` only in the Node server's environment, then restart the app. If the legacy single-device settings (`SMOKEGUARD_DEVICE_TOKEN`, `SMOKEGUARD_DEVICE_USER_ID`, `SMOKEGUARD_DEVICE_ID`, and `SMOKEGUARD_DEVICE_ROOM`) are present, the backend imports that device into the registry on startup without replacing an existing entry.

   To add a sensor, open **Sensors** from the sidebar. Enter its room name, add it, and save the one-time setup values shown. The token is stored as a SHA-256 hash in Supabase and cannot be viewed again. Use **New token** if it is lost. Renaming a sensor changes the room recorded on future readings and alerts; existing alert history keeps its original room name. Disable a sensor to revoke its token while retaining its history. The dashboard continues to show live sensor readings.

   Put the displayed token into that sensor's firmware. Each sensor gets its own token; do not share tokens between devices or put a token in public code. The Node backend uses each token to identify the registered device and its owner. A device event must include `reading` (0-4095) and `alarm` (`true`/`false`); `threshold` is optional. SmokeGuard uses the reported threshold to determine the alarm state from the reading; if omitted, the alarm threshold defaults to 300. A warning level such as 200 does not send an email; email is triggered when the alarm threshold is reached.
9. In the ESP32 sketch, connect to the same Wi-Fi as the PC running SmokeGuard and POST JSON to `http://YOUR_PC_LAN_IP:3000/api/device/event` with `Authorization: Bearer YOUR_DEVICE_TOKEN`. For example:

   ```json
   {"reading":1234,"alarm":false,"threshold":1800}
   ```

   Add this helper to the existing ESP32 sketch, replace the URL/token placeholders, and call it with the same reading, threshold, and alarm boolean your buzzer logic already uses. Report periodically (for example, every five seconds), not on every fast loop iteration:

   ```cpp
   #include <WiFi.h>
   #include <HTTPClient.h>

   const char* smokeGuardEventUrl = "http://192.168.1.25:3000/api/device/event";
   const char* smokeGuardDeviceToken = "REPLACE_WITH_RANDOM_DEVICE_TOKEN";

   void sendSmokeGuardEvent(int reading, bool alarmActive, int threshold) {
     if (WiFi.status() != WL_CONNECTED) return;

     HTTPClient http;
     http.begin(smokeGuardEventUrl);
     http.addHeader("Content-Type", "application/json");
     http.addHeader("Authorization", String("Bearer ") + smokeGuardDeviceToken);

     String payload = "{\"reading\":";
     payload += String(reading);
     payload += ",\"alarm\":";
     payload += alarmActive ? "true" : "false";
     payload += ",\"threshold\":";
     payload += String(threshold);
     payload += "}";

     int responseCode = http.POST(payload);
     Serial.printf("SmokeGuard HTTP response: %d\n", responseCode);
     http.end();
   }
   ```

   Call `sendSmokeGuardEvent(currentReading, alarmActive, threshold)` from a five-second `millis()` interval in your existing loop, using your sketch's variable names. Use the PC's LAN IPv4 address, not `localhost`. The backend stores the latest reading and records alert/clear transitions; the dashboard refreshes sensor status every five seconds. On an alarm transition, it sends email to contacts with an email address. Email uses the configured Google Apps Script when available (or SendGrid if configured); notifications remain simulated by default. This HTTP setup is for a trusted local network; do not expose port 3000 to the public internet. Use HTTPS for a remotely hosted backend.

Existing accounts and data in browser `localStorage` are not copied automatically. Supabase Auth does not import the old locally stored passwords; users must register again, and contacts should be added to the new account. The old `smokeguardUsers` entry may contain plaintext passwords from the previous version—clear it and `smokeguardSession` from browser storage if they contained real account data.
