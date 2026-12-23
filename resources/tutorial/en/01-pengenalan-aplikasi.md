# Introduction to the Application

The **WIZ Sulsel** portal is an internal application for managing zakat institution data: Amil
(staff), Donors, Mustahik (beneficiaries), Programs and fund disbursements, the organization
structure, and HR (leave and attendance).

This chapter explains the screen layout and the way of working that is **the same in almost every
menu**. Read it first so the following chapters are easier to follow.

## 1. Screen Layout

| Part | Location | Function |
|---|---|---|
| **Sidebar** (side menu) | Left | The application menu. Click a group name (e.g. **Master Data**) to open its submenu |
| **Your photo & name** | Top of the sidebar | Click to open the **Profile** page |
| **Navbar** (top bar) | Top | Full screen, tutorial, language, account menu, and logout buttons |
| **Page title** | Below the navbar | The name of the open menu with a short description |
| **Work area** | Center | Forms and data tables |

Navbar icons, from left to right:

- **Full screen**: expands the application to fill the screen. Click again to go back.
- **Tutorial** (book icon): opens this guide in a new tab.
- **Flag**: changes the display language (Bahasa Indonesia / English).
- **Person icon**: opens the **Profile** and **Logout** menu.
- **Power icon**: logs you out of the application.

## 2. Sidebar Menu Order

The menus you see depend on your role's permissions. If a menu is missing, ask an admin to add the permission.

| Menu | Contents | Chapter |
|---|---|---|
| **Dashboard** | The first page after login | Dashboard and Profile |
| **Access** | User, Role, User Access | Access: Users, Roles, and User Access |
| **Master Data** | Reference data: regions, outlets, organization units, positions, etc. | Master Data |
| **Program** | Annual Goals, Program List, Campaigns, Disbursements & Approval, program reference data | Program |
| **Administration** | Audit Trail (data change history) | Administration: Audit Trail |
| **Data** | Amil, Donor Data, Mustahik | Amil Data, Donor Data, Mustahik Data |
| **HR** | Leave Request, Leave Type, Attendance | HR: Leave and Attendance |

> **The menu is visible but data does not appear or a button fails?** All users see the same
> menu, but its contents and actions are limited by your **access rights**. If you get a
> loading failure or a "not allowed" message, contact the administrator to request access.

## 3. Page Pattern: Form + Table

Most menus (Master Data, Access, Program, HR) use the same pattern:

- **Left: the "Add ..." form** for entering new data.
- **Right: the "... List" table** with saved data and a search box.

### Adding data

1. Fill in the fields of the **Add ...** form. Required fields must be filled in.
2. Click **Save**.
3. A green notification appears in the corner of the screen, for example *"Country saved successfully."*, and the data goes straight into the table.

### Editing data

1. In the table, click the **Edit** button on the row you want to change.
2. The data is loaded into the form on the left and the form title changes to **Edit ...**.
3. Change the values, then click **Update**.
4. To cancel, click **Cancel Edit**. The form returns to add mode.

### Activating and deactivating data

Reference data (Master Data) is **not deleted**. It is deactivated instead, so the history of old
data stays intact.

- Click **Deactivate** to hide the data from the choices in other forms.
- Click **Activate** to use it again.

### Searching data

Type a keyword in the search box above the table. The table filters automatically when you stop
typing. If there is a lot of data, use the page number buttons below the table.

## 4. Cascading Region Filter

The Amil, Donor, and Mustahik menus have a **Country → Province → City → Outlet** filter. The
filter is cascading:

1. Choose a **Country** first. The **Province** choice can only be clicked after a country is chosen.
2. Choose a **Province**, then a **City**, then an **Outlet** (you can stop at any level).
3. Enter a keyword if needed, then click **Search**.
4. Click **Reset Filter** to clear all filters.

The same cascading pattern is also used in address forms (for example *"-- select country
first --"*).

## 5. Work Area (Scope Access)

Every user has a **work area** that matches their duties, for example one outlet, one city, or
one province. The administrator sets it in the **Access → User Access** menu.

- You only see Donors, Mustahik, and other data that are **inside your work area**.
- You **cannot** move data to an outlet outside your work area.

## 6. Notifications

| Color | Meaning |
|---|---|
| Green | Success, for example the data was saved |
| Red | Failed. Read the message. Usually a required field is empty or a format is wrong |

## 7. Terms

| Term | Meaning |
|---|---|
| **Amil** | Zakat staff/officer registered with the institution |
| **Donor** | A giver of donations (muzakki/munfiq), either an **Individual** or an **Institution** |
| **Mustahik** | A zakat beneficiary |
| **Asnaf** | The 8 groups entitled to receive zakat |
| **Outlet** | The smallest service office, located under a city |
| **Organization Unit** | The institution structure: Headquarters → Country → Province → City → Outlet |
| **Assignment** | An Amil's assignment/position in an organization unit |
| **Membership** | An Amil's active membership status in the institution |
| **Disbursement Request** | A request to disburse funds for an activity (SPP) |
| **NPWZ** | Zakat Payer ID |
| **Role** | A set of access rights (permissions), for example "Outlet Admin" |
| **Scope Access** | The work area a user is allowed to access |
