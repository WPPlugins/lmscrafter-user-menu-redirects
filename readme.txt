=== LoginRoute – Login Form, Login Logout Menu & Redirect by Role, Course & Membership ===
Contributors: mmubashirtaqi, lmscrafter
Tags: login form, login redirect, logout redirect, login menu, user menu
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 6.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Design a login form, add a login/logout link to your menu, and redirect users by role, course, membership, or purchase. Free, no code.

== Description ==

**LoginRoute** (formerly Login Logout Menu & Redirect) gives your members one clear way in. Design a login form for your site, add a menu link that reads **Log In** for visitors and **Log Out** for members, and send each person to the right page after they log in, log out, or register.

It works with Elementor, Gutenberg, classic menus, and block themes. A one-page setup wizard does the basics in about a minute.

= What you can do =

* **Add a login form** to any page, in one of 10 designs, with Elementor, the block editor, or a shortcode.
* **Add a login logout menu item** to any menu, with your own wording, such as "Sign in | Sign out".
* **Add more account links:** Register, Profile, User Avatar, and Username. Each one appears only to the people it is for.
* **Redirect users after login** to the home page, a specific page, the page they came from, or the WordPress default.
* **Redirect users after logout** to the home page, the login page, or any page.
* **Create redirect rules** by user role, user, email, capability, first login, course, membership, or product purchased.
* **Show a welcome page once,** on each user's first login.
* **Show an account dropdown** from the member's avatar, with your own links and icons.
* **Control who sees any menu item** in classic menus and block themes: signed-in users, signed-out users, roles, capabilities, membership levels, phones, or desktops.
* **Hide the admin bar** and block /wp-admin/ for the roles you choose. Administrators are never locked out.
* **Test a redirect** for any user without logging in as them, and see why each rule matched or was skipped.
* **Move from LoginWP or LoginPress** and keep your redirects.

Every feature and all 21 integrations are in the free plugin.

= A login form that looks like your site =

Pick a design, then change the words, colors, sizes, logo, and picture while a live preview shows the result on a computer and on a phone.

* **10 designs:** Card, Clean, Underlined, Floating labels, Soft, Dark, Banner, Split with picture, Glass over picture, and One line.
* **Elementor:** drag in the **LoginRoute Login Form** widget. Colors, fonts, spacing, and hover styles are in its Style tab, and your global colors work.
* **Gutenberg, Astra, and Spectra:** add the **Login Form** block. It works beside the blocks of any theme or block plugin.
* **Divi and other builders:** paste `[loginroute_form]` into a text or code module.

One click creates a login page with your design. A wrong password shows its message in your form, not on the WordPress login screen. The form logs people in through WordPress itself and follows your redirect rules.

= Login redirect by role, course, or membership =

Rules read like a sentence: *who* is it for, and *which page* opens after login or logout.

* Subscribers open their student dashboard.
* LearnDash students open their course.
* WooCommerce customers open the page for the product they bought.
* MemberPress members open the members area.
* New members see a welcome page, once.
* Everyone else follows your default.

Rules run from top to bottom and the first match wins. Drag them into order, or switch one off without deleting it. Put a member's name in the address with `{{username}}` or `{{user_slug}}` to open a personal page, for example `{{home_url}}/members/{{user_slug}}/`.

Customers who log in at checkout stay there, so a redirect never interrupts an order. This covers WooCommerce, Easy Digital Downloads, LearnDash, LifterLMS, Tutor LMS, LearnPress, MemberPress, Paid Memberships Pro, and Restrict Content.

= Move from LoginWP or LoginPress =

