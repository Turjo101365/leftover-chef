<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/brand/banner-dark.svg?v=2">
    <img alt="FridgeMama: Detect, track and cook before it spoils." src="docs/brand/banner-light.svg?v=2" width="100%">
  </picture>
</p>

<h1 align="center">FridgeMama (Leftover Chef)</h1>

<p align="center">Detect, track and cook before it spoils: photograph your fridge, see what is about to expire, and cook with what you already own</p>

<p align="center">
  <img src="https://img.shields.io/badge/YOLOv8n-fine--tuned-111F68?logo=yolo&logoColor=white" alt="YOLOv8n fine-tuned">
  <img src="https://img.shields.io/badge/FastAPI-vision%20sidecar-009688?logo=fastapi&logoColor=white" alt="FastAPI vision sidecar">
  <img src="https://img.shields.io/badge/Laravel-10-FF2D20?logo=laravel&logoColor=white" alt="Laravel 10">
  <img src="https://img.shields.io/badge/React-19-20232A?logo=react&logoColor=61DAFB" alt="React 19">
  <img src="https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind 4">
  <img src="https://img.shields.io/badge/PWA-installable-5A0FC8?logo=pwa&logoColor=white" alt="Installable PWA">
  <img src="https://img.shields.io/badge/tests-60%20passing-2ea44f" alt="60 tests passing">
  <img src="https://img.shields.io/badge/preview-live%20on%20Vercel-000000?logo=vercel&logoColor=white" alt="Preview live on Vercel">
</p>

<p align="center">Works fully offline on one laptop; shelf-life and freshness in <b>English and Bangla</b>.</p>

