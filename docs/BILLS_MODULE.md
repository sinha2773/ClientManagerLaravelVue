# Bills module

Last updated: 2026-12-26

## Where things are

| Concern | File |
| --- | --- |
| Routes | `routes/web.php` (`Route::resource('bills', ...)`, plus `approve`, `payment`, `fetch-student-summary`) |
| Controller | `app/Http/Controllers/BillController.php` |
| Validation (create and update) | `BillController::validateBillData()` |
| Model, renewal logic, bill number | `app/Models/Bill.php` |
| Forms | `resources/js/Pages/Bills/Create.vue`, `Edit.vue` |
| Manual invoice form (create and edit) | `resources/js/Pages/Bills/ManualInvoice.vue` |
| Manual invoice types | `app/Support/InvoiceType.php` |
| Display | `resources/js/Pages/Bills/Show.vue`, `Index.vue` |
| Date helpers | `resources/js/utils/servicePeriod.js` |
| Tests | `tests/Feature/BillCreationTest.php`, `ManualEimsBillTest.php`, `ManualInvoiceTest.php` |

`Create.vue` and `Edit.vue` are separate forms with no shared component, so a form change has to be made in both.

## Adding a field

1. Add a migration in `database/migrations/` that alters `bills`.
2. `Bill.php`: add to `$fillable`, and to `$casts` if it is not a string.
3. `BillController::validateBillData()`: add a rule. Fields without a rule are dropped, because only validated data is saved.
4. `Create.vue`: add the input and the `useForm` default.
5. `Edit.vue`: add the input and the `useForm` value from `props.bill`.
6. `Show.vue` and `Index.vue`: add it if it should be displayed.
7. `BillCreationTest.php`: add a test.
8. Update the field table below.

The `edit` and `show` actions pass the whole `Bill` model, so a new column reaches the pages with no controller change.

## Fields worth knowing

| Field | Type | Notes |
| --- | --- | --- |
| `bill_number` | string | Generated on create as `BILL-YYYYMM-0001` |
| `manual_invoice` | string, nullable, max 255 | Free text. Optional, and not required to be unique. Empty input is stored as `NULL`. |
| `adjust_with_salary` | boolean, default `0` | Checkbox "Adjust with Salary?": `1` = Yes, `0` = No |
| `service_type` | enum | `domain`, `hosting`, `ssl_certificate`, `eims_fee`, `manual_invoice` |
| `invoice_type` | string, nullable | `manual_invoice` only. A key of `InvoiceType::LABELS`. The model appends `invoice_type_label` for display. |
| `is_manual` | boolean, default `0` | On EIMS bills, the amount is typed in and an attachment is required. Always `1` for `manual_invoice`, where the attachment is optional. |
| `manual_attachment_path`, `manual_attachment_name` | string, nullable | The manual invoice file, stored on the private `local` disk under `bill-attachments/` |
| `service_id` | int | Points at the table for `service_type`. For `eims_fee` it is a domain id. `NULL` for `manual_invoice`. |
| `service_started_date`, `service_renewal_date` | date | `NULL` for `eims_fee` and `manual_invoice` |
| `academic_year` | string | Required. Options come from `App\Support\AcademicYear`. |

`manual_invoice` and `adjust_with_salary` are edited on the two forms and shown on `Index.vue`, under Bill Number and Payment Status. They are not on `Show.vue` or the printed invoice, and `adjust_with_salary` has no link to payroll (`PaySalaryController`) yet.

## Index filters

`BillController::index()` filters by `payment_status`, `status`, `service_type`, `academic_year` and `adjust_with_salary` (`1` = Yes, `0` = No, empty = all). `search` matches bill number, description and client name, but not `manual_invoice`.

A new filter needs a query condition, an entry in the `filters` list passed to the page, and a control plus default in `Index.vue`.

## Permissions

Checked in the controller through `User::canManageBills()` and `User::canApproveBills()`.

| Action | Account manager | Approver |
| --- | --- | --- |
| View, create | Yes | Yes |
| Edit a draft | Yes | Yes |
| Edit a non-draft bill | No | Yes, but `client_id`, `service_type` and `service_id` are locked |
| Change started and renewal dates | Only the started date on a service's first bill | Yes, on any bill, including non-draft bills |
| Delete | No | Yes |

## Behaviour to preserve

- **Renewal period:** the first bill for a service takes a manually entered start date, and later bills start at the previous bill's renewal date. Renewal defaults to one year later. An approver's submitted dates override all of this, and the renewal date must still be after the started date. See `normalizeServicePeriod()` and `billingPeriods()`.
- **Renewing a service:** a bill renews its service only once it is both paid and approved, and only once (`Bill::renewService()`, `service_renewed_at`). Editing the renewal date of an already renewed bill updates the service through `syncRenewedService()`.
- **EIMS amount:** the forms calculate `students × monthly fee × months − discount`, floored at 0.
- **Manual EIMS bills:** ticking "Manual bill" hides the students, fee and discount inputs and makes billing months optional. The typed amount is saved, and an attachment (PDF, JPG or PNG, max 5 MB) is required on create, or on edit if none is saved yet.
  - **Cleared fields:** saving as manual clears `total_students`, `eims_monthly`, `discount` and the student summary, so stale numbers never show.
  - **Attachment lifecycle:** a new upload replaces the old file. Unticking Manual, or deleting the bill, deletes the file.
  - **Viewing the file:** files are not public. `GET /bills/{bill}/attachment` (`bills.attachment`) serves them to account managers and approvers.
  - **Edit form upload:** uploading on the edit form sends a POST with `_method: patch`, because files can't be sent with a real PATCH.
  - **Where Manual shows:** the bills list shows a Manual badge, and the bill page shows the attachment link and a single invoice line for the typed amount.
- **Manual invoices:** one-off invoices for things like bulk SMS or ads, with no service and no renewal period.
  - **Opening the form:** the Manual Invoice button on the client page opens `bills.create` with `service_type=manual_invoice`. `create()` and `edit()` then render `Bills/ManualInvoice` instead of the normal forms.
  - **Adding a type:** add a line to `InvoiceType::LABELS`. No migration or frontend change is needed.
  - **No renewal:** `Bill::TYPES_WITHOUT_RENEWAL` keeps `eims_fee` and `manual_invoice` out of all renewal logic.
- **Printed invoice:** every invoice shows "Prepared By" as the creator's name and designation, and "Powered By MSBJbd & SinhaBD" at the bottom center. The designation is read live from the user, so changing it also changes older invoices.
- **Dates in forms:** the model serializes dates as ISO datetimes, which a date input cannot display, so `Edit.vue` passes them through `toDateInput()`.
- **Due date rules:** it must be today or later when creating a bill. Editing allows past dates, so an overdue bill can still be saved.
