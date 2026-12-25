# Plot Twist — Interactive 2D & 3D Spatial Idea & Consensus Studio

**Plot Twist** is an open-source, multi-tenant platform for evaluating, scoring, and visualizing concepts across bespoke dimensions on interactive 2D and 3D matrices—complete with custom quadrants, matrix presets, collaborative survey waves, and Delphi consensus range (Convex Hull) visualization.

> **The Unscrapable Insight:** Two ideas can land on the exact same spot on a 2×2 matrix for completely opposite reasons: everyone agreed on one, while half the room loved and half hated the other. Plotting the convex hull of disagreement turns silent compromises into honest strategic conversations.

- **Live App:** [scovell.xyz/plot-twist](https://scovell.xyz/plot-twist/)
- **All Tools:** [scovell.xyz/tools-database](https://scovell.xyz/tools-database/)
- **Source Code License:** GPL 3.0
- **Written & Visual Content License:** CC BY-SA 4.0

---

## Key Features

- **Bespoke Dimensions & Unified Normalization:** Create Bipolar, Numeric, or Likert axes; all scales automatically normalize onto a unified `[-100, +100]` plane so cards glide smoothly when you switch axes or presets.
- **Interactive 2D Canvas + 3D Spatial Cube (Three.js):** Zoom, pan, customize all 4 quadrant labels, or flip into a 360° 3D cube plotting X, Y, and Z simultaneously with drop-lines and raycast inspection.
- **Collaborative Survey Waves:** Share a no-login survey link (`survey.php?slug=...`) capturing scores, certainty weights (Gut Feel / Moderate / High Confidence), and qualitative notes.
- **Consensus Range & Convex Hull Visualization:** Computes Standard Mean, Epistemic Weighted Mean, Sample Standard Deviation, Delphi Consensus Score (0–100%), and renders respondent swarms + Convex Hull clouds via `assets/js/hull.js`.
- **Passwordless Magic Link + 6-Digit OTP:** Scanner-safe confirmation links plus 6-digit passcodes for any valid email address.
- **1-Click Demo Generator & Print/PNG Export:** Generate a full sample agency innovation matrix in one click, share read-only links (`shared_matrix.php?token=...`), or export clean print/PNG reports (`print_matrix.php`).

---

## API Overview

Modular JSON endpoints under `/plot-twist/api/`:
- `api/request_magic_link.php` & `api/auth.php` — Magic links, 6-digit OTP verification, session check, logout.
- `api/projects.php` & `api/seed_demo.php` — Project CRUD, public share tokens, and 1-click demo seeding.
- `api/cards.php`, `api/dimensions.php`, `api/presets.php` — Deck cards (with image upload), custom axes, and saved 2D/3D cuts.
- `api/surveys.php`, `api/submit_survey.php`, `api/rate_direct.php`, `api/matrix_data.php` — Survey waves, scoring, and aggregated consensus data.

Visit `/plot-twist/api.php` in a browser for the formatted API reference.

---

## Self-Hosting & Deployment

- **Requirements:** PHP 8.1+ (`pdo_mysql`) and MySQL 8.0+ / MariaDB 10.4+.
- **Database Setup:** Execute `table_definitions.sql` to create the 9 `thematrix_*` tables.
- **Configuration:**
  - Inside `scovell.xyz`, `config.php` automatically loads `../api/db-config.php`.
  - For standalone hosting, copy `config.example.php` to `config.local.php` and define `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.
- **Cross-App Isolation:** Session cookie `plot_twist_session` is strictly scoped to `/plot-twist/` (`HttpOnly`, `SameSite=Lax`), all state-changing POST requests require a session CSRF token (`X-CSRF-Token`), and `.htaccess` blocks direct HTTP access to config/SQL/dotfiles and script execution in `uploads/`.
