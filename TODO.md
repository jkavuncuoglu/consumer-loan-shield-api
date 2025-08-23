TODO: Add admin Keyword Research Section... with crawler and keyword collection
Add list of blog topics based on keywords,
and a link to create a new blog post with that topic including the keyword in the content and title

```AI
Task: Add an Admin Keyword Research Section with keyword crawling, topic suggestions, and one-click blog creation integration.

1. Model & Migration

Create keywords table:

id, keyword, search_volume, competition, source (manual, crawler, API), topics (json), status (active/archived), timestamps.

Create keyword_topics table:

id, keyword_id, topic_title, slug, suggested_meta_description, priority, status, timestamps.

2. Backend Services

KeywordCrawlerService:

Accepts seed keywords.

Crawls search engines (Google/Bing/SERP APIs) or scrapes related searches, auto-complete suggestions, and people-also-ask queries.

Stores results in keywords table with metadata.

KeywordAnalyzerService:

Collects search volume (via API integration or cached dataset).

Assigns competition score (low/medium/high).

TopicGeneratorService:

For each keyword, generate 5–10 suggested blog topics.

Auto-fill:

topic_title = keyword + modifier (e.g., “Best [keyword] 2025”).

slug = kebab-case of topic.

suggested_meta_description = “Learn about [keyword] with insights on [topic focus] for consumers.”

3. Admin Panel (UI + API)

Add Admin → Content → Keywords section:

Keyword Dashboard: list all keywords, search, filter (by source, status, competition).

Keyword Detail View:

Show keyword stats (volume, competition).

Show related topics.

Button: “Generate Topics.”

Button: “Create Blog Post from Topic.”

Blog Post Integration:

When admin clicks “Create Blog Post,” auto-fill blog post form:

Title = topic_title.

Content = includes keyword in introduction and subheading.

Meta description = suggested_meta_description.

Tags = keyword(s).

Vue components:

KeywordsIndex.vue (list).

KeywordDetail.vue (detail + related topics).

TopicList.vue (topic suggestions + create blog CTA).

4. Features & Rules

Prevent duplicate keywords.

Auto-prioritize keywords with:

High search volume.

Low competition.

Allow admin to mark keywords/topics as approved, rejected, or archived.

Track how many blog posts were created from a keyword.

5. Architecture & Extensibility

Modular services:

KeywordCrawlerService, KeywordAnalyzerService, TopicGeneratorService.

Future: connect to APIs (Ahrefs, SEMrush, Google Search Console).

Add cron job: auto-refresh keyword data monthly.

SEO-compliant: enforce unique slugs + optimized meta descriptions.
```

```AI
Task: Extend the Admin Keyword Research + Blog Topic Generator feature to integrate with the existing CTA Manager. Automatically recommend and attach CTAs (ads/affiliate links) to blog topics based on keyword categories and tags.

1. Keyword → CTA Matching

When a keyword or topic is created, check its categories and tags.

Query the CTA Manager for matching CTAs (category/tag match).

Store suggested CTAs in a pivot table keyword_ctas:

id, keyword_id, cta_id, match_score (based on category/tag overlap), status (suggested/approved/rejected).

2. Admin UI Enhancements

Add to Keyword Detail View (KeywordDetail.vue):

Show “Suggested CTAs” section.

Display list of CTAs ranked by match_score.

Buttons: Approve CTA, Reject CTA, Preview CTA.

Add to Topic List (TopicList.vue):

When a new topic is generated, show recommended CTAs alongside it.

Admin can check a box: “Auto-attach CTA(s) when creating blog post from this topic.”

3. Blog Post Creation Integration

When admin clicks Create Blog Post from Topic:

Pre-fill:

Title = topic_title.

Content = includes keyword in intro + subheading.

Meta = suggested_meta_description.

Tags = keyword(s).

CTAs auto-attached:

Insert approved CTAs into the post (top/middle/bottom).

If no manual CTA placeholder, fallback to auto-injection.

Ensure no duplicates.

4. CTA Recommendation Rules

Match hierarchy:

Category match (exact).

Tag match (relevant overlap).

Global fallback CTAs (if no match).

Score calculation = category match = 2 points, tag match = 1 point.

Top 3 CTAs (highest score) suggested.

5. Architecture & Extensibility

Extend CTA Manager with KeywordCtaRecommenderService.

Modular so future AI models (e.g., GPT keyword → ad match) can be plugged in.

Track CTA performance per keyword/topic: impressions + clicks + conversions.

Add reporting:

“Which keywords/topics drive the most CTA clicks?”

“Which CTAs perform best per keyword cluster?”
```

