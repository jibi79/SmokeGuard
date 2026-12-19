// Resolve app endpoints from this script's URL so the app also works from subfolders.
const APP_BASE_URL = new URL('../../', document.currentScript.src);
const SUPABASE_CONFIG_ENDPOINT = new URL('api/supabase-config', APP_BASE_URL);
const AUTH_SESSION_ENDPOINT = new URL('api/auth-session', APP_BASE_URL);
let supabaseClientPromise;

// Keep the Node-protected pages in sync with the authenticated Supabase session.
async function updateServerSession(accessToken) {
  const response = await fetch(AUTH_SESSION_ENDPOINT, {
    method: 'POST',
    headers: { Authorization: `Bearer ${accessToken}` },
    credentials: 'same-origin'
  });
  const result = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new Error(result.error || 'Could not establish a secure login session.');
  }
}

async function clearServerSession() {
  const response = await fetch(AUTH_SESSION_ENDPOINT, {
    method: 'DELETE',
    credentials: 'same-origin'
  });

  if (!response.ok) {
    throw new Error('Could not end the secure login session.');
  }
}

// Load public Supabase settings once and reuse the initialized client across pages.
async function initializeSupabase() {
  if (!supabaseClientPromise) {
    supabaseClientPromise = (async () => {
      if (!window.supabase || typeof window.supabase.createClient !== 'function') {
        throw new Error('The Supabase client library did not load.');
      }

      const response = await fetch(SUPABASE_CONFIG_ENDPOINT);
      const config = await response.json().catch(() => ({}));

      if (!response.ok) {
        throw new Error(config.error || 'Could not load Supabase configuration.');
      }

      if (!config.url || !config.publishableKey) {
        throw new Error('Supabase URL and publishable key are required.');
      }

      return window.supabase.createClient(config.url, config.publishableKey);
    })().catch((error) => {
      supabaseClientPromise = null;
      throw error;
    });
  }

  return supabaseClientPromise;
}

// Convert Supabase's user record into the smaller profile shape used by page scripts.
function mapUser(user) {
  const metadata = user.user_metadata || {};
  return {
    id: user.id,
    email: user.email || '',
    phone: metadata.phone || user.phone || '',
    fullName: metadata.full_name || user.email || 'SmokeGuard user'
  };
}

// Read the current Supabase login, user, or access token for page-level session checks.
async function getSession() {
  const client = await initializeSupabase();
  const { data, error } = await client.auth.getSession();
  if (error) throw error;
  return data.session ? mapUser(data.session.user) : null;
}

async function getCurrentUser() {
  const client = await initializeSupabase();
  const { data, error } = await client.auth.getUser();
  if (error) throw error;
  if (!data.user) throw new Error('Please sign in to continue.');
  return data.user;
}

async function getSupabaseAccessToken() {
  const client = await initializeSupabase();
  const { data, error } = await client.auth.getSession();
  if (error) throw error;
  return data.session ? data.session.access_token : null;
}

async function requireLogin() {
  const session = await getSession();
  if (!session) {
    window.location.href = 'login.html';
    return null;
  }
  return session;
}

// Browser-side signup guard; configure the matching password policy in Supabase Auth too.
const MIN_SIGNUP_PASSWORD_LENGTH = 12;

function isSignupPasswordAllowed(password) {
  return typeof password === 'string' && password.length >= MIN_SIGNUP_PASSWORD_LENGTH;
}

