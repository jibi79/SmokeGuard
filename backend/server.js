const express = require('express');
const path = require('path');
const cors = require('cors');
const crypto = require('crypto');
const { createClient } = require('@supabase/supabase-js');
const projectRoot = path.resolve(__dirname, '..');
// Load server-only environment settings from the project root.
require('dotenv').config({ path: path.join(projectRoot, '.env') });

const app = express();
const PORT = Number(process.env.PORT || 3000);

// Accept JSON requests, then serve first-party files from the project root.
app.use(cors());
app.use(express.json({ limit: '1mb' }));
app.use(express.static(projectRoot));

function getSupabaseConfig() {
  // Browser-facing routes use the publishable key, never a service-role key.
  const url = process.env.SUPABASE_URL;
  const publishableKey = process.env.SUPABASE_PUBLISHABLE_KEY || process.env.SUPABASE_ANON_KEY;
  return url && publishableKey ? { url, publishableKey } : null;
}

function hasEmailConfig() {
  // A request can use either a direct provider or the configured script relay.
  return Boolean(
    (process.env.SENDGRID_API_KEY && process.env.SENDGRID_FROM_EMAIL) ||
    (process.env.SMOKE_ALERT_SCRIPT_URL && process.env.SMOKE_ALERT_SCRIPT_TOKEN)
  );
}

function isSimulationMode() {
  return String(process.env.NOTIFICATIONS_SIMULATED || 'true').toLowerCase() !== 'false';
}

function getDeviceIntegrationConfig() {
  // The service-role client is only used for trusted server-to-Supabase operations.
  const config = {
    url: process.env.SUPABASE_URL,
    serviceRoleKey: process.env.SUPABASE_SERVICE_ROLE_KEY
  };

  return config.url && config.serviceRoleKey ? config : null;
}

function getLegacyDeviceConfig() {
  const config = {
    deviceToken: process.env.SMOKEGUARD_DEVICE_TOKEN,
    userId: process.env.SMOKEGUARD_DEVICE_USER_ID,
    deviceId: process.env.SMOKEGUARD_DEVICE_ID || 'esp32-kitchen',
    room: process.env.SMOKEGUARD_DEVICE_ROOM || 'Kitchen'
  };

  if (
    !config.deviceToken ||
    config.deviceToken.length < 32 ||
    !/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(config.userId || '') ||
    !config.deviceId.trim() ||
    !config.room.trim()
  ) {
    return null;
  }

  return config;
}

function hashDeviceToken(token) {
  // Compare only token hashes; the ESP32 credential itself is never stored in Supabase.
  return crypto.createHash('sha256').update(token, 'utf8').digest('hex');
}

function createServiceClient(config) {
  // Device endpoints use a server credential and must not retain a browser session.
  return createClient(config.url, config.serviceRoleKey, {
    auth: {
      autoRefreshToken: false,
      persistSession: false
    }
  });
}

async function registerLegacyDevice() {
  // Best-effort startup migration for the original single ESP32 configuration.
  const config = getDeviceIntegrationConfig();
  const legacyDevice = getLegacyDeviceConfig();
  if (!config || !legacyDevice) return;

  const supabase = createServiceClient(config);
  const { error } = await supabase
    .from('devices')
    .upsert({
      id: legacyDevice.deviceId,
      user_id: legacyDevice.userId,
      room: legacyDevice.room,
      token_hash: hashDeviceToken(legacyDevice.deviceToken),
      enabled: true
    }, { onConflict: 'id', ignoreDuplicates: true });

  if (error) {
    throw error;
  }
}

async function sendEmail(contact, message) {
  if (!contact.email) {
    return { skipped: true, reason: 'No email address' };
  }

  // Simulation mode makes notification behavior safe for local testing.
  if (isSimulationMode() || !hasEmailConfig()) {
    const reason = isSimulationMode() ? 'Simulation mode enabled' : 'No email provider configured';
    console.log(`[SIMULATED EMAIL] ${contact.name}: ${message}`);
    return { simulated: true, reason };
  }

  if (process.env.SENDGRID_API_KEY && process.env.SENDGRID_FROM_EMAIL) {
    const sgMail = require('@sendgrid/mail');
    sgMail.setApiKey(process.env.SENDGRID_API_KEY);

    const result = await sgMail.send({
      to: contact.email,
      from: process.env.SENDGRID_FROM_EMAIL,
      subject: 'SmokeGuard Alert',
      text: message
    });

    return { success: true, response: result[0].statusCode, provider: 'SendGrid' };
  }

  const response = await fetch(process.env.SMOKE_ALERT_SCRIPT_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      email: contact.email,
      subject: 'SMOKEGUARD ALERT: Smoke Detected!',
      body: message,
      token: process.env.SMOKE_ALERT_SCRIPT_TOKEN
    }),
    signal: AbortSignal.timeout(30000)
  });

  let result;
  try {
    result = await response.json();
  } catch {
    throw new Error('Google Apps Script returned an invalid response.');
  }

  if (!response.ok || !result || String(result.status).toLowerCase() !== 'success') {
    throw new Error(
      result && typeof result.error === 'string'
        ? result.error
        : 'Google Apps Script could not send the email.'
    );
  }

  return { success: true, provider: 'Google Apps Script' };
}