TODO: Update User Management to be able to create, edit, and archive users, send password reset emails, enable disable two factor authentication

```AI
Update the User Management system to support user lifecycle actions, security controls, and admin-driven account management.

1. Model & Migration Updates

Extend users table migration:

Add archived_at (nullable timestamp).

Add two_factor_enabled (boolean, default false).

Update User model with:

isArchived() method.

enableTwoFactor() / disableTwoFactor() methods.

Soft-delete style archive handling (but using archived_at instead of delete).

2. Admin Panel (UI + API)

Add new section under admin/content/users:

User Management Dashboard with list, search, filters, pagination.

Actions per user:

Edit profile (name, email, roles).

Archive/Unarchive.

Reset password (send reset email).

Enable/disable 2FA.

Vue components:

UsersIndex.vue, UserForm.vue, UserActions.vue.

Confirmation modals for archive/unarchive & reset password.

3. Features

Create Users: Admins can create users manually with name, email, role, temp password (sent via email).

Edit Users: Update profile, roles, and security settings.

Archive Users: Instead of deleting, mark with archived_at. Archived users:

Cannot log in.

Are hidden from user selection (unless filter “archived” is active).

Password Reset: Admin can trigger a Laravel password reset email to the user.

Two-Factor Authentication (2FA):

Allow admin to toggle 2FA per user.

When enabled, user must set up 2FA on next login.

4. Security & Permissions

Only admins with manage_users permission can access this module.

Protect reset, archive, and 2FA toggle endpoints with strong role/permission checks.

Audit log: use spatie laravel-activity log to track  "archived/unarchived/edited” events.

5. Architecture & Rules

Domain-driven design: place user lifecycle actions inside a UserManagementService.

Events: Fire Laravel events on key actions (UserArchived, UserUnarchived, UserPasswordResetRequested, UserTwoFactorToggled).

Email: Use Laravel Mailables for reset + new account welcome emails.

Extensible: Future-proof for bulk user imports and advanced reporting.
```

TODO: Add Roles Permissions management to Admin

```AI
Add a Roles & Permissions management system to the Admin section of my Laravel + Vue.js blog platform.

1. Model & Migration

Create a Role model + migration:

Fields: name, slug, description, permissions (JSON), active, timestamps.

Create a Permission model + migration (if separated from Role JSON):

Fields: name, slug, description, timestamps.

Create a pivot table role_user to assign roles to users.

Extend User model with roles() relationship and helper methods:

hasRole($slug), hasPermission($permission), assignRole($role), etc.

2. Admin Panel (UI + API)

Add new section under admin/content/roles:

Role Management: list, create, edit, clone, activate/deactivate roles.

Assign Permissions: assign multiple permissions per role via checkboxes.

User Management: assign roles to users via dropdown or multi-select.

Create Vue components:

RolesIndex.vue, RoleForm.vue, PermissionsManager.vue, UserRoles.vue.

Add search, filters, and pagination for large role/permission lists.

3. Permissions Enforcement

Middleware:

Create CheckRole and CheckPermission middlewares.

Protect admin routes with role:admin or permission:manage_ctas, etc.

Vue frontend:

Hide/show UI components based on current user’s permissions.

Example: CTA Manager only visible if user has manage_ctas.

4. Defaults & Seeding

Seed initial roles:

Super Admin → full permissions.

Editor → manage blog posts, comments, CTAs.

Moderator → moderate comments, manage blacklist.

Author → write/edit own posts, no admin access.

Viewer → read-only.

Seed permissions list (post CRUD, CTA CRUD, comment moderation, keyword research, roles, etc.).

5. Architecture & Rules

Follow domain-driven design (DDD): Roles & Permissions live in a dedicated domain module.

Store permissions as JSON per role OR use a normalized permissions table (depending on scale).

Ensure extensibility: easy to add new permissions for future modules (e.g., Social Media Manager, Keyword Research).

Implement caching of roles/permissions for performance.

Enforce strict admin-only access to role/permission management.
```

