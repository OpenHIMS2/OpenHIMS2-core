# Update — 2026-07-22

## Ortho surgery case: confirmation modal for "Mark surgery done"

**File:** `resources/views/clinical/ortho/case.blade.php`

On the orthopedic surgery case (patient details) page, the **Mark surgery done**
action previously submitted its inline form directly, with no confirmation step.

It now opens a confirmation modal (`#surgeryDoneModal`) styled like the existing
delete-case modal — a success-green icon, the case reg-no and patient name, the
operation date picker, and Cancel / Confirm buttons. The form only submits when the
user confirms.

The **Postpone** button already opened its own confirmation modal (`#postponeModal`),
so it was left unchanged.
