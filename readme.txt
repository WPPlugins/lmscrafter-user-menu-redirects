=== Login Logout Menu & Redirect ===
Contributors: mmubashirtaqi, lmscrafter
Tags: login redirect, logout redirect, login menu, user avatar, user menu
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 5.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

User menus, redirects, and avatars in one. Send users to the right page after login or logout, and polish nav menus with smart user items.

== Description ==

= 🎉 Version 5.0 — Completely rebuilt =

**Login Logout Menu & Redirect** has been rewritten from the ground up. The admin is brand new, the redirect engine is unified, and the menu avatar is now a proper styling tool — not an afterthought. If you used the older version, you'll feel the difference the moment you open the settings page.

Everything below is included free. No "Pro" upsell. No paid add-ons. No license keys.

= 🚀 What's new in 5.0 =

**One unified Rules tab.** Every redirect rule lives in a single drag-drop list — condition, value, where to send the user after login, where to send them after logout, on/off. No more hunting through seven different sections to find the rule you set last week.

**A proper avatar style designer.** Five one-click presets (BuddyBoss-style, Minimal, Bold ring, Gradient, Hexagon) and a live preview that mirrors how your avatar will look in a real nav menu while you tweak. Online status dot, hover animations, inline username next to the picture — the polish you'd expect from a community site, without writing CSS.

**Integrations tab with auto-detection.** Install LearnDash, WooCommerce, MemberPress, or any of the 17 supported plugins and the related condition types appear in your rule dropdown automatically. No "Pro upgrade" prompts — if a plugin is active on your site, the integration is ready.

**Setup wizard that gets you live in ~90 seconds.** Four short steps — Goals → Configure → Test → Done. Re-runnable any time from your Plugins screen.

**Polished confirmation dialogs.** Deleting a rule no longer triggers the browser's ugly native confirm box. Instead you get a clean modal that matches the rest of the plugin, keyboard-friendly (Esc cancels, Enter confirms).

**Built-in documentation.** A whole tab of plain-English task walk-throughs covering every common job — add a rule, set fallbacks, add menu items, test a redirect, restore your backup. No need to leave the admin.

**Form login bridges.** Login forms built with Gravity Forms, WPForms, or Elementor Pro now hand off to the same rules engine, so redirects work consistently no matter how someone logs in.

**Zero-breakage upgrade from v4.** Your existing settings are backed up automatically the first time 5.0 runs, and every old role-based, membership-based, and global redirect is converted into the new Rules list. If anything looks wrong, one click in Tools rolls you straight back.

= 💪 What this plugin does =

* **Sends people to the right page after they log in.** A customer to their account page. A student to their dashboard. An admin wherever they were going. Define unlimited rules — by role, user, email, capability, first-time login, or by which course/product/membership they have.
* **Picks where users go after they log out.** Home page, login page, or any custom URL — and you can override it per-rule.
* **Builds a smarter nav menu.** A Login link that disappears when users are logged in. A Logout link that only shows when they are. A Profile link that knows whether you use BuddyPress, BuddyBoss, bbPress, WooCommerce, or plain WordPress. A user avatar styled exactly how you want. The user's name beside it. All using WordPress's normal menu builder — no shortcodes, no block hunting.
* **Keeps certain roles out of /wp-admin/.** Customers, students, and subscribers go to a friendly page instead of the WordPress dashboard.
* **Hides the top admin bar** on the front-end for the roles you choose.
* **Tests a redirect before going live.** The redirect test simulator on the Tools tab tells you exactly where a given user would land — no need to log in as them and try.
* **Exports and imports your settings.** Move your whole rules and settings setup between sites with a single JSON file.

= 🔌 Plug-and-play with what you already use =

The Rules tab auto-detects what's active on your site. Install any of these and their condition types appear in your dropdown — nothing else to configure.

**E-commerce**

* WooCommerce — redirect by products purchased
* Easy Digital Downloads — redirect by downloads purchased

**LMS**

* LearnDash — courses and groups
* LifterLMS — courses
* TutorLMS — courses
* LearnPress — courses

