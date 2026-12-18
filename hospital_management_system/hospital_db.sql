-- =====================================================
-- HOSPITAL MANAGEMENT SYSTEM
-- DATABASE: hospital_db
-- =====================================================
CREATE DATABASE IF NOT EXISTS hospital_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
USE hospital_db;
-- 1. USERS TABLE
CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'Admin',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
-- 2. PATIENTS TABLE
CREATE TABLE patients (
    patient_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    gender VARCHAR(10),
    age INT UNSIGNED,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_patient_name (full_name),
    INDEX idx_patient_date (created_at)
) ENGINE=InnoDB;
-- 3. DOCTORS TABLE
CREATE TABLE doctors (
    doctor_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    specialization VARCHAR(100),
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_doctor_name (full_name)
) ENGINE=InnoDB;
-- 4. APPOINTMENTS TABLE
CREATE TABLE appointments (
    appointment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_appointment_date (appointment_date),
    CONSTRAINT fk_appointment_patient
    FOREIGN KEY (patient_id)
    REFERENCES patients(patient_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
    CONSTRAINT fk_appointment_doctor
    FOREIGN KEY (doctor_id)
    REFERENCES doctors(doctor_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;
-- 5. MEDICAL RECORDS TABLE
CREATE TABLE medical_records (
    record_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    diagnosis TEXT NOT NULL,
    treatment TEXT,
    record_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_record_patient (patient_id),
    INDEX idx_record_doctor (doctor_id),
    INDEX idx_record_date (record_date),
    CONSTRAINT fk_record_patient
    FOREIGN KEY (patient_id)
    REFERENCES patients(patient_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
    CONSTRAINT fk_record_doctor
    FOREIGN KEY (doctor_id)
    REFERENCES doctors(doctor_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;
-- 6. BILLING TABLE
CREATE TABLE bills (
    bill_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(30) NOT NULL UNIQUE,
    patient_id INT UNSIGNED NOT NULL,
    appointment_id INT UNSIGNED,
    issued_by INT UNSIGNED,
    amount DECIMAL(12,2) NOT NULL,
    paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance DECIMAL(12,2)
    GENERATED ALWAYS AS (amount - paid_amount) STORED,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    payment_method VARCHAR(30),
    description TEXT,
    bill_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_bill_patient (patient_id),
    INDEX idx_bill_date (bill_date),
    INDEX idx_bill_status (payment_status),
    CONSTRAINT chk_bill_amount
    CHECK (amount >= 0),
    CONSTRAINT chk_paid_amount
    CHECK (paid_amount >= 0 AND paid_amount <= amount),
    CONSTRAINT fk_bill_patient
    FOREIGN KEY (patient_id)
    REFERENCES patients(patient_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
    CONSTRAINT fk_bill_appointment
    FOREIGN KEY (appointment_id)
    REFERENCES appointments(appointment_id)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
    CONSTRAINT fk_bill_user
    FOREIGN KEY (issued_by)
    REFERENCES users(user_id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB;
-- DEFAULT ADMIN ACCOUNT
-- Username: admin
-- Temporary password: Admin@123
INSERT INTO users (
    username,
    password_hash,
    role,
    is_active
)
VALUES (
    'admin',
    '$2y$12$Tmdy085mgtmd15y6ex6aeOnyBj9dMoVHeb5zzH5kOv0hRGWGuHobW',
    'Admin',
    1
)
ON DUPLICATE KEY UPDATE username = VALUES(username);
-- =====================================================
-- DATABASE CREATION COMPLETED
-- =====================================================