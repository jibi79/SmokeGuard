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
├── node_runtime/
│   └── node-v22.12.0-win-x64/
├── supabase/
│   ├── device_registry_migration.sql
│   └── schema.sql
├── alert-history.html
├── contacts.html
├── home.html
├── landingpage.html
├── login.html
├── register.html
├── sensors.html
├── package.json
├── package-lock.json
├── start.bat
├── .env
└── .env.example
```

The Node/Express server serves the HTML pages and browser assets, provides Supabase configuration, verifies sign-ins for its four-hour HTTP-only page-session cookie, and handles authenticated email and sensor-event APIs. Supabase Auth and Postgres provide user accounts and data storage; row-level security keeps user data scoped to the signed-in account.

For local development, install dependencies with `npm install`, configure `.env`, then run `npm start` (or `start.bat` on Windows). For deployment, use a Node.js host, set the same values as environment variables, and use `npm start`. No PHP runtime or XAMPP/Apache setup is required. Keep `.env` local and private; never expose the Supabase service-role key or email credentials to browser code.
