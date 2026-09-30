# ZestFlow Project Report

## Online Sales Management and Repair Tracking System

**Project:** ZestFlow  
**Technology:** PHP, MySQL, HTML, CSS, JavaScript  
**Prepared by:** ____________________  
**Date:** ____________________  
**Institution/Course:** ____________________

---

## Table of Contents

1. [Chapter 1 - Project Introduction and System Overview](#chapter-1---project-introduction-and-system-overview)
2. [Chapter 2 - User Roles and Requirements Analysis](#chapter-2---user-roles-and-requirements-analysis)
3. [Chapter 3 - System Architecture, Database, and Security](#chapter-3---system-architecture-database-and-security)
4. [Chapter 4 - Customer Registration, Login, and Appointment Booking](#chapter-4---customer-registration-login-and-appointment-booking)
5. [Chapter 5 - Technician Repair and Job Management](#chapter-5---technician-repair-and-job-management)
6. [Chapter 6 - Inventory, Products, Online Shop, and POS](#chapter-6---inventory-products-online-shop-and-pos)
7. [Chapter 7 - Invoices, Payments, Payouts, Reports, and Administration](#chapter-7---invoices-payments-payouts-reports-and-administration)
8. [Chapter 8 - Testing, Deployment, Maintenance, and Future Improvements](#chapter-8---testing-deployment-maintenance-and-future-improvements)

---

# Chapter 1 - Project Introduction and System Overview

## 1.1 Introduction

ZestFlow is an online sales management and computer repair tracking system. It combines
computer product sales and repair-service management in one web application. Customers
can register, book repair appointments, track repair progress, purchase products, and
view invoices and orders. Technicians can manage repair jobs and parts, while
administrators control the overall business operation.

## 1.2 Background

Computer-repair businesses commonly manage customer information, repair devices,
replacement parts, invoices, product sales, and staff payments separately. This can
cause duplicated data, delayed communication, stock inaccuracies, and difficulty
tracking the status of a repair.

ZestFlow provides a centralized system for these activities. It allows the business to
manage the complete process from appointment booking and device intake to repair
completion, invoicing, payment, and technician payout.

## 1.3 Problem Statement

The system is designed to address the following problems:

- Manual appointment and repair-job tracking
- Difficulty communicating repair progress to customers
- Separate records for product sales and repair services
- Poor visibility of stock levels and low-stock parts
- Manual invoice and payment tracking
- Difficulty calculating and reviewing technician payouts
- Limited management information for administrators

## 1.4 Objectives

The objectives of ZestFlow are to:

1. Provide secure customer registration and login.
2. Allow customers to book repair appointments online.
3. Track a repair device through each stage of the service process.
4. Manage technicians, inventory, invoices, and payouts.
5. Sell computer products through an online shop and POS terminal.
6. Provide administrators with dashboards and business reports.
7. Protect data with authentication, authorization, validation, and secure database access.

## 1.5 Scope

### Included

- Customer account management
- Repair appointment booking
- Technician job intake and repair tracking
- Repair parts inventory
- Product catalog and online orders
- POS sales
- Invoices and payment status
- Technician commission payout requests
- Administrative dashboards and reports

### Not currently included

- Integrated online payment gateway
- SMS or email notification service
- Mobile application
- Automatic PDF invoice generation
- Two-factor authentication

## 1.6 Main System Areas

- Main website: `index.php`
- Authentication: `auth/`
- Customer portal: `customer/`
- Technician portal: `tech/`
- Administrator portal: `admin/`
- Online shop: `shop/`
- POS terminal: `pos/terminal.php`
- Shared application services: `includes/`
- Database design: `database/schema.sql`

## 1.7 Overall Business Process

```text
Customer registration
        |
        +------------------------------+
        |                              |
        v                              v
Repair appointment                 Product purchase
        |                              |
        v                              v
Technician intake                  Cart and checkout
        |                              |
        v                              v
Diagnosis and estimate             Order processing
        |                              |
        v                              v
Customer approval                  Pickup or delivery
        |
        v
Repair and parts usage
        |
        v
Invoice and payment
        |
        v
Technician payout request
        |
        v
Administrator approval
```

## 1.8 Evidence to Add

- Screenshot of the home page
- Screenshot of the customer, technician, and admin portals
- System context diagram
- High-level process flowchart

## 1.9 Chapter Summary

This chapter introduced ZestFlow, described the business problem, defined the project
objectives and scope, and presented the main system workflow.

---

# Chapter 2 - User Roles and Requirements Analysis

## 2.1 User Roles

### Customer

Customers can:

- Register and log in
- Manage their account information
- Book repair appointments
- View appointment and repair status
- View repair invoices
- Browse products
- Add products to a cart
- Place and view orders

### Technician

Technicians can:

- View their repair queue
- Receive devices
- Record device condition and reported problems
- Add diagnostic notes
- Add parts used for a repair
- Update job status
- View earnings
- Request payouts

### Administrator

Administrators can:

- View business KPIs
- Manage users and technicians
- Review appointments
- Assign and monitor repair jobs
- Manage products and inventory
- Manage orders and invoices
- Review technician payout requests
- View reports
- Configure system settings

## 2.2 Functional Requirements

| ID | Requirement |
|---|---|
| FR-01 | The system shall allow customers to create accounts. |
| FR-02 | The system shall authenticate registered users. |
| FR-03 | The system shall redirect users according to their roles. |
| FR-04 | Customers shall be able to book repair appointments. |
| FR-05 | Technicians shall be able to manage repair job details. |
| FR-06 | The system shall store repair parts and stock quantities. |
| FR-07 | Customers shall be able to browse and purchase products. |
| FR-08 | Administrators shall be able to update order statuses. |
| FR-09 | The system shall record repair and sales invoices. |
| FR-10 | Technicians shall be able to request commission payouts. |
| FR-11 | Administrators shall be able to approve or reject payouts. |
| FR-12 | Administrators shall be able to view management reports. |

## 2.3 Non-Functional Requirements

- **Security:** Passwords must be hashed and protected pages must require authorization.
- **Usability:** Forms and dashboards should be understandable to each user type.
- **Reliability:** Database operations should use transactions or error handling where needed.
- **Performance:** Database queries should retrieve only the required records.
- **Maintainability:** Shared configuration, authentication, and helper functions should
  be reused instead of duplicated.
- **Scalability:** The database should support additional products, users, jobs, and orders.

## 2.4 Access-Control Matrix

| Feature | Customer | Technician | Administrator |
|---|:---:|:---:|:---:|
| Register/login | Yes | Yes | Yes |
| Book appointment | Yes | No | Yes |
| View own orders | Yes | No | Yes |
| View repair queue | No | Yes | Yes |
| Update repair job | No | Yes | Yes |
| Manage inventory | No | Limited | Yes |
| Manage products | No | No | Yes |
| Manage orders | No | No | Yes |
| View invoices | Own | Related jobs | All |
| Request payout | No | Yes | No |
| Approve payout | No | No | Yes |
| View reports | No | Limited | Yes |

## 2.5 Use Cases

### Customer use cases

```text
Register -> Login -> Book appointment -> Track repair -> View invoice
Register -> Login -> Browse products -> Cart -> Checkout -> View order
```

### Technician use cases

```text
Login -> View queue -> Intake device -> Diagnose -> Repair -> Complete job -> Request payout
```

### Administrator use cases

```text
Login -> Dashboard -> Manage appointments, jobs, inventory, products, orders, invoices,
payouts, users, settings, and reports
```

## 2.6 Evidence to Add

- User-role table
- Use-case diagram
- Requirements traceability table
- Screenshots of role-specific dashboards

## 2.7 Chapter Summary

This chapter identified the users of ZestFlow and defined the functional, non-functional,
and access-control requirements for the application.

---

# Chapter 3 - System Architecture, Database, and Security

## 3.1 Technology Stack

| Layer | Technology |
|---|---|
| Front end | HTML, CSS, JavaScript |
| Back end | PHP |
| Database | MySQL |
| Database access | PDO |
| Local server | Apache/XAMPP |
| Authentication | PHP sessions |
| Styling | `assets/css/style.css` and `assets/css/animations.css` |
| Client scripts | `assets/js/main.js` and `assets/js/tracker.js` |

## 3.2 Application Structure

The system uses a modular folder structure. Configuration is stored in `config/`,
shared functionality is stored in `includes/`, and pages are grouped by business role
or feature.

Important shared files:

- `config/config.php` - application constants and session configuration
- `config/database.php` - PDO database connection
- `includes/auth.php` - login state and role-based access control
- `includes/csrf.php` - CSRF token generation and validation
- `includes/helpers.php` - shared application helpers
- `includes/header.php` and `includes/footer.php` - common page layout

## 3.3 Database Tables

| Table | Purpose |
|---|---|
| `roles` | Stores available user roles |
| `users` | Stores customer, technician, and administrator accounts |
| `system_settings` | Stores configurable business settings |
| `appointments` | Stores customer repair bookings |
| `job_cards` | Tracks the repair lifecycle of a device |
| `inventory` | Stores repair parts and stock levels |
| `job_parts` | Links repair jobs to parts used |
| `invoices` | Stores repair invoices and payment information |
| `products` | Stores products sold by the shop |
| `orders` | Stores product-sale orders |
| `order_items` | Links products to individual orders |
| `payout_requests` | Stores technician payout requests |

## 3.4 Important Relationships

```text
roles 1 ---- many users
users 1 ---- many appointments
appointments 1 ---- many job_cards
users 1 ---- many job_cards
job_cards 1 ---- many job_parts
inventory 1 ---- many job_parts
job_cards 1 ---- many invoices
users 1 ---- many orders
orders 1 ---- many order_items
products 1 ---- many order_items
users 1 ---- many payout_requests
```

## 3.5 Security Controls

- Passwords are stored using password hashing.
- Login sessions are regenerated after authentication.
- Protected pages use `require_login()` or `require_role()`.
- Forms use CSRF tokens.
- Database queries use prepared statements and bound parameters.
- Output is escaped before being displayed.
- Session cookies use HTTP-only and SameSite settings.
- Users are redirected away from pages they are not authorized to access.

## 3.6 Architecture Diagram

```text
Browser
   |
   v
PHP page/controller
   |
   +--> Authentication and role guard
   +--> Validation and CSRF check
   +--> Shared helpers
   |
   v
PDO database connection
   |
   v
MySQL database
```

## 3.7 Evidence to Add

- Entity Relationship Diagram
- Application folder-structure diagram
- Database screenshots
- Example of a protected page
- Example of a prepared statement

## 3.8 Chapter Summary

This chapter explained the technical architecture, database structure, table
relationships, and security controls used by ZestFlow.

---

# Chapter 4 - Customer Registration, Login, and Appointment Booking

## 4.1 Customer Registration

The customer enters their full name, email, phone number, optional address, and
password. The system validates required fields, checks the email format, confirms the
password, checks for duplicate emails, hashes the password, and inserts a customer
record into the `users` table.

After successful registration, the system creates a session and redirects the customer
to the customer dashboard.

## 4.2 Login Process

1. The user submits an email and password.
2. The system searches for an active account.
3. The password is checked against the stored hash.
4. The session ID is regenerated.
5. The user identity and role are stored in the session.
6. The user is redirected to the correct dashboard.

## 4.3 Appointment Booking Process

1. The customer opens the appointment page.
2. The customer enters device and problem details.
3. The customer selects an appointment date and time.
4. The system checks business rules such as the daily appointment limit.
5. The appointment is saved with a pending status.
6. The customer can view the appointment from the dashboard.
7. An administrator reviews and manages the appointment.

## 4.4 Appointment Data

Appointment records include:

- Customer
- Device type
- Device model
- Issue description
- Appointment date
- Appointment time
- Status
- Administrator notes

## 4.5 Relevant Pages

- `auth/register.php`
- `auth/login.php`
- `auth/logout.php`
- `customer/dashboard.php`
- `customer/book-appointment.php`
- `admin/appointments.php`

## 4.6 Validation and Error Handling

The process should reject:

- Missing required fields
- Invalid email addresses
- Passwords that are too short
- Password confirmation mismatches
- Duplicate email addresses
- Invalid or unavailable appointment dates

## 4.7 Evidence to Add

- Registration screenshot
- Login screenshot
- Appointment form screenshot
- Customer dashboard screenshot
- Appointment database record
- Test results for valid and invalid input

## 4.8 Chapter Summary

This chapter described how customers create accounts, authenticate, book repair
appointments, and view their customer-service information.

---

# Chapter 5 - Technician Repair and Job Management

## 5.1 Repair Job Lifecycle

```text
Pending
   |
   v
Received
   |
   v
Diagnosing
   |
   v
Awaiting Approval
   |
   v
Repairing
   |
   v
Completed
```

An appointment may also be cancelled when the customer or administrator stops the
process.

## 5.2 Device Intake

During intake, the technician records:

- Device type
- Brand
- Model
- Serial number
- Physical condition
- Customer-reported issue
- Customer and appointment information

This information is stored in a repair job card.

## 5.3 Diagnosis and Estimate

The technician records diagnostic notes and identifies the work required. The system
can store labor fees, estimated costs, and parts required for the repair.

The customer-approval state indicates whether the repair may proceed.

## 5.4 Repair and Parts Usage

During repair, the technician:

1. Opens the assigned job.
2. Reviews the reported issue and diagnostic notes.
3. Selects the required inventory parts.
4. Records the quantity and price of each part.
5. Updates the repair status.
6. Adds progress notes.

## 5.5 Completion

When the repair is finished:

- The job status is changed to completed.
- The completion time is recorded.
- Final cost information is available for invoicing.
- The customer can see the updated status.

## 5.6 Technician Earnings

Completed work contributes to the technician's earnings according to the configured
commission or payout rules. The technician can view earnings and submit a payout
request for administrator review.

## 5.7 Relevant Pages

- `tech/dashboard.php`
- `tech/queue.php`
- `tech/job-intake.php`
- `tech/job-details.php`
- `tech/earnings.php`
- `admin/jobs.php`

## 5.8 Evidence to Add

- Technician queue screenshot
- Job intake screenshot
- Job details screenshot
- Repair status flowchart
- Example job card
- Example parts-used record

## 5.9 Chapter Summary

This chapter described how technicians receive devices, diagnose problems, use
replacement parts, update repair progress, complete jobs, and earn commissions.

---

# Chapter 6 - Inventory, Products, Online Shop, and POS

## 6.1 Repair Inventory

The inventory module stores repair parts such as memory, storage devices, monitors,
and other components. Each item can include:

- Part SKU
- Part name
- Category
- Cost price
- Selling price
- Quantity
- Minimum stock threshold

The administrator can add, edit, and monitor stock. Low-stock items are surfaced in
the administrative dashboard.

## 6.2 Online Product Catalog

Customers can:

1. Open the shop.
2. Browse product categories.
3. View product details.
4. Add products to the cart.
5. Change quantities or remove products.
6. Continue to checkout.

## 6.3 Checkout and Order Creation

At checkout, the customer confirms:

- Products and quantities
- Fulfillment type
- Shipping address when delivery is selected
- Order totals
- Payment information or payment status

The system creates an order and related order-item records.

## 6.4 Order Fulfillment

Administrators process orders by changing their status. The order may be prepared for
pickup, delivery, completion, or cancellation.

## 6.5 POS Terminal

The POS terminal provides an in-store sales channel. It creates a sales record without
requiring the customer to use the online shop.

## 6.6 Relevant Pages

- `shop/index.php`
- `shop/product.php`
- `shop/cart.php`
- `shop/checkout.php`
- `includes/cart.php`
- `pos/terminal.php`
- `admin/products.php`
- `admin/inventory.php`
- `admin/orders.php`

## 6.7 Stock and Order Relationships

```text
Product selected
      |
      v
Cart quantity
      |
      v
Checkout
      |
      v
Order + order_items
      |
      v
Payment and fulfillment
```

## 6.8 Evidence to Add

- Product catalog screenshot
- Product-detail screenshot
- Cart screenshot
- Checkout screenshot
- POS screenshot
- Inventory-management screenshot
- Order-status screenshot

## 6.9 Chapter Summary

This chapter described repair inventory, product sales, online checkout, POS sales,
order processing, and the relationship between products and stock.

---

# Chapter 7 - Invoices, Payments, Payouts, Reports, and Administration

## 7.1 Repair Invoices

Repair invoices combine:

- Labor cost
- Parts cost
- Tax
- Discount
- Total amount
- Payment status
- Payment method
- Payment date

Customers can view their own invoices, while administrators can view and manage all
repair invoices.

## 7.2 Product Orders and Payments

Product orders store subtotal, tax, discount, total amount, payment status, payment
method, and fulfillment information.

## 7.3 Technician Payouts

The payout process is:

1. A technician completes eligible repair work.
2. The system calculates or displays the technician's earnings.
3. The technician submits a payout request.
4. The administrator reviews the request.
5. The administrator approves or rejects it.
6. The system records administrator notes and processing time.

## 7.4 Administrative Dashboard

The administrative dashboard provides business indicators including:

- Paid repair revenue
- Paid shop revenue
- Active jobs
- Pending appointments
- Low-stock items
- Pending orders
- Pending payouts
- Recent jobs
- Recent invoices
- Recent orders

## 7.5 Reports and Settings

Reports help administrators understand business performance. System settings can
configure values such as:

- Store address
- Daily appointment limit
- Labor fee
- Tax rate

## 7.6 Relevant Pages

- `admin/dashboard.php`
- `admin/invoices.php`
- `customer/invoices.php`
- `admin/payouts.php`
- `admin/reports.php`
- `admin/settings.php`

## 7.7 Evidence to Add

- Invoice screenshot
- Customer invoice screenshot
- Technician earnings screenshot
- Payout-request screenshot
- Administrator payout-review screenshot
- Dashboard KPI screenshot
- Report screenshot

## 7.8 Chapter Summary

This chapter explained the financial and administrative features of ZestFlow,
including invoices, payments, technician earnings, payouts, reports, and settings.

---

# Chapter 8 - Testing, Deployment, Maintenance, and Future Improvements

## 8.1 Functional Testing

| Test Area | Test Case | Expected Result | Result |
|---|---|---|---|
| Registration | Submit valid customer details | Account is created | __________ |
| Registration | Submit an existing email | Duplicate-email error appears | __________ |
| Login | Submit valid credentials | User reaches correct dashboard | __________ |
| Login | Submit invalid credentials | Login is rejected | __________ |
| Authorization | Customer opens admin page | Access is denied | __________ |
| Appointment | Submit valid appointment | Appointment is saved | __________ |
| Appointment | Select unavailable date/time | Validation message appears | __________ |
| Repair | Technician opens assigned job | Job details are displayed | __________ |
| Repair | Technician completes job | Status becomes completed | __________ |
| Inventory | Add inventory item | Item appears in inventory | __________ |
| Shop | Add product to cart | Cart quantity and total update | __________ |
| Checkout | Place valid order | Order and order items are created | __________ |
| Orders | Admin updates order status | New status is saved | __________ |
| Invoice | View customer invoice | Correct invoice is displayed | __________ |
| Payout | Submit payout request | Request appears for admin review | __________ |

## 8.2 Security Testing

Verify that:

- Passwords are not stored as plain text.
- Invalid login attempts do not create sessions.
- Session IDs change after login.
- Customers cannot access technician or administrator pages.
- Technicians cannot access administrator-only pages.
- CSRF-protected forms reject missing or invalid tokens.
- User input is validated.
- SQL queries use prepared statements.
- Displayed data is escaped.
- Logout clears the active session.

## 8.3 Database Testing

Test the following:

- Database connection through `test-db.php`
- Foreign-key relationships
- Appointment-to-job relationship
- Job-to-parts relationship
- Job-to-invoice relationship
- Order-to-order-items relationship
- Product stock and order quantity rules
- User-to-payout relationship

## 8.4 Deployment Procedure

1. Install XAMPP.
2. Start Apache and MySQL.
3. Create a database named `zestflow_db`.
4. Import `database/schema.sql`.
5. Copy the project into the XAMPP `htdocs` directory.
6. Check database values in `config/config.php`.
7. Run `test-db.php`.
8. Open the application through the local Apache URL.
9. Test each user role.
10. Change development settings before production deployment.

## 8.5 Maintenance Plan

- Back up the database regularly.
- Review error logs.
- Remove unused accounts and products.
- Monitor low-stock inventory.
- Update PHP and MySQL versions.
- Review access permissions.
- Test database backups by restoring a copy.
- Keep application configuration outside publicly accessible areas where possible.

## 8.6 Future Improvements

Possible future improvements include:

- Online payment gateway integration
- Email and SMS notifications
- Customer repair-status notifications
- PDF invoice generation
- Automatic stock deduction and stock-history tracking
- Advanced search and filtering
- Audit logs
- Two-factor authentication
- Appointment calendar interface
- Mobile application or API
- Automated scheduled backups

## 8.7 Final Evaluation

ZestFlow provides a central platform for managing computer repairs and product sales.
It connects customers, technicians, and administrators through role-specific
workflows. The system covers the major operational stages of a repair business:
booking, intake, diagnosis, repair, inventory, invoicing, payment, order
fulfillment, reporting, and payouts.

## 8.8 Evidence to Add

- Completed test-case table
- Screenshots of successful test results
- Database connection result
- Deployment screenshots
- Final system screenshots
- Future-improvement priority list

## 8.9 Chapter Summary

This chapter described how to test, deploy, maintain, and improve ZestFlow. It also
provided a final evaluation of the completed system.

---

# Final Conclusion

ZestFlow is a multi-role web application that supports both computer repair services
and computer-product sales. The system gives customers a convenient way to book
repairs and buy products, gives technicians tools for managing repair jobs, and gives
administrators control over operations, inventory, finance, and reporting.

The eight chapters document the project from its initial purpose and requirements
through architecture, implementation workflows, financial administration, testing,
deployment, and future development.

