# Control Hub - Business Performance Dashboard

A comprehensive business performance management system with role-based access control, KPI tracking, report management, and real-time analytics.

## Table of Contents
- [Overview](#overview)
- [Features](#features)
- [Technology Stack](#technology-stack)
- [System Requirements](#system-requirements)
- [Installation Guide](#installation-guide)
- [Database Setup](#database-setup)
- [User Roles](#user-roles)
- [Default Login Credentials](#default-login-credentials)
- [Folder Structure](#folder-structure)
- [Troubleshooting](#troubleshooting)

##  Overview

**Control Hub** is a powerful web-based business intelligence dashboard designed to help organizations monitor, evaluate, and improve performance across multiple domains including HR, Finance, Customer Relations, Operations, and Supplier Management.

##  Features

### 1. **Role-Based Access Control**
-  **Admin**: Full system access, user management, system configuration
-  **Manager**: Team management, performance reviews, report feedback
-  **Employee**: Personal performance tracking, report submission

### 2. **Multi-Domain Evaluation**
-  **HR Module**: Employee performance, attendance, task completion
-  **Finance Module**: Revenue tracking, P&L, ROI calculations
-  **Customer Module**: Satisfaction ratings, feedback management
-  **Operations Module**: Workflow efficiency, project tracking
-  **Supplier Module**: Delivery performance, quality ratings

### 3. **KPI Builder**
- Create custom KPIs with custom weights
- Set targets and track progress
- Real-time performance scoring
- Department-specific metrics

### 4. **Report Management**
- Upload reports (PDF, Word, Excel, etc.)
- Manager/Admin review and feedback
- Status tracking (Pending, Reviewed, Approved, Rejected)
- File version control

### 5. **Analytics & Visualization**
- Interactive charts (Line, Bar, Pie)
- Performance trends
- Department comparisons
- User growth analytics

### 6. **Security Features**
- Secure password hashing
- Session timeout (5 minutes)
- Login attempt tracking
- Remember me functionality
- Audit logging

##  Technology Stack

| Component | Technology |
|-----------|------------|
| **Frontend** | HTML5, CSS3, JavaScript |
| **Styling** | Custom CSS with Font Awesome icons |
| **Charts** | Chart.js |
| **Backend** | PHP 7.4+ |
| **Database** | MySQL 5.7+ |
| **Server** | Apache/Nginx |

##  System Requirements

### Minimum Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- 256MB RAM
- 50MB disk space

##  Installation Guide

### Step 1: Clone or Download
```bash
git clone https://github.com/yourusername/control-hub.git
cd control-hub
