# LMSCrafter User Menu & Redirects - Complete User Guide

**Version:** 3.4.1  
**Last Updated:** January 2026  
**Support:** [lmscrafter.com/support-center](https://lmscrafter.com/support-center/)

---

## Table of Contents

1. [Getting Started](#getting-started)
2. [Menu Items Setup](#menu-items-setup)
3. [Redirection Configuration](#redirection-configuration)
4. [Menu Visibility Control](#menu-visibility-control)
5. [User Avatar & Username](#user-avatar--username)
6. [LMS & Membership Integration](#lms--membership-integration)
7. [Shortcodes Reference](#shortcodes-reference)
8. [Analytics Dashboard](#analytics-dashboard)
9. [Import/Export & Tools](#importexport--tools)
10. [Troubleshooting](#troubleshooting)

---

## Getting Started

### Installation

1. Go to **Plugins > Add New** in WordPress admin
2. Search for "LMSCrafter User Menu"
3. Click **Install Now**, then **Activate**
4. Navigate to **Settings > User Menu & Redirect**

### First-Time Setup

1. **Getting Started Tab**: Complete the onboarding wizard
2. **General Tab**: Set your global login/logout redirect URLs
3. **Appearance Tab**: Configure avatar and menu styling
4. **Add Menu Items**: Go to Appearance > Menus

---

## Menu Items Setup

### Adding Dynamic Menu Links

1. Go to **Appearance > Menus**
2. Look for the **"User Menu Links"** metabox on the left
3. Check the items you want to add:
   - ☐ Login Link
   - ☐ Logout Link
   - ☐ Register Link
   - ☐ Profile Link
   - ☐ Login/Logout Toggle
   - ☐ User Avatar
   - ☐ Username Display
4. Click **"Add to Menu"**
5. Drag items to position them
6. Click **Save Menu**

### Manual Menu Keywords

Add these as **Custom Links** (paste in the URL field):

| Keyword | Description | Visibility |
|---------|-------------|------------|
| `#rsumlogin#` | Login link | Hidden when logged in |
| `#rsumlogout#` | Logout link | Hidden when logged out |
| `#rsumregister#` | Registration link | Hidden when logged in |
| `#rsumprofile#` | Profile/account link | Hidden when logged out |
| `#rsumloginlogout#` | Smart toggle | Always visible |
| `#rsumavatar#` | User's profile picture | Hidden when logged out |
| `#rsumusername#` | User's display name | Hidden when logged out |

### Custom Redirects on Menu Items

Append a URL after the keyword:

```
#rsumlogin#/my-account
#rsumlogin#/dashboard
#rsumlogout#/goodbye
#rsumlogin#%currentpage%  ← Stay on current page
```

---

## Redirection Configuration

### Global Redirects

**Settings > User Menu & Redirect > General**

| Setting | Description |
|---------|-------------|
| Login Redirect URL | Where all users go after login |
| Logout Redirect URL | Where all users go after logout |
| Registration Redirect URL | Where new users go after registration |

**Special Variables:**
- `%currentpage%` – Returns user to the page they came from
- Leave empty – Uses WordPress default behavior

### Role-Based Redirects

**Settings > User Menu & Redirect > Role Based Redirection**

Set different destinations for each user role:

1. Find the role (Administrator, Editor, Subscriber, etc.)
2. Enter the redirect URL in the field
3. Toggle the switch to enable/disable
4. Drag to reorder priority (first match wins)

**Example Setup:**
| Role | Login Redirect | Enabled |
|------|----------------|---------|
| Administrator | `/wp-admin/` | ✅ |
| Shop Manager | `/my-shop/` | ✅ |
| Subscriber | `/member-dashboard/` | ✅ |

### Priority Order

Redirections are processed in this order (first match wins):

1. **Individual User** (highest priority)
2. **LMS Course Enrollment**
3. **WooCommerce Product Purchase**
4. **Membership Level**
5. **User Role**
6. **Global** (fallback)

---

## Menu Visibility Control

### Controlling Any Menu Item

You can control visibility of ANY menu item, not just plugin items:

1. Go to **Appearance > Menus**
2. Expand any menu item (click the arrow)
3. Find the **"Visibility"** dropdown
4. Choose your option:
   - **Everyone** – All visitors see it
   - **Logged In Only** – Only authenticated users
   - **Logged Out Only** – Only guests
   - **Specific Roles** – Choose which roles

### Role-Specific Visibility

When you select "Specific Roles":

1. Checkboxes appear for each role
2. Check the roles that should see the item
3. Unchecked roles will not see it

**Example:** Show "Premium Content" menu only to Subscribers and Admins.

### Membership-Based Visibility

If you have a membership plugin active:

1. Additional checkboxes appear for membership levels
2. Check the levels that should see the item
3. Works with MemberPress, PMPro, WooCommerce Memberships

---

## User Avatar & Username

### Avatar Configuration

**Settings > User Menu & Redirect > Appearance**

| Setting | Options |
|---------|---------|
| Enable Avatar | On/Off |
| Avatar Size | 24px, 32px, 48px, 64px |
| Avatar Shape | Circle, Rounded, Square |
| Border Style | None, Solid, Gradient |
| Border Color | Color picker |

### Style Presets

Quick-apply professional styles:

- **Minimal** – No border, clean look
- **Classic** – Subtle border, professional
- **BuddyBoss** – Matches BuddyBoss theme
- **Modern** – Gradient border, contemporary

### Username Display Formats

| Format | Example Output |
|--------|----------------|
| Display Name | "John Smith" |
| First Name | "John" |
| Username | "johnsmith" |
| First Name + Last Initial | "John S." |

### Dropdown Menu

Enable a dropdown menu attached to the avatar:

1. Enable "Dropdown Menu" toggle
2. The dropdown shows:
   - User name and email
   - Profile link
   - Account settings
   - Logout link

---

## LMS & Membership Integration

### LearnDash Setup

**Settings > Advanced Redirects > LMS Course Redirects**

1. Search for a course name
2. Select the course from results
3. Enter the redirect URL
4. Enable the rule
5. Students enrolled in that course will redirect there

### LifterLMS Setup

Same process as LearnDash – search courses and set redirects.

### MemberPress

**Settings > Membership Redirects**

1. Your MemberPress memberships appear automatically
2. Set redirect URLs for each membership product
3. Enable/disable individual rules

### Paid Memberships Pro

1. Membership levels are detected automatically
2. Configure redirect URLs per level
3. Higher levels can redirect to premium areas

### WooCommerce Memberships

1. Membership plans appear automatically
2. Set where members of each plan should go
3. Great for subscription-based sites

### WooCommerce Products

**Settings > Advanced Redirects > WooCommerce Product Redirects**

1. Search for a product
2. Select from results
3. Set redirect URL
4. Users who purchased that product redirect there

---

## Shortcodes Reference

### Basic Shortcodes

```php
[rsum_login]           // Login link
[rsum_logout]          // Logout link
[rsum_login_logout]    // Smart toggle
[rsum_register]        // Registration link
[rsum_profile]         // Profile/account link
```

### Shortcode Attributes

| Attribute | Description | Example |
|-----------|-------------|---------|
| `text` | Custom link text | `[rsum_login text="Sign In"]` |
| `class` | CSS class | `[rsum_login class="btn btn-primary"]` |
| `redirect` | Custom redirect | `[rsum_login redirect="/dashboard"]` |

### Examples

```php
// Button styled login
[rsum_login text="Member Login" class="button primary-button"]

// Login that returns to current page
[rsum_login text="Login" redirect="%currentpage%"]

// Logout with confirmation page
[rsum_logout text="Sign Out" redirect="/goodbye"]

// Profile link with custom text
[rsum_profile text="My Account"]
```

---

## Analytics Dashboard

### Dashboard Widget

A widget appears on your WordPress dashboard showing:

- **Total Users** – Registered user count
- **Total Logins** – All-time login count
- **Logged In Today** – Users active today
- **This Week** – Users active this week
- **Top Users** – Most active users by login count

### Analytics Tab

**Settings > User Menu & Redirect > Analytics**

Full user analytics table with:

- Username and email
- Login count
- Last login time
- First login time
- Sortable columns

---

## Import/Export & Tools

### Export Settings

**Settings > Tools**

1. Click **"Export Settings"**
2. A JSON file downloads
3. Use this for backups or moving to another site

### Import Settings

1. Click **"Choose File"**
2. Select your exported JSON file
3. Click **"Import Settings"**
4. Confirm to replace current settings

### Reset to Defaults

⚠️ **Warning:** This erases all settings!

1. Click **"Reset All Settings"**
2. Confirm the action
3. All settings return to defaults

---

## Troubleshooting

### Menu Items Not Showing

**Problem:** Login/logout links don't appear in menu.

**Solutions:**
1. Clear any caching plugins
2. Check if you're viewing as logged in/out user
3. Verify the menu is assigned to a theme location
4. Check for JavaScript errors in browser console

### Redirects Not Working

**Problem:** Users aren't redirecting as expected.

**Solutions:**
1. Check redirect priority order
2. Ensure URLs are correct (full URLs work best)
3. Look for plugin conflicts (other redirect plugins)
4. Check for `.htaccess` redirect rules
5. Clear cache after changes

### Avatar Not Displaying

**Problem:** Avatar shows as blank or placeholder.

**Solutions:**
1. Check if user has a Gravatar set up
2. Verify BuddyPress/BuddyBoss avatar if using
3. Increase avatar size (small sizes may not load)
4. Check for CSS conflicts with theme

### Analytics Not Tracking

**Problem:** Login counts stay at zero.

**Solutions:**
1. Analytics only track logins AFTER plugin activation
2. Try logging in again to test
3. Check for caching of the login process
4. Verify no other login plugins are intercepting

### Membership/LMS Not Detected

**Problem:** Membership or LMS options don't appear.

**Solutions:**
1. Ensure the integration plugin is active
2. Deactivate and reactivate this plugin
3. Clear object cache if using one
4. Check for minimum version requirements

---

## Need More Help?

- **Knowledge Base:** [lmscrafter.com/all-in-one-user-menu](https://lmscrafter.com/all-in-one-user-menu/)
- **Support Tickets:** [lmscrafter.com/support-center](https://lmscrafter.com/support-center/)
- **Email:** connect@lmscrafter.com

---

*© 2026 LMS Crafter LTD. All rights reserved.*
