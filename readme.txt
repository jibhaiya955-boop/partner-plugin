=== Partner Portal Manager ===
Contributors: yourcompany
Tags: partner portal, b2b, reseller portal, leads, crm
Requires at least: 5.8
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A complete, secure B2B Partner & Reseller Portal for WordPress with leads, customers, documents, invoices, purchase orders, and sales reports.

== Description ==

Partner Portal Manager provides a full-featured, secure partner/reseller portal for WordPress. It integrates with your existing membership/login system and adds a rich frontend dashboard for your partners.

= Key Features =

* **Partner Dashboard** — Modern, responsive sidebar dashboard
* **Lead Management** — Register, track, and manage leads with statuses
* **Customer Management** — Full customer database per partner
* **Document Management** — Secure file upload with download restrictions
* **Invoices** — View and track invoices with revenue summaries
* **Purchase Orders** — Manage POs with status tracking
* **Sales Reports** — Charts, KPIs, monthly revenue, conversion rates
* **Role-Based Access** — partner_manager and partner_staff roles
* **Strict Data Isolation** — Partners ONLY see their own data
* **Admin Backend** — Full admin panel to manage all partner data
* **CSV Export** — Export any module data to CSV
* **Settings Page** — Configure file types, sizes, modules, branding
* **Extensible** — Hooks and filters throughout for future modules
* **Translation Ready** — Full i18n support with text domain

= Shortcodes =

* `[partner_dashboard]` — Full dashboard with sidebar navigation
* `[partner_leads]` — Standalone leads list
* `[partner_customers]` — Standalone customers list
* `[partner_documents]` — Standalone documents list
* `[partner_invoices]` — Standalone invoices list
* `[partner_purchase_orders]` — Standalone purchase orders list
* `[partner_sales_reports]` — Standalone sales reports

= Security =

* Nonce verification on all forms and AJAX requests
* Capability checks on every action
* `partner_owner_id` meta enforces strict data isolation
* REST API restricted for CPTs
* Direct CPT URL access blocked
* All output escaped, all input sanitized
* Prepared SQL via WP_Query meta_query
* Secure file downloads via PHP (not direct URLs)

= Extensibility =

Add future modules by hooking into:

* `ppm_dashboard_menu_items` — Add sidebar nav items
* `ppm_dashboard_section_map` — Register new sections/templates
* `ppm_report_data` — Extend report data
* `ppm_invoice_statuses` — Customize invoice statuses
* `ppm_po_statuses` — Customize PO statuses

== Installation ==

1. Upload the `partner-portal-manager` folder to `/wp-content/plugins/`
2. Activate the plugin through **Plugins** menu in WordPress
3. A **Partner Dashboard** page is created automatically with `[partner_dashboard]`
4. Go to **Partner Portal → Settings** to configure the plugin
5. Assign the **Partner Manager** or **Partner Staff** role to your partner users
6. Partners log in via your existing membership system

== Frequently Asked Questions ==

= Does this replace my login/registration system? =
No. It works alongside your existing membership plugin (e.g., User Registration & Membership).

= Can partners see each other's data? =
Never. Every record is scoped to `partner_owner_id` which equals the logged-in user's ID. Admins bypass this.

= How do I add a new module (e.g. Support Tickets)? =
1. Create your template in `/templates/`
2. Add it to `ppm_dashboard_section_map` filter
3. Add a nav item via `ppm_dashboard_menu_items` filter
4. Register your AJAX handlers and hook into the loader

= Can I override templates in my theme? =
Yes. Place templates in `{your-theme}/partner-portal-manager/` — they take precedence.

== Changelog ==

= 1.0.0 =
* Initial release
* Leads, Customers, Documents, Invoices, Purchase Orders, Sales Reports
* Full admin backend with CSV export and partner assignment
* Secure AJAX, nonce verification, capability checks throughout
* Responsive frontend dashboard with sidebar navigation

== Upgrade Notice ==

= 1.0.0 =
Initial release.
