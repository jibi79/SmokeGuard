const express = require('express');
const path = require('path');
const cors = require('cors');
const crypto = require('crypto');
const { createClient } = require('@supabase/supabase-js');
const { isAlarmActive } = require('./sensor-alarm');
const projectRoot = path.resolve(__dirname, '..');
// Load server-only environment settings from the project root.
require('dotenv').config({ path: path.join(projectRoot, '.env') });

const app = express();
const PORT = Number(process.env.PORT || 3000);
const notificationResponses = new Map();
const authSessions = new Map();
const AUTH_SESSION_TTL_MS = 4 * 60 * 60 * 1000;
const AUTH_SESSION_COOKIE = 'SMOKEGUARDSESSID';

// Accept JSON requests and expose only browser assets, not project/server files.
app.use(cors());
app.use(express.json({ limit: '1mb' }));
app.use('/assets', express.static(path.join(projectRoot, 'assets'), { dotfiles: 'deny' }));

const publicPages = new Set([
  'landingpage.html',
  'login.html',
  'register.html',
  'home.html',
  'contacts.html',
  'alert-history.html',
  'sensors.html'
]);
const protectedPages = new Set([
  'home.html',
  'contacts.html',
  'alert-history.html',
  'sensors.html'
]);
app.get(Array.from(publicPages, (page) => `/${page}`), (req, res, next) => {
  const page = path.basename(req.path);
  if (protectedPages.has(page)) {
    const sessionId = getAuthSessionId(req);
    const session = sessionId ? authSessions.get(sessionId) : null;
    const now = Date.now();
    if (!session || session.lastActivity < now - AUTH_SESSION_TTL_MS) {
      if (sessionId) authSessions.delete(sessionId);
      clearAuthSessionCookie(req, res);
      return res.redirect(302, '/login.html');
    }

    session.lastActivity = now;
    setAuthSessionCookie(req, res, sessionId);
    res.set('Cache-Control', 'no-store, private, max-age=0');
  }

  res.sendFile(path.join(projectRoot, page), (error) => {
    if (error) next(error);
  });
});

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

function getAuthSessionId(req) {
  const cookiePrefix = `${AUTH_SESSION_COOKIE}=`;
  const cookie = String(req.headers.cookie || '')
    .split(';')
    .map((part) => part.trim())
    .find((part) => part.startsWith(cookiePrefix));
  return cookie ? cookie.slice(cookiePrefix.length) : '';
}

function isSecureRequest(req) {
  const forwardedProtocol = String(req.get('x-forwarded-proto') || '')
    .split(',')[0]
    .trim()
    .toLowerCase();
  return req.secure || forwardedProtocol === 'https';
}

function setAuthSessionCookie(req, res, sessionId) {
  const secure = isSecureRequest(req) ? '; Secure' : '';
  res.set(
    'Set-Cookie',
    `${AUTH_SESSION_COOKIE}=${sessionId}; Path=/; HttpOnly; SameSite=Lax; Max-Age=${AUTH_SESSION_TTL_MS / 1000}${secure}`
  );
}

