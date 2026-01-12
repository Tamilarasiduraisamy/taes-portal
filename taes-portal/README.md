TECHNICAL DOCUMENT ISSUES

Technical Documents have multiple duplicates imported. These can be seen on the TTIL sheet marked in red : https://docs.google.com/spreadsheets/d/1PSALQmJRmoBW_kW2GDmzVxqOU6SeG0JB/edit?gid=934674394#gid=934674394

An example of this would be the product ECG-GEI-XXX-0181 REVO which is duplicated 3 times.

For this process, Toshiba would like to see all technical documents removed from the system and the data re-migrated in correctly from the technical bulletins folder in the google drive.

Could you provide me with an estimation on completion and the strategy in which we are correcting these issues so that I can share with Toshiba?

UI ISSUES (Don't Start on these points until Toshiba performs their review)

Role Management 


- The roles should be Customer (Customer) , Employee (Toshiba Member), Administrator (Admin).

This will change from the following :
General -> Employee
Toshiba User -> Customer

Navigational


- Everything should be located under the main dropdown. It looks like we have duplicate sections.

- From the main wp navigation we dont need Units, support tickets, comments, file shares, oem manuals, technical bulletins, units parts list, wp bulk delete, wp factory, (remove one site migration)

- move to the bottom Settings, Posts, elementor, templates, astra, Migraton, settings, ACF, Members, Updaft, all import, wp file manager, phpmyadmin

- User reports that sometimes when back button is clicked, it will jump back multiple pages.

Front End 
On the signup process, we need to include a second address line.

Support Tickets


- Clear all existing support tickets
-Formatting Issues


-TicketID should be clickable to go to a new ticket single page which will allow to view conversations, edit and change statuses. With this in mind we can remove the action column. Unit Code should match the X-code and be clickable to open the unit page. Status should be a static field. Ticket Type Column can be removed. 

Presentations


- Can we add a search bar


Document id can be removed from Presentations, and add new presentation. 

- Presentations not being shown on user side despite being shown in admin.

- Presentations years not showing on user side

- Can we re-organize the presentations section in admin to first list off the years and city of presentation. Once the year is clicked then it will bring to the list of presentations within that okay. Use other TUG presentations section as a reference. Year and City page-> Presentation list

- City is not available on edit or adding a new presentation 

- We need to manage the background photo behind the years on presentation

- Presentations filters dont work.

- Sort functionality by clicking title.

- Add new presentation and edit for the manage years does work.

- Cancel does work on edit page

Units List



- Unit code should be the X number.

- TSE and Account manager will be set by toshiba.

- Inactive will set the unit to no longer be accessible by users but visible for admins.

- Sort functionality by clicking title.

- remove edit and delete action from units list page. Only make these functions available on the unit single page.

- Clicking the unit name will prompt the unit single page.

Oem Manuals


- Remove status column on OEM Manuals

- Change date to date uploaded. We need to make sure this reflects the original upload date from the customer portal.

- Sort functionality by clicking title.

- Remove Date filter

- Clicking the title will go to a view page

Outage Reports


- Remove status column on  Outage reports

- Change date to date uploaded. We need to make sure this reflects the original upload date from the customer portal.

- Sort functionality by clicking title.

- Remove Date filter

- Clicking the title will go to a view page


Technical Bulletins


- Fix the search bulletins bar
- Remove delete button
- Unit column should count the total number of units applied : Ex '32 Units'
- Title should be view on click
- Status section will show Active or Inactive.
- On the single page Unit checkboxes should be alphabetized by unit. This should be a table which contains Checkbox | Unit Name | Status Update | Status Date | . can we add a search bar to be able to filter these items. 
- Document ID ( What is this used for?)
- We need to be able to export a CSV report containing Title and units associated. This will be a general export of all Technical Bulletins. Reference below (Do not include Document ID)


- We need to be able to export a CSV report containing the Checkbox | Unit Name | Status Update | Status Date | of a single Technical Bulletin document.

- (customer portal side update) These fields need to be changeable for the customers end and will be reflected onto the backend. Statuses will be changed by toshiba but are currently being discussed.


Units Parts List

- Remove Date filter
- Sort functionality by clicking title.
- Fix the search lists search bar
- Remove Status column
- Change date to date uploaded. We need to make sure this reflects the original upload date from the existing customer portal. 
- Remove delete button and edit button. This will primarily be managed through the unit section.
- Clicking on title should bring you to a view page.
- Remove 'add media' 'add form' and paragraph section
 

File Shares

- Fix the search bar
- Documents cleared every 90 days
- Sort functionality by clicking title.
- Clicking Title lets you view the fileand clicking file lets you download
- Remove Status column
- Change date to date uploaded. 
- Remove actions from the page except for delete

Users 

- Name should be Last Name, First name
- units column is not needed.
- remove delete from action section. This should be available within the single edit page.
- Units assigned section for general users. 
- Remove Account manager and TSE section from user single page on all account types (this will be managed by units)
- Edit user and user single page phone numbers should use phone number masking as well as international codes.
- User role Toshiba user or administrator should gray out the units section since they can view all units.
- State should be changed to State/Providence
- Postal should be changed to Postal/Zip
- We should add a second address line.
- Units user list is not synced up with the user single page 
- Toshiba User or Admin User will only be able to see notifications selected but not be able to modify a users notification.
- Technical Bulletins should be checked by default
- Toshiba User or Admin User will not have access to change password but will be able to send password change request.
- Clicking 'enter' when searching for a user resets the results. this needs to be fixed.
- On pending users view can we remove 'activate' & 'delete' from the section. we will need to have these functions only available within the view section. On this section we need to also allow for users to be assigned to units prior to approval
- We need to add user notifications in the notifications box
- Admin and User needs to be notified on form submission and approval.
- we need to add a delete button the user registration section to remove the form submission and we can remove 'move to trash' and 'mark as spam'
- on pending user form single page we need to be able to select the user role. The two options will be 'Customer' and 'Employee'. the role 'employee' should be default selected for any user registration that contains  '@Toshiba.com' in it.