CREATE DATABASE IF NOT EXISTS JobPortal
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE JobPortal;

-- Users Table
CREATE TABLE Users(
    User_Id INT PRIMARY KEY AUTO_INCREMENT,
    Email VARCHAR(150) UNIQUE NOT NULL,
    Password_Hash VARCHAR(255) NOT NULL,
    User_Type ENUM('JobSeeker','Employer','Admin') DEFAULT 'JobSeeker',
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Is_Active BOOLEAN DEFAULT TRUE
);

-- JobSeeker Table
CREATE TABLE JobSeeker(
    JobSeeker_Id INT PRIMARY KEY AUTO_INCREMENT,
    User_Id INT UNIQUE NOT NULL,
    First_Name VARCHAR(50),
    Last_Name VARCHAR(50),
    Gender VARCHAR(20),
    Date_of_Birth DATE,
    Phone VARCHAR(30),
    Address VARCHAR(255),
    CV_URL VARCHAR(255),
    Profile_Picture VARCHAR(255),
    Biography TEXT,
    Title VARCHAR(100),
    FOREIGN KEY(User_Id)
    REFERENCES Users(User_Id)
    ON DELETE CASCADE
);

-- Industries
CREATE TABLE Industries(
    Industry_Id INT PRIMARY KEY AUTO_INCREMENT,
    Industry_Name VARCHAR(100) NOT NULL
);

-- Employer Table
CREATE TABLE Employer(
    Employer_Id INT PRIMARY KEY AUTO_INCREMENT,
    User_Id INT UNIQUE NOT NULL,
    Company_Name VARCHAR(150),
    Logo VARCHAR(255),
    Address VARCHAR(255),
    Phone VARCHAR(30),
    Description TEXT,
    Website VARCHAR(255),
    Industry_Id INT,
    Founded_Year YEAR,
    Verification_Documents VARCHAR(255),
    Verification_Status ENUM('Pending','Approved','Rejected')
    DEFAULT 'Pending',
    FOREIGN KEY(User_Id)
    REFERENCES Users(User_Id)
    ON DELETE CASCADE,
    FOREIGN KEY(Industry_Id)
    REFERENCES Industries(Industry_Id)
    ON DELETE SET NULL
);

-- Jobs
CREATE TABLE Jobs(
    Job_Id INT PRIMARY KEY AUTO_INCREMENT,
    Employer_Id INT NOT NULL,
    Industry_Id INT,
    Job_Code VARCHAR(50),
    Title VARCHAR(150),
    Description TEXT,
    Location VARCHAR(100),
    Job_Type VARCHAR(50),
    Min_Salary DECIMAL(10,2),
    Max_Salary DECIMAL(10,2),
    Salary_Type VARCHAR(50),
    Education_Level VARCHAR(100),
    Experience_Years INT,
    Vacancy_Count INT,
    Application_Deadline DATE,
    Approval_Status ENUM('Pending','Approved','Rejected')
    DEFAULT 'Pending',
    Is_Active BOOLEAN DEFAULT TRUE,
    Posted_Date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(Employer_Id)
    REFERENCES Employer(Employer_Id)
    ON DELETE CASCADE,
    FOREIGN KEY(Industry_Id)
    REFERENCES Industries(Industry_Id)
    ON DELETE SET NULL
);

-- Skills
CREATE TABLE Skills(
    Skill_Id INT PRIMARY KEY AUTO_INCREMENT,
    Skill_Name VARCHAR(100) UNIQUE NOT NULL
);

-- Job Skills
CREATE TABLE JobSkills(
    JobSkill_Id INT PRIMARY KEY AUTO_INCREMENT,
    Job_Id INT NOT NULL,
    Skill_Id INT NOT NULL,
    UNIQUE(Job_Id,Skill_Id),
    FOREIGN KEY(Job_Id)
    REFERENCES Jobs(Job_Id)
    ON DELETE CASCADE,
    FOREIGN KEY(Skill_Id)
    REFERENCES Skills(Skill_Id)
    ON DELETE CASCADE
);

-- JobSeeker Skills
CREATE TABLE JobSeeker_Skills(
    JobSeeker_Skill_Id INT PRIMARY KEY AUTO_INCREMENT,
    JobSeeker_Id INT NOT NULL,
    Skill_Id INT NOT NULL,
    Level ENUM('Beginner','Intermediate','Advanced')
    DEFAULT 'Beginner',
    UNIQUE(JobSeeker_Id,Skill_Id),
    FOREIGN KEY(JobSeeker_Id)
    REFERENCES JobSeeker(JobSeeker_Id)
    ON DELETE CASCADE,
    FOREIGN KEY(Skill_Id)
    REFERENCES Skills(Skill_Id)
    ON DELETE CASCADE
);