async function registerUser(userData) {
  const password = String(userData.password || '');
  if (!isSignupPasswordAllowed(password)) {
    return { success: false, message: 'Use a password with at least 12 characters.' };
  }

  const client = await initializeSupabase();
  const { data, error } = await client.auth.signUp({
    email: String(userData.email || '').trim(),
    password,
    options: {
      emailRedirectTo: new URL('login.html', APP_BASE_URL).href,
      data: {
        full_name: String(userData.fullName || '').trim(),
        phone: String(userData.phone || '').trim()
      }
    }
  });

  if (error) {
    return { success: false, message: error.message };
  }

  if (data.session) {
    try {
      await updateServerSession(data.session.access_token);
    } catch (sessionError) {
      await client.auth.signOut();
      throw sessionError;
    }
  }

  if (!data.session) {
    return {
      success: true,
      requiresEmailConfirmation: true,
      message: 'Account created. Check your email to confirm it, then sign in.'
    };
  }

  return {
    success: true,
    requiresEmailConfirmation: false,
    user: mapUser(data.user),
    message: 'Account created successfully.'
  };
}

// Sign in through Supabase, then establish the matching Node server session.
async function loginUser(email, password) {
  const client = await initializeSupabase();
  const { data, error } = await client.auth.signInWithPassword({
    email: String(email || '').trim(),
    password: String(password || '')
  });

  if (error) {
    return { success: false, message: error.message };
  }

  if (!data.session) {
    return { success: false, message: 'Sign-in did not create an authenticated session. Please try again.' };
  }

  try {
    await updateServerSession(data.session.access_token);
  } catch (sessionError) {
    await client.auth.signOut();
    throw sessionError;
  }

  return {
    success: true,
    user: mapUser(data.user),
    message: 'Logged in successfully.'
  };
}

async function logoutUser() {
  const client = await initializeSupabase();
  await clearServerSession();
  const { error } = await client.auth.signOut();
  if (error) throw error;
  window.location.href = 'login.html';
}

async function confirmLogout() {
  const confirmed = window.confirm('Are you sure you want to logout from your account?');
  if (!confirmed) {
    return false;
  }

  await logoutUser();
  return true;
}

// Contact data helpers: map database rows, then read, create, or remove the current user's contacts.
function mapContact(row) {
  return {
    id: row.id,
    name: row.name,
    relationship: row.relationship,
    phone: row.phone,
    email: row.email,
    channels: row.email ? ['Email'] : []
  };
}

async function getContacts() {
  const client = await initializeSupabase();
  await getCurrentUser();

  const { data, error } = await client
    .from('contacts')
    .select('id, name, relationship, phone, email')
    .order('name', { ascending: true })
    .order('created_at', { ascending: true });

  if (error) throw error;
  return data.map(mapContact);
}

async function addContact(contactData) {
  const name = String(contactData.name || '').trim();
  const phone = String(contactData.phone || '').trim();
  const email = String(contactData.email || '').trim();
  const relationship = String(contactData.relationship || '').trim();

  if (!name || (!phone && !email)) {
    return { success: false, message: 'Please add a contact name and at least one phone or email.' };
  }
  if (name.length > 80) {
    return { success: false, message: 'Contact names must be 80 characters or fewer.' };
  }
  if (relationship.length > 80) {
    return { success: false, message: 'Relationships must be 80 characters or fewer.' };
  }
  if (phone.length > 32) {
    return { success: false, message: 'Phone numbers must be 32 characters or fewer.' };
  }
  if (phone && (!/^\+?[0-9().\s-]+$/.test(phone) || !/\d/.test(phone))) {
    return { success: false, message: 'Phone numbers can contain digits and common phone formatting only.' };
  }
  if (email.length > 254) {
    return { success: false, message: 'Email addresses must be 254 characters or fewer.' };
  }
  if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    return { success: false, message: 'Please enter a valid email address.' };
  }

  const client = await initializeSupabase();
  const user = await getCurrentUser();
  const { data, error } = await client
    .from('contacts')
    .insert({
      user_id: user.id,
      name,
      relationship: relationship || 'Emergency contact',
      phone,
      email
    })
    .select('id, name, relationship, phone, email')
    .single();

  if (error) throw error;
  return { success: true, contact: mapContact(data), message: 'Contact added successfully.' };
}

