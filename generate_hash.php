<?php
// Run this script once to generate proper password hashes
// Access it at: http://evaluation-system.xo.je/generate_hash.php

echo "<h1>Password Hash Generator</h1>";
echo "<hr>";

// Generate hash for 'password123'
$password1 = 'password123';
$hash1 = password_hash($password1, PASSWORD_DEFAULT);
echo "<strong>Password: 'password123'</strong><br>";
echo "Hash: <code>$hash1</code><br>";
echo "<hr>";

// Generate hash for 'admin123'
$password2 = 'admin123';
$hash2 = password_hash($password2, PASSWORD_DEFAULT);
echo "<strong>Password: 'admin123'</strong><br>";
echo "Hash: <code>$hash2</code><br>";
echo "<hr>";

echo "<h2>SQL INSERT Statements</h2>";
echo "<pre>";
echo "-- Run these SQL statements in phpMyAdmin\n\n";

echo "-- Delete existing users (optional)\n";
echo "DELETE FROM users;\n\n";

echo "-- Insert Admin User\n";
echo "INSERT INTO users (username, email, password, full_name, role, department, status) VALUES\n";
echo "('admin', 'admin@controlhub.com', '$hash1', 'System Administrator', 'admin', 'Management', 'active');\n\n";

echo "-- Insert Manager User\n";
echo "INSERT INTO users (username, email, password, full_name, role, department, status) VALUES\n";
echo "('manager', 'manager@controlhub.com', '$hash1', 'Sarah Manager', 'manager', 'Engineering', 'active');\n\n";

echo "-- Insert Employee User\n";
echo "INSERT INTO users (username, email, password, full_name, role, department, employee_id, status) VALUES\n";
echo "('employee', 'employee@controlhub.com', '$hash1', 'John Employee', 'employee', 'Engineering', 1, 'active');\n";
echo "</pre>";

echo "<h2>Quick Fix - Run This SQL Directly:</h2>";
echo "<pre>";
echo "TRUNCATE TABLE users;\n\n";
echo "INSERT INTO users (username, email, password, full_name, role, department, status) VALUES\n";
echo "('admin', 'admin@controlhub.com', '" . password_hash('password123', PASSWORD_DEFAULT) . "', 'System Administrator', 'admin', 'Management', 'active'),\n";
echo "('manager', 'manager@controlhub.com', '" . password_hash('password123', PASSWORD_DEFAULT) . "', 'Sarah Manager', 'manager', 'Engineering', 'active'),\n";
echo "('employee', 'employee@controlhub.com', '" . password_hash('password123', PASSWORD_DEFAULT) . "', 'John Employee', 'employee', 'Engineering', 'active');\n";
echo "</pre>";
?>