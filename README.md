# SpotBook – Online Appointment Booking System

SpotBook is a web-based appointment booking platform that connects customers with local service providers through real-time time slot availability, queue management, and role-based dashboards.


## Features

### Customer Panel
- Account registration, login, and session-based authentication
- Browse service categories and discover registered shops
- Check available time slots and book appointments
- View booking history, track status (`pending`, `confirmed`, `cancelled`, `completed`), and cancel bookings

### Shopkeeper Panel
- Business registration with address, contact details, and category selection
- Add, update, and delete services with duration and pricing
- Daily queue and appointment timeline view filtered by date
- Update booking status (confirm, reschedule, or cancel)

---

## Tech Stack & Architecture

Built using a **3-Tier Architecture** (Presentation, Application, and Data layers):

- **Frontend:** HTML5, CSS3 (Flexbox, Grid, Responsive Design), JavaScript, AngularJS *(remove if not used in the current codebase)*
- **Backend:** PHP (Session management, role-based access, AJAX endpoints, password hashing via `password_hash()`)
- **Database:** MySQL (normalized relational schema with foreign key constraints)

---

## Database Schema

Import `database_setup.sql` to create the core tables:

| Table | Purpose |
| :--- | :--- |
| `users` | Stores customer and shopkeeper accounts with hashed passwords and roles |
| `shops` | Stores registered business details linked to owner (`users`) and category |
| `categories` | Stores service categories (e.g., Dentist) |
| `services` | Stores services, duration, and pricing per shop |
| `bookings` | Stores customer appointments, date, time, and booking status |

---

## Project Structure

```text
Spotbook/
├── backend/              # PHP backend logic & DB connection files
├── images/               # Visual assets & screenshots
├── database_setup.sql    # MySQL database schema
├── index.html            # Landing page (Customer / Shopkeeper selection)
├── login.html            # User login page
├── register.html         # User registration page
├── categories.html       # Browse service categories
├── shops.html            # List shops by category
├── services.html         # Browse services for a shop
├── book.html             # Appointment booking form
├── my_bookings.html      # Customer booking history & cancellation
├── shop_dashboard.html   # Shopkeeper dashboard
├── shop_bookings.html    # Shopkeeper daily queue view
├── shop_services.html    # Manage shop services
├── upload_shop.html      # Shop registration/listing page
├── style.css             # Styling
└── script.js             # Client-side JavaScript


Run Locally (XAMPP)
Install XAMPP and start Apache and MySQL.
Clone this repository into your htdocs folder:
git clone [https://github.com/RajputVishal04/spotbook.git](https://github.com/RajputVishal04/spotbook.git)
Open phpMyAdmin (http://localhost/phpmyadmin), create a new database, and import database_setup.sql.
Open the database connection file inside the backend/ folder and update the MySQL host, username, password, and database name to match your local setup.
Visit http://localhost/spotbook in your browser.
Demo Accounts

Verify these test credentials on the live site before keeping them public, and never store real personal data in demo accounts.

Customer: username: admine | password: 123
Shopkeeper: username: admire | password: 123
Future Enhancements
Automated email and SMS appointment reminders
Online payment gateway integration and invoice generation
Customer reviews, ratings, and location-based search
Migration to a RESTful API backend and modern frontend framework