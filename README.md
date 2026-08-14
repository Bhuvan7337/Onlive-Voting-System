# Online Voting System

A complete, secure, responsive **Online Voting System** built with PHP, MySQL, HTML5, CSS3, Bootstrap 5, and JavaScript.

## Features

### Voter Features
- Register and login
- View profile and change password
- Browse elections and candidates
- Cast a secure vote (once per election only)
- View voting status and published results

### Admin Features
- **Dashboard** - Stats, charts, recent activity
- **Voters** - Add, edit, delete, activate/deactivate, search
- **Elections** - Create, edit, delete, start, end, publish/hide results
- **Candidates** - Add, edit, delete, photo upload
- **Results** - Vote counts, percentages, winner, CSV export
- **Settings** - Admin profile, change password

### Security
- PHP `password_hash()` for password storage
- PHP `password_verify()` for login
- PDO prepared statements (SQL injection protection)
- CSRF token on all forms
- XSS output escaping with `htmlspecialchars()`
- Role-based access control
- UNIQUE constraint on `(election_id, voter_id)` for duplicate vote blocking
- Secure file upload validation (MIME type, size, safe filenames)

---

## Installation Instructions

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (or WAMP)
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10+

### Step 1: Install XAMPP
Download and install XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/).

### Step 2: Start Apache and MySQL
Open the XAMPP Control Panel and start **Apache** and **MySQL**.

### Step 3: Copy the project
Copy this entire project folder into your XAMPP web root:
```
C:/xampp/htdocs/Online-Voting-Portal-main/
```
Or
```
C:/xampp/htdocs/online-voting-system/
```

### Step 4: Create the database
Option A - **Using phpMyAdmin (recommended)**:
1. Open `http://localhost/phpmyadmin`
2. Click on "Import" tab
3. Choose the file `database/online_voting_system.sql`
4. Click "Go"

Option B - **Using install.php (also seeds sample data)**:
1. Open `http://localhost/Online-Voting-Portal-main/install.php`
2. Wait for the database tables to be created
3. Click "Install System" to add default admin, voters, elections, candidates, and sample votes

> **Important:** After installation, delete `install.php` for security.

### Step 5: Configure the database
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'online_voting_system');
define('DB_USER', 'root');
define('DB_PASS', '');  // XAMPP default is empty

// Update this to match your local folder name:
define('BASE_URL', 'http://localhost/Online-Voting-Portal-main/');
```

### Step 6: Access the application
Open your browser and visit:
```
http://localhost/Online-Voting-Portal-main/
```

---

## Default Credentials

### Admin Account
- **Email:** `admin@votingsystem.com`
- **Password:** `Admin@123`

### Sample Voter Accounts
- **Email:** `rahul@example.com`
- **Password:** `Voter@123`

Other sample voters:
- `priya@example.com`
- `amit@example.com`
- `sneha@example.com`

All use password `Voter@123`.

> **Security:** Change these passwords immediately after first login using the Settings page.

---

## How to Change the Admin Password

1. Login as admin (`admin@votingsystem.com` / `Admin@123`)
2. Go to **Settings** in the sidebar
3. Enter current password, new password, and confirm
4. Click "Change Password"

---

## Project Structure

```
├── index.php              - Home page
├── login.php              - Login selector
├── register.php           - Voter registration
├── elections.php          - Public election listing
├── about.php              - About page
├── install.php            - Installation / sample data seeder
│
├── admin/                 - Admin area
│   ├── login.php
│   ├── dashboard.php
│   ├── voters.php
│   ├── add-voter.php
│   ├── edit-voter.php
│   ├── elections.php
│   ├── add-election.php
│   ├── edit-election.php
│   ├── candidates.php
│   ├── add-candidate.php
│   ├── edit-candidate.php
│   ├── results.php
│   ├── settings.php
│   └── logout.php
│
├── voter/                 - Voter area
│   ├── login.php
│   ├── dashboard.php
│   ├── profile.php
│   ├── elections.php
│   ├── election-details.php
│   ├── vote.php
│   ├── vote-confirmation.php
│   ├── vote-success.php
│   ├── results.php
│   └── logout.php
│
├── config/
│   └── database.php       - PDO database connection
│
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── navbar.php
│   ├── sidebar.php
│   ├── dashboard-header.php
│   ├── dashboard-footer.php
│   ├── auth.php           - Login/logout helpers
│   └── functions.php      - Core helper functions
│
├── assets/
│   ├── css/style.css
│   ├── js/script.js
│   └── images/
│
├── uploads/
│   └── candidates/        - Candidate photos
│
├── database/
│   └── online_voting_system.sql
└── README.md
```

---

## Voting Rules

- A voter can vote **only once per election** (enforced at app and database level)
- Voting is allowed only when:
  - Current time >= election start date
  - Current time <= election end date
  - Voter has not already voted
- Results are only visible when admin **publishes** them

---

## Testing

Run the application and test:

1. **Registration** - Create a new voter account
2. **Login** - Voter and admin logins
3. **Logout** - Session destruction
4. **Invalid login** - Wrong credentials show error
5. **Admin access** - Create/edit/delete elections, candidates, voters
6. **Candidate photo upload** - Only JPG/PNG/WEBP, max 2MB
7. **Voting** - Select candidate, confirm, submit
8. **Duplicate voting** - Attempt to vote twice in same election
9. **Unauthorized access** - Try accessing admin pages as voter
10. **Results** - Publish/hide results, view percentages and winner
11. **Mobile responsiveness** - Test on different screen sizes

---

## License

This project is for educational/demonstration purposes. Use responsibly.