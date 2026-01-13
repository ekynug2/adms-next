Here is the updated workflow. This version focuses on a **Monolithic Architecture**, where the Frontend (Nuxt.js) and Backend (Native PHP) live in a single repository and are deployed as a single unit.

# Workflow: Monolithic Admin App (Nuxt.js + Native PHP)

## 1. Architecture Concept
In this monolithic approach:
*   **Unified Codebase:** Both frontend and backend source code live in one root directory.
*   **Shared Domain:** The application serves from one domain (e.g., `localhost:8000` or `example.com`).
*   **Routing Strategy:**
    *   `/api/*` $\rightarrow$ Handled by Native PHP (Backend).
    *   `/*` (everything else) $\rightarrow$ Handled by Nuxt.js (Frontend).
*   **Deployment:** The PHP server serves the static Nuxt assets and handles API requests. No Node.js server is required in production (if using Static/SPA generation).

---

## 2. Project Directory Structure
Organize the root to separate concerns but keep them together.

```text
/my-admin-app
  ├── /backend              # Native PHP Application
  │   ├── /app
  │   │   ├── /controllers
  │   │   ├── /models
  │   │   └── /core         # Router, Database, Config
  │   ├── /public           # The public web root
  │   │   ├── index.php     # API Entry Point
  │   │   └── /uploads      # User uploaded files
  │   └── /vendor           (if using composer)
  │
  ├── /frontend             # Nuxt.js Application
  │   ├── /assets
  │   ├── /components
  │   ├── /pages
  │   ├── nuxt.config.ts
  │   └── package.json
  │
  └── README.md
```

## 3. Phase 1: Backend Setup (Native PHP)
Set up the PHP API to run first.

### 3.1 PHP Configuration
*   **Target:** Point your web server (Apache/Nginx) or PHP CLI to the `/backend/public` folder.
*   **Routing:** Create a simple routing mechanism in `backend/app/core/Router.php`.
    *   *Logic:* If `$_SERVER['REQUEST_URI']` starts with `/api`, strip the prefix and route to the appropriate controller. If not, ignore (let Nuxt handle it, or configure web server fallbacks).

### 3.2 CORS Configuration (Local Development)
Since Nuxt (port 3000) might talk to PHP (port 8000) during dev, configure headers in `backend/public/index.php`.
```php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
```
*(Note: In Monolithic production deployment, you can remove or restrict these as they share the same origin.)*

### 3.3 Endpoints
Build your API endpoints as usual (e.g., `/api/auth/login`, `/api/users`).

### 3.4 Adms
this is a base controller for adms service C:\Users\itpmpc\Project\pmerdeka-adms\AdmsController.php

---

## 4. Phase 2: Frontend Setup (Nuxt.js)
Initialize Nuxt inside the `frontend` folder.

### 4.1 Initialization
```bash
cd frontend
npx nuxi@latest init .
npm install
```

### 4.2 Nuxt Configuration (The Glue)
Configure `nuxt.config.ts` to proxy API requests during development so the FE and BE feel like one app.

```typescript
// frontend/nuxt.config.ts
export default defineNuxtConfig({
  ssr: false, // Set to true for SSR, false for SPA (Easier for PHP integration)
  runtimeConfig: {
    public: {
      apiBase: process.env.NODE_ENV === 'production' ? '/api' : 'http://localhost:8000/api'
    }
  },
  vite: {
    // Proxy API requests during development to avoid CORS
    server: {
      proxy: {
        '/api': {
          target: 'http://localhost:8000', // The PHP Server
          changeOrigin: true,
          prependBase: false
        }
      }
    }
  }
})
```

---

## 5. Phase 3: Development Workflow
How to work on the monolith day-to-day.

### 5.1 The Start Script
Since you need two servers running, it is best to use a tool like **concurrently** or simple script aliases.

**Option A: Terminal Split**
1.  **Terminal 1 (Backend):** `cd backend && php -S localhost:8000 -t public`
2.  **Terminal 2 (Frontend):** `cd frontend && npm run dev`

