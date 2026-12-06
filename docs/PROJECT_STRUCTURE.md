# Project structure

```text
SmokeGuard/
├── assets/
│   ├── js/
│   │   └── auth.js
│   └── smokeguard-logo.png
├── backend/
│   └── server.js
├── docs/
├── includes/
│   └── session.php
├── supabase/
├── alert-history.php
├── auth-session.php
├── contacts.php
├── home.php
├── landingpage.php
├── login.php
├── register.php
├── sensors.php
├── send_notification.php
├── supabase-config.php
├── package.json
├── package-lock.json
├── start.bat
├── .env
└── .env.example
```

The PHP pages and PHP endpoints stay in the project root so their existing XAMPP URLs continue to work under `http://localhost/SmokeGuard/`. Shared browser JavaScript lives in `assets/js/`, the Express API lives in `backend/`, and reusable PHP session/configuration helpers live in `includes/`.

`package.json` and `package-lock.json` stay at the root for npm. `start.bat` launches `backend/server.js` with the bundled Node runtime. Supabase schemas and migrations are in `supabase/`; setup instructions are in `docs/`.

Keep `.env` local and private. Use `.env.example` as the safe reference for required settings.
