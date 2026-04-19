# CEMS — Clubs & Events Management System
### Alfaisal University | 2025–2026

A web-based platform that centralizes university club memberships, event creation, admin approvals, and student RSVPs under one role-based system.

---

## Project Team
| Name | Role |
|---|---|
| Ahmad Ayman Yousef | Team Lead / Developer |
| Yhya Khaldoun Alsawadi | Developer |
| Abdulhadi Anas Alsawadi | Developer |
| Abdulrahman Yasir Meir | Developer |

**Supervisor:** Dr. Randa Almomen

---

## Tech Stack
- **Backend:** PHP 8+ (PDO, sessions, password_hash)
- **Database:** MySQL 8 / MariaDB 10.6+
- **Frontend:** Vanilla HTML5, CSS3, JavaScript (no frameworks)
- **Architecture:** Layered MVC-style (UI → Controller → Service → Data Access)

---

## System Roles
| Role | Dashboard | Key Capabilities |
|---|---|---|
| **Student** | `student_dashboard.php` | Browse events, join clubs, RSVP, cancel registrations |
| **Club Manager** | `club_dashboard.php` | Create events, manage members & club name, view analytics |
| **Event Organizer** | `event_organizer_dashboard.php` | Create & manage public events, view attendee lists |
| **System Admin** | `admin_dashboard.php` | Approve events, manage all users, view system logs |

---

## Setup Instructions

### 1. Requirements
- PHP 8.0 or higher
- MySQL 8.0+ or MariaDB 10.6+
- A web server: Apache (XAMPP/LAMP) or Nginx
- mod_rewrite enabled (optional, not required for this version)

### 2. Database Setup

1. Open **phpMyAdmin** or your MySQL client
2. Create the database and import the schema:

```bash
mysql -u root -p < database/cems_db.sql
```

Or via phpMyAdmin: **Import → Select `database/cems_db.sql` → Go**

### 3. Configure the Database Connection

Edit `db.php` with your credentials:

```php
$host     = 'localhost';
$dbname   = 'cems_db';
$username = 'root';   // change if needed
$password = '';        // change if needed
```

### 4. Place Files on Web Server

Copy the entire `cems_project/` folder into your server's web root:

- **XAMPP:** `C:/xampp/htdocs/cems/`
- **LAMP:**  `/var/www/html/cems/`

Then visit: `http://localhost/cems/`

### 5. Add Images

Place the following files in `assets/images/`:

| File | Purpose |
|---|---|
| `cems.png` | Logo shown in navbar and login card |
| `background.jpg` | Login page background image |

---

## Demo Accounts

All demo accounts use the password: **`password123`**

| Email | Role |
|---|---|
| `admin@alfaisal.edu` | System Admin |
| `ahmad@alfaisal.edu` | Student |
| `sara@alfaisal.edu` | Student |
| `khalid.org@alfaisal.edu` | Event Organizer |
| `ai.club@alfaisal.edu` | Club Manager (AI & Robotics Society) |
| `cs.club@alfaisal.edu` | Club Manager (Computer Science Club) |

---

## File Structure

```
cems_project/
│
├── assets/
│   ├── css/
│   │   └── style.css           # All styles (login, dashboards, tables, print)
│   ├── js/
│   │   └── main.js             # Password toggle, auto-hide alerts, confirm flow
│   └── images/
│       ├── cems.png            # Logo
│       └── background.jpg      # Login background
│
├── database/
│   └── cems_db.sql             # Full schema + seed data
│
├── db.php                      # PDO database connection
├── helpers.php                 # csrf_token(), log_action(), clean(), redirect()
├── auth_check.php              # require_auth(), require_role(), dashboard_url()
│
├── index.php                   # Login page (UI)
├── login.php                   # Login handler (POST)
├── logout.php                  # Logout + session destroy
├── profile.php                 # All roles: update name / email / password
│
├── student_dashboard.php       # Student: browse events, quick actions
├── my_events.php               # Student: registered events + cancel
├── browse_clubs.php            # Student: join clubs
├── register.php                # Student: RSVP handler (POST)
├── cancel_regestration.php     # Student: cancellation handler (POST)
│
├── club_dashboard.php          # Club Manager: hub with stats
├── club_manage_events.php      # Club Manager: event list
├── club_members.php            # Club Manager: member roster
├── club_settings.php           # Club Manager: update club name
├── club_analytics.php          # Club Manager: fill rates + membership growth
│
├── event_organizer_dashboard.php   # Organizer: event list + actions
│
├── create_event.php            # Organizer / Club: submit new event
├── edit_event.php              # Organizer / Club: edit (resets to pending)
├── delete_event.php            # Organizer / Club: delete with ownership check
├── view_attendees.php          # Organizer / Club: printable attendee list
│
├── admin_dashboard.php         # Admin: control panel with live stats
├── admin_manage_users.php      # Admin: view / delete users
├── admin_add_user.php          # Admin: create new user account
├── admin_approve_events.php    # Admin: approve / reject pending events
└── admin_logs.php              # Admin: paginated audit log with action filter
```

---

## Security Features

| Feature | Implementation |
|---|---|
| **Password hashing** | `password_hash()` with `PASSWORD_DEFAULT` (bcrypt) |
| **CSRF protection** | `csrf_token()` / `csrf_verify()` on all state-changing forms |
| **SQL injection prevention** | PDO prepared statements throughout |
| **Role-based access control** | `require_role()` guard at top of every protected page |
| **Session fixation prevention** | `session_regenerate_id(true)` on login |
| **Ownership enforcement** | All edit/delete/view actions verify `organizer_id = session user` |
| **Input sanitization** | `clean()` (trim + strip_tags) + `htmlspecialchars()` on all output |
| **Duplicate registration prevention** | `UNIQUE KEY (user_id, event_id)` in DB + application-level check |
| **Capacity race condition prevention** | `SELECT ... FOR UPDATE` inside transaction on RSVP |
| **XSS prevention** | `htmlspecialchars()` on all user-supplied output |
| **Audit logging** | `log_action()` writes to `system_logs` for all key events |

---

## Key Workflows

### Student → Register for Event
1. Student logs in → `student_dashboard.php`
2. Sees only: public events (from organizers) + club events (if a member)
3. Clicks "Register Now" → two-click confirmation → POST to `register.php`
4. System checks: not already registered + capacity > 0 (locked row)
5. Inserts registration, decrements capacity atomically
6. Student can cancel from `my_events.php`

### Club Manager → Create Event
1. Club Manager logs in → `club_dashboard.php`
2. Goes to Manage Events → Create New Event
3. Fills form → submitted with `status = 'pending'`
4. Admin reviews in `admin_approve_events.php` → Approves → `status = 'published'`
5. Event now visible to members on their dashboard

### Admin → Approve Event
1. System Admin logs in → `admin_dashboard.php`
2. Sees pending count in stats card
3. Goes to Event Approvals → Approve or Reject via POST
4. Action logged in system_logs

---

## Known Limitations / Future Work
- No email notification system (could be added with PHPMailer)
- No file uploads for event banners
- No mobile app (deferred per project scope)
- No OAuth / SSO with university credentials (deferred)
- System logs are append-only (no purge mechanism yet)
