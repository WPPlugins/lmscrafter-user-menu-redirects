# Introducing LMSCrafter User Menu & Redirects

**The easiest way to add login, logout, register, and profile links to your WordPress menus — with powerful redirection controls.**

---

## 🚀 Why We Built This

Managing user access links in WordPress shouldn't be complicated. Whether you're running a membership site, an online course platform, or a simple blog with user accounts, you need a reliable way to:

- Show **Login** and **Register** links to guests
- Show **Logout** and **Profile** links to logged-in users
- Redirect users to the right place after they log in

**LMSCrafter User Menu & Redirects** does all of this — and more.

---

## ✨ Key Features

### 📋 Dynamic Menu Items
Add Login, Logout, Register, and Profile links to any WordPress menu. Links automatically show or hide based on whether the visitor is logged in or not.

### 🔄 Smart Redirections
Control where users go after they log in, log out, or register:
- **Global Redirects** — Set default URLs for all users
- **Role-Based Redirects** — Send Admins to the dashboard, Subscribers to their profile
- **Membership Redirects** — Works with MemberPress, Paid Memberships Pro, and WooCommerce Memberships

### 📱 Mobile Control
Optionally hide menu links on mobile devices for a cleaner mobile experience.

### ⚡ Easy Setup
1. Install and activate
2. Go to **Appearance → Menus**
3. Select items from the "User Menu Links" box
4. Done!

---

## 🎯 Perfect For

- **Membership Sites** — Redirect members to exclusive content
- **Online Courses** — Send students to their dashboard
- **WooCommerce Shops** — Link to My Account pages
- **Community Sites** — BuddyPress profile integration

---

## 🔧 How It Works

### Menu Keywords
Add these as Custom Links in your menu:

| Keyword | Description |
|---------|-------------|
| `#rsumlogin#` | Login link (hidden when logged in) |
| `#rsumlogout#` | Logout link (hidden when logged out) |
| `#rsumregister#` | Register link (hidden when logged in) |
| `#rsumprofile#` | Profile link (hidden when logged out) |
| `#rsumloginlogout#` | Smart toggle — shows Login OR Logout |

### Redirect Examples
```
#rsumlogin#/my-dashboard     → Redirects to /my-dashboard after login
#rsumlogin#%currentpage%     → Stays on current page after login
```

### Shortcodes
Use anywhere in your content:
```
[rsum_login]    [rsum_logout]    [rsum_register]    [rsum_profile]
```

---

## 🔌 Integrations

| Platform | Support |
|----------|---------|
| WooCommerce | ✅ Auto-detects My Account page |
| BuddyPress | ✅ Uses BP profile URLs |
| MemberPress | ✅ Membership-based redirects |
| Paid Memberships Pro | ✅ Level-based redirects |
| WooCommerce Memberships | ✅ Plan-based redirects |

---

## 📦 Get Started

1. Download from WordPress.org
2. Upload via **Plugins → Add New**
3. Activate and configure in **Settings → User Menu & Redirect**

---

## 🛠️ Requirements

- WordPress 5.8+
- PHP 7.4+

---

## 📞 Support

Questions? Visit [lmscrafter.com/all-in-one-user-menu/](https://lmscrafter.com/all-in-one-user-menu/) or create a support thread on WordPress.org.

---

**Made with ❤️ by LMS Crafter LTD**