function clearAuthSessionCookie(req, res) {
  const secure = isSecureRequest(req) ? '; Secure' : '';
  res.set(
    'Set-Cookie',
    `${AUTH_SESSION_COOKIE}=; Path=/; HttpOnly; SameSite=Lax; Max-Age=0${secure}`
  );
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

async function sendEmail(contact, message, { allowSimulation = true, subject = 'SmokeGuard Alert' } = {}) {
  if (!contact.email) {
    return { skipped: true, reason: 'No email address' };
  }

  // Simulation mode makes notification behavior safe for local testing.
  if (allowSimulation && (isSimulationMode() || !hasEmailConfig())) {
    const reason = isSimulationMode() ? 'Simulation mode enabled' : 'No email provider configured';
    console.log(`[SIMULATED EMAIL] ${contact.name}: ${message}`);
    return { simulated: true, reason };
  }

  if (!hasEmailConfig()) {
    throw new Error('No email provider configured');
  }

  if (process.env.SENDGRID_API_KEY && process.env.SENDGRID_FROM_EMAIL) {
    const sgMail = require('@sendgrid/mail');
    sgMail.setApiKey(process.env.SENDGRID_API_KEY);

    const result = await sgMail.send({
      to: contact.email,
      from: process.env.SENDGRID_FROM_EMAIL,
      subject,
      text: message
    });

    return { success: true, response: result[0].statusCode, provider: 'SendGrid' };
  }

  const response = await fetch(process.env.SMOKE_ALERT_SCRIPT_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      email: contact.email,
      subject,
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
  res.sendFile(path.join(projectRoot, 'landingpage.html'));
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

app.post('/api/auth-session', async (req, res) => {
  const config = getSupabaseConfig();
  const authorization = req.get('authorization') || '';
  const tokenMatch = authorization.match(/^Bearer\s+(\S+)$/i);

  res.set('Cache-Control', 'no-store');
  if (!config) {
    return res.status(503).json({ error: 'Supabase is not configured on the server.' });
  }
  if (!tokenMatch) {
    return res.status(401).json({ error: 'A valid sign-in token is required.' });
  }

  try {
    const supabase = createClient(config.url, config.publishableKey, {
      auth: {
        autoRefreshToken: false,
        persistSession: false
      }
    });
    const { data, error } = await supabase.auth.getUser(tokenMatch[1]);
    if (error || !data.user) {
      return res.status(401).json({ error: 'Your sign-in is invalid or expired. Please sign in again.' });
    }

    const now = Date.now();
    for (const [sessionId, session] of authSessions) {
      if (session.lastActivity < now - AUTH_SESSION_TTL_MS) authSessions.delete(sessionId);
    }

    const sessionId = crypto.randomBytes(32).toString('hex');
    authSessions.set(sessionId, { userId: data.user.id, lastActivity: now });
    setAuthSessionCookie(req, res, sessionId);
    res.json({ success: true });
  } catch (error) {
    console.error('Could not establish the app session:', error);
    res.status(502).json({ error: 'Could not verify sign-in with Supabase.' });
  }
});

app.delete('/api/auth-session', (req, res) => {
  const sessionId = getAuthSessionId(req);
  if (sessionId) authSessions.delete(sessionId);
  clearAuthSessionCookie(req, res);
  res.set('Cache-Control', 'no-store');
  res.status(204).end();
});

app.get('/vendor/supabase.js', (req, res, next) => {
  res.sendFile(
    path.join(projectRoot, 'node_modules', '@supabase', 'supabase-js', 'dist', 'umd', 'supabase.js'),
    (error) => {
      if (error) next(error);
    }
  );
});

app.get('/vendor/highcharts.js', (req, res, next) => {
  res.sendFile(
    path.join(projectRoot, 'node_modules', 'highcharts', 'highcharts.js'),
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
  const { reading, alarm: reportedAlarm, threshold = null } = body;
  if (
    typeof reading !== 'number' ||
    !Number.isFinite(reading) ||
    reading < 0 ||
    reading > 4095 ||
    typeof reportedAlarm !== 'boolean' ||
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

  const alarm = isAlarmActive(reading, threshold === null ? undefined : threshold);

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

app.post('/api/notify-contacts', async (req, res) => {
  // Verify the signed-in user and resolve only the selected contacts owned by that user.
  const config = getSupabaseConfig();
  const authorization = req.get('authorization') || '';
  const tokenMatch = authorization.match(/^Bearer\s+(\S+)$/i);
  const request = req.body && typeof req.body === 'object' ? req.body : {};
  const contactIds = Array.isArray(request.contactIds)
    ? Array.from(new Set(request.contactIds.filter((id) => typeof id === 'string' && id.trim()).map((id) => id.trim())))
    : [];
  const idempotencyKey = req.get('Idempotency-Key') || '';

  if (!config) {
    return res.status(503).json({
      success: false,
      error: 'Supabase is not configured on the server.'
    });
  }

  if (!tokenMatch) {
    return res.status(401).json({ success: false, error: 'Sign in is required.' });
  }

  if (!/^[A-Za-z0-9_-]{16,128}$/.test(idempotencyKey)) {
    return res.status(400).json({
      success: false,
      error: 'A valid notification request key is required.'
    });
  }

  if (!contactIds.length || contactIds.length > 100) {
    return res.status(400).json({
      success: false,
      error: 'Select at least one emergency contact with an email address.'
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

    const accessToken = tokenMatch[1].trim();
    // Supabase verifies the access token before contact and notification access.
    const { data: userData, error: authError } = await supabase.auth.getUser(accessToken);
    if (authError || !userData.user) {
      return res.status(401).json({ success: false, error: 'Your session is invalid. Please sign in again.' });
    }

    const cacheKey = `${userData.user.id}:${idempotencyKey}`;
    const now = Date.now();
    for (const [key, cached] of notificationResponses) {
      if (cached.expiresAt <= now) notificationResponses.delete(key);
    }
    const cachedResponse = notificationResponses.get(cacheKey);
    if (cachedResponse) {
      return res.status(cachedResponse.status).json(cachedResponse.body);
    }

    const { data: contactList, error: contactsError } = await supabase
      .from('contacts')
      .select('id, name, email')
      .eq('user_id', userData.user.id)
      .in('id', contactIds);

    if (contactsError) {
      console.error('Could not load notification contacts from Supabase:', contactsError);
      return res.status(500).json({ success: false, error: 'Could not load your emergency contacts.' });
    }

    if (!contactList.length || !contactList.some((contact) => contact.email)) {
      return res.status(400).json({
        success: false,
        error: 'Select at least one emergency contact with an email address.'
      });
    }

    const results = [];
    const seenEmails = new Set();
    let sentCount = 0;
    let failureCount = 0;
    const message = 'Smoke has been detected in the monitored area. Please check the kitchen and respond immediately. If you see smoke or fire, leave the area and contact your local fire department from a safe location.';

    for (const contact of contactList) {
      const email = String(contact.email || '').trim().toLowerCase();
      if (!email || seenEmails.has(email) || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) continue;
      seenEmails.add(email);
      let delivery;
      try {
        delivery = await sendEmail(
          { ...contact, email },
          message,
          { allowSimulation: false, subject: 'SMOKEGUARD ALERT: Smoke Detected!' }
        );
        if (delivery.success) {
          sentCount += 1;
        } else {
          failureCount += 1;
        }
      } catch (error) {
        console.error('Manual contact notification failed:', error);
        failureCount += 1;
        delivery = { success: false, error: 'Email delivery failed.' };
      }

      results.push({
        contact: contact.name || 'Unknown contact',
        email,
        outcome: [delivery]
      });
    }

    const responseBody = {
      success: sentCount > 0,
      message: sentCount > 0
        ? 'Email notifications processed.'
        : 'No email notifications could be delivered.',
      sentCount,
      failureCount,
      results
    };
    const status = sentCount > 0 ? 200 : 502;
    notificationResponses.set(cacheKey, { expiresAt: now + 300000, status, body: responseBody });
    res.status(status).json(responseBody);
  } catch (error) {
    console.error('Contact notification request failed:', error);
    res.status(500).json({ success: false, error: 'Could not process notifications.' });
  }
});

app.post('/api/notify', async (req, res) => {
  // Keep the original API available for clients that notify all of their saved contacts.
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
    return res.status(400).json({ success: false, error: 'A message is required.' });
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

    if (!contactList.length || !contactList.some((contact) => contact.email)) {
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

    res.json({ success: true, message: 'Notifications processed.', results });
  } catch (error) {
    console.error('Notification request failed:', error);
    res.status(500).json({ success: false, error: 'Could not process notifications.' });
  }
});

// Unknown routes should not expose project files or backend source.
app.use((req, res) => {
  res.status(404).send('Not found');
});

app.listen(PORT, () => {
  console.log(`SmokeGuard backend running on http://localhost:${PORT}`);
  registerLegacyDevice().catch((error) => {
    console.error('Could not register the existing sensor in the device registry:', error);
  });
});
