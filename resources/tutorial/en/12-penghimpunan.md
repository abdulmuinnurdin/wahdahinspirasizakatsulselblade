# Fundraising (Penghimpunan)

The **Fundraising** (Penghimpunan) menu records every incoming donation: direct donations from a Donatur
(**Program Transactions**) and collections from **Pundi Sedekah** (charity jars) and **Kotak Amal**
(charity boxes), called **Zisco Transactions**. Every transaction belongs to one unit. Units above it
can also see the transactions of the units below.

> **Key principle:** transactions **cannot be edited or deleted**. Input mistakes are fixed through a
> **Cancellation Request**, and the transaction is then recorded again.

**How to open:** *Sidebar → Fundraising*. It contains:

| Group | Menu | Purpose |
|---|---|---|
| Zisco | Charity Jar, Charity Box, Pickup Schedules | Entrusted jars/boxes and their pickups |
| CRM | Program Donations | Record and view Program Transactions |
| (direct) | Cancellation Requests | Queue of cancellation decisions |
| Finance | Financial Verification | Mark transactions checked by the Treasurer/Finance |

Before you start, make sure the Master Data **Payment Methods** and **Receiving Accounts** are filled in
(see the Master Data chapter).

## 1. Recording a Program Transaction

> **Permission:** `donation-transaction.create`. To pick the Donatur, method and account you also need
> `donatur.view`, `payment-method.view` and `receiving-account.view`.

*Sidebar → Fundraising → CRM → Program Donations → **Record Transaction***

| Field | Required? | Notes |
|---|---|---|
| Owning Unit | Yes | Defaults to your active assignment unit. Required if you have no active assignment |
| Donatur | Yes | Type a name/phone and pick. Not registered yet? Click **Quick add donor** |
| Campaign | No | Active Campaigns of Programs of this unit and units above it. Empty = Unrestricted Fund |
| Fund Type | Yes | See the rules below |
| Amount (Rp) | Yes | Greater than 0 |
| Received Date | Yes | May be in the past, never in the future |
| Payment Method | Yes | Cash, e-wallet/QRIS, or bank transfer |
| Receiving Account | If non-cash | Active account with the same method, owned by this unit or a unit above |
| Hamba Allah | No | Hide the Donatur's name from outside parties (still visible in the admin portal) |
| Notes | No | Extra information |
| Transfer Proof | No | Image or PDF. Uploaded after saving and **cannot be replaced** |

**Fund Type rules:**

- Campaign of a Program with a category: the Fund Type is **locked** to the Program's category.
- Campaign of a Program without a category: choose **Zakat** or **Restricted Infaq**.
- No Campaign: choose **Zakat** or **Unrestricted Infaq**.

Click **Save**, or **Save & record another for this donor** to record the next transaction for the same
Donatur straight away. The transaction number is generated automatically, e.g. `TRX-202612-000001`
(numbered per month). The Program's category is also added to the Donatur.

### Quick add donor

This button opens a short form: **Name**, **Phone**, **Donatur Type**, **Category**, and **Outlet**
(automatic when your unit is an Outlet). The new Donatur is selected right after saving. Address and
other details can be completed later in the Donatur menu. Requires `donatur.create`.

## 2. Transaction List and Summary

*Sidebar → Fundraising → CRM → Program Donations*

Filter by **Received date**, **Unit** (including units below it), **Fund Type**, **Campaign**,
**Payment Method**, **Receiving Account**, **Recorded by**, **Status** and **Verification**. The summary
above the table follows the filters:

- **Successful**: includes transactions with a pending Cancellation Request.
- **Verified**: the part of Successful already checked by Finance.
- **Cancelled**: not counted in the Successful total.

Click **Detail** to see the full transaction, the transfer proof (**Download**), the verification status
and the **Cancellation Request history**.

### Receipt PDF

On the **Detail** page, click **Download Receipt** to download an A5 receipt. The receipt number is the
transaction number. The receipt shows the owning unit, received date, Donatur name, Fund Type,
Campaign, Payment Method (and the destination account for non-cash), the amount with the amount in
words, and the recorder's name as the receiver.

- Anyone who can view the transaction can print it, whether verified or not, including transactions
  with a pending Cancellation Request.
- **Cancelled** transactions cannot be printed, and the button is hidden.
- **Hamba Allah** transactions always print "Hamba Allah", never the Donatur's name.
- The receipt is always in Indonesian, whatever language you choose.
- Every receipt download is recorded in the Audit Trail.

## 3. Cancellation Requests

> **Permission:** the recorder of the transaction or holders of `donation-transaction.cancel-request`
> (request), `donation-transaction.cancel-decide` (decide).

**Requesting:** open the transaction **Detail** → **Request Cancellation** → fill in the **Reason** →
**Send Request**. The status becomes **Cancellation Requested** and deciders are notified.

**Deciding:** *Sidebar → Fundraising → Cancellation Requests* (or from the transaction Detail):

- **Approve**: the status becomes **Cancelled**. The decision note is optional.
- **Reject**: the status returns to **Successful**. The decision note is required.

The requester is notified of the result. You **cannot decide your own request**. Transactions are never
deleted.

## 4. Financial Verification

> **Permission:** `donation-transaction.verify`.

*Sidebar → Fundraising → Finance → Financial Verification*

1. The list shows **Unverified** transactions within your scope.
2. Tick transactions (or **Select all on this page**), then click **Verify selected**.
3. Click once more to confirm.

