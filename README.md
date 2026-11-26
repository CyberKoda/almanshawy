# 🏢 Al-Manshawy Facility & Maintenance Management System

A comprehensive, role-based web application designed to streamline facility maintenance operations, ticket dispatching, spare parts inventory tracking, and automated financial reporting for residential and commercial complexes.

🔗 **Live Demo:** [almanshawy.infinityfree.io](https://almanshawy.infinityfree.io)

---

## 🚀 Key Features

### 👥 Role-Based Access Control (RBAC)

The system supports four distinct user roles, each with tailored dashboards and permissions:

- **Super Admin / Accountant:** Full system control, user account management (Create, Activate/Deactivate), building & specialty configuration, spare parts inventory management, and access to all financial reports (Daily, Monthly, Annual).
- **Maintenance Supervisor:** Monitors incoming tickets for assigned buildings, approves/rejects requests (with mandatory rejection reasons), dispatches tickets to available technicians filtered automatically by specialty, and exports daily operational reports.
- **Technician:** Mobile-friendly interface to view assigned tasks, track active working hours, log used spare parts (from inventory or external purchases), upload before/after repair photos, and submit completed work.
- **Client (Resident / Tenant):** Simple portal to submit maintenance tickets with photo attachments, track real-time ticket status, cancel pending requests, and rate technician performance (1–5 stars) upon completion.

### ⚙️ Core Operational Workflows

- **Smart Ticket Lifecycle:** Tracks tickets through clear statuses (`Pending` ➔ `Assigned` ➔ `In Progress` ➔ `Completed` / `Rejected` / `Cancelled`) with full auditability (soft-delete only to preserve historical records).
- **Automated Cost Calculation:** Automatically calculates total ticket cost based on:
  $$\text{Total Cost} = \sum (\text{Spare Part Price} \times \text{Quantity}) + (\text{Actual Working Hours} \times \text{Technician Hourly Rate})$$
- **Inventory Management & Low-Stock Alerts:** Automatically deducts used parts from stock upon ticket completion and triggers visual alerts when stock drops to `5` units or fewer.
- **Excel Reporting Engine:** One-click export of formatted, printable Excel reports (Daily, Monthly, and Annual) featuring cost breakdowns by building, fault category, and technician KPIs (average resolution time & customer ratings).

---

## 🛠️ Tech Stack

- **Backend:** PHP (8.x)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, JavaScript (Responsive UI tailored to corporate brand identity)
- **Reporting:** Automated Excel Export Engine

---

## 🔐 Demo Credentials

Use the following default **Admin** account to log in and explore the system (you can create Supervisor, Technician, and Client accounts directly from the Admin Dashboard):

| Role      | Phone Number (Username) | Password |
| :-------- | :---------------------- | :------- |
| **Admin** | `01234567890`           | `123456` |

---

## ⚙️ Local Installation & Setup

1. **Clone the repository:**
   ```bash
   git clone https://github.com
   ```
2. **Database Setup:**
   - Create a new MySQL database (e.g., `almanshawy_db`).
   - Import the provided `.sql` schema file into your database via phpMyAdmin or MySQL CLI.
3. **Configuration:**
   - Open the database configuration file (e.g., `config/db.php`) and ensure local database credentials are set (`localhost`, `root`, empty password `""`, and `almanshawy_db`).
4. **Run the Application:**
   - Place the project folder inside your local server directory (`htdocs` for XAMPP or `www` for WAMP/Laragon).
   - Navigate to `http://localhost/almanshawy-maintenance-system` in your browser.

---

## 📸 Screenshots

> _Tip: Create a `screenshots/` folder in your repository and add images of the Admin Dashboard, Ticket Dispatching, Technician View, and Exported Excel Reports here._

---

## 👨‍💻 Author

**Abdelrahman Ahmed**  
_Full-Stack Web Developer_