async function removeContact(contactId) {
  const client = await initializeSupabase();
  const user = await getCurrentUser();
  const { data, error } = await client
    .from('contacts')
    .delete()
    .eq('id', contactId)
    .eq('user_id', user.id)
    .select('id');

  if (error) throw error;
  if (!data.length) throw new Error('Contact not found or access denied.');
}

// Convert alert rows into the common shape used by dashboard and history views.
function mapAlert(row) {
  return {
    id: row.id,
    time: row.occurred_at,
    room: row.room,
    trigger: row.trigger,
    level: row.level,
    status: row.status,
    message: row.message
  };
}

// Read the signed-in user's live sensor readings and registered device records.
async function getDeviceStatuses() {
  const client = await initializeSupabase();
  await getCurrentUser();

  const { data, error } = await client
    .from('sensor_status')
    .select('device_id, room, reading, threshold, alarm, observed_at, updated_at')
    .order('updated_at', { ascending: false });

  if (error) throw error;
  return data;
}

async function getDevices() {
  const client = await initializeSupabase();
  await getCurrentUser();

  const { data, error } = await client
    .from('devices')
    .select('id, room, enabled, created_at')
    .order('room', { ascending: true })
    .order('created_at', { ascending: true });

  if (error) throw error;
  return data;
}

// Device-management helpers create IDs and one-time tokens using secure browser randomness.
function createDeviceId() {
  if (!window.crypto || typeof window.crypto.getRandomValues !== 'function') {
    throw new Error('Secure browser randomness is required to add a sensor. Use HTTPS or localhost.');
  }

  const bytes = window.crypto.getRandomValues(new Uint8Array(16));
  const id = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
  return `sg-${id}`;
}

function createDeviceToken() {
  if (!window.crypto || typeof window.crypto.getRandomValues !== 'function') {
    throw new Error('Secure browser randomness is required to create a sensor token.');
  }

  const bytes = window.crypto.getRandomValues(new Uint8Array(32));
  return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
}

async function hashDeviceToken(token) {
  if (!window.crypto || !window.crypto.subtle) {
    throw new Error('Secure token setup requires HTTPS or localhost.');
  }

  const digest = await window.crypto.subtle.digest('SHA-256', new TextEncoder().encode(token));
  return Array.from(new Uint8Array(digest), (byte) => byte.toString(16).padStart(2, '0')).join('');
}

async function createDevice(room) {
  const normalizedRoom = String(room || '').trim();
  if (!normalizedRoom || normalizedRoom.length > 80) {
    return { success: false, message: 'Enter a location between 1 and 80 characters.' };
  }

  const client = await initializeSupabase();
  const user = await getCurrentUser();
  const token = createDeviceToken();
  const tokenHash = await hashDeviceToken(token);
  const { data, error } = await client
    .from('devices')
    .insert({
      id: createDeviceId(),
      user_id: user.id,
      room: normalizedRoom,
      token_hash: tokenHash
    })
    .select('id, room, enabled, created_at')
    .single();

  if (error) throw error;
  return { success: true, device: data, token };
}

// Update only devices owned by the signed-in user; token rotation returns the new raw token once.
async function updateDevice(deviceId, updates) {
  const client = await initializeSupabase();
  const user = await getCurrentUser();
  const { data, error } = await client
    .from('devices')
    .update({ ...updates, updated_at: new Date().toISOString() })
    .eq('id', deviceId)
    .eq('user_id', user.id)
    .select('id')
    .maybeSingle();

  if (error) throw error;
  if (!data) throw new Error('Sensor not found or access denied.');
}

async function renameDevice(deviceId, room) {
  const normalizedRoom = String(room || '').trim();
  if (!normalizedRoom || normalizedRoom.length > 80) {
    throw new Error('Enter a location between 1 and 80 characters.');
  }

  await updateDevice(deviceId, { room: normalizedRoom });
}

async function setDeviceEnabled(deviceId, enabled) {
  await updateDevice(deviceId, { enabled: Boolean(enabled) });
}