-- Applications
CREATE TABLE Applications(
    Application_Id INT PRIMARY KEY AUTO_INCREMENT,
    JobSeeker_Id INT NOT NULL,
    Job_Id INT NOT NULL,
    Application_Status ENUM('Pending','Accepted','Rejected','Cancelled')
    DEFAULT 'Pending',
    Applied_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(JobSeeker_Id)
    REFERENCES JobSeeker(JobSeeker_Id)
    ON DELETE CASCADE,
    FOREIGN KEY(Job_Id)
    REFERENCES Jobs(Job_Id)
    ON DELETE CASCADE
);

-- Saved Jobs
CREATE TABLE Saved_Jobs(
    Saved_Id INT PRIMARY KEY AUTO_INCREMENT,
    JobSeeker_Id INT NOT NULL,
    Job_Id INT NOT NULL,
    Saved_Date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(JobSeeker_Id,Job_Id),
    FOREIGN KEY(JobSeeker_Id)
    REFERENCES JobSeeker(JobSeeker_Id)
    ON DELETE CASCADE,
    FOREIGN KEY(Job_Id)
    REFERENCES Jobs(Job_Id)
    ON DELETE CASCADE
);

-- Work Experience
CREATE TABLE WorkExperience(
    WorkExperience_Id INT PRIMARY KEY AUTO_INCREMENT,
    JobSeeker_Id INT NOT NULL,
    Company_Name VARCHAR(150),
    Position VARCHAR(100),
    Start_Date DATE,
    End_Date DATE,
    Proof_Document VARCHAR(255),
    FOREIGN KEY(JobSeeker_Id)
    REFERENCES JobSeeker(JobSeeker_Id)
    ON DELETE CASCADE
);

-- Certificates
CREATE TABLE Certificates(
    Certificate_Id INT PRIMARY KEY AUTO_INCREMENT,
    JobSeeker_Id INT NOT NULL,
    Certificate_Name VARCHAR(150),
    Issuing_Organization VARCHAR(150),
    Issue_Date DATE,
    Expiry_Date DATE,
    Proof_Document VARCHAR(255),
    FOREIGN KEY(JobSeeker_Id)
    REFERENCES JobSeeker(JobSeeker_Id)
    ON DELETE CASCADE
);

-- Notifications
CREATE TABLE Notifications(
    Notification_Id INT PRIMARY KEY AUTO_INCREMENT,
    User_Id INT NOT NULL,
    Title VARCHAR(150),
    Message TEXT,
    Type VARCHAR(50),
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(User_Id)
    REFERENCES Users(User_Id)
    ON DELETE CASCADE
);

-- Page Content
CREATE TABLE Hero_Content(
	Hero_Content_Id INT PRIMARY KEY AUTO_INCREMENT,
    Hero_Title VARCHAR(128) NULL,
    Hero_Text VARCHAR(255) NULL
);

CREATE TABLE About_Cards(
	About_Card_Id INT PRIMARY KEY AUTO_INCREMENT,
    Card_Icon VARCHAR(128) DEFAULT 'bi bi-check',
    Icon_Color ENUM('primary', 'secondary', 'success', 'accent') NULL,
    Card_Title VARCHAR(128) NULL,
    Card_Text VARCHAR(255) NULL
);

-- ========================
-- Sample Data Inserts
-- ========================

-- Industries (19 categories)
INSERT INTO Industries(Industry_Name) VALUES
('فناوری معلومات و ارتباطات'),
('توسعه نرم‌افزار'),
('بانکداری و مالی'),
('تعلیم و تربیه'),
('ساختمان'),
('تجارت و خدمات'),
('زراعت'),
('مخابرات'),
('ترانسپورت'),
('مهمان‌داری و سیاحت'),
('رسانه و نشرات'),
('معدن'),
('حقوق'),
('فرهنگ و هنر'),
('امنیت معلومات');

-- Skills (25 common skills)
INSERT INTO Skills(Skill_Name) VALUES
('PHP'),
('JavaScript'),
('HTML & CSS'),
('Bootstrap'),
('MySQL'),
('Python'),
('Laravel'),
('React'),
('Node.js'),
('Digital Marketing'),
('Microsoft Office'),
('Accounting'),
('Project Management'),
('Graphic Design'),
('Network Security'),
('Content Writing'),
('Data Analysis'),
('Customer Service');

