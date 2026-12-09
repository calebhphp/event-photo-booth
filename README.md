# Event Photo Booth

A kiosk photo booth for event stands: guests register, take a webcam photo with the event frame, get it by email, and can opt in to a photo wall on the stand's TV.

I have built booth software for events since 2018. The first version of this one ran at a pharma sponsor booth at a large medical congress in São Paulo: a framed webcam photo, a photo wall, and an app for the booth photographer to register who was in each picture. This repository is a brand-free rewrite with two fictional events as themes.

## Screens

| | |
|---|---|
| ![Start screen](docs/screenshots/attract.png) Start screen, shown while the kiosk is idle | ![Registration](docs/screenshots/registration.png) Registration with three separate consents |
| ![Camera, Vértice theme](docs/screenshots/camera-vertice.png) Camera and countdown, theme `vertice` | ![Camera, Arena theme](docs/screenshots/camera-arena.png) The same screen, theme `arena` |
| ![Review](docs/screenshots/review.png) Review, with up to 3 retakes | ![Sent](docs/screenshots/sent.png) Sent, with the masked email |
| ![Photographer mode](docs/screenshots/photographer.png) Photographer mode: find the guest, upload, send | ![Moderation queue](docs/screenshots/moderation-queue.png) Wall approval queue |

![Photo wall on a 1920x1080 TV](docs/screenshots/wall.png)

Every person in the screenshots is a drawn placeholder and every name is made up. The UI is in Brazilian Portuguese; all of its text lives in `src/lang/pt-BR.php`.

## Features

**Kiosk**

- Start screen, registration, camera with a 3 second countdown, review, sending, sent. One state on screen at a time, announced to screen readers.
- Up to 3 retakes per guest, counted on the server so a reload does not reset them.
- Inactivity reset: after 60 seconds without touch the guest gets a 15 second warning, then the session is cleared for the next person.
- No camera permission: the screen says what happened and points to the booth photographer as the way to still get a photo.
- Offline: the photo stays in IndexedDB on the kiosk and is uploaded when the network returns, even after the next guests have used the booth. A one-time upload token ties it to the right person.
- Touch targets of 64 px or more, visible focus, status shown with icon and text (never color alone), `prefers-reduced-motion` respected, one inline SVG icon set.

**Photo wall** (`/wall.php`, made for a 1920x1080 TV)

- Shows a photo only when the guest opted in and the photo was approved. No names, emails or codes are sent to this page.
- Refreshes every 8 seconds. A photo the team takes down disappears on the next refresh.

**Photographer mode** (`/photographer.php`, staff PIN)

- The photographer uploads a photo from a phone or camera card and links it to a guest by name or by the 4-character code on the guest's screen.
- The browser crops it to 4:3, adds the event frame and sends a PNG. The guest receives it at the same email.

**Wall approval** (`/admin.php`, staff PIN)

- Queue of the photos waiting, on the wall and off the wall. A person can approve, reject or reverse any decision, including the automated ones.

## The AI check

The automated check is **off by default**. With it off, every wall photo waits for a person in the approval queue, and no data leaves the server.

`BOOTH_AI=claude` turns on a check with Claude through the official Anthropic PHP SDK (`anthropic-ai/sdk`). It needs the SDK installed and `ANTHROPIC_API_KEY` set; if either is missing the app behaves as if the check were off.

- What the model receives: the framed PNG and a fixed instruction. It does not receive the name, email, state or code of the guest.
- What it returns: `{"approve": true|false, "reason": "..."}`, enforced with a JSON schema.
- When it runs: after the guest already has the "sent" screen, and only for photos whose owner opted in to the wall. Photos of guests who did not opt in are never sent.
- A refusal, an API error or an unreadable answer leaves the photo waiting for a person. None of them counts as approval.
- The consent text on the registration screen changes to say that an automated AI check happens.

`BOOTH_AI=demo` runs fixed offline rules instead (image size, 4:3 ratio, blank capture). It does not look at the content of the photo, and everything it writes is labeled "modo demonstração (sem IA)" in the consent text and in the queue. The screenshots above use this mode.

