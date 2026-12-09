# Blood Bank Management System 🩸

A web-based **Blood Bank Management System** built using PHP and MySQL. The application helps manage blood donations, blood requests, donor information, and blood inventory through separate user and administrator dashboards.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | MySQL / MariaDB |
| Database Connection | MySQLi |
| Authentication | PHP sessions and password hashing |
| Local Server | Apache through XAMPP or a similar package |

---

## Architecture

```mermaid
flowchart TD
    A["Users and administrators"] --> B["PHP web pages"]
    B --> C["Application logic"]
    C --> D["MySQLi database connection"]
    D --> E["MySQL / MariaDB database"]
```

The application uses PHP pages to handle forms, authentication, dashboards, and database operations.

---

## Project Structure

```text
blood/
├── admin/
│   ├── approve_request.php
│   ├── blood_inventory.php
│   ├── dashboard.php
│   ├── login.php
│   ├── logout.php
│   ├── manage_donations.php
│   ├── manage_requests.php
│   ├── manage_users.php
│   ├── register.php
│   ├── reject_request.php
│   ├── reports.php
│   └── view_user.php
│
├── user/
│   ├── conn.php
│   ├── dashboard.php
│   ├── donate.php
│   ├── forgot_password.php
│   ├── login.php
│   ├── logout.php
│   ├── profile.php
│   ├── register.php
│   ├── request_blood.php
│   └── reset_password.php
│
├── blood_bank.sql
├── config.php
├── index.php
└── password_helper.php
```

---

## Core Features

### User Accounts and Dashboard

- User registration and login.
- Session-based access to user pages.
- User dashboard with blood inventory and request history.
- Profile management and password change.
- Donation history for users with the donor role.

### Blood Donation

- Donors can submit blood donation details.
- Administrators can review, approve, or reject donations.
- Approved donations add the recorded units to the blood inventory.

### Blood Requests

- Users can submit blood requests with details such as blood group, number of units, hospital, and urgency.
- Administrators can review requests and check available stock.
- Requests can be approved, rejected, or marked as completed.
- Completed requests deduct the corresponding units from inventory.

### Blood Inventory Management

- View available blood units by blood group.
- Administrators can manually add or deduct units.
- Stock levels are displayed with status indicators.
- Recent approved donations and completed requests are shown on the inventory page.

### Admin Dashboard and Reports

- View counts of users, donors, donations, and pending requests.
- Manage users, donations, and blood requests.
- View reports on donation and request statuses, blood groups, and urgent requests.

---

## User Roles

| Role | Main Responsibilities |
|---|---|
| **Donor** | Submit donation details, view donation history, and manage profile |
| **Recipient** | Submit blood requests and view request history |
| **Administrator** | Manage users, donations, requests, inventory, and reports |

---

## Application Workflow

### Donation Workflow

```text
Donor submits a donation
          ↓
Donation is marked as pending
          ↓
Admin approves or rejects it
          ↓
Approved units are added to inventory
```

### Blood Request Workflow

```text
User submits a blood request
          ↓
Admin reviews the request and available stock
          ↓
Request is approved or rejected
          ↓
Completed requests deduct units from inventory
```

---

## Database Tables

| Table | Purpose |
|---|---|
| `admin` | Stores administrator account details |
| `users` | Stores user and donor information |
| `donations` | Stores blood donation records |
| `blood_requests` | Stores blood request details and statuses |
| `blood_inventory` | Stores available units for each blood group |
| `contact_messages` | Stores contact message records |

---

## Getting Started

### Prerequisites

- PHP with the **MySQLi** extension enabled.
- MySQL or MariaDB.
- Apache server, such as the one included with **XAMPP**.
- A browser.

### 1. Set Up the Project

Download or clone the repository and place the project folder inside your server's web directory.

For XAMPP on Windows, for example:

```text
C:\xampp\htdocs\blood
```

### 2. Start Apache and MySQL

Open the XAMPP Control Panel and start **Apache** and **MySQL**.

### 3. Create the Database

Open phpMyAdmin and create a database named:

```sql
CREATE DATABASE blood_bank;
```

### 4. Prepare and Import the SQL File

Before importing `blood_bank.sql`, remove or complete the incomplete `INSERT INTO ... VALUES` statements for `blood_inventory`, `blood_requests`, `donations`, and `users`. Review the existing sample administrator data before using or sharing the file.

Then select the `blood_bank` database in phpMyAdmin and import the corrected SQL file. After importing, initialize the inventory rows:

```sql
INSERT INTO blood_inventory (blood_group, units_available)
VALUES
    ('A+', 0),
    ('A-', 0),
    ('B+', 0),
    ('B-', 0),
    ('AB+', 0),
    ('AB-', 0),
    ('O+', 0),
    ('O-', 0);
```

### 5. Configure the Database Connection

Update the database settings in **both** `config.php` and `user/conn.php` if your local MySQL credentials differ from the defaults.

The default settings in `config.php` are:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'blood_bank');
```

### 6. Open the Application

Visit the following URLs in your browser:

| Page | Local URL |
|---|---|
| Home | `http://localhost/blood/` |
| User registration | `http://localhost/blood/user/register.php` |
| User login | `http://localhost/blood/user/login.php` |
| Admin login | `http://localhost/blood/admin/login.php` |

---

## Known Issues and Improvements

The current project needs some fixes before all features can be reliably tested:

- **Database import:** The supplied SQL file contains incomplete `INSERT` statements that need correction.
- **User registration:** The registration form inserts only a name, email, and password, while the supplied `users` table requires additional fields. Registration may fail depending on the database configuration.
- **Password reset:** The password reset pages reference a `reset_token` column that is missing from the supplied `users` table.
- **Security:** Review administrator registration, password recovery, and database configuration before deploying the application publicly.
- **Sample data:** Remove any personal information and replace sample account credentials before publishing the repository.

---

## Project Goal

The goal of this project is to provide a central platform for managing blood donation records, blood requests, and inventory, helping administrators organize blood bank operations more efficiently.
