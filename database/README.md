# Database Files

## ไฟล์ทั้งหมด

| ไฟล์ | รายละเอียด |
|------|-----------|
| `schema.sql` | CREATE TABLE ทั้งหมด (21 ตาราง) พร้อม FOREIGN KEY |
| `seed.sql` | ข้อมูลทดสอบ (โรงเรียน, users, ระดับชั้น, ปีการศึกษา) |

## วิธี Import

### ผ่าน phpMyAdmin
1. สร้าง database ชื่อ `school_management` (utf8mb4_unicode_ci)
2. Import `schema.sql` ก่อน
3. Import `seed.sql` หลัง

### ผ่าน Command Line
```bash
mysql -u root -p
CREATE DATABASE school_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_management;
SOURCE /path/to/schema.sql;
SOURCE /path/to/seed.sql;
```

## ตาราง (21 ตาราง)

```
schools            — ข้อมูลโรงเรียน
users              — ผู้ใช้งาน (admin/teacher/director)
class_levels       — ระดับชั้น (ป.1-6, ม.1-6)
terms              — ภาคเรียน
academic_years     — ปีการศึกษา
class_assignments  — ห้องเรียน (year+level+section)
subject_groups     — กลุ่มสาระ 8 กลุ่ม
subjects           — รายวิชา
academic_calendars — ปฏิทินกิจกรรม
calendar_months    — เดือนในปฏิทิน
calendar_days      — วันในปฏิทิน
holidays           — วันหยุด
students           — นักเรียน
student_classes    — นักเรียน-ห้องเรียน
teacher_assignments— ครูผู้สอน
class_teachers     — ครูประจำชั้น
academic_heads     — ครูวิชาการ/ผู้อำนวยการ
grades             — คะแนน/เกรด
assessments        — ประเมินคุณลักษณะ
activity_log       — บันทึกกิจกรรม
gpa_summary        — GPA สะสม (cache)
```