## Privacy

- Three separate consents: the privacy notice (required), the photo wall (optional) and marketing email (optional).
- Photos are stored outside the web root under random names. `/photo.php` serves a file only if it is on the wall or the request has a staff session.
- Emails are masked on screen (`j•••@exemplo.com`). The wall endpoint returns file names only.
- Uploads are validated before saving: PNG signature, 5 MB limit, 4000 px limit. Forms and JSON endpoints check a CSRF token, and all output is escaped.
- Staff screens need a PIN. Five wrong attempts from one address lock the login for 10 minutes.

## Run it

Requirements: PHP 8.2+ with `pdo_sqlite` (and `gd` for the tests and the sample data). Composer is needed only for SMTP and for the Claude check.

```bash
composer update          # optional: installs PHPMailer and the Anthropic SDK
BOOTH_STAFF_PIN=4827 php -S localhost:8000 -t public
```

Open http://localhost:8000. Browsers allow the camera only on `localhost` or HTTPS.

To look around without a camera, with fictional guests and drawn sample photos:

```bash
export BOOTH_DEMO=1 BOOTH_AI=demo BOOTH_STAFF_PIN=4827 BOOTH_STORAGE=/tmp/booth-demo
php bin/seed-demo.php
php -S localhost:8000 -t public
```

Then open `/booth.php?demo=1&state=review` (also `camera`, `countdown`, `sent`, `nocamera`, `offline`), add `&theme=arena` to switch theme, and open `/wall.php`, `/photographer.php` and `/admin.php`. `BOOTH_DEMO=1` also lets staff screens and photos open read-only without the PIN, so do not set it at a real event.

## Configuration

| Variable | Default | What it does |
|---|---|---|
| `BOOTH_THEME` | `vertice` | `vertice` (Congresso Vértice de Cardiologia 2027) or `arena` (Arena Pop 2027). Each theme has its colors, type and SVG frame |
| `BOOTH_EVENT_NAME` | from the theme | Event name on screen and in the email |
| `BOOTH_STAFF_PIN` | empty | PIN for photographer mode and the approval queue. Empty keeps both closed |
| `BOOTH_AI` | `off` | `off`, `demo` or `claude` (see "The AI check") |
| `BOOTH_AI_MODEL` | `claude-opus-5-5` | Model used when `BOOTH_AI=claude` |
| `ANTHROPIC_API_KEY` | | Read by the Anthropic SDK |
| `BOOTH_IDLE_SECONDS` | `60` | Seconds without touch before the inactivity warning |
| `BOOTH_STORAGE` | `storage/` | Database, photos and logged emails |
| `BOOTH_DEMO` | off | `1` enables the demo screens described above |
| `MAIL_DRIVER` | `log` | `log` writes emails to `storage/mail`, `smtp` sends them |
| `MAIL_FROM` | `no-reply@example.com` | Sender address |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` | | SMTP server (STARTTLS) |

To add a theme: add an entry to `src/themes.php`, draw a 1280x960 SVG frame with a transparent window in `public/frames/`, and add a `[data-theme="..."]` block with the color and type tokens to `public/assets/booth.css`. The themes use system fonts so the kiosk looks the same with no network.

## Tests

```bash
php tests/run.php
```

No test framework and no network. The suite covers:

- upload validation (real PNG accepted; JPEG, bad base64, disguised files and oversized images rejected);
- the Claude client against a fake SDK: approve, reject, refusal, API error and unreadable output, plus the exact request that is sent;
- the demo client rules and their label;
- the wall: only opted-in and approved photos, staff override in both directions;
- photographer linking by code and by name;
- the retake limit and the PIN lockout.

## Stack

PHP 8.2, SQLite (PDO), PHPMailer, Anthropic PHP SDK (optional), vanilla JavaScript (getUserMedia, canvas, IndexedDB), plain CSS.

## License

MIT
