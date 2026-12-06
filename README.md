# 🏨 Hotel and Resort Reservation System (PHP + MySQL) — Free Capstone / Thesis Reference

A complete, working **Hotel and Resort Reservation System**: a public online booking page with real-time room availability, booking reference lookup for guests, and a front desk side for confirming, check-in with room assignment, extra charges, payments, check-out with a printable folio, an availability calendar and revenue / occupancy reports.
Comes with a **Chapter 1–5 documentation template**, ERD, DFD, flowchart, and user manual.
Free to use as a **reference or starting point** for your capstone or thesis project.

![Dashboard](screenshots/02-dashboard.png)

## ⬇️ Download

Click the green **Code** button → **Download ZIP**, then extract it. Everything (code, database, documentation) is inside.

## ✨ Features

| Module | What it does |
|---|---|
| 🌐 Online Booking | Guests pick dates and guests, see only room types still available for those dates, and book with no account |
| 🔎 Booking Lookup | Guests check their booking status with the reference number and email |
| 🛎️ Front Desk | Confirm or cancel, check-in with room assignment (no double booking), walk-in bookings |
| 💳 Charges & Payments | Extra charges (meals, extra bed, tours), payments with method and reference, running balance |
| 🧾 Folio & Check-out | Printable guest folio; check-out only when fully paid; room freed automatically |
| 📅 Availability Calendar | 14-day room grid showing booked and occupied nights |
| 📈 Reports | Revenue, collections, occupancy rate, bookings per room type and source |
| 🛡️ Admin | User accounts with roles, system settings, audit log of every action |

Security basics are built in: prepared statements (no SQL injection), output escaping (no XSS), CSRF tokens on every form, hashed passwords and role-based access.

## 🛠️ Installation (XAMPP)

1. Install **[XAMPP](https://www.apachefriends.org/)** and start **Apache** and **MySQL**.
2. Copy the `source-code/hotel` folder to `C:\xampp\htdocs\`.
3. Open **http://localhost/phpmyadmin** → **Import** → choose `database/hotel_db.sql` → **Import**.
4. Open **http://localhost/hotel**.

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Front Desk | `frontdesk` | `frontdesk123` |

> Guests book from **http://localhost/hotel/book.php** (no login) and check their booking at **booking.php** using the reference number and email. The login page also has links to both.

> Works offline: Bootstrap and icons are included, so no internet is needed during your defense.

## 📁 What's inside

```
source-code/hotel/   PHP source code (copy this to htdocs)
database/hotel_db.sql   Database with sample data
documentation/
  Chapter-1-to-5-Template.docx / .pdf   Editable thesis template with guide notes
  User-Manual.docx / .pdf               Step-by-step user manual
  diagrams/                             ERD, Context Diagram, DFD Level 1, System Flowchart
screenshots/             Screens of every main page
```

## 📝 About the documentation template

The template already contains the system-specific parts (objectives, scope, ERD, DFD, flowchart, data dictionary, tools, test cases). Parts that **must be your own** are marked with yellow **GUIDE** boxes:

- Background of the study → interview **your** target organization
- Chapter 2 (Related Literature and Studies) → write from **real sources you actually read**
- Evaluation results → use **your own** survey data

## ⚠️ Please use this responsibly

This project is meant to help you **learn and build faster**, not to be submitted as-is. Your panel will ask you to explain the code and the database, so study how it works:

- Understand every module before your defense (start with `book.php` (availability) and `reservation.php` (check-in to check-out))
- Customize it for your target organization and add your own features
- Follow your school's rules on using reference code

## 🧰 Built with

PHP 8 · MySQL / MariaDB · Bootstrap 5 · Bootstrap Icons · Vanilla JavaScript

## 📜 License

MIT, free for personal and educational use. See [LICENSE](LICENSE).

---

⭐ If this helped you, give the repo a star and follow the channel for more free thesis systems!