app.get('/', (req, res) => {
  res.sendFile(path.join(projectRoot, 'login.php'));
});

// Used for local health checks and configuration diagnostics.
app.get('/health', (req, res) => {
  res.json({
    ok: true,
    message: 'SmokeGuard backend is running.',
    emailConfigured: hasEmailConfig(),
    notificationsSimulated: isSimulationMode(),
    supabaseConfigured: Boolean(getSupabaseConfig()),
    deviceConfigured: Boolean(getDeviceIntegrationConfig())
  });
});

app.get('/api/supabase-config', (req, res) => {
  const config = getSupabaseConfig();
  if (!config) {
    return res.status(503).json({
      error: 'Supabase is not configured. Set SUPABASE_URL and SUPABASE_PUBLISHABLE_KEY in .env.'
    });
  }

  res.set('Cache-Control', 'no-store');
  res.json({ url: config.url, publishableKey: config.publishableKey });
});

app.get('/vendor/supabase.js', (req, res, next) => {
  res.sendFile(
    path.join(projectRoot, 'node_modules', '@supabase', 'supabase-js', 'dist', 'umd', 'supabase.js'),
    (error) => {
      if (error) next(error);
    }
  );
});

app.post('/api/device/event', async (req, res) => {
  // Device flow: verify server setup, authenticate the device, validate data, then update Supabase.
  const config = getDeviceIntegrationConfig();
  if (!config) {
    return res.status(503).json({
      success: false,
      error: 'Device integration is not configured on the server.'
    });
  }

  const authorization = req.get('authorization') || '';
  // The ESP32 sends a bearer device token; store and compare only its hash.
  const tokenMatch = authorization.match(/^Bearer\s+(\S+)$/i);
  if (!tokenMatch || tokenMatch[1].length < 32) {
    return res.status(401).json({ success: false, error: 'Device authentication failed.' });
  }

  const body = req.body && typeof req.body === 'object' ? req.body : {};
  const { reading, alarm, threshold = null } = body;
  if (
    typeof reading !== 'number' ||
    !Number.isFinite(reading) ||
    reading < 0 ||
    reading > 4095 ||
    typeof alarm !== 'boolean' ||
    (threshold !== null && (
      typeof threshold !== 'number' ||
      !Number.isFinite(threshold) ||
      threshold < 0 ||
      threshold > 4095
    ))
  ) {
    return res.status(400).json({
      success: false,
      error: 'Send a 0-4095 numeric reading, a boolean alarm state, and an optional 0-4095 threshold.'
    });
  }

  try {
    const supabase = createServiceClient(config);
    // Device registry lookup also determines the owning account and room name.
    const { data: device, error: deviceError } = await supabase
      .from('devices')
      .select('id, user_id, room')
      .eq('token_hash', hashDeviceToken(tokenMatch[1]))
      .eq('enabled', true)
      .maybeSingle();

    if (deviceError) {
      console.error('Could not look up the registered sensor:', deviceError);
      return res.status(503).json({
        success: false,
        error: 'Device registry is unavailable. Apply the device registry database migration.'
      });
    }

    if (!device) {
      return res.status(401).json({ success: false, error: 'Device authentication failed.' });
    }

    const { data: previousStatus, error: statusReadError } = await supabase
      .from('sensor_status')
      .select('alarm')
      .eq('device_id', device.id)
      .maybeSingle();

    if (statusReadError) {
      console.error('Could not read the previous sensor status:', statusReadError);
      return res.status(500).json({ success: false, error: 'Could not read sensor status.' });
    }

    const wasAlarmActive = previousStatus?.alarm === true;
    const transition = alarm === wasAlarmActive ? null : (alarm ? 'alarm' : 'clear');
    const observedAt = new Date().toISOString();
    const { error: statusWriteError } = await supabase
      .from('sensor_status')
      .upsert({
        device_id: device.id,
        user_id: device.user_id,
        room: device.room,
        reading,
        threshold,
        alarm,
        observed_at: observedAt,
        updated_at: observedAt
      }, { onConflict: 'device_id' });

    if (statusWriteError) {
      console.error('Could not save the sensor status:', statusWriteError);
      return res.status(500).json({ success: false, error: 'Could not save sensor status.' });
    }

    let notification = null;
    if (transition) {
      const historyStatus = alarm ? 'Escalated' : 'Resolved';
      const historyMessage = alarm
        ? `MQ-2 alarm reported in ${device.room}. Raw ADC reading: ${reading}.`
        : `MQ-2 alarm cleared in ${device.room}. Raw ADC reading: ${reading}.`;
      const { error: historyError } = await supabase
        .from('alert_history')
        .insert({
          user_id: device.user_id,
          room: device.room,
          trigger_name: 'MQ-2 sensor',
          level: String(reading),
          status: historyStatus,
          message: historyMessage
        });

      if (historyError) {
        console.error('Could not record the device alert:', historyError);
        return res.status(500).json({ success: false, error: 'Could not record the device alert.' });
      }

      if (alarm) {
        // Deliver notifications only for a real alarm transition, not every sensor report.
        const { data: contacts, error: contactsError } = await supabase
          .from('contacts')
          .select('name, email')
          .eq('user_id', device.user_id);

        if (contactsError) {
          console.error('Could not load device alert contacts:', contactsError);
          notification = { success: false, error: 'Could not load emergency contacts.' };
        } else if (!contacts.length) {
          notification = { success: false, error: 'Add an emergency contact in SmokeGuard.' };
        } else if (!contacts.some((contact) => contact.email)) {
          notification = {
            success: false,
            error: 'Add an email address to at least one emergency contact.'
          };
        } else {
          const message = `SmokeGuard detected an MQ-2 alarm in ${device.room}. Raw ADC reading: ${reading}. Check the area safely. If you see smoke or fire, leave and contact your local fire department from a safe location.`;
          const results = await Promise.all(contacts.map(async (contact) => {
            const tasks = [];
            if (contact.email) tasks.push(['email', () => sendEmail(contact, message)]);

            if (!tasks.length) {
              return { contact: contact.name || 'Emergency contact', outcome: 'No email address provided' };
            }

            const outcomes = await Promise.all(tasks.map(async ([channel, send]) => {
              try {
                return { channel, ...(await send()) };
              } catch (error) {
                console.error(`Device alert ${channel} delivery failed:`, error);
                return { channel, success: false, error: 'Delivery failed.' };
              }
            }));

            return { contact: contact.name || 'Emergency contact', outcome: outcomes };
          }));

          notification = { success: true, simulated: isSimulationMode(), results };
        }
      }
    }

    res.json({
      success: true,
      deviceId: device.id,
      room: device.room,
      transition,
      notification
    });
  } catch (error) {
    console.error('Device event failed:', error);
    res.status(500).json({ success: false, error: 'Could not process device event.' });
  }
});

