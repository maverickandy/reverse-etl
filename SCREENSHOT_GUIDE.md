# UI Screenshot Guide for CEO Presentation

This guide will help you capture professional screenshots of the Reverse ETL platform for presentation.

## Setup Before Taking Screenshots

### 1. Prepare Test Data

Before taking screenshots, create some sample data:

```bash
# Start the application
php artisan serve

# In another terminal, create test data
php artisan tinker
```

Then run these commands in tinker to create sample data:

```php
// Create a tenant (if not exists from registration)
$tenant = \App\Models\Tenant::first();

// Create sample sources
$source1 = \App\Models\Source::create([
    'tenant_id' => $tenant->id,
    'name' => 'Production PostgreSQL',
    'type' => 'postgresql',
    'credentials' => [
        'host' => 'prod-db.company.com',
        'port' => '5432',
        'database' => 'analytics',
        'username' => 'etl_user',
        'password' => 'encrypted_pass'
    ],
    'config' => [],
    'status' => 'active',
    'last_tested_at' => now()
]);

$source2 = \App\Models\Source::create([
    'tenant_id' => $tenant->id,
    'name' => 'Staging Database',
    'type' => 'postgresql',
    'credentials' => [
        'host' => 'staging-db.company.com',
        'port' => '5432',
        'database' => 'staging',
        'username' => 'read_only',
        'password' => 'encrypted_pass'
    ],
    'config' => [],
    'status' => 'active',
    'last_tested_at' => now()->subHours(2)
]);

// Create sample destinations
$dest1 = \App\Models\Destination::create([
    'tenant_id' => $tenant->id,
    'name' => 'Salesforce Production',
    'type' => 'webhook',
    'credentials' => [
        'auth_type' => 'bearer',
        'auth_value' => 'encrypted_token',
        'timeout' => 30,
        'max_retries' => 3
    ],
    'config' => [
        'url' => 'https://api.salesforce.com/webhook',
        'batch_mode' => true
    ],
    'status' => 'active',
    'last_tested_at' => now()
]);

$dest2 = \App\Models\Destination::create([
    'tenant_id' => $tenant->id,
    'name' => 'HubSpot CRM',
    'type' => 'webhook',
    'credentials' => [
        'auth_type' => 'api_key',
        'auth_value' => 'encrypted_key',
        'timeout' => 30,
        'max_retries' => 3
    ],
    'config' => [
        'url' => 'https://api.hubapi.com/webhook',
        'batch_mode' => false
    ],
    'status' => 'active',
    'last_tested_at' => now()->subMinutes(30)
]);

// Create sample data models
$model1 = \App\Models\DataModel::create([
    'tenant_id' => $tenant->id,
    'source_id' => $source1->id,
    'name' => 'Active Customers',
    'description' => 'All customers who made a purchase in the last 90 days',
    'query' => "SELECT
    c.id,
    c.email,
    c.name,
    c.company,
    c.created_at,
    COUNT(o.id) as total_orders,
    SUM(o.amount) as total_revenue
FROM customers c
LEFT JOIN orders o ON c.id = o.customer_id
WHERE c.active = true
    AND o.created_at > NOW() - INTERVAL '90 days'
GROUP BY c.id, c.email, c.name, c.company, c.created_at
ORDER BY total_revenue DESC",
    'query_type' => 'raw_sql',
    'primary_key' => 'id'
]);

$model2 = \App\Models\DataModel::create([
    'tenant_id' => $tenant->id,
    'source_id' => $source1->id,
    'name' => 'New Signups',
    'description' => 'Users who signed up in the last 7 days',
    'query' => "SELECT
    id,
    email,
    name,
    signup_source,
    created_at
FROM users
WHERE created_at > NOW() - INTERVAL '7 days'
ORDER BY created_at DESC",
    'query_type' => 'raw_sql',
    'primary_key' => 'id'
]);

exit
```

### 2. Browser Setup for Screenshots

- **Use Chrome or Firefox** for best rendering
- **Zoom Level**: Set to 100% (Cmd/Ctrl + 0)
- **Window Size**: 1440px wide x 900px tall (standard laptop size)
- **Hide bookmarks bar** for cleaner screenshots
- **Use incognito/private mode** to avoid extensions interfering

### 3. macOS Screenshot Commands

```bash
# Full screen
Cmd + Shift + 3

# Selected area
Cmd + Shift + 4

# Window with shadow
Cmd + Shift + 4, then press Space, click window
```

## Screenshots to Capture

### 1. Dashboard (Home Page) ✨ **PRIORITY**
**URL**: `http://localhost:8000/dashboard`

**What to show**:
- Stats cards showing counts (Sources, Destinations, Models, Syncs)
- Quick action buttons
- Clean, modern layout

**Screenshot name**: `01-dashboard.png`

**Key selling points for CEO**:
- "Clean, intuitive dashboard showing key metrics at a glance"
- "Quick actions for common tasks"

---

### 2. Sources List Page ✨ **PRIORITY**
**URL**: `http://localhost:8000/sources`

**What to show**:
- Table with multiple sources
- Status badges (active/inactive)
- Type badges (PostgreSQL)
- Last tested timestamps
- Edit/Delete actions

**Screenshot name**: `02-sources-list.png`

**Key selling points for CEO**:
- "Centralized management of all data warehouse connections"
- "Real-time connection status monitoring"

---

### 3. Create Source Form ✨ **PRIORITY**
**URL**: `http://localhost:8000/sources/create`

**What to show**:
- PostgreSQL connection form
- All credential fields visible
- Test Connection button
- Clean form layout

**Screenshot name**: `03-create-source.png`

