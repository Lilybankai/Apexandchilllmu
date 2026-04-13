=== SimGrid LMU Integration ===
Contributors: lilybank
Tags: simgrid, le mans ultimate, racing, motorsport, league
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Surfaces live Le Mans Ultimate league data from The Sim Grid API on the Apex & Chill Racing League WordPress site.

== Description ==

The SimGrid LMU Integration plugin connects your WordPress site to The Sim Grid platform API, displaying live championship standings, race schedules, entry lists, and team registrations for your Le Mans Ultimate (LMU) league.

**Features:**

* Seven ready-to-use shortcodes for Elementor pages, custom post types, and widgets
* Transient caching on all API responses — prevents rate-limiting and speeds up page loads
* Secure wp-admin settings page for Bearer Token storage
* Connection test and cache management tools
* Mobile-responsive templates with full-width layout support
* Scoped CSS — zero interference with existing page elements
* Graceful fallback messaging when API data is unavailable
* Manual local standings feed support for LMU when API standings are unavailable

== Installation ==

1. Upload the `ac-simgrid-lmu` folder to `/wp-content/plugins/`
2. Activate the plugin through **Plugins > Installed Plugins**
3. Navigate to **Settings > SimGrid LMU** and enter your SimGrid Bearer Token
4. Set your Default Championship ID
5. Place shortcodes on any page or post

== Configuration ==

Go to **Settings > SimGrid LMU** to configure:

* **SimGrid Bearer Token** — Your API authentication token from The Sim Grid
* **Default Championship ID** — Used when shortcodes are placed without an explicit `id` or `championship_id` attribute
* **Fallback Message** — Text shown when API data is unavailable
* **Cache TTL Overrides** — Optional per-data-type cache duration overrides

== Shortcode Reference ==

= [lmu_championship] =

Displays championship name, status badge, and season information.

**Attributes:**
* `id` (required) — SimGrid championship ID. Falls back to Default Championship ID if omitted.
* `show_season` (optional, default `true`) — Show season name/number.
* `show_status` (optional, default `true`) — Show active / completed badge.

**Example:**
`[lmu_championship id="710"]`

---

= [lmu_schedule] =

Displays a full round/race schedule with dates, circuits, and status badges.

**Attributes:**
* `championship_id` (required) — SimGrid championship ID.
* `show_results_badge` (optional, default `true`) — Show "Results Available" badge when a race has ended.
* `date_format` (optional, default `d M Y H:i`) — PHP date format string. Dates are output in the WordPress site timezone.
* `limit` (optional) — Cap the number of rounds displayed.

**Example:**
`[lmu_schedule championship_id="710" limit="5"]`

---

= [lmu_race] =

Displays a single race card showing name, circuit, date/time, and status.

**Attributes:**
* `id` (required) — SimGrid race ID.
* `date_format` (optional, default `d M Y H:i`) — PHP date format string.

**Example:**
`[lmu_race id="12322"]`

---

= [lmu_next_race] =

Automatically fetches and displays the next upcoming race in a championship.

**Attributes:**
* `championship_id` (required) — SimGrid championship ID.
* `date_format` (optional, default `d M Y H:i`) — PHP date format string.

**Example:**
`[lmu_next_race championship_id="710"]`

---

= [lmu_entrylist] =

Displays the confirmed entry list for a specific race.

**Attributes:**
* `race_id` (required) — SimGrid race ID.
* `show_steam_id` (optional, default `false`) — Show driver Steam Player ID.
* `show_admin_badge` (optional, default `false`) — Show server admin indicator.

**Example:**
`[lmu_entrylist race_id="12322"]`

---

= [lmu_registrations] =

Displays all registered teams/drivers for a championship.

**Attributes:**
* `championship_id` (required) — SimGrid championship ID.
* `type` (optional, default `Championship`) — `Championship` or `Race`.
* `show_drivers` (optional, default `true`) — List drivers per team.
* `active_only` (optional, default `true`) — Filter out inactive registrations.

**Example:**
`[lmu_registrations championship_id="710" show_drivers="true"]`

---

= [lmu_standings] =

Displays championship standings from a local JSON file stored in the plugin at `data/standings.json`.

**Attributes:**
* `car_class` (optional) — Exact class name to render. If omitted, the first class in the file is used.
* `limit` (optional, default `50`) — Max number of drivers to display.
* `show_races` (optional, default `false`) — Show each driver's race-by-race points breakdown.

**Example:**
`[lmu_standings car_class="LMGT3 - Season 1 Gt3" limit="32"]`

**Weekly update workflow:**
1. Open `wp-content/plugins/ac-simgrid-lmu/data/standings.json`
2. Replace the full file content with your latest standings JSON
3. Save the file and refresh your standings page

== Admin Tools ==

**Clear All LMU Cache** — Deletes all `ac_lmu_*` transients from the database. Useful after data updates on The Sim Grid.

**Test API Connection** — Fires a live request to the SimGrid API using your stored Bearer Token and Default Championship ID, and displays the HTTP response code and championship name.

== Security ==

* The Bearer Token is stored in `wp_options` and **never output to the frontend**, REST responses, or JavaScript variables.
* All shortcode attributes are sanitised before use.
* Admin pages are protected with `manage_options` capability checks and WordPress nonces.
* All output is passed through `esc_html()` / `esc_attr()` / `wp_kses_post()` as appropriate.

== Caching ==

All SimGrid API responses are cached using WordPress transients:

| Data Type | Default TTL |
|-----------|-------------|
| Championship | 1 hour |
| Rounds | 1 hour |
| Race details | 30 minutes |
| Entrylist | 15 minutes |
| Registrations | 30 minutes |
| Single registration | 1 hour |
| Team | 2 hours |
| User/Driver | 2 hours |

TTLs can be overridden per data type in **Settings > SimGrid LMU**.

A 2-minute failure cache is applied when an API endpoint returns a non-200 response, preventing repeated requests to a failing endpoint.

== Changelog ==

= 1.0.1 =
* Added local JSON standings shortcode: `[lmu_standings]` using `data/standings.json`.

= 1.0.0 =
* Initial release.
* Six shortcodes: `[lmu_championship]`, `[lmu_schedule]`, `[lmu_race]`, `[lmu_next_race]`, `[lmu_entrylist]`, `[lmu_registrations]`
* Admin settings page with Bearer Token storage, cache management, and connection test.
* Full transient caching layer.
* Mobile-responsive CSS scoped to `.ac-lmu-wrap`.

== Upgrade Notice ==

= 1.0.1 =
Adds the `[lmu_standings]` shortcode for manual local standings.

= 1.0.0 =
Initial release.
