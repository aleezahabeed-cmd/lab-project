-- Database setup for Lab Automation System
-- Run this script in phpMyAdmin or command line to recreate the electralab_db database

CREATE DATABASE IF NOT EXISTS electralab_db;
USE electralab_db;

-- Drop tables if they exist to start fresh
DROP TABLE IF EXISTS testing_records;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS testing_types;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Testing Types table
CREATE TABLE testing_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(100),
    revision VARCHAR(50),
    manufacturing_no VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Testing Records table
CREATE TABLE testing_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_id VARCHAR(12) NOT NULL UNIQUE,
    product_id VARCHAR(10) NOT NULL,
    testing_type VARCHAR(255) NOT NULL,
    result ENUM('Pass', 'Fail') NOT NULL,
    remarks TEXT,
    tested_by VARCHAR(255) NOT NULL,
    date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- Insert Default Admin User (password is 'admin123')
INSERT INTO users (name, email, password, role) VALUES ('Admin User', 'admin@electrolabpro.pk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert Default Testing Types
INSERT INTO testing_types (name) VALUES ('Voltage Test'), ('Resistance Test'), ('Load Test'), ('Safety Test');