**Membership**

* MemberPress — active membership
* Paid Memberships Pro — membership level
* WooCommerce Memberships — plan
* Restrict Content Pro — subscription level
* Ultimate Member — role
* WishList Member — level
* MemberMouse — membership level
* ProfilePress — membership plan

**Login form bridges**

* Gravity Forms — User Registration add-on login form
* WPForms — User Registration add-on login form
* Elementor Pro — Login widget

= 🧩 Menu items you can drop in =

In **Appearance → Menus**, add a Custom Link and paste any of these as the URL. The plugin swaps the link for the right content automatically:

* `#rsumlogin#` — Login link (hidden when logged in)
* `#rsumlogout#` — Logout link (hidden when logged out)
* `#rsumloginlogout#` — Smart toggle that swaps between Login and Logout
* `#rsumregister#` — Register link (hidden when logged in)
* `#rsumprofile#` — Profile link (auto-detects BuddyPress, BuddyBoss, bbPress, WooCommerce, or WordPress profile)
* `#rsumavatar#` — User avatar (uses BuddyPress / BuddyBoss avatars if present, otherwise Gravatar)
* `#rsumusername#` — Display name

Need to override the destination? Append it: `#rsumlogin#/dashboard` sends them to /dashboard after logging in, `#rsumlogin#%currentpage%` brings them back to the page they came from.

= 🎨 Avatar styling that finally feels modern =

The Avatar style card in the Settings tab is a point-and-click designer. Pick a preset to start, then fine-tune anything you want:

* **Five presets** — BuddyBoss (recommended), Minimal, Bold ring, Gradient, Hexagon
* **Size** — 24 to 96 pixels
* **Shape** — circle, rounded, square, or hexagon
* **Border** — none, solid color, or gradient ring with adjustable angle and colors
* **Effects** — soft drop-shadow, outer glow
* **Hover animation** — none, scale up, lift with shadow, glow pulse, or subtle rotate
* **Online status dot** — show or hide, with a custom color
* **Inline username** — show the user's name right next to the avatar, with optional greeting prefix ("Hi, Sarah")

A live preview on the right side of the card shows exactly how it'll render in a real nav menu — no more save-refresh-check-repeat. And if BuddyPress or BuddyBoss is installed, their avatar system is used automatically, so user-uploaded profile photos display correctly.

= ⚡ Light, fast, and well-behaved =

* CSS and JS only load on the pages that need them.
* Avatar styling is generated inline — no extra HTTP request.
* No external CDN calls, no Google Fonts pulled at runtime, no remote telemetry, no daily "heartbeat" pings.
* Works alongside every major caching plugin without special tuning.

== Installation ==

1. From your WordPress dashboard, open **Plugins → Add New**, search for "Login Logout Menu & Redirect", click **Install Now**, then **Activate**.
2. The setup wizard opens automatically the first time. Tell it what you want to do (redirects, menu items, or both) and it walks you through the rest.
3. To get back to the settings later, go to **Settings → User Menu & Redirect**.

To add menu items: open **Appearance → Menus**, expand **Custom Links** in the left column, and paste one of the `#rsum...#` keywords as the URL.

== Frequently Asked Questions ==

= Do I need to be a developer to use this? =

No. Everything is configured by clicking. The Rules tab uses plain-English dropdowns. The Avatar style designer is point-and-click with a live preview. Menu items are added the same way you add any other WordPress menu link.

= Is it actually free, or is there a "Pro" version waiting? =

It's really free. There's no paid version, no license key, no upsell prompts inside the plugin. Every condition type, every integration, every feature listed above is included.

= Will it work with my theme? =

Yes. It uses WordPress's standard menu system, so any properly built theme works. Extra polish is applied automatically for Astra, Kadence, GeneratePress, Hello Elementor, BuddyBoss Theme, and Flavor.

= Does it work with my LMS / membership / store plugin? =