You can also verify one transaction from its **Detail** page. Verification **cannot be revoked**. You
cannot verify transactions you recorded yourself, and Cancelled transactions cannot be verified.

## 5. Pundi Sedekah and Kotak Amal

> **Permission:** `zisco-container.view`, `zisco-container.create`, `zisco-container.update`,
> `zisco-container.manage`.

- **Pundi Sedekah**: a charity jar left at a Donatur's home.
- **Kotak Amal**: a box at a public place, entrusted to a **non-Individual** Donatur (mosque,
  institution, shop). On screen, a Kotak Amal's Donatur is called the **Location**.

*Sidebar → Fundraising → Zisco → Charity Jar* (or **Charity Box**) → **Add**

| Field | Required? | Notes |
|---|---|---|
| Owning Unit | No | Leave empty to use your active assignment unit |
| Donatur / Location | Yes | A Donatur within your scope. **Quick add donor** is also available |
| Pickup Interval (days) | Yes | Days between pickups, default 30 |
| Regular Collector | No | The Amil who usually collects. Becomes the schedule's collector automatically |
| Placed Date | Yes | Not in the future |
| Location Note | No | E.g. "on the cashier desk" |

The code is generated automatically (`PS-000001` for Pundi, `KA-000001` for Kotak Amal), and the first
pickup schedule is created right away. Afterwards only the interval, Regular Collector and location
note can be changed.

**Change Status:** on the edit page choose **Withdrawn** or **Lost/Damaged** and add a note. These
statuses **cannot return to Active**, and the open schedule is postponed automatically.

**Detail/History:** click **Detail** in the list to see the **Total Collected**, the **Pickup Schedule
history** and the **Zisco Transactions**.

## 6. Pickup Schedule

> **Permission:** `pickup-schedule.view` (view), `pickup-schedule.assign` (assign, change, manual
> schedule), `pickup-schedule.record` (collector records the result), `pickup-schedule.record-on-behalf`
> (admin records on the collector's behalf).

*Sidebar → Fundraising → Zisco → Pickup Schedules*

Every active Pundi/Kotak has **one open schedule**. Schedules past their date are marked **Overdue**.

- **Assign:** tick schedules without a collector → choose a **Pickup Collector** → **Assign Collector**.
  The collector is notified.
- **Edit:** **Change Collector** or **Change Date** for a single schedule.
- **Manual Schedule:** for an active Pundi/Kotak without an open schedule.
- **Morning summary:** every morning (default 06:00 WITA) collectors receive a notification with the
  number of today's and overdue schedules.

### Recording a pickup result

Click **Record Result** on an open schedule and choose the **Outcome**:

- **Completed**: fill in the **Amount (Rp)** and **Pickup date**. A **Zisco Transaction** (Cash,
  Unrestricted Infaq) and the next schedule are created. Enter **0** when the jar/box is empty: the
  schedule is still Completed, without a transaction.
- **Postponed**: fill in the **Reason** and **New schedule date**. A new schedule is created with the
  same collector.

### Recording a correction

If a collected amount was wrong: request cancellation of the wrong transaction (section 3). Once
approved, open the Pundi/Kotak **Detail** → in the schedule history click **Record correction** → fill in
the **Correct amount** and **Reason**. The correction is recorded as a replacement transaction on the
same schedule.

## 7. Donation History on the Donatur Detail

On *Sidebar → Data → Donatur → Detail*, the **Donations** tab shows all Program Transactions and Pundi
Sedekah transactions of that Donatur, with filters and a summary (requires `donation-transaction.view`).
The **Charity Jars & Charity Boxes** tab lists the jars/boxes entrusted to them (requires `zisco-container.view`).
Kotak Amal transactions are not counted as the location owner's personal donations; see the Kotak Amal
history instead.

## 8. Export Excel

The **Export Excel** button is on **Program Donations**, **Charity Jars**, **Charity Boxes**, **Pickup
Schedule**, the transaction history on the Jar/Box detail, and the **Donations** tab on the Donatur detail.

1. Set the filters, then click **Search** so the table shows the data you want.
2. Click **Export Excel**. The `.xlsx` file holds every row that matches the filters, not only the
   table page on screen.

- Requires the `donation-transaction.export` permission (given to Admin and Keuangan) and permission
  to view that list. Without it the button is hidden.
- The file follows the units you may view, the same as the table.
- Amount columns are numbers, so you can sum them in Excel straight away.
- Exports are limited to a few per minute for each user.
- Every export is recorded in the Audit Trail with the row count and the names of the filters used.

## If an Error Appears

| Message | Cause and solution |
|---|---|
| Choose the owning unit... | You have no active assignment. Pick an **Owning Unit** |
| Campaign is not active or does not belong to a Program of this unit... | Pick a Campaign of a Program of your unit or a unit above |
| Invalid Fund Type... | Follow the Fund Type rules in section 1 |
| Choose an active receiving account... | Non-cash methods need an account valid for this unit |
| Transfer proof is already attached... | Proof can only be uploaded once |
| Kotak Amal can only be entrusted to a non-Individual Donatur | Pick an Institution/Mosque/Shop Donatur |
| You cannot verify a transaction you recorded | Ask another authorised user to verify it |
| A receipt cannot be printed for a cancelled transaction | Receipts are only for transactions that are not Cancelled. Record the correct transaction again if needed |
| Too many export requests. Try again in a minute. | Wait a minute, then click **Export Excel** again |
