# โครงสร้างระบบบริหารงานโรงเรียน (School Management System)
**Version 1.0 | BUGpairoj / AI Pairoj**

---

## 📁 File Structure

```
school-sms/
├── config/
│   ├── app.php                     — APP_URL, constants, ROLES, GRADE_MAP
│   └── database.php                — PDO singleton, getDB()
│
├── includes/
│   ├── auth.php                    — session, CSRF, login/logout, RBAC helpers, activityLog
│   ├── helpers.php                 — thaiDate, scoreToGrade, gradeToColor, csvExport, paginate
│   ├── header.php                  — sidebar nav (RBAC-aware) + topbar
│   └── footer.php                  — JS init, flash messages, footer credit
│
├── assets/
│   ├── css/app.css                 — full stylesheet (dark sidebar, cards, tables, modals, print)
│   ├── js/app.js                   — modal, tabs, toast, AJAX confirm delete
│   ├── images/                     — logos, icons
│   └── templates/
│       └── subjects_template.csv   — CSV template for subject import
│
├── api/
│   └── student.php                 — JSON API: GET ?id= → student record
│
├── database/
│   ├── schema.sql                  — CREATE TABLE ทั้งหมด (21 ตาราง)
│   ├── seed.sql                    — Seed data (school, users, ระดับชั้น, ปี)
│   ├── install.sql                 — Combined install script
│   └── README.md                   — Database documentation
│
├── uploads/                        — User uploaded files (CSV, images)
│
│  ── Root ──
├── index.php                       — Redirect → dashboard (if logged in) or login
├── login.php                       — Login form + demo credentials
├── logout.php                      — Destroy session → redirect login
└── dashboard.php                   — Stats, Chart.js bar+donut, quick actions
│
│  ── Education (ข้อมูลการศึกษา) ──
├── education/
│   ├── class_levels.php            — CRUD ระดับชั้น + quick setup ป.1-6/ม.1-6
│   ├── terms.php                   — CRUD ภาคเรียน + quick setup 2 ภาคเรียน
│   ├── academic_years.php          — CRUD ปีการศึกษา + set current year + stats
│   ├── class_assignments.php       — CRUD ห้องเรียน + bulk create (year+level+section)
│   ├── subject_groups.php          — CRUD กลุ่มสาระ + auto setup 8 กลุ่ม
│   └── subjects.php                — CRUD รายวิชา + CSV import + filter/export
│
│  ── Students (ข้อมูลนักเรียน) ──
├── students/
│   ├── index.php                   — List + search/filter + pagination + CSV import (DMC) + export
│   ├── detail.php                  — รายละเอียดนักเรียน (profile, ประวัติห้อง, ประวัติเกรด)
│   └── class_assign.php            — มอบหมายนักเรียนเข้าห้องเรียน (single & bulk)
│
│  ── Grades (บันทึกคะแนน) ──
├── grades/
│   ├── index.php                   — เลือก class/subject/term → grade entry table (midterm+final→GPA)
│   └── assessments.php             — ประเมินคุณลักษณะ / อ่าน-คิด / กิจกรรมพัฒนาผู้เรียน
│
│  ── Reports (รายงาน) ──
├── reports/
│   ├── class_report.php            — รายงานรายชั้น (sticky-column table + GPA + export CSV)
│   ├── print_pp5.php               — พิมพ์ ปพ.5 (A3 landscape, subject columns, sign section)
│   ├── student_report.php          — รายงานรายคน (search → select → grade detail)
│   └── print_pp6.php               — พิมพ์ ปพ.6 (A4 portrait, individual transcript)
│
│  ── Personnel (บุคลากร) ──
├── personnel/
│   ├── users.php                   — CRUD ผู้ใช้ (admin/teacher/director) + toggle active
│   ├── teacher_assign.php          — มอบหมายครูผู้สอน (class+subject+term)
│   ├── class_teachers.php          — ครูประจำชั้น (card-per-room grid)
│   ├── academic_heads.php          — ครูวิชาการ + ผู้อำนวยการ per ปีการศึกษา
│   └── profile.php                 — โปรไฟล์ผู้ใช้ + เปลี่ยนรหัสผ่าน + activity log
│
│  ── Calendar (ปฏิทิน) ──
└── calendar/
    └── index.php                   — ปฏิทินกิจกรรม (grid + events list + holidays)
```

---

## 🗄️ Database Schema (21 Tables)

