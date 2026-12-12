<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/brand/banner-dark.svg">
  <img alt="FridgeMama: Detect, track and cook before it spoils." src="docs/brand/banner-light.svg" width="100%">
</picture>

**A smart fridge companion (Leftover Chef).** Photograph the inside of your fridge; a YOLO vision model names what is in it, the app estimates shelf life, warns before food spoils and ranks recipes by what you already own — in Bangla and English, fully offline on a laptop.

![YOLOv8n: fine-tuned](https://img.shields.io/badge/YOLOv8n-fine--tuned-1F1214) ![FastAPI: vision sidecar](https://img.shields.io/badge/FastAPI-vision%20sidecar-1F1214?logo=fastapi) ![Laravel: 10](https://img.shields.io/badge/Laravel-10-1F1214?logo=laravel) ![React: 19](https://img.shields.io/badge/React-19-1F1214?logo=react)

|  |  |
| --- | --- |
| **Live preview** | <https://fridgemama.vercel.app> (clickable; the detector is a recording online) |
| **Upstream** | [fairuz-anadi/leftover-chef](https://github.com/fairuz-anadi/leftover-chef) |
| **Repository** | https://github.com/Turjo101365/leftover-chef |

<p align="center">
  <img src="docs/screens/overview.webp" width="1200" alt="FridgeMama landing page: &quot;Good food shouldn’t get forgotten&quot;">
</p>

**Contents:** [In 30 seconds](#in-30-seconds) · [How it works](#how-it-works) · [What's inside](#whats-inside) · [Screenshots](#screenshots) · [Tech stack](#tech-stack) · [Quick start](#quick-start) · [Project structure](#project-structure) · [Limitations](#limitations) · [Team](#team) · [Full documentation](docs/DOCUMENTATION.md)

## In 30 seconds

- **The problem.** Food expires at the back of the fridge, and expiry-tracker apps that need manual entry are abandoned within a week.
- **What we built.** Detect → track → warn → cook → measure waste saved, in one loop.
- **How we use AI.** A fine-tuned 30-class YOLOv8n model (fallback: YOLO-World, then COCO); recipe ranking is plain arithmetic you can check.
- **Where it stands.** Runs locally on CPU in about 313 ms per photo; online preview available.

## How it works

```mermaid
flowchart LR
  P["Fridge photo"] --> V["Vision sidecar<br/>YOLOv8n → YOLO-World → COCO"]
  V --> M["Vocabulary map<br/>labels → ingredients"]
  M --> T["Shelf life & freshness<br/>Fresh · Use soon · Use today"]
  T --> R["Recipe ranking<br/>0.6 match + 0.4 urgency"]
```

## What's inside

| For | What they get |
| --- | --- |
| Households | Photograph the fridge, get items named with English and Bangla labels, freshness tiers, spoilage warnings and recipes ranked by what you own |
| Phones | A progressive web app that installs to the home screen and opens straight into the fridge |
| Everyone | An impact view of food waste saved; no login — the fridge belongs to the browser session |

## Screenshots

Every page, one picture each. Captured from the live site.

<table>
<tr><td width="50%" valign="top"><img src="docs/screens/pages/landing.webp" alt="Landing"><br><sub><b>Landing</b></sub></td><td width="50%" valign="top"><img src="docs/screens/pages/how.webp" alt="How it works"><br><sub><b>How it works</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screens/pages/why.webp" alt="Why FridgeMama"><br><sub><b>Why FridgeMama</b></sub></td><td width="50%" valign="top"><img src="docs/screens/pages/app.webp" alt="Interactive app"><br><sub><b>Interactive app</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screens/pages/my-fridge.webp" alt="My fridge"><br><sub><b>My fridge</b></sub></td><td width="50%" valign="top"><img src="docs/screens/pages/recipes.webp" alt="Recipe ideas"><br><sub><b>Recipe ideas</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screens/pages/impact.webp" alt="Impact"><br><sub><b>Impact</b></sub></td></tr>
</table>

## Tech stack

| Layer | Technology |
| --- | --- |
| Frontend | React 19, Tailwind CSS 4, Vite, PWA (manifest + service worker), Capacitor Android shell |
| Backend | Laravel 10 API (PHP 8.2), SQLite by default; optional PostgreSQL 16 + Adminer via Docker Compose |
| Vision | FastAPI sidecar with Ultralytics YOLO: fine-tuned YOLOv8n checkpoint, falling back to YOLO-World and COCO |
| Hosting | Vercel (online preview with a recorded detection) |

## Quick start

Requires PHP 8.2+, Composer, Node 20+ and Python 3.10+.

```bash
./scripts/start-demo.sh      # macOS / Linux: API, vision sidecar and client in one command
# Windows: .\scripts\setup.ps1 once, then .\scripts\start-demo.ps1
```

Opens <http://localhost:5173> (API on 8000, detector on 8001). There is no login.

## Project structure

```text
app/                 Laravel API: controllers, models, freshness and ranking services
database/            migrations and seeders (ingredients, aliases, recipes)
client/src/          React app: landing, fridge screen, freshness, preview mode
vision/              FastAPI detector: detector.py, vocabulary.json
scripts/             one-command start / stop and setup
docs/                screenshots and brand
```

## Limitations

- Shelf life comes from a lookup table, not a sensor.
- The online preview replays a recorded detection.

## Team

| Name | Role | GitHub |
| --- | --- | --- |
| Easteak Ahmed | Lead | — |
| Saleh Mahmud Sami | Front-end | — |
| Fairuz Anadi | Back-end | [@fairuz-anadi](https://github.com/fairuz-anadi) |
| Tanmoy Chowdhury Turjo | Vision: fine-tuned YOLO integration | [@Turjo101365](https://github.com/Turjo101365) |

## Licence

No licence file has been added yet; all rights reserved by the authors until one is.

## Acknowledgements

Upstream repository: [fairuz-anadi/leftover-chef](https://github.com/fairuz-anadi/leftover-chef). Detection uses Ultralytics YOLO.

---

<p align="center"><sub>Part of <a href="https://github.com/Turjo101365">Tanmoy Chowdhury Turjo</a>’s portfolio · <a href="https://turjo-portfolio.onrender.com">turjo-portfolio.onrender.com</a></sub></p>
