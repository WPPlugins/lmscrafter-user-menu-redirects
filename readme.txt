=== Login Logout Menu & Redirect ===
Contributors: mmubashirtaqi, lmscrafter
Tags: login menu, logout menu, login redirect, logout redirect, user menu
Requires at least: 5.8
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 5.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add login/logout menu items and redirect users by role, course, membership, or purchase. Includes avatars, visibility rules, and guided setup.

== Description ==

= Add a smart login/logout menu and send each user to the right page =

Add one smart Login/Logout item to a WordPress menu and choose where users land after signing in or out, without code.

Start with the guided setup for a menu item and fallback destinations. Add advanced rules only when different users need different destinations.

= Start with the guided setup =

The four-step setup wizard can:

* Add or reuse a smart Login/Logout item in a classic menu or saved Site Editor Navigation.
* Set fallback destinations after login and logout.
* Hide the admin bar for selected non-administrator roles.
* Save the selected settings and check that WordPress can read them back.
* Report supported integrations currently detected on the site.

The wizard does not activate or configure third-party plugins, create integration rules, or simulate a live login or logout. Advanced rules remain optional.

= Add redirect rules only when you need them =

Rules let different users land on different pages. Match a WordPress role, user, email, capability, or first login; an ecommerce purchase; an LMS course or group; or a supported membership level.

The **Matches** field tells the plugin exactly what the selected condition should check. It changes automatically to a role, user, product, course, group, membership, or other relevant choice.

Rules run in the order shown. The first enabled rule that matches the user and has a destination for the current direction wins. A rule with no login destination is skipped during login, and a rule with no logout destination is skipped during logout.

Place **Always (fallback)** last when you want a final rule-based destination after more specific conditions have been checked.

Incomplete rules can be saved as disabled drafts.

= WordPress menus and Site Editor Navigation =

For classic themes, open **Appearance > Menus** and use **User Menu Links**. For block themes, open **Appearance > Editor > Navigation** and choose a plugin variation. Login, Logout, Smart Login/Logout, Register, Profile, User Avatar, and Username items are available in both workflows.

The smart item shows Login to logged-out visitors and Logout to signed-in users.

= LMS, ecommerce, membership, and form integrations =

Available conditions are detected from active plugins and required components: LearnDash, LifterLMS, Tutor LMS, LearnPress, WooCommerce, Easy Digital Downloads, MemberPress, Paid Memberships Pro, WooCommerce Memberships, Restrict Content Pro, Ultimate Member, WishList Member, MemberMouse, and ProfilePress.

Ordered rules also support the native WooCommerce, MemberPress, and LifterLMS login redirect filters. MemberPress native logout is supported.

Gravity Forms User Registration, WPForms User Registration, and Elementor Pro Login can pass supported form logins through the existing rules. Gravity Forms and WPForms require their respective User Registration components. These bridges do not add new rule conditions.

= Avatar and menu visibility controls =

Add a user avatar or username to a menu and choose from five presets. Adjust size, shape, border, gradient, shadow, hover effect, username, greeting, and signed-in indicator. BuddyPress or BuddyBoss photos are used when available.

Classic menu items can also be shown or hidden by login state, WordPress role, capability, membership, or device type.

= Testing, import, and privacy =

Use **Tools > Redirect tester** to preview which rule or fallback would win for a selected user. The tester does not perform a real login.

**Tools** contains redirect testing and JSON export/import.

Export settings and rules together as JSON. Fresh installations start with analytics and redirect logging disabled. If enabled, records stay in WordPress and are not sent to LMSCrafter. Masked IP collection needs a separate opt-in; retention is 1 to 365 days.

Sites using full-page caching should verify that logged-in and logged-out navigation is not cached as one shared page.

== Installation ==

1. Open **Plugins > Add New** in WordPress.
2. Search for **Login Logout Menu & Redirect**, then install and activate it.
3. Complete the guided setup or open **Settings > User Menu & Redirect**.
4. Add the smart Login/Logout item to a classic menu or Site Editor Navigation.
5. Test the logged-out and signed-in experiences.