The Integrations tab tells you exactly what's detected on your site. Supported out of the box: WooCommerce, Easy Digital Downloads, LearnDash, LifterLMS, TutorLMS, LearnPress, MemberPress, Paid Memberships Pro, WooCommerce Memberships, Restrict Content Pro, Ultimate Member, WishList Member, MemberMouse, ProfilePress, Gravity Forms (User Registration add-on), WPForms (User Registration add-on), and Elementor Pro.

= Can it pull avatars from BuddyPress or BuddyBoss? =

Yes. If either is active, the plugin uses their avatar system automatically, so user-uploaded profile photos show correctly. If neither is active, it falls back to Gravatar.

= How do redirect rules decide who wins? =

Rules run in the order you set on the Rules tab — the first one that matches the user is the one that fires. Drag-drop the rows to reorder them. If nothing matches, the fallback redirects on the Settings tab take over.

= Will it slow my site down? =

No. Assets only load where they're needed and the avatar styling is generated inline. The plugin plays well with every major caching plugin.

= What happens to my settings when I upgrade from v4? =

Your old settings are backed up automatically the first time 5.0 runs, and your role-based, membership-based, and global redirects are migrated into the new Rules tab. If anything looks off, **Tools → Restore v4 backup** reverts you cleanly in one click.

= Can I move my setup to another site? =

Yes — **Tools → Export** gives you a JSON file with every rule and setting; **Tools → Import** on the other site loads it.

= Where do I get help? =

