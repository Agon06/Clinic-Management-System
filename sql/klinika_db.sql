DROP DATABASE IF EXISTS klinika_db;
CREATE DATABASE klinika_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE klinika_db;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_roles FOREIGN KEY (role_id) REFERENCES roles(id)
);

CREATE TABLE login_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45),
    logged_at DATETIME NOT NULL,
    CONSTRAINT fk_logs_users FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120),
    phone VARCHAR(30) NOT NULL,
    birth_date DATE,
    gender VARCHAR(20),
    address TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATETIME NOT NULL,
    reason TEXT,
    status VARCHAR(30) NOT NULL DEFAULT 'Scheduled',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_appointments_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_appointments_doctor FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE medical_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    record_code VARCHAR(40) NOT NULL UNIQUE,
    diagnosis TEXT NOT NULL,
    treatment TEXT,
    visit_date DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_records_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_records_doctor FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    medication VARCHAR(150) NOT NULL,
    dosage VARCHAR(100) NOT NULL,
    instructions TEXT,
    prescribed_date DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_prescriptions_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_prescriptions_doctor FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE lab_tests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    test_name VARCHAR(150) NOT NULL,
    result_text TEXT,
    test_date DATE NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tests_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_tests_doctor FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Paid',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

INSERT INTO roles (id, role_name) VALUES
    (1, 'Admin'),
    (2, 'Doktor'),
    (3, 'Recepsionist');

INSERT INTO users (id, role_id, full_name, username, password, email, is_active, created_at, updated_at) VALUES
    (1, 1, 'Albert Krasniqi', 'albert', '$2y$10$rlonymrC2.P1VOsl/1c/LOtx2iP/5K1kXlI62h64xaatok.368kzq', 'albert@clinicos.local', 1, '2024-01-05 08:00:00', '2026-05-10 08:00:00'),
    (2, 1, 'Liridona Gashi', 'liridona', '$2y$10$gkkNj/tB2SNPf8sO5NeqlusWh2p6nE/dOaD/2M7aC36ovg2R5BWdG', 'liridona@clinicos.local', 1, '2024-02-08 08:00:00', '2026-05-10 08:00:00'),
    (3, 1, 'Bujar Hoxha', 'bujar', '$2y$10$hL5QVKSqlZjwYct4POi/nu4Y88oR5PJ23BYZxPoEns600KFRHj0LO', 'bujar@clinicos.local', 1, '2024-03-12 08:00:00', '2026-05-10 08:00:00'),
    (4, 2, 'Agon Berisha', 'agon', '$2y$10$jFRzgZOCEZDCKB7SfFfqQ.d2u79s9vHgg5GFlkxO7JfpIOPwG9SpG', 'agon@clinicos.local', 1, '2024-01-15 09:00:00', '2026-05-10 08:00:00'),
    (5, 2, 'Dren Kelmendi', 'dren', '$2y$10$9JMzjMvNNtYcup7hADAILuDlQw1GJZ4nnPqPOLqF.OVVbkwR7VBQq', 'dren@clinicos.local', 1, '2024-02-15 09:00:00', '2026-05-10 08:00:00'),
    (6, 2, 'Vesa Shala', 'vesa', '$2y$10$TAVhXWGR/c7FMWoWyizsMuWqRiv8tlOoYjmC0.QY4FflZ.XLS2T.K', 'vesa@clinicos.local', 1, '2024-04-10 09:00:00', '2026-05-10 08:00:00'),
    (7, 3, 'Amar Rexhepi', 'amar', '$2y$10$XwlSzQA9GS2TMk38TbQKS.qTh2etSO/dass2N9jf/Cw5yfOvLozAu', 'amar@clinicos.local', 1, '2024-05-02 07:45:00', '2026-05-10 08:00:00');

