=== LMSCrafter User Menu & Redirects ===
Contributors: mmubashirtaqi, lmscrafter
Tags: login logout menu, login redirect, role based redirect, user menu, membership redirect
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 3.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add login, logout, register & profile links to menus with smart redirections. Role-based redirects, avatars, and LMS integrations.

== Description ==

**LMSCrafter User Menu & Redirects** transforms your WordPress navigation with dynamic user menu items and intelligent login/logout redirections. Perfect for membership sites, online courses, WooCommerce stores, and communities – take complete control over user experience in seconds.

⭐ **Trusted by 5,000+ WordPress sites** | 🔒 **Security First** | 🚀 **Performance Optimized**

= 🚀 Why 5,000+ Sites Choose This Plugin =

* **Zero coding required** – Everything is point-and-click simple
* **Modern admin interface** – Beautiful SaaS-style settings panel
* **Deep integrations** – WooCommerce, LearnDash, LifterLMS, BuddyBoss, MemberPress compatible
* **Performance optimized** – Conditional asset loading, caching compatible, no bloat
* **Developer friendly** – Extensive hooks and filters for customization
* **Login Analytics** – Track user logins, most active users, and login patterns

= ✨ Key Features =

**Dynamic Menu Items**
Add these special links to any WordPress menu that automatically show/hide based on user login status:
* Login Link – Hidden when logged in
* Logout Link – Hidden when logged out
* Register Link – Hidden when logged in
* Profile Link – Hidden when logged out
* Login/Logout Toggle – Switches automatically
* User Avatar – Displays user's profile picture
* Username Display – Shows personalized greeting

**Smart Redirection System**
* **Global Redirects** – Set default destinations for all users
* **Role-Based Redirects** – Different destinations for Admins, Editors, Subscribers, etc.
* **Membership Redirects** – Route users based on their membership level
* **Individual User Redirects** – Custom destinations for specific users
* **LMS Course Redirects** – Redirect students based on enrolled courses
* **WooCommerce Product Redirects** – Redirect based on purchased products

**Menu Visibility Control**
* Show/hide ANY menu item based on user role
* Restrict menu items to specific membership levels
* Mobile-specific visibility options
* Works with all WordPress menus

**User Analytics Dashboard**
* Track total logins
* See active users today/this week
* View top users by login count
* Last login timestamps

= 🔗 Supported Integrations =

* **WooCommerce** – Auto-detects My Account page, product-based redirects
* **BuddyPress/BuddyBoss** – Uses native profile URLs and avatars
* **LearnDash** – Course enrollment-based redirections
* **LifterLMS** – Course and membership redirections
* **MemberPress** – Membership product redirections
* **Paid Memberships Pro** – Membership level redirections
* **WooCommerce Memberships** – Membership plan redirections
* **Restrict Content Pro** – Subscription level support

= 📖 Documentation & Support =

