<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/astrabb-logo-dark.svg">
    <img alt="AstraBB" src="public/images/astrabb-logo.svg" width="260">
  </picture>
</p>

<h3 align="center">A new era of forums.</h3>

<p align="center">
  Modern, self-hosted forum software inspired by the golden age of online communities.
</p>

<p align="center">
  <img alt="PHP 8.3+" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white">
  <img alt="Tailwind CSS 4" src="https://img.shields.io/badge/Tailwind_CSS-4-38BDF8?style=flat-square&logo=tailwindcss&logoColor=white">
  <img alt="Early development" src="https://img.shields.io/badge/Status-early_development-64748B?style=flat-square">
</p>

<p align="center">
  <a href="#features">Features</a> ·
  <a href="#installation">Installation</a> ·
  <a href="#development">Development</a> ·
  <a href="https://github.com/AstraBB/AstraBB/issues">Issues</a>
</p>

---

## About

AstraBB brings the familiar feel of classic internet forums into a modern web stack. It's a passion project for people who miss the days of dedicated communities, long-running threads and forums you could truly make your own.

Designed around discussions rather than feeds, AstraBB combines a traditional forum structure with a clean, responsive interface and a modular administration experience. You host it yourself and stay in control of your community and its data.

## Features

| | |
| --- | --- |
| **Classic forum experience** | Categories, subforums, threads, polls, subscriptions, bookmarks and search |
| **Two forum layouts** | Choose between a traditional list and a modern card-based overview |
| **Community tools** | Profiles, member directory, private messages, notifications, calendar and shoutbox |
| **Modular architecture** | Enable or disable optional features, including awards and reactions / thanks |
| **Administration** | Dedicated Admin Control Panel, granular user-group and forum permissions, moderation and audit logs |
| **Customisation** | Light and dark themes, configurable styles, forum icons, custom profile fields and portal modules |
| **Self-hosting** | Browser-based installation with MySQL or SQLite support |
| **Updates** | ACP update manager and signed release packages currently under development and validation |

AstraBB is actively being developed. The current interface is German-first, and the initial public release is being prepared. Features and requirements may change as the project matures.

## Installation

### Requirements

- PHP **8.3 or newer** with a supported PDO driver, OpenSSL, Mbstring, Fileinfo, Ctype, XML and the other standard Laravel extensions
- MySQL or SQLite
- A web server with its document root pointing to `public/`
- Writable `storage/` and `bootstrap/cache/` directories
- HTTPS for public installations
- PHP ZIP extension for archive-based installation and updates

### Self-hosted installation

Once a distribution package is available, download it from [GitHub Releases](https://github.com/AstraBB/AstraBB/releases). Production packages are intended to contain the required PHP dependencies and compiled frontend assets, so Composer and Node.js are not needed on the hosting server.

1. Extract the installation package and upload its contents to your server.
2. Point your domain's document root to the application's `public/` directory.
3. Open `/install` in your browser and follow the setup wizard.
4. Configure the database, forum name and administrator account.

The installer handles the initial configuration and database setup. See the [shared hosting guide (German)](ALL-INKL-INSTALL.md) for additional hosting-specific details.

> Back up your database, application configuration and user uploads before updating an existing installation. Never expose the application root or its private configuration files through your web server.

## Development

Clone the project and install its dependencies:

```bash
git clone https://github.com/AstraBB/AstraBB.git
cd AstraBB

composer install
cp .env.example .env
php artisan key:generate
npm ci
npm run build
php artisan serve
```

Open [http://localhost:8000/install](http://localhost:8000/install) to configure a fresh local forum. On Windows, `Copy-Item .env.example .env` can be used instead of `cp`.

To rebuild assets while developing, run `npm run dev` in a separate terminal. Run the test suite with:

```bash
php artisan test
```

AstraBB is built with PHP, Laravel 13, Blade, Tailwind CSS 4 and Vite.

## Contributing

Contributions, bug reports and feature ideas are welcome.

- Report bugs and propose improvements via [GitHub Issues](https://github.com/AstraBB/AstraBB/issues).
- Include clear reproduction steps, your AstraBB and PHP versions, and screenshots where helpful.
- For larger changes, open an issue before submitting a pull request.
- Keep changes focused and run the test suite before submitting.

Please report security vulnerabilities privately rather than posting exploit details in a public issue.

## License

AstraBB is intended to be released under the MIT license, as declared in its package metadata.

---

<p align="center">
  Built for the love of forums.
</p>
