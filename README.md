# Ghouri Pharmacy - Online Pharmacy Management System

A full online pharmacy system with a customer storefront and an admin panel for inventory, orders and prescription review.

**Client:** Ghouri Pharmacy
**Developer:** Anam Shahbaz
**Agency:** Code Saviours (SMC-Private) Limited

> This project runs **locally on XAMPP**. There is no live deployment link.

## Tech Stack

- HTML5, CSS3, Bootstrap 5
- PHP 8 (mysqli, prepared statements)
- MySQL
- JavaScript (small UI helpers)

## Features

### Customer
- Register, login, logout, and edit profile
- Browse medicines by category and search by name
- Medicine detail page with stock status and prescription flag
- Session-based shopping cart (add, update, remove)
- Checkout with delivery address and prescription upload (JPG, PNG, PDF)
- Order history with order status and prescription review status

### Admin
- Separate admin login and session
- Manage medicines (add, edit, delete, image upload, expiry date, prescription flag)
- Manage categories
- Manage orders (Pending, Processing, Shipped, Delivered)
- Review prescriptions (view file, approve, reject)
- View registered customers
- Dashboard: low-stock alert, expiry alert, sales report (orders, revenue, top 5 best sellers)

### Security
- Passwords hashed with `password_hash()`
- All database queries use prepared statements
- Admin pages protected by a session check, separate from customer sessions
- Stock can never go negative: checked first, and enforced inside a database transaction
- Prescription files are private: blocked from direct access and served only to a logged-in admin

## Screenshots

### Customer Storefront

| | |
|---|---|
| ![Home](screenshots/Home1.png) | ![Home (continued)](screenshots/Home2.png) |
| ![Medicines](screenshots/Medicines.png) | ![Medicine detail](screenshots/medicine_detail.png) |
| ![Cart](screenshots/Add%20to%20Cart.png) | ![Checkout](screenshots/checkout.png) |
| ![My orders](screenshots/my%20orders.png) | |

### Admin Panel

| | |
|---|---|
| ![Admin login](screenshots/admin-login.png) | ![Dashboard](screenshots/admin-dashboard.png) |
| ![Admin medicines](screenshots/admin-medicine.png) | ![Admin orders](screenshots/admin-orders.png) |
| ![Prescriptions](screenshots/admin-prescriptions.png) | |

## Local Setup (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) (PHP 8 or newer) and start **Apache** and **MySQL**.
2. Place this project in `C:\xampp\htdocs\ghouri_pharmacy`.
3. Open `http://localhost/phpmyadmin` and create a database named `ghouri_pharmacy` (collation `utf8mb4_general_ci`).
4. Import `database/ghouri_pharmacy.sql` into that database.
5. Check `config/db.php` (defaults: host `localhost`, user `root`, empty password).
6. Make sure `uploads/medicines/` and `uploads/prescriptions/` exist.
7. Open `http://localhost/ghouri_pharmacy/`.

### Creating the first admin

Passwords are stored hashed, so the first admin account has to be created with a PHP script.
Create a temporary `create_admin.php` in the project root that runs `password_hash()` on your chosen password and inserts a row into the `admins` table. Open it once in the browser, then **delete it**.
The admin panel is at `http://localhost/ghouri_pharmacy/admin/login.php`.

## Database

Six tables: `categories`, `medicines`, `customers`, `orders`, `order_items`, `admins`.
`order_items.price_at_purchase` stores the price at the time of purchase, so order history stays correct if a medicine's price changes later.

## Brand Colors

Green and white. The colors are CSS variables at the top of `assets/css/style.css`, so they can be changed in one place when the final logo is supplied.

## Known Limitations

- Stock is not returned when a prescription is rejected.
- Medicine images are placeholders and can be replaced from the admin panel.
- Live deployment was intentionally skipped for this project.