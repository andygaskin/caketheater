# Nuxt Minimal Starter

Look at the [Nuxt documentation](https://nuxt.com/docs/getting-started/introduction) to learn more.

## Setup

Make sure to install dependencies:

```bash
# npm
npm install

# pnpm
pnpm install

# yarn
yarn install

# bun
bun install
```

## Development Server

Start the development server on `http://localhost:3000`:

```bash
# npm
npm run dev

# pnpm
pnpm dev

# yarn
yarn dev

# bun
bun run dev
```

### Test account login locally

Start MySQL in Laragon and run `npm run dev` in the project folder.
Nuxt starts PHP on the first local API request using an available loopback
port and stops it on shutdown. Set `CAKETHEATER_PHP` to the full path of
your PHP executable in this project's ignored `.env` file. If unset, Nuxt
uses `php` on PATH.

Point your ignored `public/api/_db.php` at `caketheater_dev` and open
`http://localhost:3000/login`. Use an active local account with an Argon2id
password hash. Stop the dev server with Ctrl+C. This first login flow is enabled
for the local PHP development server.

Open `/signup` or follow **Sign up** from the local login form. Registration
inserts an active account in the configured development database and signs it
in immediately. The username becomes the display name and its lowercase form
becomes the profile slug. Apply `deploy/migrations/account-field-lengths.sql`
before testing usernames up to 30 characters or emails up to 254 characters.
Registration shares the local-only login gate. Email verification and
account recovery are not implemented.

The first successful login per account each UTC calendar day earns one coin
and shows a toast with the updated balance. Restoring a session does not count.
An account that already logged in today becomes eligible at midnight UTC.

The Baker Directory requires read access to `accounts` and `cakes`. It lists
active accounts with a username, an organization, and at least one active cake.

In development the browser loads Featured, Latest and Popular through the
local PHP proxy. All three need `cakes`, `accounts` and `cake_images`.
Featured also reads `featured_cakes` and Popular reads `cake_views_daily`.
Local visits do not record views, so `cake_view_sessions` is unnecessary.
Popular can be empty when the imported views fall outside the last 28 UTC days.
Production generation still fetches Featured and Latest from the live API.

### Cake reactions

For a fresh installation run `deploy/migrations/cake-reactions.sql` followed by
`deploy/migrations/cake-reaction-limits.sql` before deploying. If the two
reaction tables already exist, run only the limits migration. The app needs
SELECT, INSERT, UPDATE and DELETE on `cake_reaction_limits`.
Ship `api/cake-reactions.php`, `api/_account-session.php` and the
updated `api/account-session.php` together. Restart Nuxt after changing the
local proxy routes. Use localhost for development and HTTPS in production.
Guests and members sharing an IP share 30 reaction POSTs per clock minute
across all cakes. Reading counts does not use the allowance. MySQL stores
a minute-specific address hash and a counter. New counters trigger cleanup
of expired rows. No scheduled job or production file storage is required.
Behind a reverse proxy, configure the web server to set REMOTE_ADDR to the
actual client address.

Each cake has one selection per account or guest cookie. Guests receive a
one-year HttpOnly cookie on their first reaction. Only the hash is stored
in MySQL. Clearing cookies or changing browsers creates a new guest identity.
Member reactions use the existing login session, currently local only.
Guest votes stay separate after login. Reactions do not affect scores or coins.

To pause guest writes, set `CT_GUEST_REACTIONS=0` in the PHP environment
(`.env` locally) and restart the server. Existing counts remain visible.
To remove guest votes permanently, pause writes first, back up the table
and check the number of rows in the intended database before deleting.

```sql
SELECT COUNT(*) FROM cake_reactions WHERE account_id IS NULL;
```

```sql
DELETE FROM cake_reactions WHERE account_id IS NULL;
```

Reload the cake to see the updated totals. No counter rebuild is needed.

## Production

Build the application for production:

```bash
# npm
npm run build

# pnpm
pnpm build

# yarn
yarn build

# bun
bun run build
```

Locally preview production build:

```bash
# npm
npm run preview

# pnpm
pnpm preview

# yarn
yarn preview

# bun
bun run preview
```

Check out the [deployment documentation](https://nuxt.com/docs/getting-started/deployment) for more information.

## Static deployment with client-rendered categories, cake details, and profiles

Run `npm run generate` and deploy the contents of `.output/public`, including
`200.html`. The homepage, Cakes and Tiers indexes, contact page, and Latest
Additions are prerendered.
Category listings, cake details, baker profiles, the leaderboard, and Popular
fetch data in the browser from the live PHP API. In development, the directory,
profiles, cake details, and leaderboard use local PHP and MySQL. Cake details
require the local `comments` table.
The leaderboard reads scores
from `accounts` and counts active badges in `accounts_badges`.

The Old Blog Archive is prerendered from `app/data/blog-archive.json`. Edit the
headline or body in that file, or delete the whole article object to remove a post.
The file order controls the headline list. Keep existing slugs to preserve article
URLs. The body is an array of HTML blocks and should contain only reviewed markup.
The optional `author` field sets the byline. Put legacy images in
`public/blog-archive-media/blog_images/`. The build matches each post's
`legacyId` to filenames such as `news177.jpg` for the listing and
`news177_large.jpg` for the article. Set `thumbnail` or `mainImage` to
override either filename, and use `imageAlt` to describe the main image.
The listing uses the main image if a separate thumbnail is unavailable.
Run `npm run generate` after editing. If you deploy by uploading over existing files,
also remove the old generated directory for any article you deleted.
The static `public/sitemap.xml` includes the archive index, which links to each article.

Merge the rules in `deploy/apache-routes.conf` into the document-root `.htaccess`
for both hostnames. Place the `www` rule before any HTTPS redirect in the same
ruleset so `http://www.caketheater.com/` can reach the HTTPS bare domain in one
step. Remove the temporary `/cakes` redirect so Apache can serve
`cakes/index.html`. Run the CSR fallbacks before the existing-directory check
to keep stale prerendered directories from overriding the CSR routes.

```apache
RewriteEngine On
RewriteCond %{HTTP_HOST} ^www\.caketheater\.com\.?(:[0-9]+)?$ [NC]
RewriteCond %{THE_REQUEST} \s(/[^?\s]*)
RewriteRule ^ https://caketheater.com%1 [R=301,L,NE]

RewriteRule ^cake/([^/]+)/?$ /cakes/$1/ [R=301,L]

# Serve the shared Nuxt app for direct visits to client-rendered routes.
RewriteRule ^cakes/[^/]+/?$ /200.html [L]
RewriteRule ^directory/?$ /200.html [L]
RewriteRule ^tiers/(leaderboard|popular)/?$ /200.html [L]
RewriteRule ^profile/[^/]+/?$ /200.html [L]
# Category listings, including Latest and numbered pages.
RewriteRule ^categories/[^/]+(?:/latest)?(?:/page/[0-9]+)?/?$ /200.html [L]
RewriteRule ^admin/summaries/?$ /200.html [L]

RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]
```

Old generated category and cake detail directories can be removed when deploying
this change; the rules above take precedence over those directories.
Keep the PHP API and uploaded cake images on the server. Regenerate the static
homepage and Latest Additions to pick up changes to their cake listings.

Deploy `200.html`, `index.html`, and the entire `_nuxt` directory from the same
`npm run generate` output. Upload new hashed assets before replacing HTML, and
retain previous hashed assets while cached pages may still reference them. A CSR
page can return HTTP 200 but appear blank if the script referenced by `200.html`
is missing. Verify that its `<script type="module" src="/_nuxt/...">` URL returns
JavaScript with HTTP 200. Refresh/invalidate cached HTML after deployment if needed.

Deploy the updated `public/api/category.php` together with the frontend: its response
is now `{ cakes, total, page, pageSize }`. It accepts `slug`, `page` (1-based), and
`sort` (`popular` or `latest`), returning 24 cakes per page. Popular sorts by score;
Latest sorts by creation date. Both use the cake ID to break ties.

Category URLs are `/categories/birthday`, `/categories/birthday/page/2`,
`/categories/birthday/latest`, and `/categories/birthday/latest/page/2`.
Check these with direct visits, refresh, Back/Forward, sorting, and pagination.
Category listings use `/api/category.php` in development and production.
Nuxt proxies local requests to PHP. The local database needs `categories`,
`cake_category`, `cakes`, `accounts`, and `cake_images` for these listings.

After deployment, check a direct cake URL, refresh it, navigate from the
homepage, and try an unknown slug. Also check that an API failure shows a retry
button. Cake-specific metadata updates in the browser; social previews may not
include it, and missing cakes display an in-app error rather than an HTTP 404.

Before deploying cake view recording, apply `deploy/cake-views.sql` to the live
database, which already needs the `cakes.views` column. Deploy
`public/api/cake-view.php` with the generated frontend. The endpoint uses a
30-minute anonymous session over HTTPS and stores daily counts in UTC. After
deployment, load an active cake and confirm that both counts increase once.
Refresh in the same session to check that both counts stay the same.

Periodically remove expired deduplication records with
`DELETE FROM cake_view_sessions WHERE expires_at < UTC_TIMESTAMP() - INTERVAL 1 DAY`.
If you import legacy counts, set the baseline once before enabling the endpoint
so the import cannot overwrite new views.

Deploy `public/api/popular.php` with the generated frontend and the `/tiers/popular`
rewrite. Popular uses the existing `cake_views_daily` table and includes today and
the previous 27 UTC dates. Check both the Tiers menu link and a direct visit.

Deploy `public/api/latest.php` before running `npm run generate`. The build fetches
up to ten active cakes from active accounts by creation date, newest first, and
writes the gallery to `tiers/latest/index.html`. Remove `latest` from any existing
`/tiers` rewrite to `/200.html` so Apache serves the generated page. Regenerate
and redeploy the page when the lineup changes.

Deploy the PHP endpoints for baker profiles, the directory, cake details,
the leaderboard, and account sessions before the frontend update. Keep the
`/profile` rewrite. The profile API looks up active accounts by `accounts.slug`
only. Check a baker link from a cake page, refresh the profile directly, and
try an unknown slug. Local profiles read from `accounts`, `cakes`, and
`cake_images` in `caketheater_dev`. Place the cake photos in the ignored
`public/cake_images/` directory for local galleries.

Deploy `public/api/baker-directory.php` with the frontend and the `/directory`
rewrite. Check the Baker Directory menu link, a direct visit to `/directory`,
and a baker link to their profile. The directory lists active accounts with a
business name and at least one active cake. Accounts with `account_type = 1`
are marked Premium.

## AI summary admin on the live site

The live PHP backend reads the photos and categories already on the server.

1. Verify that the live `cakes.ct_summary` column can hold a gallery description.
   Deploy `public/api/cake-detail.php`, `public/api/_cake-categories.php`, and
   `public/api/cake-summary.php` together with a fresh `npm run generate` build.
   Keep the server's existing `api/_db.php` and `cake_images` directory.
   The generated build excludes the local `api/_db.php` and
   `api/_summary-secrets.php`.
2. On the live server, create `api/_summary-secrets.php` next to `api/_db.php`.
   Git ignores the corresponding local file at `public/api/_summary-secrets.php`.
   Use this format without a closing PHP tag.

   ```php
   <?php
   return [
       'OPENAI_API_KEY' => 'your-openai-api-key',
       'CT_SUMMARY_ADMIN_SECRET' => 'your-random-admin-passphrase',
   ];
   ```

   PHP also accepts the earlier `caketheater-summary-secrets.php` location
   above the web root if `api/_summary-secrets.php` is absent. Environment
   variables override file values when set. PHP needs cURL and writable
   session storage, and the site needs HTTPS. Leaving the admin passphrase
   unset disables the admin endpoint.

## Batch summary admin

1. Run `deploy/summary-batches.sql` once against the live Cake Theater database.
   It creates two tables for batch progress and cake results. Published summaries
   are still written to `cakes.ct_summary`.
2. Deploy a new Nuxt build and the updated `api/cake-summary.php` and
   `api/_summary-batches.php`. Add the `/admin/summaries` rule from
   `deploy/apache-routes.conf` to the document-root `.htaccess`.
3. Open `https://caketheater.com/admin/summaries`, log in, and start with up to
   20 cakes. The admin session lasts up to one hour. The page can submit up to
   100 cakes per batch. OpenAI receives the summary prompt, titles, tags, and
   publicly hosted medium JPEGs. Only one batch runs at a time.
4. Check the results on the admin page. OpenAI continues processing after you
   leave. The page checks for results while open or when you return, and
   **Refresh results** checks immediately. The importer publishes only eligible
   successes and leaves existing baker descriptions and saved summaries intact.
   Use **Edit** or **Regenerate** on saved results and **Retry generation** for
   eligible failures.
5. Open a cake page in a window where you’re logged out to verify that its saved summary
   appears under **Cake Theater’s take** when the baker description is blank.