The **Documentation** tab inside the plugin has plain-English walk-throughs for every common task. For anything else, visit [lmscrafter.com/support-center](https://lmscrafter.com/support-center/).

== Screenshots ==

1. Rules tab — unified drag-drop list with stats cards, quick setup checklist, and detected integrations sidebar
2. Add new rule — clean form with condition dropdown, login and logout destination URLs, dynamic placeholders, and order control
3. Settings tab — fallback redirects, menu integration, full avatar style designer with presets and live preview, and admin access controls
4. Integrations tab — auto-detected plugins shown as active cards with rule counts, grouped by category (E-commerce, LMS, Membership, Login form bridges)

== Changelog ==

= 5.0.0 =

This is a ground-up rebuild of the plugin. The admin is brand new, the redirect engine is unified, and the avatar styling is full-blown rather than a footnote. Existing v4 settings are migrated automatically, and you can roll back any time from Tools.

**New — Unified Rules tab**

* Every redirect rule lives in one place — condition, value, login URL, logout URL, order, status — instead of being split across role, membership, and advanced sections.
* Drag-and-drop ordering. The first rule that matches a logged-in user wins.
* Inline Enable / Disable toggle on each rule.
* Bulk actions (enable, disable, delete) with a polished confirmation dialog.
* 23 built-in condition types covering core (role, specific user, email, capability, first login), e-commerce (WooCommerce, EDD), LMS (LearnDash courses + groups, LifterLMS, TutorLMS, LearnPress), membership (MemberPress, Paid Memberships Pro, WooCommerce Memberships, Restrict Content Pro, Ultimate Member, WishList Member, MemberMouse, ProfilePress).

**New — Avatar style designer**

* Five quick presets — BuddyBoss (recommended), Minimal, Bold ring, Gradient, Hexagon.
* Live preview that mirrors how the avatar will look in a real nav menu while you tweak.
* Size, shape (circle, rounded, square, hexagon), border (none, solid, gradient with angle), shadow, outer glow.
* Hover animations: scale, lift, glow pulse, subtle rotate.
* Online status dot with a custom color that sits perfectly at the avatar's corner.
* "Show user name next to avatar" toggle that uses your chosen username format and prefix.
* BuddyPress and BuddyBoss avatar systems are used automatically when active.
* Front-end CSS now neutralizes theme hover and active backgrounds, so the circular avatar isn't framed by a rectangular highlight on any theme.

**New — Integrations tab**

* Every supported third-party plugin is auto-detected and shown as either Active (full card with rule count) or Available to install (muted card with icon).
* Original SVG category icons for every integration, plus a drop-in path for site owners to add real brand logos.

**New — Setup wizard**

* Four-step guided flow on first install — Goals → Configure → Test → Done.
* Re-runnable any time from the plugin row on the Plugins screen.

**New — Tools tab**

* Redirect test simulator — see exactly where a given user will land before they ever log in.
* JSON export and import of all rules and settings.
* v4 backup restore button that reverts settings and removes migrated rules in one click.
* Activity log moved into Tools → Advanced (cleaner default view).

**New — Documentation tab**

* Task-oriented walk-throughs written in plain English: add a rule, set fallbacks, add menu items, common recipes, use with other plugins, URL placeholders, test a redirect, hide the admin bar, restore v4 backup, get help.
* Sticky table-of-contents sidebar so you can jump between sections.

**New — Form login bridges**

* Gravity Forms (User Registration add-on), WPForms (User Registration add-on), and Elementor Pro Login widget all hand off to the unified rules engine, so login forms outside wp-login.php redirect correctly too.

**New — Reliable confirmation dialog**

* Destructive actions (delete a rule, restore a v4 backup) now use a polished, branded confirmation modal instead of the native browser confirm box. Keyboard-friendly (Esc to cancel, Enter to confirm).

**Migration — Zero breakage**

* v4 options are backed up to `lmsc_rsum_options_v4_backup` the first time v5 loads.
* Every existing role-based, membership-based, and global redirect rule is converted into the unified Rules list automatically.
* Migration runs once, is idempotent, and is fully reversible from Tools.

**Removed**

* Health score card on the old Getting Started tab (replaced by the cleaner Rules dashboard).
* Old multi-section "Redirect Engine" with seven separate accordions.
* Dropdown menu builder (the avatar menu item now handles BuddyBoss-style display directly).
* Font Awesome helper, scheduled menu visibility, capability/device menu visibility (rolled into the unified rules system).
* Remote diagnostics module and daily heartbeat (no outbound calls from the plugin).
* Email subscribe / newsletter card.
* External Google Fonts on the settings page (system fonts now).

**Compatibility**

* PHP 7.4 through 8.3.
* WordPress 5.8 through 6.9.
* Specific styling polish for Astra, Kadence, GeneratePress, Hello Elementor, BuddyBoss Theme, and Flavor.

= 4.1.0 =
* New: Setup Wizard — a 4-step guided flow (Goals → Configure → Test → Done) that helps first-time users configure the plugin in 60–90 seconds. Runs once automatically after activation; re-runnable any time via the new "Setup Wizard" link on the Plugins screen.
* Internal: 3,780-line settings file split into a router class plus 11 partials and a dedicated sanitiser class. No UI or behaviour change — pure maintainability refactor.

= 4.0.1 =
* Maintenance: release hygiene pass — no user-facing behaviour changes
* Removed: bundled `node_modules/` and dev `icon-animation/` directories (release zip is now significantly smaller)
* Removed: remote diagnostics / error-reporter module and its admin opt-in notice; no more outbound calls from the plugin
* Removed: external Google Fonts CDN load on the settings page (admin UI now uses the existing system-font fallback)
* Removed: dead `LMSC_RSUM_Security::validate_redirect_url()` helper (was never called; its PHP 8 union return type was breaking parse on PHP 7.4)
* Fixed: PHP 7.4 compatibility — the plugin again parses cleanly on its declared minimum
* Changed: `.pot` filename matches the text domain (`lmscrafter-user-menu-redirects.pot`)
* Added: `.distignore` so dev files (node_modules, audit docs, .DS_Store, etc.) are excluded from the WP.org release zip

= 4.0.0 =
* New: Redirect Activity Log — every redirect event logged in a dedicated database table with AJAX-powered viewer, filters, stats, and CSV export
* New: Restrict WP Admin Access — block specific roles from /wp-admin/ with configurable redirect URL. AJAX requests always allowed
* New: Device-Based Menu Visibility — show/hide menu items on mobile or desktop only
* New: Capability-Based Menu Visibility — show menu items by WordPress capability (e.g., edit_posts, manage_woocommerce)
* New: Scheduled Menu Visibility — show menu items only during specific date/time ranges
* New: Setup Health Score — gamified onboarding checklist on Getting Started tab with 8 weighted setup checks and action links
* New: Help & Docs tab — in-plugin documentation with "Where to Find What" navigation map and 20+ task-oriented Q&A items
* New: Daily auto-pruning of redirect log entries (30-day retention, filterable)
* Improved: Old-settings migration now runs only on version upgrade, not every page load (performance fix)
* Improved: Quick Links updated with Help & Docs link and corrected support URL
* Improved: Nav menu JavaScript handles new visibility field toggling

= 3.9.1 =
* Improved: Added remote error verification endpoint for proactive diagnostics

= 3.9.0 =
* New: Unified "Redirect Engine" tab with accordion sections for Role, Membership, and Advanced redirects
* New: Redirect Test tool in Tools tab. Simulates login and logout redirect chains for any user
* New: Login/Logout toggle in Redirect Test for full coverage
* New: Golden "PRO" sidebar badge for Redirect Engine
* New: Priority explanation hero card with numbered badges
* Improved: Unified indigo/slate color palette across Analytics and all tabs
* Improved: Monochrome integration icons with colored Active badge
* Improved: Plugin font changed to Outfit (Google Fonts)
* Improved: Removed duplicate UI elements and cleaned up Getting Started tab
* Improved: Better analytics empty state design

= 3.8.1 =
* New: Clear All Analytics Data button on Analytics tab

= 3.8.0 =
* New: Opt-in diagnostics module for stability monitoring

= 3.7.3 =
* Fixed: Fatal error on sites using social login plugins (PHP 8.0+)

= 3.7.2 =
* New: WooCommerce and MemberPress login form redirect compatibility
* Fixed: First login redirect race condition
* Certified: 96 tests passed, 10/10 security score

= 3.7.1 =
* Fixed: Critical error with MemberPress membership redirect
* Fixed: Settings overwritten on update

= 3.7.0 =
* New: Supported Integrations showcase with auto-detection
* Fixed: Membership redirects failing due to data structure mismatch
* Improved: Form field styling, accessibility, and UI polish

= 3.6.1 =
* Fixed: Deprecated current_time('timestamp') calls
* Improved: Analytics pagination and user query efficiency

= 3.6.0 =
* New: Role-based and membership-based logout redirects
* New: TutorLMS and LearnDash Group redirects
* New: WooCommerce Subscriptions-aware redirects
* New: First Login Redirect feature
* New: Dynamic URL placeholders
* Fixed: MemberPress redirect issues, removed aggressive cache-busting

= 3.5.0 =
* New: Hide Admin Bar by Role feature

= 3.4.3 =
* Updated plugin slug to "lmscrafter-user-menu-redirects"

= 3.4.0 =
* New: Getting Started wizard, avatar presets, dropdown menu, import/export, AJAX saving
* New: Minified assets and conditional CSS loading

= 3.3.0 =
* New: User Avatar and Username Display menu items
* New: Role-Based Menu Visibility

= 3.2.0 =
* New: Membership Based Redirection (MemberPress, PMPro, WooCommerce Memberships)

= 3.1.0 =
* New: Role Based Redirection

= 3.0.0 =
* Complete code rewrite. Now maintained by LMS Crafter LTD.

== Upgrade Notice ==

= 5.0.0 =
Major rebuild. New admin, unified rules engine, full avatar style designer, integrations tab. Your v4 settings are migrated automatically and you can roll back from Tools at any time.

= 4.0.0 =
Major release: Redirect Activity Log, admin access restriction, device/schedule/capability menu visibility, health score, in-plugin docs. All settings preserved. Database table created automatically.

= 3.9.1 =
Minor diagnostics improvement. All settings preserved.

= 3.9.0 =
Major UX overhaul: unified Redirect Engine tab, Redirect Test tool, Outfit font, cleaner UI. All settings preserved.

= 3.7.2 =
WooCommerce and MemberPress login redirect compatibility. First-login fix. Production certified.

= 3.6.0 =
Logout redirects, first-login redirect, dynamic placeholders. Fixes MemberPress redirect bugs.

= 3.0.0 =
Complete rewrite. Settings migrated automatically.