async function rotateDeviceToken(deviceId) {
  const client = await initializeSupabase();
  const user = await getCurrentUser();
  const token = createDeviceToken();
  const tokenHash = await hashDeviceToken(token);
  const { data, error } = await client
    .from('devices')
    .update({ token_hash: tokenHash, updated_at: new Date().toISOString() })
    .eq('id', deviceId)
    .eq('user_id', user.id)
    .select('id')
    .maybeSingle();

  if (error) throw error;
  if (!data) throw new Error('Sensor not found or access denied.');
  return token;
}

// Query the signed-in user's alert history with optional date filtering and pagination.
async function getAlertHistory({ from = null, to = null, page = 1, limit = null, ascending = false } = {}) {
  const client = await initializeSupabase();
  await getCurrentUser();

  let query = client
    .from('alert_history')
    .select('id, occurred_at, room, trigger_name, level, status, message', { count: 'exact' });

  if (from) query = query.gte('occurred_at', from);
  if (to) query = query.lt('occurred_at', to);

  query = query
    .order('occurred_at', { ascending })
    .order('id', { ascending });

  if (Number.isInteger(limit) && limit > 0) {
    const offset = (Math.max(1, page) - 1) * limit;
    query = query.range(offset, offset + limit - 1);
  }

  const { data, error, count } = await query;

  if (error) throw error;
  return {
    alerts: data.map((row) => mapAlert({ ...row, trigger: row.trigger_name })),
    totalCount: count || 0
  };
}

async function saveAlertHistory(alert) {
  const client = await initializeSupabase();
  const user = await getCurrentUser();
  const { data, error } = await client
    .from('alert_history')
    .insert({
      user_id: user.id,
      room: String(alert.room || ''),
      trigger_name: String(alert.trigger || ''),
      level: String(alert.level || ''),
      status: String(alert.status || 'Clear'),
      message: String(alert.message || '')
    })
    .select('id, occurred_at, room, trigger_name, level, status, message')
    .single();

  if (error) throw error;
  return mapAlert({ ...data, trigger: data.trigger_name });
}

// Shared UI helpers: escape dynamic text and show browser notifications when allowed.
function escapeHtml(value) {
  return String(value || '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  })[character]);
}

function requestNotificationPermission() {
  if (!('Notification' in window)) {
    return false;
  }

  if (Notification.permission === 'granted') {
    return true;
  }

  if (Notification.permission !== 'denied') {
    Notification.requestPermission().then((permission) => permission === 'granted');
  }

  return Notification.permission === 'granted';
}

function showBrowserNotification(title, body) {
  if (!('Notification' in window)) return;
  if (Notification.permission !== 'granted') return;

  new Notification(title, {
    body,
    icon: 'https://placehold.co/128x128/ff5a2e/ffffff?text=SG'
  });
}

// Connect the shared workspace dropdown to mouse, keyboard, and current-page state.
function initializeWorkspaceMenu() {
  const button = document.querySelector('.workspace-select');
  const menu = document.getElementById('workspaceMenu');
  if (!(button instanceof HTMLButtonElement) || !(menu instanceof HTMLElement)) return;

  function setMenuOpen(isOpen) {
    button.setAttribute('aria-expanded', String(isOpen));
    menu.hidden = !isOpen;
  }

  button.addEventListener('click', () => {
    setMenuOpen(button.getAttribute('aria-expanded') !== 'true');
  });

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Node)) return;
    if (!button.contains(event.target) && !menu.contains(event.target)) {
      setMenuOpen(false);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !menu.hidden) {
      setMenuOpen(false);
      button.focus();
    }
  });

  menu.querySelectorAll('a[href]').forEach((link) => {
    const linkUrl = new URL(link.href, window.location.href);
    if (linkUrl.pathname === window.location.pathname) {
      link.setAttribute('aria-current', 'page');
    }
  });
}

initializeWorkspaceMenu();
