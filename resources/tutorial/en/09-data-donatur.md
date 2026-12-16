# Donor Data

The **Donor Data** menu stores data about donation givers, both **Individuals** and
**Institutions**, with their outlet location, identity, occupation, and document photos.

> **Who can use it:** users with the `donatur.view` (view), `donatur.create` (add),
> `donatur.update` (edit), and `donatur.manage` (change status) permissions. You only see donors
> in your **work area**.

**How to open:** *Sidebar → Data → Donor Data*

## 1. Viewing and Searching Donors

1. Choose the **Country → Province → City → Outlet** filter (cascading) if needed.
2. Type a keyword in the search box.
3. Click **Search**. Click **Reset Filter** to clear the filters.

Table columns: **Donor Code**, **Name**, **Donor Type**, **City**, **Outlet**, and **Status**.

## 2. Adding a Donor

Click **Add Donor** at the top. The form has five steps. Fields marked **\*** are required. Use
**Next** and **Previous** to move between steps.

### Step 1: Main Data

| Field | Required? | Description |
|---|---|---|
| Donor Type | Yes | Individual or Institution |
| Name | Yes | The donor's or institution's name |
| Address | Yes | The full address |
| Phone | Yes | A reachable phone number |
| Email | No | Email address |

### Step 2: Location Data

Choose **Country → Province → City → Outlet** in order (all required). You can only choose
outlets inside your work area.

### Step 3: Identity Data (optional)

| Field | Description |
|---|---|
| Latitude, Longitude | Coordinates of the donor's home/location |
| Gender | Male or Female |
| Birth Date, Birth Place | For identification and segmentation |
| National ID (NIK) | The population ID number, if needed for verification |
| Tax ID (NPWP) | If needed for tax administration |
| Zakat Payer ID (NPWZ) | Zakat Payer ID (recommended) |
| WIZ Information Source | How the donor learned about the institution |

### Step 4: Occupation Data (optional)

| Field | Description |
|---|---|
| Occupation | Type to search. If it is not in the list yet, choose **Add "..." as a new occupation** |
| Company Name | Place of work |
| Job Title | Position at work |
| Business Field | **Required** if the occupation counts as entrepreneurship |
| Income | Only for relevant services |
| Education | Highest education |

### Step 5: Upload Data, then Save

1. Click **Save**. A message says the Donor data was saved successfully. The **Donor Code** is generated automatically and the initial status is **Active**.
2. After saving, the **Upload** buttons in the **Upload Data** section can be used:
   - **Home/Location Photo**
   - **ID Card Photo**
   - **Family Card Photo**
3. Click **Upload** on each, then choose a file:

   | Photo | Format | Max. size |
   |---|---|---|
   | Home/Location Photo | JPG, PNG, WEBP | 2 MB |
   | ID Card Photo, Family Card Photo | PDF, JPG, PNG | 5 MB |

4. Click **Back to List** when finished.

> Photos and documents **can only be uploaded after the data is saved**. ID Card and Family
> Card photos are confidential and can only be opened through the **Download** button by
> authorized users.

## 3. Viewing Donor Details

Click **Detail** on the donor's row to see all data with the uploaded photos (**View File** /
**Download**).

## 4. Editing a Donor

1. Click **Edit** on the donor's row.
2. Change the data in the steps you need. Photos can be replaced by uploading again.
3. Click **Save**.

You cannot move a donor to an outlet outside your work area.

## 5. Changing a Donor's Status

| Status | Meaning | Button |
|---|---|---|
| **Active** | An active donor (initial status when created) | **Activate** |
| **Inactive** | The donor is no longer active | **Deactivate** |
| **Blocked** | The donor is blocked, for example because of problematic data | **Block** |

Click the matching status button on the donor's row in the table.

## If an Error Message Appears

| Message | Cause | What to do |
|---|---|---|
| Save the Donor data first before uploading photos/documents | Trying to upload before saving | Click **Save** first |
| Failed to upload file | The file format or size is not allowed | Home Photo: JPG/PNG/WEBP max. 2 MB. ID Card/Family Card Photo: PDF/JPG/PNG max. 5 MB |
| Business field is required for an entrepreneur occupation | The chosen occupation counts as entrepreneurship | Choose a **Business Field** |
| An outlet cannot be chosen | The outlet is outside your work area | Contact the administrator if your work area needs to be extended |
