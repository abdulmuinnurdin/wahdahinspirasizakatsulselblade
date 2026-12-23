# Amil Data

The **Amil** menu holds the complete profile of zakat staff/officers: account data, personal
data, addresses, family, education, certifications, documents, and assignments in the
institution.

> **Who can use it:** users with the `amil.view` (view), `amil.create` (add), `amil.update`
> (edit) permissions, and `membership.*` / `assignment.*` to manage memberships and assignments.

**How to open:** *Sidebar → Data → Amil*

## 1. Viewing and Searching Amil

1. Use the **Country → Province → City → Outlet** filter (cascading) to filter by region.
2. Type a name or code in the **Search Amil name or code...** box.
3. Click **Search**. Click **Reset Filter** to clear the filters.

The **Status** column shows **Active** if the Amil has a membership that is still running.

Buttons on each row:

- **Detail**: view the complete profile (read only).
- **Edit**: change the Amil's data.
- **End Membership**: end the Amil's membership (see section 4).

## 2. Adding an Amil

Click **Add Amil** above the table. The form has three steps.

### Step 1: Account

| Field | Required? | Description |
|---|---|---|
| Code | Yes | The Amil's unique code |
| Full Name | Yes | Name as on the ID |
| Email | Yes | Used to log in. Must not be the same as another user's |
| Password | Yes | At least 8 characters |
| Confirm Password | Yes | Repeat the same password |

Click **Next**.

### Step 2: Profile

Fill in **Phone**, **Place of Birth**, **Date of Birth**, and **Start Date** (joining date).
Every field in this step may be left empty. Click **Next**.

### Step 3: Role & Scope

This step is **optional** and can be completed later through **Access → User Access**.

1. Choose a **Role**, for example Outlet Admin.
2. Choose the **Access Level** and **Organization Unit** as the Amil's work area.
3. Click **Save**.

The Amil's login account is created immediately. Tell the Amil their email and initial password.

## 3. Editing Amil Data

Click **Edit** on the Amil's row. The top of the page shows a summary: name, email, role,
access scope, assignments, and active date. The complete data is split into several tabs:

### Profile tab

1. Change **Code**, **Full Name**, **Phone**, **Place of Birth**, **Date of Birth**, or **Start Date**.
2. Click **Save**.

**Resetting an Amil's password** (for example when the Amil forgot it):

1. In the **Reset Password** section, fill in **New Password** and **Confirm Password** (at least 8 characters).
2. Click **Reset Password**, then confirm.
3. The Amil must log in again with the new password.

### Addresses tab

1. Fill in **Address Type**, **Address**, and **Postal Code**.
2. Tick **Primary** if this is the main address.
3. Click **Add**.

### Family tab

Add family members with their **Relationship**: Wife, Child, Parent, or Sibling.

### Education tab

Add education history: **Education Level**, **Institution**, and **Graduation Year**.

### Certification & Training tab

- **Certification**: Certification Name, Issuer, Certificate Number, Issued At, Expires At.
- **Training**: Training Name, Organizer, Start Date, End Date.

If an **Expires At** date is filled in, the application sends a reminder email before that date.

### Documents tab

1. Choose the **Document Type**.
2. Click **Upload Document**, then choose a **PDF, JPG, or PNG** file, at most **5 MB**.
3. For photo documents, click **Set as Avatar** to use it as the Amil's profile photo.

### Assignments at WIZ tab

An assignment is the Amil's duty/position in an organization unit.

> The Amil must have an **active membership** before receiving an assignment.

**Adding an assignment:**

1. Click **Add Assignment**.
2. Choose the **Organization Unit** and **Position**, then fill in the **Starts** date.
3. Save.

**Managing assignments:**

- **Set as Primary**: marks this assignment as the Amil's primary assignment.
- **End**: ends the assignment. Fill in the **Reason** (required), then click **Confirm**.

## 4. Membership

Membership marks when an Amil becomes active in the institution. Its buttons are in the summary
at the top of the Edit page.

- **Create Membership**: activates the Amil's membership.
- **End Membership**: ends the membership.

> **Warning:** when a membership is ended, **all of the Amil's assignments, employment, and
> access rights (roles & scopes)** are ended or revoked automatically, so the Amil can no longer
> access data. Make sure before confirming.

## 5. Viewing Amil Details

Click **Detail** on the Amil's row to see all data (profile, addresses, family, education,
certification & training, assignments, documents) on one read-only page. Click **Edit** on
this page to switch to edit mode.

## If an Error Message Appears

| Message | Cause | What to do |
|---|---|---|
| The email has already been taken | The email is used by another user | Use another email |
| The password field must be at least 8 characters | The password is too short | Use at least 8 characters |
| The password field confirmation does not match | Password and confirmation are different | Retype both |
| Amil must have an active membership before adding an assignment | No membership yet, or it has ended | Click **Create Membership** first |
| The reason field is required | Ending an assignment without a reason | Fill in the **Reason** field |
