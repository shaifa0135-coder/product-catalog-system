# Product Catalog System

## Project Overview
The Product Catalog System is a web-based application developed using PHP and MySQL.  
It allows users to manage products efficiently by performing CRUD operations (Create, Read, Update, Delete).  
Users can also view product details and submit reviews with ratings.

## Features
- Add new products
- View product catalog
- Edit product information
- Delete products
- View detailed product information
- Add ratings and reviews for products

## Technologies Used
- PHP
- MySQL
- HTML
- XAMPP (Local Server)

## Database Structure

### Products Table
- id (Primary Key)
- name
- price
- category
- description
- image

### Reviews Table
- id (Primary Key)
- product_id (Foreign Key)
- reviewer_name
- rating
- comment
- created_at

## Project Structure

product_catalog/
│
├── db.php
├── index.php
├── add_product.php
├── insert_product.php
├── edit_product.php
├── update_product.php
├── delete_product.php
├── product_details.php
└── add_review.php

## How to Run the Project

1. Install XAMPP.
2. Place the project folder inside the htdocs directory.
3. Start Apache and MySQL from the XAMPP control panel.
4. Create a database named `product_catalog` in phpMyAdmin.
5. Import the required tables.
6. Open the browser and go to:

http://localhost/product_catalog

## Author
Ali Anisa Shaifa

## Purpose
This project was developed as a database/web development academic project to demonstrate CRUD operations and relational database design.