Open **LoginRoute > Tools**. LoginRoute reads the redirects saved by LoginWP (formerly Peter's Login Redirect) and LoginPress on your site, and lists each one before anything is saved: who it is for, where it goes, and whether you already have a rule for it. Choose what to import, and undo it with one click if you change your mind.

From LoginPress, your logo, picture, and colors can become the starting point of your login form.

= Works with your LMS, membership, and shop plugins =

Supported plugins are detected automatically, and their options appear when you add a redirect. **LoginRoute > Integrations** lists all 21 and shows which ones are active on your site.

* **Courses:** LearnDash (courses and groups), LifterLMS, Tutor LMS, LearnPress
* **Memberships:** MemberPress, Paid Memberships Pro, WooCommerce Memberships, Restrict Content Pro, Ultimate Member, WishList Member, MemberMouse, ProfilePress
* **Shop:** WooCommerce, WooCommerce Subscriptions, Easy Digital Downloads
* **Login forms:** your rules work in the login forms of all the plugins above and of User Registration & Membership, WP User Manager, WP User Frontend, and Theme My Login, in the Elementor Pro Login widget, and in the User Registration add-ons for Gravity Forms and WPForms. Forms that use the standard WordPress login page follow them too

= A user menu that fits your theme =

Show the member's photo in the menu as a circle, rounded square, square, or hexagon, with a border or gradient, and an optional name beside it. A live preview shows the result while you choose. Icons are light SVG drawings that follow your theme's link color. BuddyPress and BuddyBoss profile photos are used when available.

The account dropdown opens on hover, touch, and keyboard.

= Private by default =

Login counts and the redirect log are off until you turn them on, and they stay in your own database. IP addresses are masked and optional. Old records are deleted automatically, and a user's records are deleted with the account. The WordPress tools under **Tools > Export Personal Data** and **Erase Personal Data** include them.

= Running LearnDash? =

[Vital Addons for LearnDash](https://wordpress.org/plugins/vital-addons-for-learndash/) is our free toolkit of LearnDash modules. Its own login redirect stays off while this plugin is active, so your redirects keep coming from one place.

[Product page](https://lmscrafter.com/all-in-one-user-menu/) | [Support](https://lmscrafter.com/support-center/)

== External services ==

Installation reporting is optional and off by default. If you turn on **Send installation details to LMS Crafter** under **LoginRoute > Settings**, the plugin sends this website's address, the WordPress administrator email, the plugin version, and the environment type to LMS Crafter at https://lmscrafter.com about once a day. The data is used to identify installations and to contact site administrators about this plugin. No redirect history or visitor activity is sent. Turn the option off at any time to stop. Privacy policy: https://lmscrafter.com/privacy-policy/. Terms: https://lmscrafter.com/terms-and-conditions/.

== Installation ==

1. Go to **Plugins > Add New**, search for **LoginRoute**, install it, and activate it.
2. The setup wizard opens. Choose your menu and where people go after login and logout, then save.
3. Open your site in a private window to see it as a visitor.

To add the link yourself:

* **Classic themes:** open **Appearance > Menus**, tick **Log In | Log Out** in the **LoginRoute Links** box, and save the menu.
* **Block themes:** open **Appearance > Editor > Navigation**, add the **Smart Login / Logout** block, and save.

== Frequently Asked Questions ==

= How do I create a custom login page? =

Open **LoginRoute > Login form**, pick a design, and select **Create a login page for me**. LoginRoute publishes a page with your form and uses it for the Log In link in your menu. The normal WordPress login screen keeps working.

= How do I add a login form with Elementor? =

Edit the page with Elementor, search for **LoginRoute Login Form**, and drag the widget in. It works with the free version of Elementor. Choose a design in the Content tab, and change colors, fonts, and spacing in the Style tab.

= Does the login form work with Gutenberg, Astra, and Spectra? =

Yes. Add the **Login Form** block in the block editor. Astra and Spectra use the same editor, so the block sits beside their blocks.

= Can I move my redirects from LoginWP or LoginPress? =

Yes. Open **LoginRoute > Tools** and look under **Move from another plugin**. You see every redirect before it is imported, and you can undo the import. It also works when the other plugin is already switched off, as long as its data is still on your site.

= How do I add a login and logout link to my WordPress menu? =

Run the setup wizard and choose your menu, or use **LoginRoute > Menu**. To do it by hand, open **Appearance > Menus**, tick **Log In | Log Out** in the **LoginRoute Links** box, select **Add to Menu**, and save. The link shows Log In to visitors and Log Out to signed-in members.

= Does it work with block themes and the Site Editor? =

Yes. Open **Appearance > Editor > Navigation**, add a block, and search for **Smart Login / Logout**. Register, Profile, User Avatar, and Username are there too. Select any menu link to give it an icon or choose who can see it, in the **LoginRoute** panel of the block settings.

= How do I redirect users after login based on their role? =

Open **LoginRoute > Redirects** and select **Add redirect**. Choose **User Role**, pick the role, enter the page to open after login, and save. Add one redirect for each role.

= How do I redirect users after logout? =

Open **LoginRoute > Redirects** and set **After logout**, under **Everyone else**, to the home page, the login page, or a specific page. To send some users elsewhere, fill in **After logout, open** in a rule.

= Can I redirect LearnDash students or WooCommerce customers after login? =

Yes. When LearnDash or WooCommerce is active, choose **LearnDash: Course Access** or **WooCommerce: Product Purchased** as the condition. The same works for the other plugins listed above.

= Which rule wins when a user matches several? =

The first match from the top. If that rule has no page for login or logout, the next match decides, and then your default redirect.

= Can I send people back to the page they were on? =

Yes. Under **Everyone else**, set **After login** to **The page they came from**. Visitors who were asked to log in to open a page return to that page with any setting except when a rule matches.

= How do I show a menu item only to logged-in users? =

In **Appearance > Menus**, open the item and set **Who can see this item**. In a block theme, open the navigation under **Appearance > Editor**, select the link, and use the same setting in the **LoginRoute** panel. You can choose signed-in users, signed-out users, roles, a capability, membership levels, phones, or desktops. This hides the link; use a membership plugin to protect the page itself.

= Can I use my own login or registration page? =

Yes. Enter it under **LoginRoute > Menu > Where the links open**. Leave a field empty to use the WordPress page.

= Why is the Profile, Avatar, or Register link missing? =

Profile, Avatar, and Username need an account page. The plugin finds the account page of WooCommerce, MemberPress, LifterLMS, BuddyPress, and bbPress; otherwise enter one under **LoginRoute > Menu**. Register appears when WordPress registration is open or you set a registration page.

= Why do members still see Log In? =

A page cache is serving them the visitor version of the page. Clear the cache, and set your cache plugin or CDN to skip pages for signed-in users.

= Can I put a login link inside a page or post? =

Yes. Paste `[lmsc_rsum_login_logout]Sign in|Sign out[/lmsc_rsum_login_logout]` into a Shortcode block. Single links are `[lmsc_rsum_login]`, `[lmsc_rsum_logout]`, `[lmsc_rsum_register]`, and `[lmsc_rsum_profile]`. For a login form, use `[loginroute_form]`.

= Can I copy my setup to another site? =

Yes. **LoginRoute > Tools** saves every rule, setting, and your form design in one file. Load that file on the other site.

= Does the plugin send data anywhere? =

Not unless you turn on installation reporting. See **External services** for exactly what that sends.

= Where can I get help? =

Every option is explained under **LoginRoute > Help**. You can also ask in the [support forum](https://wordpress.org/support/plugin/lmscrafter-user-menu-redirects/) or at [LMS Crafter support](https://lmscrafter.com/support-center/).

== Screenshots ==

1. Ten login form designs. Change the words, colors, logo, and picture of each one.
2. The login form designer with a live preview for computer and phone.
3. The LoginRoute Login Form widget in Elementor.
4. The Login Form block in the block editor.
5. Redirects by first login, role, course, membership, and purchase, with a test for any user.
6. Add a redirect in a pop-up: choose who it is for and the page to open.
7. Integrations: all 21 supported plugins, and which ones are active on your site.
8. One menu, two views: visitors see Log In, and members see their photo with an account dropdown.
9. Menu: add account links, choose where they open, and style the photo and dropdown.
10. Move from LoginWP or LoginPress: check every redirect before you import it.
11. Home: what happens when someone logs in, and what is still to set up.
12. Help: short steps for every feature, and what each option does.

== Changelog ==

= 6.0.2 =

* Help: addresses in the redirect examples are shorter and no longer break in the middle of a word.
* New screenshots and captions on the plugin page.

= 6.0.1 =

* Add and edit redirects in a pop-up, without leaving the screen you are on.
* New Integrations screen: all 21 supported plugins with their logos, and which ones are active on your site.
* Messages of other plugins no longer appear on the LoginRoute screens.
* The Login form screen says where your design is used and how to add it in Divi and other builders.

= 6.0.0 =

**New**

* Login form in 10 designs, with a live preview for computer and phone. Add it with the LoginRoute Login Form widget for Elementor, the Login Form block, or the shortcode `[loginroute_form]`.
* One click creates a login page with your form and connects it to the Log In link in your menu.
* Move from LoginWP or LoginPress: see every saved redirect, choose what to import, and undo it. The logo, picture, and colors of LoginPress can become your login form design.
* Add account links to a menu from the Menu screen, with a preview for visitors and members.

**Improved**

* Simpler admin area: Home, Redirects, Login form, Menu, Settings, Tools, and Help. Old links to the settings still open the right screen.
* Home shows what happens when someone logs in, and what is still to set up.
* Redirects, the page for everyone else, and the redirect test are on one screen.
* New Help with steps, examples, and every option explained. It has a search field.
* Every screen works on a phone.

= 5.7.0 =

* New: icons and "Who can see this item" for every link of a Navigation block, in the Site Editor. They work the same as in classic menus.
* New: redirect rules and the first-login page work in the login forms of User Registration & Membership, WP User Manager, WP User Frontend, and Theme My Login.
* New: redirect records and login counts are part of the WordPress tools to export and erase personal data, with suggested text for your privacy policy.
* A user's redirect records are deleted together with the account.
* The two public addresses used by installation reporting exist only while reporting is turned on.
* Fixed: in block themes, menu styles were missing when the avatar was turned off.

= 5.6.2 =

* New name: LoginRoute. The plugin was called Login Logout Menu & Redirect. Your menus, rules, and settings stay as they are.
* The admin menu "Login & Redirects" is now "LoginRoute", and the "User Menu Links" box under Appearance > Menus is now "LoginRoute Links".

= 5.6.1 =

* Redirect rules and the first-login page now also work in the login forms of LearnPress, Tutor LMS, Ultimate Member, Restrict Content, and Easy Digital Downloads.
* Customers who log in at the checkout of LearnDash, LifterLMS, Tutor LMS, LearnPress, MemberPress, Paid Memberships Pro, Restrict Content, or Easy Digital Downloads stay there. Before, this covered WooCommerce only.
* Fixed: with plain permalinks and WooCommerce, a login that returned to the home page was treated as a checkout login.
* Fixed: "&" in a membership name was shown as code when adding a rule.
* The activity log names the login form that was used.

= 5.6.0 =

**New**

* One-page setup wizard in place of four steps.
* Settings in four sections: Links and redirects, Menu appearance, Admin access, and Privacy.
* Account dropdown editor: add, order, and remove links, choose an icon, and limit a link to a role.
* 20 built-in SVG icons for menu items and the dropdown.
* The dropdown now works by touch and keyboard, and stays inside the screen.
* On/off switch for each rule, and reordering with the keyboard.
* New rules are placed before an "Always" rule, so they take effect without reordering.
* Redirects to other domains that an administrator saved now work.
* Documentation tab explains every setting and its default.

**Fixed**

* First login redirect, "The page they came from", and per-link logout redirects had no effect.
* Links under a hidden menu item were shown to people who should not see them.
* Menu items limited to roles, a capability, or a membership could be shown to visitors when nothing was ticked.
* Customers who logged in at WooCommerce checkout were taken away from checkout.
* Site Editor menu labels with "&" were damaged when the wizard added the login link.
* The Customizer replaced the smart link with a fixed logout link.
* A login link to a custom login page cut off part of the return address.
* Pages with non-English addresses were rejected as rule destinations.
* Errors with WPML language items and with social login plugins.
* Avatar shape was ignored in Astra, Kadence, and GeneratePress; hexagon borders, the outer glow, and the hover setting "None" now work.
* Blocking /wp-admin/ could cause a redirect loop.
* Paid Memberships Pro members with several levels, finished LearnPress courses, expired WooCommerce Memberships, ProfilePress plans, and Restrict Content level names.
* Resetting settings turned activity records on. They now stay off.
* The version 4 backup could not be restored.
* Activity log: search is applied to the CSV export, dates follow the site time zone, and long names are recorded.

= 5.5.5 =

* Improved telemetry.

For earlier releases, see the bundled `changelog.txt`.

== Upgrade Notice ==

= 6.0.2 =
New login form in 10 designs for Elementor, Gutenberg, and shortcodes, a simpler admin area, and import from LoginWP and LoginPress. Your menus, rules, and settings are kept.

= 5.7.0 =
Icons and visibility for block theme menus, four more login forms, and support for WordPress's personal data tools. Your rules and settings are kept.

= 5.6.2 =
The plugin is now called LoginRoute, and its admin menu has the same name. Your menus, rules, and settings stay as they are.

= 5.6.1 =
Rules now work in every supported login form and never interrupt a checkout. Includes the simpler settings and fixes of 5.6.0. Your rules and settings are kept.
