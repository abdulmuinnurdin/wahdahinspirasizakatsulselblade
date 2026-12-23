# Master Data

**Master Data** holds reference data used as choices in other menus, for example the list of
provinces in the Donor form or the list of positions in the Amil form. Fill in Master Data
**before** you start entering operational data.

> **Who can use it:** administrators, or users with the matching permission, for example
> `country.create` to add a Country.

Every submenu uses the **form on the left, table on the right** pattern explained in the
**Introduction to the Application** chapter: fill in the form, then **Save**; click **Edit**,
then **Update** to change data; **Activate/Deactivate** to set the status. Master Data is not
deleted, only deactivated.

## 1. Submenu List

**How to open:** *Sidebar → Master Data → (submenu name)*

| Submenu | Form fields | Used in |
|---|---|---|
| **Country** | Code, Name, Active | Province, Donor/Mustahik addresses |
| **Province** | Country, Code, Name, Active | City, addresses |
| **City** | Country → Province, Code, Name, Active | Outlet, addresses |
| **Outlet** | Country → Province → City, Code, Name, Active | Donor/Mustahik outlet |
| **Organization Unit** | Unit Type, Name, Code, Parent, Active, Logo | Institution structure, access scopes, Program, Disbursement Request |
| **Position** | Code, Name, Active, Eligible Unit Levels | Amil assignments |
| **Employment Type** | Code, Name, Active | Amil employment |
| **Education Level** | Code, Name, Sort Order, Active | Amil education, Donor |
| **Document Type** | Code, Name, Active | Amil documents |
| **Donor Type** | Name, Active | Donor form. Initial values: Individu, Institusi, Masjid, Toko/Warung. A charity box (Kotak Amal) can only be placed with a type other than Individu |
| **Donor Category** | Name, Active | Donor form (more than one allowed) and Program form. Initial values: Zakat, Infaq Tidak Terikat, Infaq Terikat. These three are the fund types of fundraising transactions, so they can be renamed but not deactivated |
| **Occupation** | Name, Entrepreneur?, Active | Donor and Mustahik forms |
| **Business Field** | Name, Active | Donor and Mustahik forms |
| **Payment Method** (Fundraising submenu) | Group, Name, Active | Fundraising transactions. Groups: Cash, E-Wallet/QRIS, Bank Transfer. The group cannot be changed after saving, and Cash can be neither added nor deactivated |
| **Receiving Account** (Fundraising submenu) | Method, Account No./Merchant ID, Account Name, Owning Unit, Active | Non-cash transactions. Non-cash methods only. The list is limited to units in your scope. A unit's transactions may use accounts of that unit or the units above it. Method and unit cannot be changed after saving |

Program-specific reference data (Program Cluster, Program Field, Asnaf Category, Fund Source,
Distribution Type) is in the **Program** menu. See the **Program** chapter.

## 2. Order for Filling In Regions

Regions depend on each other, so fill them in order:

1. **Country**, for example Indonesia.
2. **Province**: choose the Country, then enter the province, for example South Sulawesi.
3. **City**: choose the Country, then the Province, then enter the city/regency.
4. **Outlet**: choose the Country, Province, and City, then enter the outlet name.

The next field can only be chosen after the previous one is filled in (*"-- select country
first --"*).

## 3. Organization Unit

The Organization Unit describes the institution structure: **Headquarters (Global) → Country →
Province → City → Outlet**. This structure determines users' work areas and the Disbursement
Request approval path.

### Adding an organization unit

1. Choose the **Unit Type**: Headquarters (Global), Country, Province, City, or Outlet.
2. Fill in **Name** and **Code**.
3. For types other than Headquarters, choose the **region data** this unit represents. The
   field label changes with the type: **Country**, **Province**, **City**, or **Outlet**. For
   example, an Outlet-type unit "Panakkukang Outlet" is linked to the *Panakkukang* Outlet.
   This field is **required**, because Donor and Mustahik data are only visible to users whose
   work area covers that Outlet.
4. Choose the **Parent**, the unit one level above. For the top unit, choose **-- no parent (root) --**.
5. Click **Save**.

### Adding a logo

A logo can only be uploaded **after** the organization unit has been saved.

1. Click **Edit** on the organization unit in the table.
2. In the **Organization Logo** section, click **Change Logo**, then choose an image file.
3. To remove it, click **Remove Logo**, then confirm.

## 4. Positions and Eligible Unit Levels

When adding a **Position**, the **Eligible Unit Levels** section sets at which unit levels the
position may be used (Country, Province, City, Outlet).

- Tick the matching levels, for example an "Outlet Head" position only for the **Outlet** level.
- **Leave all unticked** so the position can be used at every level.

## 5. Occupations and the "Entrepreneur?" Field

When adding an **Occupation**, tick **Entrepreneur?** if the occupation counts as
self-employment. As a result, the **Business Field** field becomes required in the Donor form
for this occupation.

## 6. Education Levels and Sort Order

The **Sort Order** field sets the display order in choice lists, for example Elementary = 1,
Junior High = 2, Senior High = 3. Smaller numbers are shown first.

## If an Error Message Appears

| Message | Cause | What to do |
|---|---|---|
| The code has already been taken | The same code already exists | Use another code or look for the existing data in the table |
| The unit type field is required | No Unit Type chosen in the Organization Unit form | Choose the Unit Type first, then the Parent |
| Data does not appear in other forms' choices | The data is Inactive | Click **Activate** on that data |
