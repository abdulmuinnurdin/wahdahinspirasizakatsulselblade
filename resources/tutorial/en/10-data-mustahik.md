# Mustahik Data

The **Mustahik** menu stores data on zakat beneficiary candidates/recipients: address,
identity, family situation, and occupation and economic situation. This data is the basis for
assessing a recipient's eligibility.

> **Who can use it:** users with the `mustahik.view` (view), `mustahik.create` (add),
> `mustahik.update` (edit), and `mustahik.manage` (change status) permissions. You only see
> mustahik in your **work area**.

**How to open:** *Sidebar → Data → Mustahik*

## 1. Viewing and Searching Mustahik

1. Choose the **Country → Province → City → Outlet** filter (cascading) if needed.
2. Type a keyword in the search box.
3. Click **Search**. Click **Reset Filter** to clear the filters.

Table columns: **Mustahik Code**, **Name**, **City**, **Outlet**, and **Status**.

## 2. Adding a Mustahik

Click **Add Mustahik** at the top. The form has six steps. Fields marked **\*** are required.
Use **Next** and **Previous** to move between steps.

### Step 1: Main Data

| Field | Required? | Description |
|---|---|---|
| Name | Yes | The mustahik's full name |
| Phone | Yes | A reachable phone number |
| Domicile Status | Yes | **Permanent**, **Temporary**, or **Displaced** |

### Step 2: Address & Location

| Field | Required? | Description |
|---|---|---|
| ID Card Address | Yes | The address on the ID card |
| Domicile Address | Yes | The current home address |
| Country → Province → City → Outlet | Yes | Choose in order. Only outlets in your work area |
| District, Village | Yes | Typed manually |
| Hamlet, RT (Neighborhood Unit), RW (Community Unit), Postal Code | No | Fill in if available |
| Latitude, Longitude | No | Coordinates of the mustahik's home/location |

### Step 3: Identity (optional)

Gender, Religion, Birth Place, Birth Date, **National ID Number**, **Family Card Number**,
**Marital Status** (Single, Married, Divorced, Widowed), and **Residency Status**
(Citizen/Foreigner).

### Step 4: Family (optional)

| Field | Description |
|---|---|
| Head of Family Name | The name of the head of the family |
| Relationship to Head of Family | Self, Husband, Wife, Child, Parent, Other |
| Family Member Count, Dependent Count | Number of people in the family and number of dependents |
| Children Count, Schooling Children Count, Dropout Children Count | The children's education situation |
| Elderly Count, Disabled Member Count, Unemployed Member Count | The family members' situation |
| Orphan Status | Orphan (father), Orphan (mother), Orphan (both), or Not an orphan |

### Step 5: Occupation & Economy (optional)

| Group | Fields |
|---|---|
| Occupation | Occupation (type to search, or choose **Add "..." as a new occupation**), Business Field (**required** if the occupation counts as entrepreneurship), Secondary Occupation, Employment Status (Permanent, Contract, Daily, Unemployed), Workplace Name |
| Income | Primary Income, Additional Income, Spouse Income, Other Family Member Income. **Total Family Income** is calculated automatically |
| Expenses | Food, Education, Health, Housing, Transportation |
| Debts & Assets | Debt/Installment Amount, Debt Source, Productive Assets, Non-productive Assets |

> The more complete steps 4 and 5 are, the easier it is for the team to assess the mustahik's
> eligibility.

### Step 6: Uploads, then Save

1. Click **Save**. A message says the Mustahik data was saved. The **Mustahik Code** is generated automatically and the initial status is **Active**.
2. After saving, the **Upload** buttons can be used for **Profile Photo**, **Home/Location Photo**, **ID Card Photo**, and **Family Card Photo**.
3. Choose a **PDF, JPG, or PNG** file, at most **5 MB**. The message *"File uploaded successfully."* appears.
4. Click **Detail** to see the result, or **Back to List**.

> All mustahik photos are confidential and can only be opened through the **Download** or
> **View File** button by authorized users.

## 3. Viewing Mustahik Details

Click **Detail** on the mustahik's row to see all data on one page, including uploaded photos
(click the file icon to view, **Download** to save). If coordinates are filled in, click
**Open in Map** to see the location.

## 4. Editing a Mustahik

1. Click **Edit** on the mustahik's row (or the **Edit** button on the Detail page).
2. All data is shown on one page. Change the fields you need. Photos can be replaced by uploading again.
3. Click **Update**. Click **Cancel Edit** if you change your mind.

You cannot open, edit, or move a mustahik to an outlet outside your work area.

## 5. Changing a Mustahik's Status

- Click **Deactivate** if the mustahik is no longer a beneficiary.
- Click **Activate** to activate them again.

## If an Error Message Appears

| Message | Cause | What to do |
|---|---|---|
| Save the Mustahik data first before uploading photos/documents | The upload button was used before saving | Click **Save** in the last step first |
| Failed to upload file | The file format or size is not allowed | Use PDF/JPG/PNG at most 5 MB |
| The ... field is required | A required field (**\***) is empty | The form moves to the step with the problem automatically; complete the marked fields |
| An outlet cannot be chosen | The outlet is outside your work area | Contact the administrator |
