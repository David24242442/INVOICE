-- InvCentral Database Schema
CREATE DATABASE IF NOT EXISTS invcentral CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE invcentral;

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `u_id` INT AUTO_INCREMENT PRIMARY KEY,
  `u_username` VARCHAR(100) NOT NULL UNIQUE,
  `u_name` VARCHAR(200) NOT NULL,
  `u_password` VARCHAR(255) NOT NULL,
  `u_roles` TEXT DEFAULT NULL,
  `u_status` VARCHAR(20) DEFAULT 'Active',
  `admin` TINYINT(1) DEFAULT 0,
  `u_datecreated` DATETIME DEFAULT NULL,
  `u_editedtime` DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- Roles table (hierarchical)
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id` INT AUTO_INCREMENT PRIMARY KEY,
  `role_name` VARCHAR(200) NOT NULL,
  `role_parent` INT DEFAULT 0
) ENGINE=InnoDB;

-- Invoices (scanned from stores)
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invno` VARCHAR(100) DEFAULT NULL,
  `store_code` VARCHAR(20) DEFAULT NULL,
  `amt` DECIMAL(12,2) DEFAULT NULL,
  `invdate` VARCHAR(20) DEFAULT NULL,
  `entry_time` DATETIME DEFAULT NULL,
  `tillno` VARCHAR(20) DEFAULT NULL,
  `cashier` VARCHAR(200) DEFAULT NULL,
  `fullqrcode` TEXT DEFAULT NULL,
  `device_info` VARCHAR(255) DEFAULT NULL,
  `original_id` INT DEFAULT NULL,
  `sync_time` DATETIME DEFAULT NULL,
  `scanned_date` DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- Manager invoices (test bill handover)
CREATE TABLE IF NOT EXISTS `invoices_manager` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invno` VARCHAR(100) DEFAULT NULL,
  `store_code` VARCHAR(20) DEFAULT NULL,
  `amt` DECIMAL(12,2) DEFAULT NULL,
  `invdate` VARCHAR(20) DEFAULT NULL,
  `entry_time` DATETIME DEFAULT NULL,
  `tillno` VARCHAR(20) DEFAULT NULL,
  `cashier` VARCHAR(200) DEFAULT NULL,
  `fullqrcode` TEXT DEFAULT NULL,
  `device_info` VARCHAR(255) DEFAULT NULL,
  `original_id` INT DEFAULT NULL,
  `sync_time` DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- ERP data (imported from CSV)
CREATE TABLE IF NOT EXISTS `erpdata` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invno` VARCHAR(100) DEFAULT NULL,
  `store_code` VARCHAR(20) DEFAULT NULL,
  `amt` DECIMAL(12,2) DEFAULT NULL,
  `invdate` VARCHAR(20) DEFAULT NULL,
  `invtime` VARCHAR(20) DEFAULT NULL,
  `tillno` VARCHAR(20) DEFAULT NULL,
  `cashier` VARCHAR(200) DEFAULT NULL,
  `entry_time` DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- Alerts (scan anomalies)
CREATE TABLE IF NOT EXISTS `alerts` (
  `a_id` INT AUTO_INCREMENT PRIMARY KEY,
  `a_store_code` VARCHAR(20) DEFAULT NULL,
  `a_invoice` VARCHAR(100) DEFAULT NULL,
  `a_entrytime` DATETIME DEFAULT NULL,
  `tillno` VARCHAR(20) DEFAULT NULL,
  `cashier` VARCHAR(200) DEFAULT NULL,
  `a_type` VARCHAR(100) DEFAULT NULL,
  `a_details` TEXT DEFAULT NULL,
  `scanned_date` DATETIME DEFAULT NULL,
  `a_device_info` VARCHAR(255) DEFAULT NULL,
  `a_original_id` INT DEFAULT NULL,
  `a_sync_time` DATETIME DEFAULT NULL
) ENGINE=InnoDB;

-- Serial scans
CREATE TABLE IF NOT EXISTS `serial_scans` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `item_code` VARCHAR(100) DEFAULT NULL,
  `item_name` VARCHAR(255) DEFAULT NULL,
  `serial_number` VARCHAR(255) DEFAULT NULL,
  `shop_code` VARCHAR(20) DEFAULT NULL,
  `bill_no` VARCHAR(100) DEFAULT NULL,
  `bill_date` DATE DEFAULT NULL,
  `till_number` VARCHAR(20) DEFAULT NULL,
  `cashier_name` VARCHAR(200) DEFAULT NULL,
  `serial_check` CHAR(1) DEFAULT NULL
) ENGINE=InnoDB;

-- Insert default admin user (password: admin123)
INSERT INTO `users` (`u_username`, `u_name`, `u_password`, `u_roles`, `u_status`, `admin`, `u_datecreated`)
VALUES ('admin', 'Administrator', MD5('admin123'), '#2#3', 'Active', 1, NOW())
ON DUPLICATE KEY UPDATE u_username = u_username;

-- Insert default role groups
INSERT INTO `roles` (`role_name`, `role_parent`) VALUES ('Pages', 0)
ON DUPLICATE KEY UPDATE role_name = role_name;

SET @pages_id = LAST_INSERT_ID();

INSERT INTO `roles` (`role_name`, `role_parent`) VALUES ('ERP Vs Scan', @pages_id);
INSERT INTO `roles` (`role_name`, `role_parent`) VALUES ('Serial Scans', @pages_id);
