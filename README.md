# Event Photo Booth

A kiosk photo booth for event stands: guests register, take a webcam photo with the event frame, get it by email, and can opt in to a photo wall on the stand's TV.

I have built booth software for events since 2018. The first version of this one ran at a pharma sponsor booth at a large medical congress in São Paulo: a framed webcam photo, a photo wall, and an app for the booth photographer to register who was in each picture. This repository is a brand-free rewrite with two fictional events as themes: Arena Pop 2027, a pop-culture fair drawn as a comic page, and Expo Cânhamo Brasil 2027, a business trade fair of the hemp and medicinal cannabis industry (adults only, B2B) with a botanical, editorial look.

## Screens

| | |
|---|---|
| ![Start screen, Arena theme](docs/screenshots/attract-arena.png) Start screen, theme `arena`. The dots follow the finger | ![Start screen, Cânhamo theme](docs/screenshots/attract-canhamo.png) Start screen, theme `canhamo`. The stalks lean away from the finger |
| ![Registration](docs/screenshots/registration.png) Registration with three separate consents | ![Countdown, Arena theme](docs/screenshots/countdown-arena.png) Countdown, theme `arena` |
| ![Countdown, Cânhamo theme](docs/screenshots/countdown-canhamo.png) Countdown, theme `canhamo` | ![Review](docs/screenshots/review.png) Review, with up to 3 retakes |
| ![Sent](docs/screenshots/sent.png) Sent, with the masked email | ![Hidden frame](docs/screenshots/secret-frame.png) One of the hidden frames (see "Motion") |
| ![Photographer mode](docs/screenshots/photographer.png) Photographer mode: find the guest, upload, send | ![Moderation queue](docs/screenshots/moderation-queue.png) Wall approval queue |

![Photo wall on a 1920x1080 TV, Arena theme](docs/screenshots/wall-arena.png)

![Photo wall on a 1920x1080 TV, Cânhamo theme](docs/screenshots/wall-canhamo.png)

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
- A new photo takes the large tile, labeled "Acabou de chegar", while the others slide to make room. When nothing new arrives, the large tile trades places with a small one every 16 seconds.

**Photographer mode** (`/photographer.php`, staff PIN)

- The photographer uploads a photo from a phone or camera card and links it to a guest by name or by the 4-character code on the guest's screen.
- The browser crops it to 4:3, adds the event frame and sends a PNG. The guest receives it at the same email.

**Wall approval** (`/admin.php`, staff PIN)

- Queue of the photos waiting, on the wall and off the wall. A person can approve, reject or reverse any decision, including the automated ones.

## Motion

- Start screen: a canvas background that moves on its own and reacts to touch. In `arena` it is a halftone dot field (dots swell under the finger, a tap sends a ring through them). In `canhamo` it is a field of stalks in a breeze (they lean away from the finger, a tap is a gust). A reel of sample prints scrolls beside the text.
- Countdown: each second the number lands, a ring drains (or the comic burst changes color) and the stage border takes a beat.
- Shutter: white flash, a small kick of the stage, then the shot develops from white like an instant print.
- Sending and sent: the photo leans back while a light sweeps over it, then settles as the "Foto enviada" stamp comes down.
- No animation delays a tap: buttons respond on the first frame and the background canvas ignores pointer events. With `prefers-reduced-motion` every animation is off and the canvas draws a single frame.
- There are two easter eggs. Hints: the sticker in the top right corner of the frame likes to be tapped, and the start screen rewards a patient finger.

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

To look around without a camera, with fictional guests and drawn sample photos (`docs/demo-photos` has one set per theme, and the seed uses the set of `BOOTH_THEME`):

```bash
export BOOTH_DEMO=1 BOOTH_AI=demo BOOTH_STAFF_PIN=4827 BOOTH_STORAGE=/tmp/booth-demo
php bin/seed-demo.php
php -S localhost:8000 -t public
```

Then open `/booth.php?demo=1&state=review` (also `camera`, `countdown`, `sending`, `sent`, `nocamera`, `offline`), add `&theme=canhamo` to switch theme, add `&still=1` to freeze every animation on its final frame (the screenshots use it), and open `/wall.php`, `/photographer.php` and `/admin.php`. `BOOTH_DEMO=1` also lets staff screens and photos open read-only without the PIN, so do not set it at a real event.

## Configuration

| Variable | Default | What it does |
|---|---|---|
| `BOOTH_THEME` | `arena` | `arena` (Arena Pop 2027) or `canhamo` (Expo Cânhamo Brasil 2027). Each theme has its colors, type, copy, SVG frame and start screen background |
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

To add a theme: add an entry to `src/themes.php` (it can also replace any interface text), draw a 1280x960 SVG frame with a transparent window in `public/frames/` plus a hidden one, and add a `[data-theme="..."]` block with the color and type tokens to `public/assets/booth.css`. The themes use system fonts so the kiosk looks the same with no network.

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

PHP 8.2, SQLite (PDO), PHPMailer, Anthropic PHP SDK (optional), vanilla JavaScript (getUserMedia, canvas, IndexedDB, Web Animations), plain CSS.

## License

MIT