**Key selling points for CEO**:
- "Simple, guided setup process for connecting data warehouses"
- "Built-in connection testing before saving"

---

### 4. Destinations List Page ✨ **PRIORITY**
**URL**: `http://localhost:8000/destinations`

**What to show**:
- Table with destinations
- Purple type badges (Webhook)
- Sync counts
- Status indicators

**Screenshot name**: `04-destinations-list.png`

**Key selling points for CEO**:
- "Manage all business tool integrations in one place"
- "Track which syncs are using each destination"

---

### 5. Create Destination Form (Webhook) ✨ **PRIORITY**
**URL**: `http://localhost:8000/destinations/create`

**What to show**:
- Webhook URL field
- Authentication options dropdown expanded
- Batch mode toggle
- Timeout and retry settings

**Screenshot name**: `05-create-destination.png`

**Key selling points for CEO**:
- "Flexible webhook configuration with multiple auth types"
- "Configurable retry logic for reliability"

---

### 6. Data Models List Page ✨ **PRIORITY**
**URL**: `http://localhost:8000/models`

**What to show**:
- Table with models
- Source information
- Query type badges
- Primary key column
- Sync counts

**Screenshot name**: `06-models-list.png`

**Key selling points for CEO**:
- "SQL-based data modeling for ultimate flexibility"
- "See which syncs depend on each model"

---

### 7. Create Data Model Form with SQL Editor ✨ **MUST HAVE**
**URL**: `http://localhost:8000/models/create`

**What to show**:
- Name and description fields filled
- **CodeMirror SQL editor** with sample query (syntax highlighted)
- Preview Results button

**Screenshot name**: `07-create-model-editor.png`

**Key selling points for CEO**:
- "Professional SQL editor with syntax highlighting"
- "Write complex queries with autocomplete and formatting"
- "Enterprise-grade tooling for data teams"

---

### 8. Query Preview Results ✨ **MUST HAVE**
**URL**: `http://localhost:8000/models/create` (after clicking Preview)

**What to show**:
- SQL query in editor
- Detected columns displayed as badges
- Data preview table with sample rows
- Primary key dropdown populated

**Screenshot name**: `08-query-preview.png`

**Key selling points for CEO**:
- "Test queries before saving to ensure accuracy"
- "Automatic column detection and validation"
- "See sample data instantly - no blind deployment"

---

## Additional Screenshots (Optional)

### 9. Empty State - No Sources
**URL**: `http://localhost:8000/sources` (after deleting all sources)
**Screenshot name**: `09-empty-state.png`
**Shows**: Helpful empty state with call-to-action

### 10. Flash Message - Success
**URL**: After creating a source successfully
**Screenshot name**: `10-success-message.png`
**Shows**: Green success banner

### 11. Form Validation Error
**URL**: Submit form with missing fields
**Screenshot name**: `11-validation-error.png`
**Shows**: Red error messages under fields

---

## Post-Processing Tips

### Using macOS Preview
1. Open screenshot in Preview
2. Tools → Adjust Size (if needed to reduce file size)
3. Use Markup toolbar to add annotations:
   - **Red arrows** pointing to key features
   - **Yellow highlights** for important text
   - **Text boxes** with feature descriptions

### Professional Touch
- Add a **watermark** with company logo (bottom right)
- Create a **border** around screenshots (1px gray)
- Maintain **consistent sizing** across all images

---

## Creating a Presentation

### Option 1: Google Slides
1. Create new presentation
2. One screenshot per slide
3. Add title and 2-3 bullet points per slide
4. Use company branding

### Option 2: Keynote (macOS)
1. Create new presentation
2. Import screenshots
3. Add transitions
4. Export as PDF

### Option 3: PDF Document
```bash
# Use ImageMagick to combine screenshots into PDF
convert 01-dashboard.png 02-sources-list.png 03-create-source.png \
        04-destinations-list.png 05-create-destination.png \
        06-models-list.png 07-create-model-editor.png \
        08-query-preview.png \
        -quality 90 reverse-etl-ui-demo.pdf
```

---

## Quick Checklist

Before presenting to CEO:

- [ ] Application running on `http://localhost:8000`
- [ ] Test data created (2+ sources, 2+ destinations, 2+ models)
- [ ] Browser at 100% zoom
- [ ] All 8 priority screenshots captured
- [ ] Screenshots saved with descriptive names
- [ ] Optional: Added annotations/highlights
- [ ] Optional: Created presentation deck
- [ ] Optional: Prepared 2-minute demo walkthrough

---

## Demo Script for CEO (2 minutes)

**Slide 1 - Dashboard**: "This is our control center. We can see all active connections and access key features instantly."

**Slide 2 - Sources**: "We connect to data warehouses like PostgreSQL, Snowflake, and BigQuery. Each connection is tested and monitored."

**Slide 3 - Destinations**: "Data flows to business tools via webhooks. We support Salesforce, HubSpot, and any REST API."

**Slide 4 - Data Models**: "This is where the magic happens. Data teams write SQL queries to define exactly what data to sync."

**Slide 5 - SQL Editor**: "Professional SQL editor with syntax highlighting. No more writing queries in notepad."

**Slide 6 - Query Preview**: "Before syncing anything, teams can preview results and verify data quality. No surprises."

**Closing**: "This is a modern, self-service reverse ETL platform. Data teams have the power and flexibility they need, with the reliability and monitoring ops teams require."

---

## File Naming Convention

Save screenshots as:
```
YYYY-MM-DD-reverse-etl-{page-name}.png

Example:
2026-03-15-reverse-etl-dashboard.png
2026-03-15-reverse-etl-sql-editor.png
```

---

Good luck with your CEO presentation! 🚀