**Option B: Package.json script (Root level)**
Create a `package.json` in the **root** directory (outside backend/frontend).
```json
{
  "scripts": {
    "dev": "concurrently \"cd backend && php -S localhost:8000 -t public\" \"cd frontend && npm run dev\"",
    "build": "cd frontend && npm run build"
  },
  "devDependencies": {
    "concurrently": "^8.0.0"
  }
}
```
*Run:* `npm run dev` from the root.

---

## 6. Phase 4: Build & Deployment Strategy
This is the most critical part of the monolithic structure. We will export the Nuxt app as static files and serve them using the PHP server.

### 4.1 Build Nuxt
In the `frontend` folder:
```bash
npm run generate
```
*Note: If using SSR, use `npm run build`, but Static Generation (`generate`) is recommended for pure PHP hosting integration.*

### 4.2 Merge Files
The generated static files (HTML, JS, CSS) will be in `frontend/.output/public`.
You need to move these to your PHP public directory.

**Manual Approach:**
Copy contents of `frontend/.output/public/*` $\rightarrow$ `backend/public/*`.

**Automated Approach (Copy Script):**
Add a script to root `package.json`:
```json
"deploy": "cd frontend && npm run generate && npx cpy-cli .output/public/** ../backend/public --flat"
```
*(Note: You may need to handle API directories carefully so you don't overwrite your `backend/public/index.php` API router if it conflicts with Nuxt's `index.html`)*.

### 4.3 The PHP Router Fallback (Tricky Part)
Your `backend/public/index.php` serves the API.
Your Nuxt app has an `index.html` for the UI.

**Recommended Setup:**
1.  **API:** Keep logic in `backend/public/api/index.php` (or use a query param like `?route=api/users`).
2.  **UI:** Place the Nuxt `index.html` at `backend/public/index.html`.
3.  **Server Config:**
    *   If user requests `/api/*` $\rightarrow$ Execute PHP.
    *   If user requests `/assets/*` $\rightarrow$ Serve file.
    *   If user requests `/` or `/admin` $\rightarrow$ Serve `index.html`.

**Alternative (Simpler Native PHP):**
Make the main `backend/public/index.php` handle *both* UI and API.

```php
// backend/public/index.php

// 1. Handle API Requests
if (strpos($_SERVER['REQUEST_URI'], '/api') === 0) {
    // Include your API router logic
    require_once '../app/core/Router.php';
    exit;
}

// 2. Handle UI Requests (Serve Nuxt Static File)
// If it's a static asset (css/js), serve it directly
if (preg_match('/\.(?:png|jpg|jpeg|gif|css|js|ico|svg)$/', $_SERVER['REQUEST_URI'])) {
    return false; // Let PHP server serve the file
}

// 3. Fallback to Nuxt Index HTML
// For all other routes (admin/users, login, etc), serve the main HTML file
require_once 'index.html'; 
```

---

## 7. Phase 5: Final Directory Structure (After Build)
When the app is built and ready for production upload, the folder looks like this:

```text
/backend/public          <-- This is what you upload to your hosting
  ├── /api               (Maybe a folder or handled by index.php)
  ├── /_nuxt             (Generated by Nuxt - JS/CSS chunks)
  ├── 200.html           (SPA Fallback - Nuxt generates this)
  ├── index.html         (Main entry point)
  └── index.php          (Your Native PHP API Router)
```

## Summary Checklist

- [ ] **Structure:** Created `/backend` and `/frontend` folders.
- [ ] **PHP:** Built API router inside `backend/public/index.php` (or `/api` subfolder).
- [ ] **Nuxt:** Configured `vite.server.proxy` to point to PHP during dev.
- [ ] **Dev:** Running both servers concurrently.
- [ ] **Build:** Ran `npm run generate`.
- [ ] **Merge:** Copied Nuxt output to `backend/public`.
- [ ] **Router Logic:** Updated `backend/public/index.php` to serve the API for `/api` requests and serve HTML for all other requests.