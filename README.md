# Zoet Gebaar

Static website with one small PHP mail script, hosted on Enhance at zoetgebaar.be (mailbox info@zoetgebaar.be). Every push to `main` is deployed automatically (see Deployment). Zoet Gebaar is a student enterprise (studentenonderneming) of VIVES Hogeschool, run by Aylien, Shaunie and Aelis. Slogan: “Waar zoet een gebaar wordt.”

## Pages

- `index.html`: home with the three box sizes, the seasons, the agenda (`#agenda`, filled by `agenda.js` from the team portal feed `api/agenda.php` plus `data/agenda.csv`, which `tests/agenda.test.cjs` checks; more than three moments fold behind an arrow on the faded fourth), the charity campaign, the business offer and the team.
- `webshop.html`: the six articles grouped by mix (gewone snoepmix, then gelatinevrij), with a Flip-animated filter and a local wishlist (“Mijn lijstje”).
- `bestellen.html`: order page reached from the wishlist (`noindex, nofollow`). It sends the order by e-mail; there is no online payment and no delivery, only pickup.
- `bedrijven.html`: offer for companies with a request form (quantity, size, mix, ribbon colour, optional logo upload).
- `goed-doel.html`: the two charities: De Warmste Week (1 to 31 December, with a donate button) and from January Kom op tegen Kanker, with the team's personal reason.
- `over-ons.html`: team and story.

## Forms

Both forms post to `api/send.php`, which mails them to info@zoetgebaar.be over SMTP with PHPMailer 7.2 (vendored in `api/lib/PHPMailer`). The order form sends only product IDs and quantities; the script recalculates names, weights and totals from `data/content.json`. The business form posts multipart data with an optional logo (PNG, JPG, SVG or PDF, max 5 MB, checked by content type). Without JavaScript the business form still works and redirects to `bedrijven.html?verzonden=1`. Protection: a hidden honeypot field (`website`), strict validation and a limit of 5 submissions per IP address per 10 minutes. The reply address of each mail is the customer, so the team can answer directly. Every submission gets a reference (`ZG-yymmdd-XXXX` for orders, `ZGB-…` for business requests) in the subject, so it is easy to find back in the mailbox. After the team mail has gone out, the customer automatically receives a confirmation with the same reference and overview (without phone number); if that confirmation fails, it is only logged.

SMTP settings live in `api/config.php` (see `api/config.example.php`). That file is never committed; the deploy workflow writes it from GitHub secrets.

## Content and development

`data/content.json` is the published source for the announcement, intro, shop note and the six products (name, description, weight in grams, price in integer cents, availability). `null` prices mean “Prijs volgt”. Product IDs and their order are fixed and validated by `content.js`; the HTML carries the same texts as a fallback. Content is inserted as text, never HTML. The wishlist stores product IDs under `zoet-gebaar-wishlist-v2` and migrates the older position-based list.

```sh
php -S 127.0.0.1:8000     # serves the site and api/send.php
node --test tests/*.test.cjs
```

Use HTTP rather than `file://`, as the site loads content with `fetch`. Tests cover content validation, wishlist and filter, the order page (validation, sending, failure) and the wording rules: no long dashes, no hyphen used as a dash, no eyebrow labels and no middle dots between words.

## Deployment (Enhance)

`.github/workflows/deploy.yml` runs on every push to `main` (and by hand under Actions). It runs the tests, checks the PHP, copies the site without the files listed in `.deployignore`, writes `api/config.php` and `api/portaal-accounts.php` and mirrors everything over SFTP to the web root. Files on the server that are no longer in the repo are removed, except `.well-known/`, `portaal-data/` (the agenda from the team portal), `.user.ini` and `cgi-bin/`.

Repository secrets (Settings, Secrets and variables, Actions):

