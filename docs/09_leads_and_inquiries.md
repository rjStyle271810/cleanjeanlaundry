# 09 — Customer Inquiries & Leads Management

## Brief Description
Manages all frontend form submissions (Pickup Request, Schedule a Service, Newsletter, General Contact Form) with form-grouped overview, status workflow, structured lead detail view, soft-delete trash, and CSV/XLSX export.

## Key Files
- `app/Http/Controllers/Admin/InquiryController.php` & `app/Models/Inquiry.php`
- `app/Support/LeadWorkbook.php` & `app/Support/FormMailer.php`
- `resources/views/admin/inquiries/index.blade.php` & `show.blade.php`

## Design & Functionality Details
1. **Forms Overview & Lead Filtering (`index.blade.php` & `InquiryController::index()`):**
   - Default view (`$showFormsList = true`) lists all lead forms (`CleanJeanController::FORMS` + `General Contact Form`) with Total Leads, New/Unread count, Last Submission, Screen Options, and `Mark All as Read` (`new` -> `in_progress`).
   - Selecting a form or `View All Leads` shows the lead table with status tabs (`All`, `New`, `In Progress`, `Contacted`, `Closed`, `Trash`), search (`name`, `email`, `phone`, `message`), per-page pagination (default 15), and bulk actions (`trash`, `restore`, `force_delete`).
2. **Download Leads (CSV & Excel `.xlsx`):**
   - Top `#leadExportForm` bar provides form filter chips (`Select all` + per-form checkboxes) and two export buttons (`Download CSV` with UTF-8 BOM & formula-injection escaping, or `Download Excel` via `LeadWorkbook::download()` using `XMLWriter` + `ZipArchive` streaming `clean-jean-leads.xlsx`).
3. **Structured Lead Details (`show.blade.php`):**
   - Parses `Key: Value` lines from `inquiry->message` into `.inq-detail-tile` cards (filtering redundant name/email/phone keys) and renders customer notes in `.inq-message-box`, alongside `.inq-avatar` initials, status selector (`new`, `in_progress`, `contacted`, `closed`), and `admin_notes`.