| | |
|---|---|
| **Live preview** | <https://fridgemama.vercel.app> (clickable; the detector is a recording online) |
| **Upstream** | [fairuz-anadi/leftover-chef](https://github.com/fairuz-anadi/leftover-chef) |
| **Repository** | <https://github.com/Turjo101365/leftover-chef> |

<p align="center">
  <img src="docs/screens/overview.webp" width="1200" alt="FridgeMama landing page: &quot;Good food shouldn’t get forgotten&quot;">
</p>

## Contents

- [Overview](#overview)
- [Screenshots](#screenshots)
- [Architecture](#architecture)
- [Request lifecycle](#request-lifecycle)
- [Detection](#detection)
- [Freshness and ranking](#freshness-and-ranking)
- [Results](#results)
- [Quick start](#quick-start)
- [Deploy](#deploy)
- [Configuration](#configuration)
- [Reliability](#reliability)
- [Limitations](#limitations)
- [Security and privacy](#security-and-privacy)
- [Credits](#credits)

## Overview

People stand in front of the fridge unsure what to cook, while food quietly expires at the back of it. Both come from the same gap: no view of what you own and how soon you need to use it. Expiry-tracker apps that need every item typed in are abandoned within a week; here the camera does the logging.

FridgeMama closes the whole loop: **detect → track → warn → cook → measure waste saved**. Two rules hold everywhere: **the cook confirms every detection before it is logged**, and **ranking is plain arithmetic you can check**, not a learned model.

### Key features

- **Fridge photo scan:** the detector names ingredients and draws boxes on your own photo; you confirm before anything is saved.
- **Automatic shelf life:** each item gets a use-by date from a food-science lookup table (spinach 3 days, chicken 2, garlic 60).
- **Tiered freshness:** Fresh, Use soon and Use today, as a badge and a countdown bar on every item.
- **Recipe suggestions:** ranked by how much of the dish you have and how much at-risk food it uses, with Bangladeshi cooking weighted up.
- **Fridge health and alerts:** a health ring, and a fast-forward-a-day button that raises an alert for anything that just turned red.
- **Waste saved:** a running tally of ingredients used before they spoiled.
- **Extras:** Recipe Reveal (your photo beside the dish), a voice assistant, "what am I missing?" and manual correction.
- **Phone:** installable PWA and an Android APK; no login — the fridge belongs to the browser session.

### Endpoints

| Method and path | Purpose |
|---|---|
| `GET /api/fridge` | The session's fridge with freshness and health |
| `POST /api/fridge/items`, `PATCH` / `DELETE /api/fridge/items/{id}` | Add, correct or remove an item |
| `POST /api/fridge/scan` | Send a photo to the detector (60 per minute) |
| `POST /api/fridge/scan/confirm` | Save the detections the cook confirmed |
| `GET /api/fridge/scan/status` | Whether the vision sidecar is up |
| `POST /api/fridge/fast-forward`, `POST /api/fridge/reset` | Move the app's clock a day; reset the demo fridge |
| `GET /api/recipes/{id}`, `POST /api/recipes/{id}/cooked` | Recipe reveal; mark cooked (updates the waste counter) |
| `POST /api/fridge/restore` | Undo a cooked recipe |
| `GET /api/ingredients` | Ingredient vocabulary for manual correction |
| `POST /detect`, `GET /health` (sidecar, port 8001) | Image in, boxes out |

## Screenshots

Every page, one picture each. Captured from the live site.

<table>
<tr><td width="50%" valign="top"><img src="docs/screens/pages/landing.webp" alt="Landing"><br><sub><b>Landing</b></sub></td><td width="50%" valign="top"><img src="docs/screens/pages/how.webp" alt="How it works"><br><sub><b>How it works</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screens/pages/why.webp" alt="Why FridgeMama"><br><sub><b>Why FridgeMama</b></sub></td><td width="50%" valign="top"><img src="docs/screens/pages/app.webp" alt="Interactive app"><br><sub><b>Interactive app</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screens/pages/my-fridge.webp" alt="My fridge"><br><sub><b>My fridge</b></sub></td><td width="50%" valign="top"><img src="docs/screens/pages/recipes.webp" alt="Recipe ideas"><br><sub><b>Recipe ideas</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screens/pages/impact.webp" alt="Impact"><br><sub><b>Impact</b></sub></td><td></td></tr>
</table>

## Architecture

```mermaid
flowchart LR
    U["Browser or phone (PWA / APK)"] --> C["React 19 client<br/>port 5173"]
    C -- "JSON" --> L["Laravel 10 API<br/>port 8000"]
    L --> DB[("SQLite<br/>(PostgreSQL optional)")]
    L -- "photo" --> V["FastAPI vision sidecar<br/>port 8001"]
    V --> Y["YOLO: fine-tuned YOLOv8n<br/>→ YOLO-World → COCO"]
```

The browser never talks to the detector: Laravel proxies, so the sidecar stays a stateless "image in, boxes out" service that knows nothing about ingredients.

| File | Responsibility |
|---|---|
| `app/Http/` | API controllers: fridge, scan, recipes, cooked, ingredients |
| `app/Http/Services/` | Freshness, suggestion ranking, recipe composer |
| `app/Support/DishArtwork` | Flat SVG dish pictures generated from the recipe title |
| `database/migrations/`, `database/seeders/` | Schema; ingredients (with Bangla names and shelf lives), detector aliases, recipes |
| `vision/detector.py`, `vision/app.py` | YOLO back-ends and the FastAPI sidecar |
| `vision/vocabulary.json` | Open-vocabulary prompts for YOLO-World |
| `client/src/` | React app, freshness helpers, landing page, preview mode |
| `client/src/preview/` | In-browser backend for the online preview |
| `scripts/` | One-command setup, start / stop, offline check, APK build |
| `tests/Feature/`, `tests/Unit/` | Laravel tests (fridge loop, suggestion engine) |

## Request lifecycle

Scanning the fridge:

```mermaid
sequenceDiagram
    participant U as Cook
    participant C as Client
    participant L as Laravel
    participant V as Vision sidecar
    U->>C: photo of the shelf
    C->>L: POST /api/fridge/scan
    L->>V: POST /detect
    V-->>L: labels, boxes, confidences (~200 ms on CPU)
    L->>L: map labels to ingredients via the alias table
    L-->>C: chips drawn on the photo
    U->>C: confirm or correct each chip
    C->>L: POST /api/fridge/scan/confirm
    L->>L: shelf life from the lookup table, freshness tier
    L-->>C: updated fridge and recipe suggestions
```

## Detection

| Part | Definition |
|---|---|
| Primary model | Fine-tuned 30-class YOLOv8n checkpoint (`best.pt`) when present |
| Fallback 1 | YOLO-World (open vocabulary): text prompts such as "carton of milk", no labelled dataset |
| Fallback 2 | Plain YOLOv8n on the 80 COCO classes |
| Speed | About 200 ms per photo on CPU, no GPU |
| Floor | Confidence 0.12 on purpose: an extra guess costs one tap, a missed item costs a retake |
| Mapping | Detector labels reach ingredients through the seeded alias table; there is no mapping code in PHP |

## Freshness and ranking

| Rule | Definition |
|---|---|
| Shelf life | Use-by date from a food-science lookup table, per ingredient |
| Tiers | Fresh, Use soon, Use today — one definition in `FreshnessService` that every badge, bar, dial and ranking reads |
| Ranking | priority = 0.6 × match % + 0.4 × urgency + local-cuisine bonus |
| Alerts | Fast-forward moves the app's clock; only items that just turned red raise an alert |

## Results

| Check | Command | Result |
|---|---|---|
| Backend tests (24 Dec 2026) | `php artisan test` | 60 passed (239 assertions) |
| Detection speed | sidecar on CPU | About 200 ms per photo |
| Online preview | recorded detection on the bundled photo | 6 ingredients with boxes, 428 ms as measured |

## Quick start

Requires PHP 8.2+, Composer, Node 20+ and Python 3.10+.

```bash
./scripts/start-demo.sh      # macOS / Linux: API, vision sidecar and client in one command
./scripts/stop-demo.sh
```

On Windows: `.\scripts\setup.ps1` once (dependencies, database, model weights), then `.\scripts\start-demo.ps1`. Opens <http://localhost:5173>. Tests: `php artisan test` and `cd client && npm run lint`.

## Deploy

| Part | Service | Notes |
|---|---|---|
| Demo | One laptop, offline | Weights in `vision/weights` (~370 MB, fetched once), fonts bundled, recipes seeded, SQLite file |
| Online preview | Vercel | `vercel.json` builds only `client/` with `VITE_PREVIEW=true`; an in-browser backend replays a recorded detection |
| Android | APK | `scripts/build-apk.ps1` (or the `build-apk.yml` workflow); the app asks for the laptop's address |

Rehearse offline with Wi-Fi off: `.\scripts\offline-check.ps1` walks the whole loop and reports anything that wanted a network.

## Configuration

Settings come from `.env`; see `.env.example`.

| Var | Default | Meaning |
|---|---|---|
| `APP_URL`, `APP_PORT`, `CLIENT_PORT` | `http://localhost:8000`, `8000`, `5173` | API and client ports |
| `DB_CONNECTION`, `DB_*` | SQLite for the demo; `pgsql` with Docker | Database (`compose.yaml` runs PostgreSQL 16 and Adminer) |
| `VISION_URL` | `http://127.0.0.1:8001` | Vision sidecar, loopback only |
| `VISION_TIMEOUT` | `30` | Seconds |
| `VISION_CONFIDENCE` | `0.12` | Detection floor |
| `LC_WORLD_WEIGHTS` (sidecar) | `yolov8s-worldv2.pt` | YOLO-World weights |

## Reliability

| Layer | What it does |
|---|---|
| Offline | No step needs the internet: weights, fonts and recipes are local |
| Detector | Fine-tuned model, then YOLO-World, then COCO; a down sidecar is reported by `scan/status` |
| Human check | Every detection is confirmed or corrected before it reaches the fridge |
| Rate limit | Scans limited to 60 per minute |
| Tests | 60 Laravel tests: ingredient lines with fractions, session isolation, tier thresholds, health dial, fast-forward alerts, waste counter, label mapping, ranking |

## Limitations

- Shelf life comes from a lookup table, not a sensor.
- The online preview replays a recorded detection; the real model runs only on the laptop.
- The phone app needs the laptop on the same network for detection and recipes.

## Security and privacy

- Photos go only to the local sidecar on the same machine; nothing is uploaded to a cloud service.
- There is no account: each browser session has its own fridge.
- The online preview runs entirely in the browser and sends nothing to a server.

## Credits

- Upstream repository: [fairuz-anadi/leftover-chef](https://github.com/fairuz-anadi/leftover-chef).
- Open-source packages: Laravel, React, Tailwind CSS, Vite, Capacitor, FastAPI, Ultralytics YOLO.
- Exhibition notes: [docs/EXHIBITION.md](docs/EXHIBITION.md). Original full write-up: [docs/DOCUMENTATION.md](docs/DOCUMENTATION.md).
- License: none yet; see the upstream repository.

---

<p align="center"><sub>Part of <a href="https://github.com/Turjo101365">Tanmoy Chowdhury Turjo</a>’s portfolio · <a href="https://turjo-portfolio.onrender.com">turjo-portfolio.onrender.com</a></sub></p>
