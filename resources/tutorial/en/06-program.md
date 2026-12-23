# Program

The **Program** menu is used to plan activities and request fund disbursements. Its data is
layered:

**Annual Goals → Program → Campaign (Activity) → Disbursement Request (SPP)**

> **Who can use it:** users with program permissions, for example `annual-goal.*`,
> `program.*`, `program-campaign.*`, and `program-disbursement.*` (`.create` to submit,
> `.approve` to approve, `.disburse` to mark a disbursement).

Recommended order of work:

1. Complete the program reference data (section 6).
2. Create the **Annual Goals**.
3. Create a **Program** under the Annual Goals.
4. Create a **Campaign** under the Program.
5. Submit a **Disbursement Request** for the Campaign, then follow the approval process.

## 1. Annual Goals

**How to open:** *Sidebar → Program → Annual Goals*

Annual Goals are the institution's targets for one year and the parent of every Program.

1. At the top, choose the **Year** to show the Annual Goals for that year.
2. In the **Add Annual Goals** form, fill in:

   | Field | Required? | Description |
   |---|---|---|
   | Year | Yes | The target year, for example 2027 |
   | Name | Yes | The goal name |
   | Target Amount | No | Target amount in rupiah |
   | Description | No | A short description |
   | Status | Yes | **Draft** (being prepared), **Active** (running), **Closed** (finished) |

3. Click **Save**.

To change it, click **Edit** in the table, change the values, then **Update**.

## 2. Program List

**How to open:** *Sidebar → Program → Program List*

1. In the **Add Program** form, fill in:

   | Field | Required? | Description |
   |---|---|---|
   | Annual Goals | Yes | The parent annual goal of this program |
   | Program Cluster | Yes | The broad program group |
   | Program Field | Yes | The program field |
   | Donor Category | Yes | One category. Donors who transact in this program automatically get this category |
   | Organization Unit | Yes | The unit running the program |
   | Name | Yes | The program name |
   | Target Amount | No | Target amount |
   | Description | No | A short description |
   | Status | Yes | Draft, Active, or Closed |

2. Click **Save**. The program **Code** is generated automatically by the application.

Use the search box to search by name or code.

## 3. Campaigns

**How to open:** *Sidebar → Program → Campaigns*

A campaign is an actual activity under a Program, for example "Ramadan Food Package Distribution".

1. In the **Add Campaign** form, choose the **Program**, then fill in **Name**.
2. Fill in **Start Date**, **End Date**, **Target Amount**, and **Description** if any.
3. Choose the **Status**: **Planned**, **Ongoing**, **Completed**, or **Cancelled**.
4. Click **Save**.

Above the table, choose **Filter by Program** to show the campaigns of one program only, or
type a campaign name in the search box.

## 4. Disbursements & Approval

**How to open:** *Sidebar → Program → Disbursements & Approval*

A **Disbursement Request (SPP)** is a request for funds for an activity. It is approved in
**tiers**, from the submitting unit up to the unit above it, until the top unit.

### Submitting a request

> You must be registered in an organization unit (through an access scope) to submit a
> request. Otherwise the message *"You are not registered in any organization unit..."* appears.

1. In the **Add Disbursement Request** form, fill in:

   | Field | Required? | Description |
   |---|---|---|
   | Activity | Yes | The campaign being funded |
   | Submitting Unit | Yes | Filled automatically from your unit. If you are registered in more than one unit, choose one |
   | Activity Date | Yes | The date of the activity |
   | Asnaf Category | Yes | The recipient group |
   | Number of Mustahik | Yes | The number of mustahik recipients |
   | Number of Beneficiaries | Yes | The number of people who benefit |
   | Requested Amount | Yes | The amount requested |
   | Fund Source | Yes | Where the funds come from |
   | Distribution Type | Yes | The form of distribution |
   | Notes | No | Additional notes |

2. Click **Save**. The request code is generated automatically and the status becomes **Submitted**.

A request **can only be edited while its status is still Submitted**, that is, before any
approver has made a decision.

### Viewing requests

The request table has several tabs:

