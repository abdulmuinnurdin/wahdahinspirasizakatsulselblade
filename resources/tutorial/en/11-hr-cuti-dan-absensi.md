# HR: Leave and Attendance

The **HR** menu is used to manage leave requests and the daily attendance records of Amil.

> **Who can use it:** users with the `leave-type.*` (leave types), `leave.*` (leave requests
> and approvals), and `attendance.*` (attendance) permissions.

> **Note for the current version:** some HR forms still ask for the **ID** (number) of the
> Amil, leave type, or assignment instead of a list of names. You can find the ID in the
> **ID** column of the related menu's table (for example the leave type ID in the **Leave
> Type** table). This guide will be updated when those forms are changed to choice lists.

## 1. Leave Type

**How to open:** *Sidebar → HR → Leave Type*

Reference data for leave types, for example Annual Leave or Sick Leave. This page uses the
usual form + table pattern.

1. Fill in the leave type's **Code** and **Name**, then tick **Active**.
2. Click **Save**.
3. Use **Edit** to change it and **Activate/Deactivate** to set its status.

## 2. Leave Request

**How to open:** *Sidebar → HR → Leave Request*

### Submitting a leave request

1. In the **Add Leave Request** form, fill in:

   | Field | Required? | Description |
   |---|---|---|
   | Amil ID | Yes | The ID of the Amil requesting leave |
   | Leave Type ID | Yes | The leave type ID (see the **Leave Type** table) |
   | Start | Yes | The first day of leave |
   | End | Yes | The last day of leave |
   | Reason | Yes | The reason for the leave |

2. Click **Save**. The request status becomes **Pending**.

### Approving or rejecting leave (supervisors)

1. In the **Leave Request List** table, find a request with the status **Pending**.
2. Click **Approve** to approve it.
3. Or click **Reject**, then fill in the reason for rejecting the request.

| Status | Meaning |
|---|---|
| **Pending** | Not decided yet |
| **Approved** | The leave is approved |
| **Rejected** | The leave is rejected. The reason is shown in the **Rejection Reason** column |

## 3. Attendance

**How to open:** *Sidebar → HR → Attendance*

Attendance is recorded per **assignment** (an Amil's active assignment in a unit). See the
**Assignments at WIZ** tab in the **Amil Data** chapter.

### Check-in and Check-out

1. In the **Check-in / Check-out** section, fill in the **Assignment ID** with an active assignment ID.
   The assignment ID is **not shown yet** in the **Assignments at WIZ** tab. Ask the system
   administrator for it.
2. Click **Check-in** when you start work. The check-in time is recorded automatically.
3. Click **Check-out** when you leave. The check-out time is recorded automatically.

### Recording leave, sick days, or absence

1. Fill in the **Assignment ID**.
2. Choose the **Status**: **Leave**, **Sick**, or **Absent**.
3. Fill in the **Date** and **Note**.
4. Click **Save**.

### Reading the attendance table

The **Date**, **Check-in**, **Check-out**, and **Status** (Present, Leave, Sick, Absent)
columns show the attendance history.

## If an Error Message Appears

| Message | Cause | What to do |
|---|---|---|
| ... is invalid / not found | Wrong Amil, leave type, or assignment ID | Check the ID again in the related menu's table |
| The end date cannot be earlier than the start date | The **End** date is before the **Start** date | Fix the order of the leave dates |
| This leave request has already been processed | Another user already approved/rejected the request | Reload the page to see the latest status |
| This assignment has ended and cannot be used for attendance | The Amil's assignment has been ended | Use an assignment ID that is still active |
