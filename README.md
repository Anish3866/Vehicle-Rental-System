# 🚗 Vehicle Rental System

A web-based vehicle rental platform that makes finding, booking, and managing rental vehicles easier. The system provides customers with a convenient way to explore available vehicles and submit rental bookings, while administrators can manage vehicles, users, and booking operations through a dedicated dashboard.

<p align="center">
  <img src="https://img.shields.io/badge/PHP-Backend-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/JavaScript-Frontend-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" alt="JavaScript">
  <img src="https://img.shields.io/badge/CSS3-Styling-1572B6?style=for-the-badge&logo=css3&logoColor=white" alt="CSS3">
</p>

---

## 📌 Overview

The **Vehicle Rental System** is designed to simplify the process of renting vehicles through an organized online platform.

Customers can browse available vehicles, explore vehicle details, select rental dates, and submit booking requests. The system calculates rental costs based on the selected rental period and checks vehicle availability to prevent overlapping bookings.

Administrators have access to a dedicated dashboard where they can monitor system activities, manage vehicle listings, oversee customer accounts, and handle rental bookings.

The project aims to provide a structured, user-friendly, and efficient solution for managing vehicle rental operations.

## ✨ Features

### 👤 Customer Features

- **User Registration:** Create a new customer account.
- **Secure Authentication:** Log in and log out of the system.
- **Vehicle Browsing:** Explore available rental vehicles.
- **Vehicle Categories:** Browse two-wheelers and four-wheelers separately.
- **Vehicle Details:** View vehicle information, images, descriptions, and rental prices.
- **Online Booking:** Submit rental requests by selecting pickup and return dates.
- **Automatic Price Calculation:** Calculate rental duration and total rental cost.
- **Availability Validation:** Prevent booking vehicles that are already reserved for overlapping dates.
- **My Bookings:** View personal booking records and their current status.
- **Account Management:** Access and manage account information.

### 🛠️ Administrator Features

- **Admin Dashboard:** View an overview of users, vehicles, and bookings.
- **User Management:** Monitor registered customers and their account status.
- **Vehicle Management:** Manage vehicle information and availability.
- **Booking Management:** Review and manage customer booking requests.
- **Booking Status Tracking:** Monitor pending, confirmed, completed, and cancelled bookings.
- **Inventory Overview:** Track available, rented, and maintenance vehicles.

## 🏗️ System Architecture

The following diagram illustrates the overall structure of the project and the relationships between its major components.

[![Vehicle Rental System Architecture](https://gitdiagram.com/Anish3866/Vehicle-Rental-System/diagram.png)](https://gitdiagram.com/Anish3866/Vehicle-Rental-System)

<p align="center">
  <i>Click the diagram to explore the interactive system architecture.</i>
</p>

## 🧰 Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Server-side programming and application logic |
| MySQL | Database management and data storage |
| HTML5 | Webpage structure |
| CSS3 | Styling and responsive layouts |
| JavaScript | Client-side interactions and dynamic functionality |
| MySQLi | PHP-to-MySQL database connectivity |
| XAMPP | Local development environment |

## 📂 Project Structure

```text
Vehicle-Rental-System/
│
├── admin/                 # Admin dashboard and management
│   └── includes/          # Admin-specific components
│
├── css/                   # Stylesheets
├── database/              # Database-related files
├── images/                # Project images and assets
├── includes/              # Shared PHP components
├── js/                    # JavaScript files
├── uploads/               # Uploaded vehicle images
│
├── index.php              # Homepage
├── about.php              # About page
├── vehicles.php           # Vehicle listings
├── vehicle-details.php    # Vehicle details
├── booking.php            # Vehicle booking
├── contact.php            # Contact page
│
├── login.php              # User login
├── register.php           # User registration
├── logout.php             # Logout functionality
├── my-account.php         # Customer account
├── my-bookings.php        # Customer booking history
│
└── README.md              # Project documentation
```

## ⚙️ Installation and Setup

Follow these steps to run the project on your local machine.

### Prerequisites

Make sure you have installed:

- [XAMPP](https://www.apachefriends.org/)
- A web browser
- A code editor (VS Code recommended)

### 1. Clone the Repository

Open your terminal and execute:

```bash
git clone https://github.com/Anish3866/Vehicle-Rental-System.git
```

### 2. Move the Project

Move the downloaded project folder into the XAMPP `htdocs` directory.

For example:

```text
C:/xampp/htdocs/Vehicle-Rental-System/
```

### 3. Start XAMPP Services

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### 4. Create the Database

1. Open [phpMyAdmin](http://localhost/phpmyadmin/).
2. Create a database named:

```sql
vehicle_rental
```

3. Import the database SQL file provided in the project's `database` directory.

### 5. Configure Database Connection

Check the database configuration in:

```text
includes/config.php
```

Update the database credentials if necessary to match your local MySQL configuration.

### 6. Run the Application

Open your browser and visit:

```text
http://localhost/Vehicle-Rental-System/
```

The application should now be accessible locally.

## 🔄 How It Works

The general customer workflow is:

1. **Browse Vehicles:** Explore available rental vehicles.
2. **Select a Vehicle:** View its specifications, images, and rental price.
3. **Choose Rental Dates:** Select the start and end dates.
4. **Calculate Rental Cost:** The system calculates the rental duration and total amount.
5. **Submit Booking:** Submit the booking request.
6. **Admin Approval:** The administrator reviews the booking request.
7. **Track Booking:** Customers can check their booking status through their accounts.

## 🔐 Authentication and Access Control

The system provides separate access for customers and administrators.

- Customers can register, log in, browse vehicles, and manage their bookings.
- Administrators have access to administrative functionalities.
- Login sessions are used to maintain authenticated user access.
- Account status is checked before allowing customers to submit bookings.

## 🎯 Project Objectives

- Develop a practical web-based vehicle rental platform.
- Simplify vehicle browsing and booking operations.
- Automate rental cost calculations.
- Prevent conflicting vehicle reservations.
- Provide centralized vehicle and booking management.
- Improve the overall organization of rental operations.

## 🚀 Future Enhancements

Some potential improvements for future versions include:

- Online payment gateway integration.
- Email and SMS booking notifications.
- Advanced search and filtering options.
- Vehicle reviews and ratings.
- Booking cancellation and refund management.
- Interactive analytics and revenue reports.
- Improved mobile experience.

## 👨‍💻 Author

**Anish**

- GitHub: [@Anish3866](https://github.com/Anish3866)
- Project Repository: [Vehicle Rental System](https://github.com/Anish3866/Vehicle-Rental-System)

---

<p align="center">
  <b>Vehicle Rental System</b>
  <br>
  Making vehicle rental management simpler and more convenient.
</p>