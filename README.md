# Event Photo Booth

A webcam photo booth for event booths. Guests register, pose in front of the camera, and get a branded, framed photo in their inbox a few seconds later. The organizer gets a list of visitors who gave consent.

I first built this for sponsor booths at medical congresses in Brazil. This repository is a rewritten, brand-free version.

## How it works

1. **Register**: name, email and optional state, with a required privacy notice and an optional marketing opt-in.
2. **Pose**: live camera preview with the event frame on top and a 3-second countdown.
3. **Send**: the browser merges camera and frame on a canvas, uploads the PNG, and the server emails it to the guest.

```mermaid
flowchart LR
    R[Register] --> C[Camera + frame<br/>canvas]
    C -->|PNG data URL, CSRF header| U[upload.php]
    U --> V{valid PNG?<br/>size, signature, dimensions}
    V -->|yes| S[(photos/ + SQLite)]
    S --> M[Mailer<br/>log or SMTP]
```

- Uploads are checked before saving: PNG signature, max 5 MB, max 4000 px, random file names.
- Email goes through PHPMailer over SMTP, or to `storage/mail` in log mode, so the app runs without a mail server.
- The frame is a plain SVG (`public/frame.svg`): swap it for the client's artwork.

## Run it

Requirements: PHP 8.2+ with `pdo_sqlite`, Composer (only for SMTP).

```bash
composer install
php -S localhost:8000 -t public
```

Open http://localhost:8000. Browsers only allow the camera on `localhost` or HTTPS.

### Settings (environment variables)

| Variable | Default | What it does |
|---|---|---|
| `BOOTH_EVENT_NAME` | `Demo Event` | Name used in the email |
| `MAIL_DRIVER` | `log` | `log` writes emails to `storage/mail`, `smtp` sends them |
| `MAIL_FROM` | `no-reply@example.com` | Sender address |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` | | SMTP server (STARTTLS) |
| `BOOTH_STORAGE` | `storage/` | Where the database, photos and logged emails go |

## Tests

```bash
php tests/run.php
```

Covers the upload validation: real PNGs pass, JPEGs, invalid base64, disguised files and oversized images are rejected.

## Stack

PHP 8.2 · SQLite (PDO) · PHPMailer · vanilla JavaScript (getUserMedia + canvas)

## License

MIT