INSERT INTO patients (id, full_name, email, phone, birth_date, gender, address, created_at) VALUES
    (1, 'Arta Hoxha', 'arta.hoxha@klinika.local', '044100001', '1994-02-14', 'Femer', 'Prishtine', '2023-01-12 09:10:00'),
    (2, 'Blerim Gashi', 'blerim.gashi@klinika.local', '044100002', '1988-07-22', 'Mashkull', 'Gjilan', '2023-02-03 10:20:00'),
    (3, 'Drita Krasniqi', 'drita.krasniqi@klinika.local', '044100003', '1991-11-04', 'Femer', 'Ferizaj', '2023-02-18 11:00:00'),
    (4, 'Luan Berisha', 'luan.berisha@klinika.local', '044100004', '1985-06-09', 'Mashkull', 'Prizren', '2023-03-06 08:40:00'),
    (5, 'Mimoza Rexhepi', 'mimoza.rexhepi@klinika.local', '044100005', '1997-09-19', 'Femer', 'Peje', '2023-04-14 12:15:00'),
    (6, 'Valon Shala', 'valon.shala@klinika.local', '044100006', '1979-12-01', 'Mashkull', 'Mitrovice', '2023-05-01 13:30:00'),
    (7, 'Ariana Kelmendi', 'ariana.kelmendi@klinika.local', '044100007', '2000-03-25', 'Femer', 'Prishtine', '2023-05-16 14:20:00'),
    (8, 'Gent Dervishi', 'gent.dervishi@klinika.local', '044100008', '1993-01-08', 'Mashkull', 'Gjakove', '2023-06-07 15:10:00'),
    (9, 'Vjosa Mehmeti', 'vjosa.mehmeti@klinika.local', '044100009', '1986-05-17', 'Femer', 'Gjilan', '2023-07-11 09:05:00'),
    (10, 'Kushtrim Hyseni', 'kushtrim.hyseni@klinika.local', '044100010', '1995-10-12', 'Mashkull', 'Podujeve', '2023-08-02 16:00:00'),
    (11, 'Flutura Zeka', 'flutura.zeka@klinika.local', '044100011', '1992-08-28', 'Femer', 'Prizren', '2023-09-21 08:25:00'),
    (12, 'Besnik Morina', 'besnik.morina@klinika.local', '044100012', '1983-04-15', 'Mashkull', 'Ferizaj', '2023-10-13 10:05:00'),
    (13, 'Yllka Mustafa', 'yllka.mustafa@klinika.local', '044100013', '1999-06-30', 'Femer', 'Peje', '2023-11-08 11:35:00'),
    (14, 'Arbenita Selimi', 'arbenita.selimi@klinika.local', '044100014', '1990-02-09', 'Femer', 'Prishtine', '2023-12-05 12:00:00'),
    (15, 'Fisnik Thaqi', 'fisnik.thaqi@klinika.local', '044100015', '1987-01-18', 'Mashkull', 'Mitrovice', '2024-01-17 13:20:00'),
    (16, 'Rina Podrimja', 'rina.podrimja@klinika.local', '044100016', '1996-03-11', 'Femer', 'Prishtine', '2024-02-14 14:55:00'),
    (17, 'Petrit Gjonbalaj', 'petrit.gjonbalaj@klinika.local', '044100017', '1981-09-07', 'Mashkull', 'Gjakove', '2024-03-19 08:45:00'),
    (18, 'Albina Tahiri', 'albina.tahiri@klinika.local', '044100018', '2001-12-02', 'Femer', 'Gjilan', '2024-04-22 09:30:00'),
    (19, 'Korab Hasani', 'korab.hasani@klinika.local', '044100019', '1994-07-13', 'Mashkull', 'Vushtrri', '2024-05-09 10:15:00'),
    (20, 'Donika Pllana', 'donika.pllana@klinika.local', '044100020', '1989-11-23', 'Femer', 'Prizren', '2024-06-18 11:45:00'),
    (21, 'Shpetim Kastrati', 'shpetim.kastrati@klinika.local', '044100021', '1984-05-26', 'Mashkull', 'Ferizaj', '2024-08-27 14:40:00'),
    (22, 'Elona Bytyqi', 'elona.bytyqi@klinika.local', '044100022', '1998-04-01', 'Femer', 'Prishtine', '2024-10-10 09:50:00'),
    (23, 'Trimor Ahmeti', 'trimor.ahmeti@klinika.local', '044100023', '1991-08-16', 'Mashkull', 'Gjilan', '2025-01-06 10:05:00'),
    (24, 'Saranda Kica', 'saranda.kica@klinika.local', '044100024', '1997-10-06', 'Femer', 'Prishtine', '2025-03-12 12:35:00');

