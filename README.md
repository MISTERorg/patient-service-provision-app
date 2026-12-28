# MISTERhealth

An open-source web app for patient services: order health supplies, book appointments, look up symptoms, find doctors and centres, and message a care team.

> **Disclaimer:** this is not a medical device and not a substitute for professional care. In an emergency, contact local emergency services.

## Contents
1. [Features](#features)
2. [Requirements](#requirements)
3. [Installation](#installation)
4. [Configuration](#configuration)
5. [Using the app](#using-the-app)
6. [Project structure](#project-structure)
7. [How it works](#how-it-works)
8. [Database](#database)
9. [Security](#security)
10. [Deployment and backup](#deployment-and-backup)
11. [Troubleshooting](#troubleshooting)
12. [Limitations](#limitations)
13. [Contributing and licence](#contributing-and-licence)

## Features
| Area | What it does |
|---|---|
| Accounts | Sign up, log in, log out, change password |
| Services | Catalog, cart (up to 20 of each item), orders |
| Payments | Patient submits a mobile money reference, admin confirms it |
| Appointments | Choose a centre, date and reason; admin confirms |
| Centres | Map view; users submit new centres for approval |
| Doctors | Directory searchable by name or specialty |
| Symptoms | Searchable guide imported from `data/symptoms.html` |
| Chat | Patient messages, admin replies (reload to see new ones) |
| Donations | Recorded by reference, verified by an admin |
| Recruitment | Internship and job applications |
| Languages | English, French, Spanish (menu and main labels) |

## Requirements
- PHP 8.1 or newer
- PHP extensions: `pdo_sqlite`, `dom`, `mbstring`
- Write access to the `data/` folder
- Internet access in the browser for the map (Leaflet and OpenStreetMap)

On Ubuntu or Debian:

    sudo apt install php-cli php-sqlite3 php-xml php-mbstring

On Windows, XAMPP includes PHP. Check that the extensions above are enabled in `php.ini`.

## Installation
1. Unzip the project and open a terminal in the `misterhealth` folder.
2. Start the development server:

       php -S localhost:8000 -t public

3. Open http://localhost:8000. The database is created and filled on the first visit.
4. Sign up through the site.
5. Give your account admin rights, from a second terminal:

       php make_admin.php you@example.com

## Configuration
| Setting | Where |
|---|---|
| Emergency number | `EMERGENCY` in `src/lib.php` (blank by default) |
| Item prices | Admin page (the starting prices are placeholders, in XAF) |
| Centres, doctors, new items | Admin page |
| Currency label | `money()` in `src/lib.php`, plus the labels that say XAF |
| Translations | `public/i18n.js` |
| Item photos | `public/img/<item id>.jpg` |

The symptoms guide is imported only when the database is first created. To re-import after editing it, delete `data/app.db`. **This erases all users and records**, so only do it on a test install.

## Using the app
### Patients
1. Sign up with a name, email and password of at least 8 characters.
2. Add services to the cart and place an order.
3. For mobile money, send the payment, then enter the transaction reference under **My account**.
4. Book appointments from **Find a centre**.
5. Use **Chat** for non-urgent questions.

### Administrators
The **Admin** page lets you confirm appointments, payments and donations, approve centres, add items, centres and doctors, edit prices, read applications, answer chats and reset passwords. A reset shows a temporary password once; give it to the user through a trusted channel.

## Project structure
    misterhealth/
      public/           web root (only this folder is served)
        index.php       routing, form handling, main pages
        style.css       styles, light and dark
        i18n.js         French and Spanish labels
        img/            logo and item photos
      src/
        lib.php         session, database, helpers, first-run seed
        extra.php       chat, donations, doctors, account, admin tools
      data/
        symptoms.html   source of the symptoms guide
        app.db          created at runtime, ignored by Git
      make_admin.php    command line tool
      LICENSE
      CONTRIBUTING.md

## How it works
Every request goes to `public/index.php`. The `p` query parameter picks the page, for example `?p=cart`. Forms are sent by POST with an action name in the field `a`. The request is checked for a valid CSRF token, then for login or admin rights where needed, then handled and redirected.

The cart is kept in the session. Totals are calculated on the server from database prices.

## Database
SQLite, stored in `data/app.db`.

| Table | Holds |
|---|---|
| `users` | Name, email, phone, password hash, admin flag |
| `items` | Services and products with prices |
| `orders` | Order lines, total, method, reference, status |
| `centres` | Location and approval state |
| `appointments` | Centre, date, reason, status |
| `doctors` | Name, specialty, centre |
| `conditions` | Symptoms guide entries |
| `messages` | Chat history |
| `donations` | Amount, method, reference, status |
| `applications` | Recruitment messages |
| `attempts` | Recent login attempts |

Order status moves from `awaiting payment` to `payment submitted` to `paid`. Orders paid at a centre stay at `awaiting payment`, because there is no button to mark them paid yet.

## Security
Included: hashed passwords, prepared statements, escaped output, CSRF tokens, HTTP-only cookies, and a limit of 8 login attempts per email in 15 minutes.

Still to do before real patient data: HTTPS with secure cookies, email verification, an audit log, a privacy policy, a security review, and a check of the data protection law where you operate.

## Deployment and backup
- Point the web server's document root at `public/`. Never expose `data/` or `src/`.
- Let the web server user write to `data/`.
- Do not use `php -S` in production.
- Back up `data/app.db` regularly and keep the copies private.

## Troubleshooting
| Problem | Fix |
|---|---|
| `could not find driver` | Enable `pdo_sqlite` |
| `Class "DOMDocument" not found` | Install or enable `dom` (php-xml) |
| `Call to undefined function mb_substr()` | Enable `mbstring` |
| `unable to open database file` | Make `data/` writable |
| "Session expired" on submit | Reload the page and try again |
| Empty symptoms page | Check `data/symptoms.html`, then recreate the database |

## Limitations
- The code has not yet been run or tested.
- No payment gateway, email, or live chat updates.
- Translation does not cover all text or medical content.
- The symptoms content includes medication doses and needs clinical review before public use.

## Contributing and licence
See `CONTRIBUTING.md`. Code is under the MIT licence. Confirm the rights to the logo, photos and symptoms text before redistributing them.

## Public demo (Render)
Push this folder to GitHub, then in Render choose New > Web Service, pick the repository, Docker, Free.
`DEMO=1` (set in the Dockerfile) adds sample data and the logins `patient@demo.test` and `admin@demo.test` (password `demo1234`),
disables password changes and hides symptom details. Set `DEMO=0` for any non-demo install.
