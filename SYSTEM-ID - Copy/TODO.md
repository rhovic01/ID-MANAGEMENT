# TODO – School ID Management System Enhancement (UI/UX + Workflow)

## Step 1 — Repo understanding (completed)
- Reviewed existing Admin/Super Admin/Cashier pages and shared UI helpers.

## Step 2 — Audit workflow transitions (pending)
- Inspect `admin/view_request.php` and any related request-status update logic.
- Inspect ID template/designer/printing flow (`admin/id-template.php`, `admin/template_designer.php`, `admin/print_id.php`).

## Step 3 — UI/UX upgrades (pending)
- Update `assets/css/style.css` for table density/badges/buttons/filters where needed.
- Update Admin dashboard layout/components.
- Update Super Admin dashboard + tables/modals.
- Update Cashier dashboard + payment history UI.

## Step 4 — Queue/Batch workflow improvements (in progress)
- Improve `admin/queue.php` UI and batch creation UX.
- Ensure queue/batch creation is safer (only batch still-Approved requests).

## Step 5 — Safety checks
- Run quick PHP syntax check.
- Manually test each role flow.

