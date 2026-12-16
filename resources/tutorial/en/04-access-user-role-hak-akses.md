# Access: Users, Roles, and User Access

The administrator uses the **Access** menu to set **who** can log in, **what** they may do, and
**in which area**.

> **Who can use it:** administrators (usually the **super-admin** role).

Recommended order when setting up a new user:

1. **Role**: create a role and choose its permissions (only once at the start).
2. **User**: create the login account.
3. **User Access**: give that user a role and a work area (scope).

> For Amil, the login account can be created directly from the **Data → Amil → Add Amil** menu.
> See the **Amil Data** chapter.

## 1. Role

**How to open:** *Sidebar → Access → Role*

A role is a set of permissions. For example, an "Outlet Admin" role may view and add Donors, but
may not change Master Data.

### Creating a role

1. Fill in **Role Name** in the **Add Role** form.
2. Click **Save**.

### Setting a role's permissions

1. In the **Role List** table, click **Edit Permissions** on the role you want.
2. A list of permissions grouped by module appears. Click the arrow to open a group.
3. Tick the permissions this role may have. Example permission names:
   - `donatur.view`: view donor data
   - `donatur.create`: add donors
   - `donatur.update`: edit donors
   - `donatur.manage`: full management (including status changes)
   - `program-disbursement.approve`: approve disbursement requests
4. Click **Save**. The message *"Permissions saved successfully."* appears.

The **Permission Count** column in the table shows how many permissions the role has.

### Renaming or deleting a role

- Click **Edit** to rename the role, then **Update**.
- Click **Delete** to delete the role, then confirm **Confirm Delete?**. Users with this role lose its access rights.

## 2. User

**How to open:** *Sidebar → Access → User*

### Creating a user

1. Fill in **Name**, **Email**, and **Password** in the **Add User** form.
2. Click **Save**.
3. Tell the user their email and initial password, then ask them to change the password on the Profile page.

The application does not offer self-registration, so all accounts are created here (or from the
Amil menu).

### Editing a user

1. Click **Edit** on the user's row.
2. Change Name or Email. Leave the **Password** field empty if you do not want to change the password.
3. Click **Update**.

### Deleting a user

Click **Delete**, then confirm **Confirm Delete?**. The user can no longer log in.

The **Role** column in the table shows the roles the user already has.

## 3. User Access

**How to open:** *Sidebar → Access → User Access*

On this page you give a user **roles** and **access scopes** (work areas).

### Choosing a user

1. Type a name or email in the **Search this page** box.
2. Click the user. Each user is marked with their role and scope labels, or **No role yet** / **No scope yet**.

### Assigning or revoking a role

1. In the **Role** section, choose a role from the **-- select role --** list.
2. Click **Assign**. The message *"Role assigned successfully."* appears.
3. To revoke, click **Revoke** next to the role you want to remove.

### Adding an access scope (work area)

1. In the **Scope Access** section, choose the **Access Level**:

   | Access Level | Meaning |
   |---|---|
   | **All Organization** | May access all of the institution's data |
   | **Country** | One country and all regions under it |
   | **Province** | One province and all cities and outlets under it |
   | **Local (City/Outlet)** | One city or one outlet only |

2. If the level is not **All Organization**, choose the **Organization Unit**.
3. Fill in the **Starts** and **Ends** dates if this access is only temporary. Leave them empty if it has no end.
4. Click **Save**. The message *"Access scope added successfully."* appears.

Existing scopes are shown in the table. You can **Deactivate**, **Activate**, or **Delete** them.

> **Important:** a user who has a role but **no scope yet** will not see region-based data
> (Donors, Mustahik, etc.). Make sure every user has a role **and** a scope.

## If an Error Message Appears

| Message | Cause | What to do |
|---|---|---|
| The email has already been taken | The email is already registered to another user | Use another email, or look for the existing user in the table |
| Failed to assign role | The user already has the role or the connection dropped | Reload the page, then check the user's role list |
| Failed to add access scope | No Organization Unit chosen, or the Ends date is before the Starts date | Complete the choices and check the dates |
