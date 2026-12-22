# Administration: Audit Trail

The **Audit Trail** records the change history of important data: **who** changed it, **what**
changed, and **when**. Use this menu to trace suspicious or accidental data changes.

> **Who can use it:** users with the `audit-log.view` permission, usually administrators and
> management.

**How to open:** *Sidebar → Administration → Audit Trail*

## 1. Reading the Audit Trail Table

| Column | Meaning |
|---|---|
| **Time** | When the change happened |
| **Actor** | The user who made the change |
| **Event** | The kind of event, for example `amil.created` (Amil added) or `donatur.updated` (Donor edited) |
| **Module** | The kind of data that changed |
| **Subject** | The data that changed, for example the Amil's or Donor's name |

Audit Trail records **cannot be changed or deleted** from the application.

## 2. Searching the Change History

1. Fill in the filters you need:
   - **Search actor/subject name or ID**: for example the name of the Donor whose data changed.
   - **Filter event**: for example `donatur.updated`.
   - **From Date** and **To Date**: the time range of the events.
2. Click the search button (magnifying glass icon).

## 3. Viewing Change Details

1. Click **Detail** on the row you want to check.
2. Compare these two columns:
   - **Old Values**: the data before the change.
   - **New Values**: the data after the change.
3. If the change came with a reason (for example when ending an Amil's assignment), it is shown under **Reason**.

Only the fields that **changed** are shown. Certain sensitive data is masked.

## 4. Viewing the Archive

Logs older than the retention period (365 days by default) are moved to the archive every day.

1. In the data source choice above the filters, switch **Active data** to **Archive**.
2. The date filters are cleared; fill in **From Date** and **To Date** to narrow the results.
3. **Export Excel** also reads the archive while **Archive** is selected (the date range is still at most 31 days).

The archive uses the same organization limits and sensitive-data masking as active data.

## Example

> A Donor's address is suddenly different from usual.
>
> 1. Type the Donor's name in the search box, then search.
> 2. Click **Detail** on the latest `donatur.updated` event.
> 3. Look at **Old Values** for the old address, and **Actor** for who changed it.
