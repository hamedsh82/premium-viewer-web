# Premium Viewer

**Write Markdown, publish a scheduled Live Board, and see how readers use it.**

Premium Viewer is a self-hosted Markdown workspace with a Persian, right-to-left interface. An editor can update a document throughout an event while readers keep the same link and refresh the page content without losing their place.

**[Open the live demo](https://hamedsh82.github.io/premium-viewer-web/)** · [Live Boards](#live-boards) · [Analytics](#analytics) · [Installation](#installation) · [Tests](#tests)

The browser demo opens with a water chemistry lesson. Edit the Markdown to see equations and charts update. Uploads, shared boards and the admin panel require the PHP installation.

![Carbonate equilibria in split view with a reaction diagram, equations and a worked pH example](docs/images/science-editor.png)

## Writing and preview

- Keep multiple documents open in tabs. Switch between source, split view and rendered output, with synchronized scrolling for long drafts.
- Combine tables, task lists, highlighted code, MathJax equations and Mermaid diagrams in a single document.
- Drop files into the editor to insert download links. The file manager tracks storage use and supports sorting and bulk removal.
- Import Markdown from GitHub or local files. Export a copy as Markdown, HTML, PDF or an image.

### Explore the science examples

Open a Markdown file in the editor to reproduce the previews. The examples use Persian explanations alongside left-to-right equations and code.

**[Water chemistry · Carbonate equilibria](docs/examples/carbonate.md)**

Follow three reversible reactions, calculate pH from hydronium concentration and compare the fractions of dissolved carbon species as pH changes.

![Carbonate distribution across the pH scale with a table of dominant species](docs/images/science-distribution.png)

| [Physics · Vertical motion](docs/examples/physics.md) | [Calculus · Area under a curve](docs/examples/calculus.md) |
| --- | --- |
| ![Height plotted against time](docs/images/science-graph.png) | ![A definite integral and a Python approximation](docs/images/science-calculus.png) |
| Calculate peak height and plot the trajectory from a table. | Integrate a quadratic, then check the result with a midpoint sum. |

## Live Boards

A Live Board gives a document separate reading and editing links. For example, a workshop organizer can share the reading link before a session, release the instructions at the start and add corrections during the workshop.

The [chemistry example](docs/examples/chemistry.md) pairs a balanced reaction with a Mermaid diagram and a table that checks conservation of atoms.

![Photosynthesis in reading mode with a balanced chemical equation, carbon cycle diagram and atom counts](docs/images/science-reader.png)

<table>
<tr>
<td width="36%"><img src="docs/images/science-countdown.png" alt="Mobile countdown before a scheduled release"></td>
<td>

### Scheduled access

1. Create a board in the admin panel and set its availability using the Solar Hijri calendar and Tehran time.
2. Optionally require a four-digit PIN. Share the reading link with participants and reserve the editing link for contributors.
3. Readers see a countdown until opening time. The server checks availability before returning content. At closing time, the reader displays an expiry notice.

Administrators can pause a board or rotate a link. A reader who refreshes after an edit stays at the same scroll position.

</td>
</tr>
</table>

## Analytics

Filter by board, date range, access mode or browser identifier. Compare visits, active reading time, refreshes and scroll depth. Enable 30-second polling during a live session or export the filtered detail rows as CSV.

![Analytics dashboard showing summary metrics and daily visits for simulated readers](docs/images/science-analytics.png)

Browser identifiers estimate distinct browsers, not individual people. Reaching 90% scroll depth does not establish that someone read the material. The reporting window covers up to 90 days. Resetting reports clears **all** visit history across boards, regardless of the current filters.

All screenshots use sample content and simulated activity.

## Installation

The web application ships with its browser dependencies. There is no frontend build step. Use PHP 8.1 or later with sessions and PDO SQLite for analytics.

### Shared hosting

Download **premium-viewer-3.2.9-hosting.zip** from [Releases](https://github.com/hamedsh82/premium-viewer-web/releases/tag/v3.2.9). Extract it directly into the target directory, including hidden files. The archive has no enclosing folder. Configure admin access before publishing links and follow the production checklist below.

### Local preview

Download the source with **Code → Download ZIP**, extract the archive and open a terminal in the folder containing index.html.

```sh
php -S 127.0.0.1:8080
```

Open [the workspace](http://127.0.0.1:8080/). The PHP development server ignores Apache access rules. Keep it on loopback and use sample data only.

### Admin access

There are no default credentials. Set `PANEL_USERNAME` and `PANEL_PASSWORD` in the PHP process environment, or create an untracked `api/panel-local.php` with the following structure.

```php
<?php
const PANEL_USERNAME = '';
const PANEL_PASSWORD_HASH = '';
```

Replace the empty strings with your chosen username and the output of PHP's `password_hash` using `PASSWORD_DEFAULT`. Restart PHP after changing environment variables. Sign in at [the admin panel](http://127.0.0.1:8080/panel/).

### Production checklist

- Serve over HTTPS with PHP enabled. Deploy the application files without the Git directory, tests or documentation.
- Allow PHP to write to `share-storage/` and `uploads/media/`. Deny direct HTTP access to `share-storage/` and `api/panel-local.php`. Verify that the server honors the included storage access rule or configure an equivalent denial.
- Disable script execution in upload directories. Set upload limits and rate limits appropriate for the deployment. The application accepts files up to 10 MiB.
- Treat editing links and attachment URLs as access credentials. Board schedules and PINs govern the reader. They cannot recall downloaded copies or protect a separately shared file URL.
- Preserve storage, uploads and local configuration during upgrades. Exclude API and panel responses from shared caches.

## Tests

With Node.js 20+ and PHP on the path, run:

```sh
node tests/access.mjs
```

The test suite starts an isolated PHP instance and exercises access windows, PIN checks, editing permissions, analytics and report resets with temporary data.

## License

[Apache License 2.0](LICENSE). See [NOTICE](NOTICE) for attribution. Bundled third-party libraries and assets retain their respective licenses.