| Tab | Contents |
|---|---|
| **Awaiting Me** | Requests waiting for your decision as an approver |
| **Submitted** | Requests in the approval process |
| **Approved** | Requests approved at every stage, waiting to be disbursed |
| **Rejected** | Rejected requests |
| **Disbursed** | Requests whose funds have been disbursed |
| **All** | All requests |

Click **Detail** to see the request contents and the **Approval History** (stage, unit,
approver, decision, notes, and time).

### How tiered approval works

- Stage 1 is the submitting unit, the next stage is its parent unit, and so on up to the top unit.
- The approvers at each stage are users with the `program-disbursement.approve` permission who are registered **exactly in that stage's unit**.
- **All** approvers at a stage must approve before the request moves to the next stage.
- **A single rejection immediately rejects the request** (final).
- The submitter does not take part in approving their own request.
- A stage without approvers is skipped automatically.

### Approving or rejecting a request (approvers)

1. Open the **Awaiting Me** tab.
2. Click **Detail** to check the request.
3. Click **Approve** or **Reject**.
4. Fill in the **Decision Note**. The note is **required** when rejecting.
5. Confirm. The message *"Request approved."* or *"Request rejected."* appears.

### Marking a request as disbursed

This is done by a user with the `program-disbursement.disburse` permission (for example the
finance team) after the funds have actually been handed over.

1. Open the **Approved** tab.
2. Click **Mark as Disbursed** on the request.
3. Fill in the **Disbursement Date**, then click **Mark as Disbursed**.
4. The status changes to **Disbursed**.

## 5. Request Statuses

| Status | Meaning |
|---|---|
| **Submitted** | Just submitted, no decision yet. Can still be edited |
| **In Review** | An approver has decided, the process is still running |
| **Approved** | Every stage approved |
| **Rejected** | An approver rejected it |
| **Disbursed** | The funds have been disbursed |

## 6. Program Reference Data

The following submenus use the usual form + table pattern (**Name** and **Active** fields),
just like Master Data:

| Submenu | Contents | Used in |
|---|---|---|
| **Program Cluster** | Broad program groups | Program form |
| **Program Field** | Program fields | Program form |
| **Asnaf Category** | The 8 groups of zakat recipients | Disbursement Request form |
| **Fund Source** | Where distributed funds come from | Disbursement Request form |
| **Distribution Type** | Forms of distribution | Disbursement Request form |

## 7. Program Dashboard

**How to open:** *Sidebar → Program → Program Dashboard*

This page summarises how funds are used per Program and Campaign. It is read-only.

> **Who can use it:** users with both the `program.view` **and** `program-disbursement.view`
> permissions. Figures only cover Programs within your access scope.

1. Choose a **Year**, **Program Cluster**, **Program Field** or **Organization Unit**. The figures
   update immediately. Choosing a unit includes all units below it.
2. Read the summary at the top:

   | Figure | Meaning |
   |---|---|
   | **Total Donations Received** | Donations received for campaigns under the Program |
   | **Total Funds Submitted** | Sum of all disbursement requests, including rejected ones |
   | **Total Funds Approved** | Sum of requests with status Approved or Disbursed |
   | **Total Funds Disbursed** | Sum of requests with status Disbursed |
   | **% Distributed** | Funds disbursed compared to donations received |
   | **% of Annual Goal** | Funds disbursed compared to the Annual Goal target amount for the selected year |

3. In the **Breakdown per Program** table, click the **+** in front of a Program name to see the
   breakdown per campaign.

> The Donation Transaction module is not available yet. Until then, **Total Donations Received** is 0
> and **% Distributed** is shown as "–".

## If an Error Message Appears

| Message | Cause | What to do |
|---|---|---|
| You are not registered in any organization unit | You have no access scope in an organization unit | Ask the administrator to add a scope in **User Access** |
| A rejection reason is required | Rejecting a request without a note | Fill in the **Decision Note** |
| The Approve/Reject buttons do not appear | It is not your stage's turn, or you are not registered in that stage's unit | Check the **Approval History** to see the active stage |
| Action failed | Another user already decided on the request or its status changed | Reload the page, then check the latest status |