| Secret | Value |
| --- | --- |
| `SFTP_HOST` | SFTP server of the Enhance website |
| `SFTP_PORT` | optional, default 22 |
| `SFTP_USER` / `SFTP_PASSWORD` | SFTP login of the website in Enhance |
| `SFTP_PATH` | optional, default `public_html` |
| `SMTP_HOST` | mail server of info@zoetgebaar.be |
| `SMTP_PORT` / `SMTP_SECURE` | optional, default 465 / `ssl` (use 587 / `tls` for STARTTLS) |
| `SMTP_USER` / `SMTP_PASSWORD` | login of the mailbox |
| `MAIL_TO` | optional, default info@zoetgebaar.be; a comma separated list sends the team mail to several addresses (for example the team's private mailboxes) |
| `PORTAAL_ACCOUNTS` | accounts for the team portal, one `Naam:wachtwoord` per line (see Teamportaal) |

Without the SMTP secrets the site is still deployed; the forms then answer that they are not set up yet.

## Motion

`motion.js` uses GSAP 3.15 (vendored in `assets/vendor`: core, ScrollTrigger, SplitText, Flip). Headings rise line by line (`data-split`), blocks fade up (`data-reveal`), images open like a curtain (`data-clip`) with light parallax (`data-parallax`), and the marquee runs at a calm, constant pace. Buttons do not follow the pointer: on hover they only change colour and the arrow nudges, which keeps them calm and predictable. An inline script in `<head>` only adds `.has-motion` when the visitor does not prefer reduced motion and removes it again if GSAP does not start, so content is never stuck hidden.

## Assets

- `assets/logo.jpg` and `favicon.png`: the ZG logo.
- `assets/doosje-kerst.jpg` (klein), `assets/doosje-zwart.jpg` (middelgroot), `assets/doosje-roze.jpg` (groot): product photos. Both mixes of a size share the photo.
- `assets/doosje-met-logo.jpg`: box with a company logo on the round label (the WebWorx Cabbeke logo as example), used for the business offer.
- `assets/team.jpg` and `assets/team-aelis.jpg`, `assets/team-aylien.jpg`, `assets/team-shaunie.jpg`: team photos.

Local HTML links and script/style URLs carry a release version (`?v=…`). Bump it across all HTML files and `tests/` when releasing.

## Teamportaal (`/admin`)

`admin/index.php` is a small login portal where Aylien, Shaunie and Aelis manage the agenda. It stores the moments in `portaal-data/agenda.json` on the server (shared code in `api/agenda-store.php`, checked by `tests/portaal.test.php`). The deploy mirror excludes `portaal-data/`, so a deploy never overwrites or deletes what the team entered. Do not remove that `--exclude-glob` from the workflow.

Accounts come from the GitHub secret `PORTAAL_ACCOUNTS`, one account per line:

```
Aylien:een-lang-wachtwoord
Shaunie:een-ander-lang-wachtwoord
Aelis:nog-een-ander-wachtwoord
```

The workflow hashes the passwords (bcrypt) into `api/portaal-accounts.php`, which is never committed. Passwords need at least 10 characters. To reset a password, change the secret and run the workflow again (Actions > Website naar Enhance > Run workflow). The portal sends `noindex`, uses a CSRF token on every form, a Strict session cookie that expires after 12 hours, and blocks an IP address for 15 minutes after 8 failed logins.

### Photos

`admin/fotos.php` lets the team replace the photos listed in `api/foto-store.php`. The browser crops and shrinks the photo to the exact size (`admin/fotos.js`); the server only accepts a JPEG of that size and stores it in `portaal-data/fotos/`. Pages load these photos through `api/foto.php?f=<name>`, which shows the replacement or else the original in `assets/`; if PHP is unavailable, `onerror` falls back to `assets/`. A replacement always wins: changing the file in `assets/` is not visible until the team restores the original. Shared login code lives in `admin/start.php`.

## Voor het team: de agenda aanpassen

Zie `docs/handleiding-team.md`, deel 3. De gewone manier is het portaal op https://zoetgebaar.be/admin. `data/agenda.csv` op GitHub blijft werken als reserve; beide bronnen verschijnen samen op de site.
