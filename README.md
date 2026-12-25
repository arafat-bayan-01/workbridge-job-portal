# WorkBridge - Job Portal Platform

A complete bilingual job portal with three user roles: Admin, Employer, and JobSeeker. Built with PHP, MySQL, and Bootstrap 5 RTL.

## User Roles

**Admin Panel**
- Dashboard with system statistics and charts
- User management with activation/deactivation
- Employer verification workflow
- Job approval system
- Homepage content management
- Database backup
- Admin user management

**Employer Panel**
- Company profile management with logo
- Verification document upload
- Job posting and management
- Applicant listing and review
- Accept/reject applicants
- Vacancy limit enforcement

**JobSeeker Panel**
- Profile management with photo and CV upload
- Skills management with proficiency levels
- Work experience and certificates
- Job search with filters (keyword, industry, type, location)
- Job detail view and application
- Save jobs to bookmarks
- Application status tracking

## Tech Stack

- PHP 8 (Procedural)
- MySQL (utf8mb4)
- Bootstrap 5 RTL
- Bootstrap Icons 1.11
- HTML5 & CSS3
- Inter & Vazirmatn fonts

## Database Tables

- users
- jobseekers
- employers
- jobs
- applications
- savedjobs
- skills
- workexperience
- certificates
- categories
- homepage_content

## Installation

1. Clone the repository to XAMPP `htdocs` folder
2. Import the SQL database file
3. Configure `config/db_conn.php`
4. Start Apache and MySQL
5. Access via `localhost/WorkBridge`

## Features

- Bilingual interface (Dari/English)
- RTL layout support
- Role-based authentication and session management
- Employer verification system
- Job approval workflow
- CV and document upload with validation
- Duplicate application prevention
- Vacancy limit enforcement
- Responsive design for mobile and tablet
- Offline Bootstrap and fonts
- Input sanitization and security checks

## Sprint Development Plan

| Sprint | Duration | Focus Area |
|--------|----------|------------|
| Sprint 1 | Week 1-2 | Foundation: database design, authentication, layout, CSS system |
| Sprint 2 | Week 3-4 | JobSeeker features: profile, CV upload, skills, job search, apply and save |
| Sprint 3 | Week 5-6 | Employer features: company profile, verification, job posting, applicant management |
| Sprint 4 | Week 7-8 | Admin panel: dashboard, user management, approvals, database backup |
| Sprint 5 | Week 9-10 | Content and polish: page management, offline assets, responsive fixes, UI refinements |
| Sprint 6 | Week 11 | Testing: bug fixes, cross-browser testing, documentation |

## Developer

**Arafat Bayan**

## License

This project is for educational purposes.

## Project Structure

```
├── admin/          # Admin dashboard & management
├── employer/       # Employer self-service panel
├── jobseeker/      # JobSeeker-facing features
├── config/         # Database connection
├── uploads/        # CVs, photos, logos, documents
├── assets/         # Bootstrap, fonts, icons (offline)
└── styles/         # CSS files
```