INSERT INTO appointments (id, patient_id, doctor_id, appointment_date, reason, status, created_at) VALUES
    (1, 1, 5, '2025-01-08 09:00:00', 'Kontroll periodik', 'Completed', '2025-01-08 08:00:00'),
    (2, 2, 6, '2025-01-19 14:30:00', 'Dhimbje koke', 'Cancelled', '2025-01-19 08:00:00'),
    (3, 3, 5, '2025-02-08 09:00:00', 'Kontroll laboratorik', 'Completed', '2025-02-08 08:00:00'),
    (4, 4, 6, '2025-02-19 14:30:00', 'Terapi mujore', 'Confirmed', '2025-02-19 08:00:00'),
    (5, 5, 5, '2025-03-08 09:00:00', 'Kontroll pas trajtimit', 'Completed', '2025-03-08 08:00:00'),
    (6, 6, 6, '2025-03-19 14:30:00', 'Kontroll periodik', 'Cancelled', '2025-03-19 08:00:00'),
    (7, 7, 5, '2025-04-08 09:00:00', 'Dhimbje koke', 'Completed', '2025-04-08 08:00:00'),
    (8, 8, 6, '2025-04-19 14:30:00', 'Kontroll laboratorik', 'Confirmed', '2025-04-19 08:00:00'),
    (9, 9, 5, '2025-05-08 09:00:00', 'Terapi mujore', 'Completed', '2025-05-08 08:00:00'),
    (10, 10, 6, '2025-05-19 14:30:00', 'Kontroll pas trajtimit', 'Cancelled', '2025-05-19 08:00:00'),
    (11, 11, 5, '2025-06-08 09:00:00', 'Kontroll periodik', 'Completed', '2025-06-08 08:00:00'),
    (12, 12, 6, '2025-06-19 14:30:00', 'Dhimbje koke', 'Confirmed', '2025-06-19 08:00:00'),
    (13, 13, 5, '2025-07-08 09:00:00', 'Kontroll laboratorik', 'Completed', '2025-07-08 08:00:00'),
    (14, 14, 6, '2025-07-19 14:30:00', 'Terapi mujore', 'Cancelled', '2025-07-19 08:00:00'),
    (15, 15, 5, '2025-08-08 09:00:00', 'Kontroll pas trajtimit', 'Completed', '2025-08-08 08:00:00'),
    (16, 16, 6, '2025-08-19 14:30:00', 'Kontroll periodik', 'Confirmed', '2025-08-19 08:00:00'),
    (17, 17, 5, '2025-09-08 09:00:00', 'Dhimbje koke', 'Completed', '2025-09-08 08:00:00'),
    (18, 18, 6, '2025-09-19 14:30:00', 'Kontroll laboratorik', 'Cancelled', '2025-09-19 08:00:00'),
    (19, 19, 5, '2025-10-08 09:00:00', 'Terapi mujore', 'Completed', '2025-10-08 08:00:00'),
    (20, 20, 6, '2025-10-19 14:30:00', 'Kontroll pas trajtimit', 'Confirmed', '2025-10-19 08:00:00'),
    (21, 21, 5, '2025-11-08 09:00:00', 'Kontroll periodik', 'Completed', '2025-11-08 08:00:00'),
    (22, 22, 6, '2025-11-19 14:30:00', 'Dhimbje koke', 'Cancelled', '2025-11-19 08:00:00'),
    (23, 23, 5, '2025-12-08 09:00:00', 'Kontroll laboratorik', 'Completed', '2025-12-08 08:00:00'),
    (24, 24, 6, '2025-12-19 14:30:00', 'Terapi mujore', 'Confirmed', '2025-12-19 08:00:00'),
    (25, 5, 4, '2026-05-10 10:00:00', 'Kontroll i dites', 'Confirmed', '2026-05-10 08:00:00'),
    (26, 8, 4, '2026-05-10 13:30:00', 'Vizite kontrolli', 'Confirmed', '2026-05-10 08:00:00'),
    (27, 11, 5, '2026-05-11 11:00:00', 'Kontroll i planifikuar', 'Confirmed', '2026-05-11 08:00:00'),
    (28, 14, 6, '2026-05-12 15:00:00', 'Konsultim specialistik', 'Confirmed', '2026-05-12 08:00:00'),
    (29, 17, 4, '2026-05-14 09:30:00', 'Analize pas trajtimit', 'Confirmed', '2026-05-14 08:00:00'),
    (30, 20, 5, '2026-05-15 12:00:00', 'Kontroll javor', 'Scheduled', '2026-05-15 08:00:00'),
    (31, 22, 4, '2026-05-16 10:30:00', 'Konsulte e radhes', 'Scheduled', '2026-05-16 08:00:00'),
    (32, 24, 6, '2026-05-17 16:00:00', 'Rikontroll', 'Scheduled', '2026-05-17 08:00:00');

