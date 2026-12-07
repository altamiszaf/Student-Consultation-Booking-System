-- Student Consultation Booking System database
CREATE DATABASE IF NOT EXISTS scbs_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE scbs_db;

CREATE TABLE users (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('Student','Lecturer') NOT NULL,
  student_id VARCHAR(30) UNIQUE DEFAULT NULL,
  staff_id VARCHAR(30) UNIQUE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_role (role)
) ENGINE=InnoDB;

CREATE TABLE consultation_slots (
  slot_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lecturer_id INT UNSIGNED NOT NULL,
  consultation_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  consultation_type ENUM('Face-to-Face','Online') NOT NULL,
  location VARCHAR(255) DEFAULT NULL,
  meeting_link VARCHAR(500) DEFAULT NULL,
  availability_status ENUM('Available','Unavailable') NOT NULL DEFAULT 'Available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_slot_lecturer FOREIGN KEY (lecturer_id)
    REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_slot_time CHECK (end_time > start_time),
  CONSTRAINT chk_consultation_details CHECK (
    (consultation_type='Online' AND meeting_link IS NOT NULL AND meeting_link<>'' AND location IS NULL)
    OR
    (consultation_type='Face-to-Face' AND location IS NOT NULL AND location<>'' AND meeting_link IS NULL)
  ),
  INDEX idx_lecturer_date (lecturer_id, consultation_date),
  INDEX idx_slot_availability (availability_status, consultation_date),
  UNIQUE KEY uq_lecturer_slot (lecturer_id, consultation_date, start_time, end_time)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  booking_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  slot_id INT UNSIGNED NOT NULL,
  booking_reason TEXT NOT NULL,
  status ENUM('Pending','Approved','Rejected','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  active_slot_id INT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN status IN ('Pending','Approved','Completed') THEN slot_id ELSE NULL END
  ) STORED,
  CONSTRAINT fk_booking_student FOREIGN KEY (student_id)
    REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_booking_slot FOREIGN KEY (slot_id)
    REFERENCES consultation_slots(slot_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  UNIQUE KEY uq_active_booking (active_slot_id),
  INDEX idx_student_booking (student_id),
  INDEX idx_booking_status (status),
  INDEX idx_booking_slot (slot_id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notification_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_user_notification (user_id, is_read)
) ENGINE=InnoDB;