== Frequently Asked Questions ==

= Do I need to create redirect rules? =

No. The smart menu item and fallback login/logout destinations work without advanced rules. Add rules only when different users need different destinations.

= What does "Matches" mean in a rule? =

Matches is the specific user property, product, course, group, or membership the rule checks. For example, a User Role condition might match Subscriber, while a LearnDash condition might match one selected course. It is not the redirect destination.

= Which redirect rule wins? =

Enabled rules run in order. The first rule that matches the user and contains a valid destination for the current login or logout direction wins. Fallback settings apply when no rule wins.

= What happens when I upgrade from version 4? =

Compatible version 4 conditional redirects are backed up and migrated into the Rules list. Global login and logout destinations remain fallbacks. Review and test the migrated rules after updating. **Tools > Restore v4 backup** is available when the migration-owned rules remain untouched.

= Can I move the setup to another site? =

Yes. Export settings and rules from **Tools**, then import the JSON file on the other site. Older settings-only exports are also accepted.

= Does the plugin send activity data to LMSCrafter? =

No. Optional login analytics and redirect activity remain in the site's WordPress database. Fresh installations start with both disabled.

= Where can I get help? =

Use the in-plugin **Documentation** tab or visit the [LMSCrafter Support Center](https://lmscrafter.com/support-center/).

== Screenshots ==

1. Smart Login/Logout gives logged-out visitors a Login link and signed-in users a Logout link.
2. Guided setup keeps menu and fallback redirect choices together and reports integrations detected on the site.
3. The setup summary shows exactly which selected settings WordPress saved and read back, plus optional next steps.
4. The Rules dashboard keeps complete examples, health status, search, and order in one responsive list.
5. The rule editor explains the condition-specific Matches choice separately from login and logout destinations.
6. Avatar styling includes presets and a live preview, with privacy and administrator access controls on the same Settings tab.

== Changelog ==

= 5.5.0 =

* Added guided setup that saves and checks selected menu and redirect settings and reports detected integrations.
* Added Login, Logout, Smart Login/Logout, Register, Profile, User Avatar, and Username variations for core Site Editor Navigation.
* Unified redirect decisions, testing, and final-destination logging around one ordered Rules flow.
* Replaced the ambiguous Value field with condition-specific Matches labels, explanations, examples, and intentional empty choices.
* Improved rule validation, drafts, bulk actions, ordering, health guidance, and responsive administration.
* Added native LifterLMS login redirect support and strengthened LearnDash course and group selection and validation.
* Added transactional settings-and-rules JSON import/export and safer version 4 migration and restore handling.
* Refreshed integration presentation with approved logos or clear name-only treatment.
* Prevented known third-party promotional notices from appearing inside the plugin's branded header while preserving functional notices.
* Made login analytics and redirect logging opt-in on fresh installations, with separate masked-IP collection and configurable retention.
* Improved redirect log schema repair, multisite uninstall cleanup, avatar rendering, and cache behavior.

= 5.0.0 =

* Rebuilt administration around one ordered Rules list, avatar controls, integrations, setup, documentation, and tools.
* Added supported Gravity Forms, WPForms, and Elementor Pro login-form bridges.
* Added automatic, reversible migration for compatible version 4 conditional redirects while retaining global fallback destinations.
* Removed remote diagnostics, external Google Fonts, and obsolete primary settings surfaces.

For releases before 5.0.0, see the bundled `changelog.txt`.

== Upgrade Notice ==

= 5.5.0 =
Adds Site Editor Navigation items, clearer redirect rules, guided saved-setting checks, safer migration and import, integration detection, and privacy-first defaults. Review migrated rules and test login and logout after updating.

= 5.0.0 =
Major administration rebuild with unified Rules, avatar controls, integrations, guided setup, and reversible migration of compatible version 4 redirects.
