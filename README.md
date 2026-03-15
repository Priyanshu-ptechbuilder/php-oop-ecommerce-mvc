# php-oop-ecommerce-mvc
# PHP OOP Ecommerce System (MVC Architecture)

An Ecommerce Web Application built using **Core PHP, MySQL, Object Oriented Programming (OOP) and MVC Architecture**.

This project demonstrates how to build a scalable ecommerce application using **OOP principles and MVC design pattern**.

---
## 🚀 Features

### User Side

* **User Dashboard (Guest Access)**
  Users can access the dashboard as a guest and browse available product categories.

* **Category Browsing**
  Users can view different product categories and explore products within each category.

* **Add to Cart (Guest & Logged-in Users)**
  Products can be added to the cart even without logging in.

* **Cart Management**
  Users can:

  * View items in the cart
  * Increase or decrease product quantity
  * See the total number of items in the cart

* **Session & Cookie Management**
  Cart data is maintained using **sessions and cookies**, allowing guest users to keep their cart items before logging in.

* **Cart Persistence After Login**
  If a user adds items as a guest and later logs in, the cart items remain available and the cart count is preserved.

* **Checkout Process**
  Users can proceed to checkout from the cart page.

* **Order Placement**
  After checkout, users can place orders successfully.

* **Order History**
  Logged-in users can view their previously placed orders.

* **Order Return Option**
  Users can request a return for previously placed orders.

---

### Admin Side

* **Admin Dashboard**
  Central dashboard for managing the ecommerce system.

* **Category Management**
  Admin can:

  * Add categories
  * Update categories
  * Delete categories

* **Product Management**
  Admin can:

  * Add products
  * Update product details
  * Delete products
  * Upload product images

* **Hierarchical Product Organization**
  Products are organized in a **category-based hierarchy**, making it easy to manage and display products properly across the system.

---

## 🛠 Technologies Used

* PHP (OOP)
* MySQL
* HTML
* CSS
* JavaScript
* MVC Architecture

---

## 📂 Project Architecture

The project follows **MVC Architecture**:

Model
Handles database logic.

View
Responsible for UI.

Controller
Handles business logic and user requests.

Example structure:

/app
/controllers
/models
/views

/config
/public
/admin

---

## 🗄 Database Tables

* users
* admins
* categories
* products
* cart
* orders
* order_items
* returns

---

## ⚙ Installation

1 Clone repository

git clone https://github.com/Priyanshu-ptechbuilder/php-oop-ecommerce-mvc.git

2 Move project to server directory

Example

xampp/htdocs/

3 Import database

/database/ecommerce.sql

4 Configure database connection

/config/database.php

5 Run project

http://localhost/php-oop-ecommerce-mvc

---

## 🎯 Purpose

This project was built to practice:

* Object Oriented Programming in PHP
* MVC Architecture
* Scalable ecommerce application design
* Clean code structure

---

## 👨‍💻 Author

Priyanshu 

---

## 📜 License

Open source project for educational purposes.