-- Users (3 default accounts, password for all is "password")
INSERT INTO Users(Email, Password_Hash, User_Type) VALUES
('arafat_js@workbridge.af', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'JobSeeker'),
('arafat_em@workbridge.af', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Employer'),
('arafat_adm@workbridge.af', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin');

-- JobSeeker profile (for user_id=1)
INSERT INTO JobSeeker(User_Id, First_Name, Last_Name, Gender, Phone, Address, Biography, Title) VALUES
(1, 'احمد', 'رحیمی', 'مرد', '+93 700 123 456', 'کابل، افغانستان', 'توسعه‌دهنده نرم‌افزار با بیش از ۵ سال تجربه در PHP و Laravel. علاقه‌مند به یادگیری فناوری‌های جدید.', 'توسعه‌دهنده فول‌استک');

-- Employer profile (for user_id=2)
INSERT INTO Employer(User_Id, Company_Name, Address, Phone, Description, Website, Industry_Id, Founded_Year, Verification_Status) VALUES
(2, 'شرکت فناوری افغان', 'کابل، خیابان وزیر اکبرخان', '+93 720 123 456', 'یک شرکت پیشرو در زمینه فناوری معلومات و ارائه راه‌حل‌های نرم‌افزاری در افغانستان', 'https://afghan-tech.com', 1, 2020, 'Approved');

-- Jobs (2 sample approved jobs)
INSERT INTO Jobs(Employer_Id, Industry_Id, Job_Code, Title, Description, Location, Job_Type, Min_Salary, Max_Salary, Salary_Type, Education_Level, Experience_Years, Vacancy_Count, Application_Deadline, Approval_Status) VALUES
(1, 2, 'WB-2026-001', 'توسعه‌دهنده PHP ارشد', 'ما به دنبال یک توسعه‌دهنده PHP با تجربه در Laravel هستیم که توانایی کار بر روی پروژه‌های بزرگ را داشته باشد.', 'کابل', 'تمام‌وقت', 30000, 60000, 'ماهانه', 'لیسانس', 2, 3, '2026-12-31', 'Approved'),
(1, 19, 'WB-2026-002', 'متخصص امنیت معلومات', 'به یک متخصص امنیت معلومات برای ارزیابی و بهبود امنیت سیستم‌های خود نیاز داریم.', 'کابل', 'تمام‌وقت', 50000, 80000, 'ماهانه', 'ماستر', 3, 1, '2026-12-31', 'Approved');

-- Link skills to jobs
INSERT INTO JobSkills(Job_Id, Skill_Id) VALUES
(1, 1), (1, 5), (1, 7), (1, 13),   -- PHP developer needs PHP, MySQL, Laravel, Git
(2, 20), (2, 12), (2, 5);           -- Security specialist needs Network Security, Docker, MySQL

-- Link skills to jobseeker
INSERT INTO JobSeeker_Skills(JobSeeker_Id, Skill_Id, Level) VALUES
(1, 1, 'Advanced'),
(1, 5, 'Intermediate'),
(1, 7, 'Advanced'),
(1, 8, 'Beginner'),
(1, 13, 'Intermediate');

-- Sample applications
INSERT INTO Applications(JobSeeker_Id, Job_Id, Application_Status) VALUES
(1, 1, 'Pending'),
(1, 2, 'Accepted');

-- Sample saved job
INSERT INTO Saved_Jobs(JobSeeker_Id, Job_Id) VALUES
(1, 1);

-- Sample work experience
INSERT INTO WorkExperience(JobSeeker_Id, Company_Name, Position, Start_Date, End_Date) VALUES
(1, 'شرکت راه‌حل‌های نرم‌افزاری کابل', 'توسعه‌دهنده PHP', '2021-03-01', '2024-06-30');

-- Sample certificate
INSERT INTO Certificates(JobSeeker_Id, Certificate_Name, Issuing_Organization, Issue_Date, Expiry_Date) VALUES
(1, 'PHP Fundamentals', 'Zend Technologies', '2022-05-15', '2025-05-15');

-- Indexes for performance
CREATE INDEX idx_users_email ON Users(Email);
CREATE INDEX idx_users_type ON Users(User_Type);
CREATE INDEX idx_jobs_status ON Jobs(Approval_Status);
CREATE INDEX idx_jobs_employer ON Jobs(Employer_Id);
CREATE INDEX idx_jobs_posted ON Jobs(Posted_Date);
CREATE INDEX idx_applications_job ON Applications(Job_Id);
CREATE INDEX idx_applications_jobseeker ON Applications(JobSeeker_Id);
CREATE INDEX idx_employer_verification ON Employer(Verification_Status);