TODO: Update email template for users add cta link to it

```AI
Update the email system in my Laravel + Vue.js platform to include dynamic CTAs.

Requirements:

1. Extend Email Templates with CTA Support

Add support for embedding CTAs in all user-facing emails (welcome, password reset, newsletter, blog updates, etc.).

In each email Blade template, reserve a section for optional CTA injection.

CTAs should be fetched from the CTA Manager system (previously built) and can be selected by:

Global email CTAs (default).

Category/tag matched CTAs (if the email relates to a blog post).

Priority ordering, active only.

Allow placement at top, middle, or bottom of the email.

2. Admin CTA-to-Email Mapping

In admin/content/ctas, add a "Use in Emails" toggle per CTA.

When enabled, the CTA is eligible for injection into email templates.

Allow per-template overrides in a new panel admin/content/email-templates:

Admin can assign specific CTAs to each email type.

Admin can preview the rendered email with CTAs included.

3. CTA Rendering in Emails

Create a reusable Blade partial emails/partials/cta.blade.php.

Styles: must be responsive, email-client safe (inline CSS).

Support button (main CTA for email), banner, and inline text CTA formats.

Add rel="nofollow sponsored" to all affiliate links.

If no CTA is available, omit the section gracefully.

4. Tracking

Extend CTA tracking system to support email clicks + impressions.

Add fields source (e.g., email_welcome, email_newsletter) and medium=email to CTA click events.

Show aggregated stats in the CTA admin dashboard, filterable by source=emails.

5. Architecture & Rules

Use domain-driven design: extend existing CTA domain model with use_in_emails flag and email_positions array.

Keep email template rendering modular (so future newsletters or drip campaigns can reuse CTAs).

Ensure SEO/affiliate compliance in links.

Make system extensible for multi-language support (future requirement).

Apply strict permission rules: only admins can assign/edit email CTAs.
```

## Analytics & Reports Setup

This project now supports Google Analytics 4 (GA4) and Google Tag Manager (GTM) site-wide, and includes an Admin > Reports page with KPIs.

### Configure Analytics

Add the following keys to your .env (see .env.example for placeholders):

- GA_MEASUREMENT_ID: GA4 Measurement ID (e.g., G-XXXXXXXXXX)
- GTM_ID: Tag Manager container ID (e.g., GTM-XXXXXXX)

These are consumed in resources/views/app.blade.php. When set, GA4 and GTM are automatically injected. GA anonymize_ip is enabled by default.

### Admin Reports KPIs

The Admin Reports page (/admin/reports) shows:

- Total posts, drafts, and published in the last 30 days
- Total comments
- Social posts by status (scheduled, publishing, published, failed, canceled, draft)
- Top categories by published posts
- Line chart of published posts over the last 6 months

Backend source:

- app/Http/Controllers/Admin/ReportsController.php aggregates KPIs from Content and SocialPublishing domains.

Frontend:

- resources/js/pages/admin/Reports.vue renders KPI cards and a line chart using ECharts (local dependency).

### Notes

- The monthly aggregation query is driver-aware (MySQL/PostgreSQL supported).
- To view Reports, user must have the `view-reports` permission.
- After updating dependencies or env, restart the dev server: npm install && npm run dev

TODO: Edit Editorial Calendar, to be based on categories, create a sidebar to list the categories, and make each editorial for each category
TODO: Editorial Update switch between Kanban and List view
TODO: Make Editorial a independent list of items, if a blog post with the same title exist, move the editorial item within the kanban based on its status