| # | Table | Description |
|---|-------|-------------|
| 1 | `schools` | ข้อมูลโรงเรียน |
| 2 | `users` | ผู้ใช้งาน (admin/teacher/director) |
| 3 | `class_levels` | ระดับชั้น (ป.1-6, ม.1-6) |
| 4 | `terms` | ภาคเรียน |
| 5 | `academic_years` | ปีการศึกษา |
| 6 | `class_assignments` | ห้องเรียน (year+level+section) |
| 7 | `subject_groups` | กลุ่มสาระการเรียนรู้ 8 กลุ่ม |
| 8 | `subjects` | รายวิชา |
| 9 | `academic_calendars` | ปฏิทินกิจกรรม |
| 10 | `calendar_months` | เดือนในปฏิทิน |
| 11 | `calendar_days` | วันในปฏิทิน |
| 12 | `holidays` | วันหยุด |
| 13 | `students` | นักเรียน |
| 14 | `student_classes` | นักเรียน-ห้องเรียน |
| 15 | `teacher_assignments` | ครูผู้สอนรายวิชา |
| 16 | `class_teachers` | ครูประจำชั้น |
| 17 | `academic_heads` | ครูวิชาการ/ผู้อำนวยการ |
| 18 | `grades` | คะแนน/เกรด (midterm+final→total→grade) |
| 19 | `assessments` | ประเมินคุณลักษณะ/อ่าน-คิด/กิจกรรม |
| 20 | `activity_log` | บันทึกกิจกรรมผู้ใช้ |
| 21 | `gpa_summary` | GPA cache (recalculated on grade save) |

---

## 🔐 RBAC Roles

| Role | สิทธิ์ |
|------|--------|
| `admin` | เข้าถึงทุกส่วน รวม Users management |
| `director` | เข้าถึงส่วนใหญ่ รวม Users management |
| `teacher` | บันทึกคะแนน, ดูรายงาน, แก้ไขโปรไฟล์ตัวเอง |

---

## 📊 Grade Scale

| เกรด | คะแนน | ความหมาย |
|------|-------|----------|
| 4.0 | 80-100 | ดีเยี่ยม |
| 3.5 | 75-79  | ดีมาก |
| 3.0 | 70-74  | ดี |
| 2.5 | 65-69  | ดีพอใช้ |
| 2.0 | 60-64  | พอใช้ |
| 1.5 | 55-59  | อ่อน |
| 1.0 | 50-54  | อ่อนมาก |
| 0   | 0-49   | ไม่ผ่าน |

---

## 👤 Demo Accounts

| Username | Password | Role |
|----------|----------|------|
| admin | 1234 | ผู้ดูแลระบบ |
| teacher1 | 1234 | ครู |
| director1 | 1234 | ผู้อำนวยการ |

---

## 🚀 Quick Setup Steps

1. วาง folder → `C:\xampp\htdocs\school-sms\`
2. Import `database/schema.sql` → `database/seed.sql` ผ่าน phpMyAdmin
3. แก้ `config/app.php` → `APP_URL`
4. เปิด `http://localhost/school-sms`
5. Login `admin / 1234`
6. **ข้อมูลการศึกษา** → เพิ่ม ระดับชั้น → ปีการศึกษา → ภาคเรียน → กลุ่มสาระ → วิชา → ห้องเรียน
7. **นักเรียน** → นำเข้า CSV หรือเพิ่มทีละคน → มอบหมายห้อง
8. **บุคลากร** → เพิ่มครู → ครูประจำชั้น → ครูผู้สอน
9. **บันทึกคะแนน** → เลือกห้อง/วิชา/ภาคเรียน → กรอกคะแนน
10. **รายงาน** → รายชั้น → พิมพ์ ปพ.5 | รายคน → พิมพ์ ปพ.6

---

## 🔧 Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.x + PDO (MySQL/MariaDB) |
| Frontend | HTML5 + CSS3 + Vanilla JS |
| UI Framework | Custom CSS (dark sidebar + light content) |
| Font | Noto Sans Thai (Google Fonts) |
| Icons | Font Awesome 6.5 |
| Charts | Chart.js 4.4 |
| Security | CSRF token, bcrypt, prepared statements |
| Date | พ.ศ. (Thai Buddhist Era) |
| Encoding | UTF-8 BOM (CSV export) |

---

*BUGpairoj / AI Pairoj — Hybrid IT Professional | PHP/MySQL Enterprise Web Applications | Thailand*