INSERT INTO medical_records (id, patient_id, doctor_id, record_code, diagnosis, treatment, visit_date, created_at) VALUES
    (1, 1, 4, 'MR-202401-ARTA', 'Migrene episodike', 'Hidratim dhe terapi e lehte', '2025-01-08', '2025-01-08 09:30:00'),
    (2, 5, 4, 'MR-202402-MIMO', 'Infeksion sezonal', 'Antibiotik 5 dite', '2025-03-08', '2025-03-08 10:00:00'),
    (3, 8, 5, 'MR-202403-GENT', 'Tension i larte', 'Kontroll javor dhe dieta', '2025-04-19', '2025-04-19 15:00:00'),
    (4, 12, 6, 'MR-202404-BESN', 'Dhimbje shpinee', 'Fizioterapi dhe qetesues', '2025-06-19', '2025-06-19 15:00:00'),
    (5, 17, 4, 'MR-202405-PETR', 'Alergji pranverore', 'Antihistaminik 10 dite', '2026-05-14', '2026-05-14 10:00:00');

INSERT INTO prescriptions (id, patient_id, doctor_id, medication, dosage, instructions, prescribed_date, created_at) VALUES
    (1, 1, 4, 'Paracetamol', '500mg', '1 tablete pas ushqimit, 3 here ne dite', '2025-01-08', '2025-01-08 09:45:00'),
    (2, 5, 4, 'Amoxicillin', '500mg', '2 here ne dite per 5 dite', '2025-03-08', '2025-03-08 10:05:00'),
    (3, 8, 5, 'Captopril', '25mg', '1 here ne mengjes', '2025-04-19', '2025-04-19 15:05:00'),
    (4, 12, 6, 'Ibuprofen', '400mg', 'Kur ka dhimbje, maksimumi 2 ne dite', '2025-06-19', '2025-06-19 15:10:00'),
    (5, 17, 4, 'Cetirizine', '10mg', '1 here ne dite per 10 dite', '2026-05-14', '2026-05-14 10:10:00');

INSERT INTO lab_tests (id, patient_id, doctor_id, test_name, result_text, test_date, status, created_at) VALUES
    (1, 2, 4, 'Analiza e gjakut', 'Parametrat ne kufij normal', '2025-02-08', 'Completed', '2025-02-08 11:00:00'),
    (2, 6, 5, 'Sheqeri ne gjak', 'Vlere pak mbi mesatare', '2025-03-19', 'Completed', '2025-03-19 15:00:00'),
    (3, 11, 6, 'CRP', 'Shenje inflamatore te lehta', '2025-06-08', 'Delivered', '2025-06-08 10:30:00'),
    (4, 18, 4, 'Analiza hormonale', 'Rezultat ne proces verifikimi', '2025-09-19', 'Pending', '2025-09-19 16:00:00'),
    (5, 22, 4, 'Panel hepatik', 'Rezultati pritet neser', '2026-05-16', 'Pending', '2026-05-16 11:00:00');

