-- ==============================================================================
-- UICT Library AI FAQ Assistant - Database Schema & Seed Data
-- Target Database: MySQL 8.0+ / PostgreSQL Relational Database
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS logs;
DROP TABLE IF EXISTS faqs;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS unanswered_questions;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Table: Categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table: FAQs
CREATE TABLE faqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(100),
    keywords TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    times_asked INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    FULLTEXT INDEX idx_search (question, answer, keywords)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Table: Interaction Logs
CREATE TABLE logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100) NOT NULL,
    user_question TEXT NOT NULL,
    response TEXT NOT NULL,
    response_source ENUM('faq_database', 'ai_gemini', 'both') NOT NULL,
    confidence_score DECIMAL(5,2),
    user_ip VARCHAR(45),
    user_agent TEXT,
    response_time_ms INT,
    user_feedback INT NULL, -- 1 for helpful, -1 for not helpful
    feedback_comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_source (response_source),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Table: Unanswered Questions (AI Fallbacks Queue)
CREATE TABLE unanswered_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    ai_answer TEXT,
    status ENUM('pending', 'reviewed', 'added_to_faq') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    reviewed_by VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Table: Users (Admin & Staff Portal)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==============================================================================
-- DATABASE SEEDING
-- ==============================================================================

-- Seed Categories
INSERT INTO categories (name, description, icon, display_order) VALUES
('Borrowing & Circulation', 'Rules, borrowing limits, renewals, and fines.', 'BookOpen', 1),
('Digital Resources', 'Accessing the e-library, databases, and past papers.', 'Laptop', 2),
('Facilities & Services', 'Computers, printing, study rooms, and Wi-Fi.', 'Compass', 3),
('General Information', 'Opening hours, location, and library contact details.', 'Info', 4);

-- Seed FAQs
INSERT INTO faqs (question, answer, category, keywords) VALUES
('How many books can I borrow at once?', 'Undergraduate students can borrow up to 5 books at a time. Postgraduate students can borrow up to 10 books. Books are issued for a duration of 14 days.', 'Borrowing & Circulation', 'borrow limit books undergraduate postgraduate student count timing'),
('What are the library opening hours?', 'The UICT Library is open from 8:00 AM to 10:00 PM Monday to Friday, 9:00 AM to 6:00 PM on Saturdays. The library is closed on Sundays and public holidays.', 'General Information', 'opening hours time close weekend saturday sunday schedule'),
('How do I renew my borrowed books?', 'You can renew books online through the UICT student library portal, or by visiting the circulation desk. Renewals are allowed up to 3 times, provided the book is not on reserve for another user.', 'Borrowing & Circulation', 'renew extend online portal desk circulation limit'),
('What is the late return fine?', 'Late returns attract a fine of UGX 500 per day per book. Fines must be paid at the accounts department or online portal to restore full borrowing rights.', 'Borrowing & Circulation', 'late return fine penalty money ugx payment charges'),
('Can I reserve a book that is checked out?', 'Yes, you can reserve books currently checked out by another student through the library OPAC portal. You will receive an email/SMS notification when the book is returned, and it will be held for you at the circulation desk for 3 working days.', 'Borrowing & Circulation', 'reserve hold checked out opac portal return notification'),
('How do I access the e-library?', 'To access the e-library, visit the UICT Library website, click on ''E-Library Portal'', and log in using your student ID and password. Ensure your library registration is active for the current semester.', 'Digital Resources', 'access e-library electronic online login credentials website'),
('What digital resources are available?', 'The e-library offers comprehensive access to global academic databases (including IEEE, Research4Life, JSTOR), thousands of e-books, e-journals, past examination papers, and digital thesis papers.', 'Digital Resources', 'digital resources databases journals research papers past papers e-books ieee jstor'),
('Can I access the e-library off-campus?', 'Yes! The UICT e-library is accessible 24/7 off-campus. You can log into the remote-access proxy portal on the library website using your student registration credentials.', 'Digital Resources', 'off-campus remote home outside hostel access proxy website'),
('Where is the library located?', 'The UICT Library is located on the main campus block, adjacent to the Administration building and opposite the computer labs block. Look for the ''Library & Information Resource Center'' signage.', 'General Information', 'location where find building block directions campus'),
('Are there computers available in the library?', 'Yes, the Library E-Resource Lab has 50 fully connected desktop stations with high-speed internet access. These are strictly reserved for academic research, database searching, and digital assignment work.', 'Facilities & Services', 'computers desktops lab internet workstations research online'),
('Can I print or photocopy in the library?', 'Yes, printing and photocopying services are available at the library resource center. Black & white prints are UGX 200 per page, and copies are UGX 100 per page. Color printing is available at UGX 1,000 per page.', 'Facilities & Services', 'print photocopy printouts duplicate charges copy machine'),
('Who can I contact for library help?', 'You can visit the reference desk on the ground floor, call the support helpline at +256-414-220499, or send an email to library@uict.ac.ug. Our library staff is always ready to assist you.', 'General Information', 'contact help support phone email call desk assist reference'),
('What happens if I lose a library book?', 'Lost books must be replaced with the exact same edition or the latest edition. In addition, a handling fee of UGX 10,000 and any accumulated fines must be paid at the accounts office.', 'Borrowing & Circulation', 'lose lost book damage replace fee accounts office'),
('Can external users use the UICT library?', 'Yes, external researchers and alumni can use the library for reference and reading purposes at a daily fee of UGX 5,000. Note that borrowing privileges are strictly reserved for registered students and staff.', 'General Information', 'external outsiders visitors alumni fee read access'),
('Are there group discussion rooms?', 'Yes, the library has 3 dedicated group discussion rooms on the upper floor. These can be reserved at the reference desk for a maximum of 2 hours per session per group.', 'Facilities & Services', 'discussion group study rooms booking reserve session upper floor');

-- Seed Admin Users
-- Default Password for username 'admin': 'uictadmin123'
-- Pre-hashed using password_hash('uictadmin123', PASSWORD_DEFAULT)
INSERT INTO users (username, email, password_hash, role) VALUES
('admin', 'admin@uict.ac.ug', '$2y$10$w/mOly.8y6u.U365WfL0iOqM.4I1qQpEksbXG9E5IisxU9.4WfG1O', 'admin'),
('staff', 'staff@uict.ac.ug', '$2y$10$89g95N7S92gI1q6fS92fWum99Gq.3w6q9F2eWum99Gq.3w6q9F2eW', 'staff');