app.post('/api/notify', async (req, res) => {
  // Signed-in browser flow: validate the bearer session, then notify the user's contacts.
  const { message, room } = req.body || {};
  const config = getSupabaseConfig();
  const authorization = req.get('authorization');

  if (!config) {
    return res.status(503).json({
      success: false,
      error: 'Supabase is not configured on the server.'
    });
  }

  if (!authorization || !/^Bearer\s+\S+$/i.test(authorization)) {
    return res.status(401).json({ success: false, error: 'Sign in is required.' });
  }

  if (typeof message !== 'string' || !message.trim()) {
    return res.status(400).json({
      success: false,
      error: 'A message is required.'
    });
  }

  try {
    const supabase = createClient(config.url, config.publishableKey, {
      auth: {
        autoRefreshToken: false,
        persistSession: false
      },
      global: {
        headers: { Authorization: authorization }
      }
    });

    const accessToken = authorization.replace(/^Bearer\s+/i, '').trim();
    // Supabase verifies the access token before contact and notification access.
    const { data: userData, error: authError } = await supabase.auth.getUser(accessToken);
    if (authError || !userData.user) {
      return res.status(401).json({ success: false, error: 'Your session is invalid. Please sign in again.' });
    }

    const { data: contactList, error: contactsError } = await supabase
      .from('contacts')
      .select('name, email')
      .eq('user_id', userData.user.id);

    if (contactsError) {
      console.error('Could not load notification contacts from Supabase:', contactsError);
      return res.status(500).json({ success: false, error: 'Could not load your emergency contacts.' });
    }

    if (!contactList.length) {
      return res.status(400).json({
        success: false,
        error: 'Add at least one emergency contact before sending an alert.'
      });
    }

    if (!contactList.some((contact) => contact.email)) {
      return res.status(400).json({
        success: false,
        error: 'Add an email address to at least one emergency contact before sending an alert.'
      });
    }

    const alertMessage = `${message.trim()}${typeof room === 'string' && room.trim() ? ` (${room.trim()})` : ''}`;
    const results = [];

    for (const contact of contactList) {
      if (!contact.email) {
        results.push({
          contact: contact.name || 'Unknown contact',
          outcome: 'No email address provided'
        });
        continue;
      }

      results.push({
        contact: contact.name || 'Unknown contact',
        outcome: [await sendEmail(contact, alertMessage)]
      });
    }

    res.json({
      success: true,
      message: 'Notifications processed.',
      results
    });
  } catch (error) {
    console.error('Notification request failed:', error);
    res.status(500).json({ success: false, error: 'Could not process notifications.' });
  }
});

app.get('*', (req, res, next) => {
  const filePath = path.join(projectRoot, req.path || 'login.php');

  if (filePath.endsWith('/')) {
    return res.sendFile(path.join(projectRoot, 'login.php'));
  }

  res.sendFile(filePath, (error) => {
    if (error) {
      next();
    }
  });
});

app.listen(PORT, () => {
  console.log(`SmokeGuard backend running on http://localhost:${PORT}`);
  registerLegacyDevice().catch((error) => {
    console.error('Could not register the existing sensor in the device registry:', error);
  });
});