* **[Knowledge Base](https://lmscrafter.com/all-in-one-user-menu/)** – Tutorials and guides
* **[Support Center](https://lmscrafter.com/support-center/)** – Submit support tickets
* **[Plugin Documentation](https://lmscrafter.com/all-in-one-user-menu/)** – Complete feature documentation

= 🎨 Menu Keywords =

Add these as Custom Links in Appearance > Menus (use as the URL):

* `#rsumlogin#` – Login link (hidden when logged in)
* `#rsumlogout#` – Logout link (hidden when logged out)
* `#rsumregister#` – Register link (hidden when logged in)
* `#rsumprofile#` – Profile link (hidden when logged out)
* `#rsumloginlogout#` – Smart toggle (shows Login OR Logout)
* `#rsumavatar#` – User avatar with link to profile
* `#rsumusername#` – Username/display name with link

**Pro Tip:** Append redirect URLs after keywords:
* `#rsumlogin#/my-account` – Redirects to /my-account after login
* `#rsumlogin#%currentpage%` – Stay on the current page after login

= 📝 Shortcodes =

Use these shortcodes anywhere in your content:

* `[lmsc_rsum_login]` – Displays a login link
* `[lmsc_rsum_logout]` – Displays a logout link
* `[lmsc_rsum_login_logout]` – Smart login/logout toggle
* `[lmsc_rsum_register]` – Displays a register link
* `[lmsc_rsum_profile]` – Displays a profile link

Shortcode attributes:
* `text` – Custom link text
* `class` – Custom CSS class
* `redirect` – Custom redirect URL

Example: `[lmsc_rsum_login text="Sign In" redirect="/dashboard"]`

== Installation ==

= Automatic Installation =
1. Go to Plugins > Add New in your WordPress admin
2. Search for "LMSCrafter User Menu"
3. Click Install Now, then Activate

= Manual Installation =
1. Download the plugin zip file
2. Go to Plugins > Add New > Upload Plugin
3. Upload the zip file and click Install Now
4. Activate the plugin

= Configuration =
1. Go to Settings > User Menu & Redirect
2. Complete the Getting Started wizard
3. Configure your redirection rules
4. Add menu items via Appearance > Menus

== Frequently Asked Questions ==

= Does this work with WooCommerce? =

Yes! The plugin automatically detects WooCommerce and:
* Uses the My Account page for profile links
* Supports product-based redirections (redirect users who purchased specific products)
* Integrates with WooCommerce Memberships for membership-based redirects

= Can I redirect different user roles to different pages? =

Absolutely! Use the Role Based Redirection tab to set up rules for each role. You can set different destinations for login, logout, and registration for Administrators, Editors, Authors, Subscribers, and any custom roles.

= Does it work with LearnDash or LifterLMS? =

Yes! The plugin includes dedicated integration for:
* **LearnDash** – Redirect students based on enrolled courses
* **LifterLMS** – Redirect based on course enrollment and memberships

= Is it compatible with PHP 8? =

Yes, the plugin is fully compatible with PHP 7.4 through PHP 8.3+, with no deprecated warnings.

= How do I add user avatar to my menu? =

1. Go to Appearance > Menus
2. Find the "User Menu Links" metabox
3. Check "User Avatar" and click "Add to Menu"
4. Configure avatar size and style in Settings > User Menu & Redirect > Appearance

= Can I hide menu items from logged-out users? =

Yes! You can control visibility of ANY menu item:
1. Edit your menu in Appearance > Menus
2. Expand any menu item
3. Find the "Visibility" dropdown
4. Choose "Logged In Only", "Logged Out Only", or role-specific options

= Will it slow down my site? =

No, the plugin is performance optimized:
* CSS/JS only loads on pages that use the features
* Compatible with WP Super Cache, W3 Total Cache, WP Rocket, and LiteSpeed Cache
* Minified assets for faster loading
* No database queries on every page load

= How do I get support? =

Visit our [Support Center](https://lmscrafter.com/support-center/) to submit a ticket. We typically respond within 24 hours on business days.

= Can I export my settings? =

Yes! Go to Settings > User Menu & Redirect > Tools to export your settings as a JSON file. You can import this file on another site.

== Screenshots ==

1. Getting Started - welcome wizard with quick 3-step setup, email subscription, and quick links to all settings
2. General Settings - login configuration, registration URLs, profile/logout options, avatar display, and menu keywords & shortcodes reference
3. Appearance - custom user menu builder, avatar styling, username display, dropdown menu, hide admin bar by role, menu icons, and avatar ring styles
4. Role Based Redirection - define where users go after login based on their role with drag-to-prioritize ordering
5. Membership Based Redirection - set specific redirect URLs for your MemberPress membership levels
6. Advanced Redirects - individual user redirects, WooCommerce product redirects, and LMS course redirects
7. Analytics - login analytics overview with total users, logins, and detailed per-user login statistics
8. Tools - export/import settings as JSON, reset all options, and uninstall cleanup warning

== External services ==

This plugin optionally connects to the LMSCrafter API for email newsletter subscription.

= Email Subscription (Optional) =

When an administrator manually subscribes to the plugin newsletter via the plugin settings page (Getting Started tab), the following data is sent to the LMSCrafter server:

* Email address entered by the administrator
* Plugin slug ("lmscrafter-user-menu-redirects")
* Site URL (your WordPress site address)

This data is sent only once, when the administrator explicitly clicks the "Subscribe" button. No data is sent automatically or without user action.

This service is provided by LMS Crafter LTD:
* [Terms of Use](https://lmscrafter.com/terms-and-conditions/)
* [Privacy Policy](https://lmscrafter.com/privacy-policy/)

== Changelog ==

= 3.5.0 =
* New: Hide Admin Bar by Role feature - hide WordPress admin bar for specific user roles on the frontend
* Added: Role selection UI in Appearance tab with dynamic role detection
* Security: Administrators always retain admin bar access for security

= 3.4.3 =
* Changed: Updated plugin slug to "lmscrafter-user-menu-redirects" as approved by WordPress.org
* Changed: Updated text domain to match new plugin slug
* Changed: Renamed main plugin file to "lmscrafter-user-menu-redirects.php"

= 3.4.2 =
* Changed: Renamed plugin to "LMSCrafter User Menu & Redirects" for WordPress.org compliance
* Fixed: Moved all inline scripts and styles to properly enqueued external files
* Fixed: Removed broken Author URI and Donate link URLs
* Removed: WordPress.org directory assets (banner, icon) from plugin package

= 3.4.1 =
* Fixed: Admin button CSS no longer overrides WordPress core button styles across the admin
* Fixed: Scoped button styles to only apply within the plugin's settings wrapper

= 3.4.0 =
* New: Getting Started onboarding tab with setup wizard
* New: Email subscription for tips and updates
* New: Quick Style Presets for avatar (Minimal, Classic, BuddyBoss, Modern)
* New: Avatar enable/disable toggle in Appearance settings
* New: Dropdown User Menu option (shows submenu on avatar hover)
* New: Font Awesome 6 icon support with visual icon picker
* New: Import/Export settings functionality in Tools tab
* New: Reset all settings to defaults option
* New: Ajax saving for settings (no page reload)
* New: Conditional CSS loading (only loads on pages with menus)
* New: Minified CSS/JS assets for better performance
* New: Lazy loading for analytics data
* Improved: Simplified Appearance tab
* Improved: Modern search UI for user and course lookups
* Developer: Filters for custom membership providers
* Security: Enhanced input sanitization

= 3.3.0 =
* New: User Avatar menu item (`#rsumavatar#`) - displays user's avatar in menu
* New: Username Display (`#rsumusername#`) - shows personalized name in menu
* New: Role-Based Menu Visibility - show/hide any menu item by user role
* New: Avatar size and username format settings
* Improved: BuddyPress/BuddyBoss avatar integration

= 3.2.0 =
* New: Membership Based Redirection (MemberPress, Paid Memberships Pro, WooCommerce Memberships)
* New: Improved Admin UI with modern design
* Improved: Enhanced redirection priority system (Membership > Role > Global)

= 3.1.0 =
* New: Role Based Redirection feature
* Improved: Admin UI with better organization

= 3.0.0 =
* Major: Complete code rewrite
* New: Maintained by LMS Crafter LTD
* New: Modern admin settings panel
* Improved: Security and performance

== Upgrade Notice ==

= 3.4.0 =
Major update with performance improvements, new onboarding wizard, and minified assets. All settings are preserved during upgrade.

= 3.3.0 =
Adds user avatar, username display, and role-based menu visibility. Settings preserved during upgrade.

= 3.2.0 =
Adds membership-based redirections and improved admin UI. Settings are preserved during upgrade.

= 3.0.0 =
Major update with complete code overhaul. Existing settings will be migrated automatically.