INSERT INTO payments (id, patient_id, amount, payment_date, payment_method, status, notes, created_at) VALUES
    (1, 1, 20.00, '2025-01-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-01-11 10:00:00'),
    (2, 2, 50.00, '2025-01-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-01-17 10:00:00'),
    (3, 3, 100.00, '2025-01-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-01-23 10:00:00'),
    (4, 4, 20.00, '2025-02-11', 'Cash', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-02-11 10:00:00'),
    (5, 5, 50.00, '2025-02-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-02-17 10:00:00'),
    (6, 6, 100.00, '2025-02-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-02-23 10:00:00'),
    (7, 7, 20.00, '2025-03-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-03-11 10:00:00'),
    (8, 8, 50.00, '2025-03-17', 'Card', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-03-17 10:00:00'),
    (9, 9, 100.00, '2025-03-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-03-23 10:00:00'),
    (10, 10, 20.00, '2025-04-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-04-11 10:00:00'),
    (11, 11, 50.00, '2025-04-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-04-17 10:00:00'),
    (12, 12, 100.00, '2025-04-23', 'Transfer', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-04-23 10:00:00'),
    (13, 13, 20.00, '2025-05-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-05-11 10:00:00'),
    (14, 14, 50.00, '2025-05-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-05-17 10:00:00'),
    (15, 15, 100.00, '2025-05-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-05-23 10:00:00'),
    (16, 16, 20.00, '2025-06-11', 'Cash', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-06-11 10:00:00'),
    (17, 17, 50.00, '2025-06-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-06-17 10:00:00'),
    (18, 18, 100.00, '2025-06-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-06-23 10:00:00'),
    (19, 19, 20.00, '2025-07-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-07-11 10:00:00'),
    (20, 20, 50.00, '2025-07-17', 'Card', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-07-17 10:00:00'),
    (21, 21, 100.00, '2025-07-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-07-23 10:00:00'),
    (22, 22, 20.00, '2025-08-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-08-11 10:00:00'),
    (23, 23, 50.00, '2025-08-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-08-17 10:00:00'),
    (24, 24, 100.00, '2025-08-23', 'Transfer', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-08-23 10:00:00'),
    (25, 1, 20.00, '2025-09-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-09-11 10:00:00'),
    (26, 2, 50.00, '2025-09-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-09-17 10:00:00'),
    (27, 3, 100.00, '2025-09-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-09-23 10:00:00'),
    (28, 4, 20.00, '2025-10-11', 'Cash', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-10-11 10:00:00'),
    (29, 5, 50.00, '2025-10-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-10-17 10:00:00'),
    (30, 6, 100.00, '2025-10-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-10-23 10:00:00'),
    (31, 7, 20.00, '2025-11-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-11-11 10:00:00'),
    (32, 8, 50.00, '2025-11-17', 'Card', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-11-17 10:00:00'),
    (33, 9, 100.00, '2025-11-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2025-11-23 10:00:00'),
    (34, 10, 20.00, '2025-12-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2025-12-11 10:00:00'),
    (35, 11, 50.00, '2025-12-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2025-12-17 10:00:00'),
    (36, 12, 100.00, '2025-12-23', 'Transfer', 'Unpaid', 'Pagese ne pritje nga pacienti', '2025-12-23 10:00:00'),
    (37, 13, 20.00, '2026-01-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2026-01-11 10:00:00'),
    (38, 14, 50.00, '2026-01-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2026-01-17 10:00:00'),
    (39, 15, 100.00, '2026-01-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2026-01-23 10:00:00'),
    (40, 16, 20.00, '2026-02-11', 'Cash', 'Unpaid', 'Pagese ne pritje nga pacienti', '2026-02-11 10:00:00'),
    (41, 17, 50.00, '2026-02-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2026-02-17 10:00:00'),
    (42, 18, 100.00, '2026-02-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2026-02-23 10:00:00'),
    (43, 19, 20.00, '2026-03-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2026-03-11 10:00:00'),
    (44, 20, 50.00, '2026-03-17', 'Card', 'Unpaid', 'Pagese ne pritje nga pacienti', '2026-03-17 10:00:00'),
    (45, 21, 100.00, '2026-03-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2026-03-23 10:00:00'),
    (46, 22, 20.00, '2026-04-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2026-04-11 10:00:00'),
    (47, 23, 50.00, '2026-04-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2026-04-17 10:00:00'),
    (48, 24, 100.00, '2026-04-23', 'Transfer', 'Unpaid', 'Pagese ne pritje nga pacienti', '2026-04-23 10:00:00'),
    (49, 1, 20.00, '2026-05-11', 'Cash', 'Paid', 'Pagese e perfunduar ne sportel', '2026-05-11 10:00:00'),
    (50, 2, 50.00, '2026-05-17', 'Card', 'Paid', 'Pagese e perfunduar ne sportel', '2026-05-17 10:00:00'),
    (51, 3, 100.00, '2026-05-23', 'Transfer', 'Paid', 'Pagese e perfunduar ne sportel', '2026-05-23 10:00:00');

INSERT INTO login_logs (id, user_id, action, ip_address, logged_at) VALUES
    (1, 1, 'Login success', '192.168.1.10', '2026-01-05 08:02:00'),
    (2, 4, 'Login success', '192.168.1.25', '2026-01-06 08:10:00'),
    (3, 7, 'Login success', '192.168.1.33', '2026-01-06 07:46:00'),
    (4, 1, 'Login success', '192.168.1.10', '2026-02-03 08:01:00'),
    (5, 4, 'Login success', '192.168.1.25', '2026-02-04 08:12:00'),
    (6, 7, 'Login success', '192.168.1.33', '2026-02-04 07:44:00'),
    (7, 1, 'Login success', '192.168.1.10', '2026-03-02 08:03:00'),
    (8, 4, 'Login success', '192.168.1.25', '2026-03-03 08:09:00'),
    (9, 7, 'Login success', '192.168.1.33', '2026-03-03 07:48:00'),
    (10, 1, 'Login success', '192.168.1.10', '2026-04-01 08:05:00'),
    (11, 4, 'Login success', '192.168.1.25', '2026-04-02 08:14:00'),
    (12, 7, 'Login success', '192.168.1.33', '2026-04-02 07:41:00'),
    (13, 1, 'Login success', '192.168.1.10', '2026-05-01 08:02:00'),
    (14, 4, 'Login success', '192.168.1.25', '2026-05-05 08:08:00'),
    (15, 7, 'Login success', '192.168.1.33', '2026-05-05 07:45:00');
