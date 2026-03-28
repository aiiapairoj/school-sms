-- ================================================================
--  ระบบบริหารงานโรงเรียน (School Management System)
--  Complete Database Schema + Sample Seed Data
--  MySQL 5.7+ / MariaDB 10.3+
--  Version : 1.0
--  Date    : 2026-03-28
--
--  วิธี Import:
--    mysql -u root -p < school_management.sql
--    หรือ Import ผ่าน phpMyAdmin
-- ================================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';

-- ────────────────────────────────────────────
-- สร้าง Database
-- ────────────────────────────────────────────
DROP DATABASE IF EXISTS `school_management`;
CREATE DATABASE `school_management`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `school_management`;


-- ================================================================
-- 1. schools — ข้อมูลโรงเรียน
-- ================================================================
DROP TABLE IF EXISTS `schools`;
CREATE TABLE `schools` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_name`    VARCHAR(255) NOT NULL             COMMENT 'ชื่อโรงเรียน',
  `school_name_en` VARCHAR(255) DEFAULT NULL          COMMENT 'ชื่อโรงเรียน (EN)',
  `office_area`    VARCHAR(255) DEFAULT NULL          COMMENT 'สำนักงานเขตพื้นที่การศึกษา',
  `address`        TEXT         DEFAULT NULL          COMMENT 'ที่อยู่โรงเรียน',
  `province`       VARCHAR(100) DEFAULT NULL          COMMENT 'จังหวัด',
  `zipcode`        VARCHAR(10)  DEFAULT NULL          COMMENT 'รหัสไปรษณีย์',
  `phone`          VARCHAR(50)  DEFAULT NULL          COMMENT 'เบอร์โทรศัพท์',
  `fax`            VARCHAR(50)  DEFAULT NULL          COMMENT 'แฟกซ์',
  `email`          VARCHAR(255) DEFAULT NULL          COMMENT 'อีเมลโรงเรียน',
  `website`        VARCHAR(255) DEFAULT NULL          COMMENT 'เว็บไซต์',
  `logo`           VARCHAR(255) DEFAULT NULL          COMMENT 'path ไฟล์โลโก้',
  `created_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ข้อมูลโรงเรียน';


-- ================================================================
-- 2. users — ผู้ใช้งานระบบ (admin / ครู / ผู้อำนวยการ)
-- ================================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`   INT UNSIGNED NOT NULL                COMMENT 'FK โรงเรียน',
  `username`    VARCHAR(100) NOT NULL                COMMENT 'ชื่อผู้ใช้',
  `password`    VARCHAR(255) NOT NULL                COMMENT 'รหัสผ่าน (bcrypt)',
  `title`       VARCHAR(50)  DEFAULT NULL            COMMENT 'คำนำหน้า เช่น นาย, นาง',
  `first_name`  VARCHAR(100) NOT NULL                COMMENT 'ชื่อ',
  `last_name`   VARCHAR(100) NOT NULL                COMMENT 'นามสกุล',
  `email`       VARCHAR(255) DEFAULT NULL            COMMENT 'อีเมล',
  `phone`       VARCHAR(50)  DEFAULT NULL            COMMENT 'เบอร์โทร',
  `role`        ENUM('admin','teacher','director')
                NOT NULL DEFAULT 'teacher'           COMMENT 'บทบาท',
  `avatar`      VARCHAR(255) DEFAULT NULL            COMMENT 'รูปโปรไฟล์',
  `is_active`   TINYINT(1)  NOT NULL DEFAULT 1       COMMENT '1=ใช้งาน 0=ปิด',
  `last_login`  TIMESTAMP    NULL DEFAULT NULL       COMMENT 'เข้าสู่ระบบล่าสุด',
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username_school` (`username`, `school_id`),
  KEY `idx_school` (`school_id`),
  KEY `idx_role`   (`role`),
  CONSTRAINT `fk_users_school`
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ผู้ใช้งานระบบ';


-- ================================================================
-- 3. class_levels — ระดับชั้น
-- ================================================================
DROP TABLE IF EXISTS `class_levels`;
CREATE TABLE `class_levels` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`   INT UNSIGNED NOT NULL,
  `level_name`  VARCHAR(100) NOT NULL                COMMENT 'เช่น ประถมศึกษาปีที่ 1',
  `level_short` VARCHAR(20)  DEFAULT NULL            COMMENT 'เช่น ป.1',
  `level_order` INT          NOT NULL DEFAULT 0      COMMENT 'ลำดับจัดเรียง',
  `is_active`   TINYINT(1)  NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_school` (`school_id`),
  CONSTRAINT `fk_levels_school`
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ระดับชั้นเรียน';


-- ================================================================
-- 4. terms — ภาคเรียน
-- ================================================================
DROP TABLE IF EXISTS `terms`;
CREATE TABLE `terms` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`  INT UNSIGNED NOT NULL,
  `term_name`  VARCHAR(100) NOT NULL                 COMMENT 'เช่น ภาคเรียนที่ 1',
  `term_order` INT          NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_school` (`school_id`),
  CONSTRAINT `fk_terms_school`
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ภาคเรียน';


-- ================================================================
-- 5. academic_years — ปีการศึกษา
-- ================================================================
DROP TABLE IF EXISTS `academic_years`;
CREATE TABLE `academic_years` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`    INT UNSIGNED NOT NULL,
  `year`         INT          NOT NULL               COMMENT 'ปี พ.ศ. เช่น 2569',
  `scoring_type` VARCHAR(100) DEFAULT 'ภาคเรียนละ 100 คะแนน'
                                                     COMMENT 'รูปแบบการวัดผล',
  `is_current`   TINYINT(1)  NOT NULL DEFAULT 0      COMMENT '1=ปีปัจจุบัน',
  `start_date`   DATE         DEFAULT NULL           COMMENT 'วันเปิดเรียน',
  `end_date`     DATE         DEFAULT NULL           COMMENT 'วันปิดเรียน',
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_year_school` (`year`, `school_id`),
  KEY `idx_school` (`school_id`),
  CONSTRAINT `fk_years_school`
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ปีการศึกษา';


-- ================================================================
-- 6. class_assignments — มอบหมายชั้นเรียน / ปีการศึกษา
-- ================================================================
DROP TABLE IF EXISTS `class_assignments`;
CREATE TABLE `class_assignments` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`        INT UNSIGNED NOT NULL,
  `class_level_id`   INT UNSIGNED NOT NULL            COMMENT 'FK ระดับชั้น',
  `academic_year_id` INT UNSIGNED NOT NULL            COMMENT 'FK ปีการศึกษา',
  `section`          INT          NOT NULL DEFAULT 1  COMMENT 'ห้อง 1, 2, 3...',
  `max_students`     INT          DEFAULT 40          COMMENT 'จำนวนนักเรียนสูงสุด',
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_class_assign` (`class_level_id`, `academic_year_id`, `section`, `school_id`),
  KEY `idx_school` (`school_id`),
  KEY `idx_year`   (`academic_year_id`),
  CONSTRAINT `fk_ca_school` FOREIGN KEY (`school_id`)        REFERENCES `schools`(`id`)        ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ca_level`  FOREIGN KEY (`class_level_id`)   REFERENCES `class_levels`(`id`)   ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ca_year`   FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='มอบหมายชั้นเรียนต่อปีการศึกษา';


-- ================================================================
-- 7. subject_groups — กลุ่มสาระการเรียนรู้
-- ================================================================
DROP TABLE IF EXISTS `subject_groups`;
CREATE TABLE `subject_groups` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`   INT UNSIGNED NOT NULL,
  `group_name`  VARCHAR(255) NOT NULL                COMMENT 'เช่น คณิตศาสตร์, ภาษาไทย',
  `group_code`  VARCHAR(20)  DEFAULT NULL            COMMENT 'รหัสกลุ่ม',
  `sort_order`  INT          DEFAULT 0,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_school` (`school_id`),
  CONSTRAINT `fk_sg_school`
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='กลุ่มสาระการเรียนรู้ (8 กลุ่มสาระ)';


-- ================================================================
-- 8. subjects — รายวิชา
-- ================================================================
DROP TABLE IF EXISTS `subjects`;
CREATE TABLE `subjects` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`        INT UNSIGNED NOT NULL,
  `class_level_id`   INT UNSIGNED NOT NULL            COMMENT 'วิชาสำหรับชั้นไหน',
  `subject_group_id` INT UNSIGNED DEFAULT NULL        COMMENT 'FK กลุ่มสาระ',
  `subject_code`     VARCHAR(20)  NOT NULL            COMMENT 'รหัสวิชา เช่น ท11101',
  `subject_name`     VARCHAR(255) NOT NULL            COMMENT 'ชื่อวิชา',
  `credits`          DECIMAL(3,1) NOT NULL DEFAULT 0.5 COMMENT 'หน่วยกิต',
  `hours_per_week`   INT          DEFAULT 1           COMMENT 'ชั่วโมง/สัปดาห์',
  `subject_type`     ENUM('พื้นฐาน','เพิ่มเติม')
                     NOT NULL DEFAULT 'พื้นฐาน'       COMMENT 'ประเภทวิชา',
  `is_active`        TINYINT(1)  NOT NULL DEFAULT 1,
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code_school` (`subject_code`, `school_id`),
  KEY `idx_school`  (`school_id`),
  KEY `idx_level`   (`class_level_id`),
  KEY `idx_group`   (`subject_group_id`),
  CONSTRAINT `fk_subj_school` FOREIGN KEY (`school_id`)        REFERENCES `schools`(`id`)        ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_subj_level`  FOREIGN KEY (`class_level_id`)   REFERENCES `class_levels`(`id`)   ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_subj_group`  FOREIGN KEY (`subject_group_id`) REFERENCES `subject_groups`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='รายวิชา';


-- ================================================================
-- 9. academic_calendars — ปฏิทินการศึกษา (ภาคเรียน)
-- ================================================================
DROP TABLE IF EXISTS `academic_calendars`;
CREATE TABLE `academic_calendars` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`        INT UNSIGNED NOT NULL,
  `academic_year_id` INT UNSIGNED NOT NULL,
  `term_id`          INT UNSIGNED NOT NULL,
  `total_days`       INT          NOT NULL DEFAULT 200 COMMENT 'จำนวนวันสอนปกติ',
  `start_date`       DATE         NOT NULL             COMMENT 'วันเริ่มภาคเรียน',
  `end_date`         DATE         NOT NULL             COMMENT 'วันสิ้นสุดภาคเรียน',
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cal` (`academic_year_id`, `term_id`, `school_id`),
  KEY `idx_school` (`school_id`),
  CONSTRAINT `fk_acal_school` FOREIGN KEY (`school_id`)        REFERENCES `schools`(`id`)        ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_acal_year`   FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_acal_term`   FOREIGN KEY (`term_id`)          REFERENCES `terms`(`id`)          ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ปฏิทินการศึกษา';


-- ================================================================
-- 10. calendar_months — รายเดือนในปฏิทิน
-- ================================================================
DROP TABLE IF EXISTS `calendar_months`;
CREATE TABLE `calendar_months` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `calendar_id`   INT UNSIGNED NOT NULL               COMMENT 'FK ปฏิทิน',
  `month_number`  TINYINT      NOT NULL               COMMENT '1-12',
  `year_number`   INT          NOT NULL               COMMENT 'ปี พ.ศ.',
  `weekend_days`  INT          NOT NULL DEFAULT 0     COMMENT 'วันหยุด ส.อา.',
  `special_holidays` INT       NOT NULL DEFAULT 0     COMMENT 'วันหยุดพิเศษ',
  `leave_days`    INT          NOT NULL DEFAULT 0     COMMENT 'วันขอเขย',
  `normal_days`   INT          NOT NULL DEFAULT 0     COMMENT 'วันสอนปกติ',
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_month_cal` (`calendar_id`, `month_number`, `year_number`),
  CONSTRAINT `fk_cm_calendar`
    FOREIGN KEY (`calendar_id`) REFERENCES `academic_calendars`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='รายเดือนในปฏิทินการศึกษา';


-- ================================================================
-- 11. calendar_days — รายวันในแต่ละเดือน
-- ================================================================
DROP TABLE IF EXISTS `calendar_days`;
CREATE TABLE `calendar_days` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `month_id`        INT UNSIGNED NOT NULL              COMMENT 'FK เดือน',
  `day_date`        DATE         NOT NULL              COMMENT 'วันที่',
  `day_type`        ENUM('normal','saturday','sunday','holiday_national','holiday_school','leave','other')
                    NOT NULL DEFAULT 'normal'          COMMENT 'ประเภทวัน',
  `description`     VARCHAR(255) DEFAULT NULL          COMMENT 'คำอธิบาย เช่น วันมาฆบูชา',
  `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_day` (`month_id`, `day_date`),
  KEY `idx_date` (`day_date`),
  CONSTRAINT `fk_cd_month`
    FOREIGN KEY (`month_id`) REFERENCES `calendar_months`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='รายวัน (วันหยุด/วันปกติ)';


-- ================================================================
-- 12. holidays — วันหยุดพิเศษ (รวมศูนย์)
-- ================================================================
DROP TABLE IF EXISTS `holidays`;
CREATE TABLE `holidays` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`     INT UNSIGNED NOT NULL,
  `calendar_id`   INT UNSIGNED DEFAULT NULL            COMMENT 'FK ปฏิทิน (optional)',
  `holiday_date`  DATE         NOT NULL                COMMENT 'วันที่หยุด',
  `holiday_name`  VARCHAR(255) NOT NULL                COMMENT 'ชื่อวันหยุด',
  `holiday_type`  ENUM('national','school','activity','other')
                  NOT NULL DEFAULT 'national'          COMMENT 'ประเภท',
  `description`   TEXT         DEFAULT NULL,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_school` (`school_id`),
  KEY `idx_date`   (`holiday_date`),
  CONSTRAINT `fk_hol_school`   FOREIGN KEY (`school_id`)   REFERENCES `schools`(`id`)            ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hol_calendar` FOREIGN KEY (`calendar_id`) REFERENCES `academic_calendars`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='วันหยุดพิเศษ / กิจกรรม';


-- ================================================================
-- 13. students — ข้อมูลนักเรียน
-- ================================================================
DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`       INT UNSIGNED NOT NULL,
  `student_code`    VARCHAR(20)  NOT NULL              COMMENT 'รหัสประจำตัวนักเรียน',
  `title`           VARCHAR(50)  DEFAULT NULL          COMMENT 'คำนำหน้า (เด็กชาย/เด็กหญิง/นาย/นางสาว)',
  `first_name`      VARCHAR(100) NOT NULL              COMMENT 'ชื่อ',
  `last_name`       VARCHAR(100) NOT NULL              COMMENT 'นามสกุล',
  `first_name_en`   VARCHAR(100) DEFAULT NULL          COMMENT 'ชื่อ (EN)',
  `last_name_en`    VARCHAR(100) DEFAULT NULL          COMMENT 'นามสกุล (EN)',
  `gender`          ENUM('male','female') NOT NULL     COMMENT 'เพศ',
  `date_of_birth`   DATE         NOT NULL              COMMENT 'วันเกิด',
  `national_id`     VARCHAR(13)  DEFAULT NULL          COMMENT 'เลขบัตรประชาชน',
  `blood_type`      VARCHAR(5)   DEFAULT NULL          COMMENT 'หมู่เลือด',
  `nationality`     VARCHAR(50)  DEFAULT 'ไทย',
  `religion`        VARCHAR(50)  DEFAULT 'พุทธ',
  `photo`           VARCHAR(255) DEFAULT NULL          COMMENT 'รูปถ่าย',
  `username`        VARCHAR(100) DEFAULT NULL          COMMENT 'บัญชีผู้ใช้สำหรับนักเรียน',
  `password`        VARCHAR(255) DEFAULT NULL          COMMENT 'รหัสผ่าน (bcrypt)',
  -- ที่อยู่
  `house_no`        VARCHAR(50)  DEFAULT NULL          COMMENT 'บ้านเลขที่',
  `village_no`      VARCHAR(10)  DEFAULT NULL          COMMENT 'หมู่ที่',
  `sub_district`    VARCHAR(100) DEFAULT NULL          COMMENT 'ตำบล',
  `district`        VARCHAR(100) DEFAULT NULL          COMMENT 'อำเภอ',
  `province`        VARCHAR(100) DEFAULT NULL          COMMENT 'จังหวัด',
  `zipcode`         VARCHAR(10)  DEFAULT NULL          COMMENT 'รหัสไปรษณีย์',
  -- ข้อมูลครอบครัว
  `father_name`     VARCHAR(200) DEFAULT NULL          COMMENT 'ชื่อบิดา',
  `father_phone`    VARCHAR(50)  DEFAULT NULL,
  `father_occupation` VARCHAR(100) DEFAULT NULL        COMMENT 'อาชีพบิดา',
  `mother_name`     VARCHAR(200) DEFAULT NULL          COMMENT 'ชื่อมารดา',
  `mother_phone`    VARCHAR(50)  DEFAULT NULL,
  `mother_occupation` VARCHAR(100) DEFAULT NULL        COMMENT 'อาชีพมารดา',
  `guardian_name`   VARCHAR(200) DEFAULT NULL          COMMENT 'ชื่อผู้ปกครอง',
  `guardian_phone`  VARCHAR(50)  DEFAULT NULL,
  `guardian_relation` VARCHAR(50) DEFAULT NULL         COMMENT 'ความสัมพันธ์กับนักเรียน',
  -- สถานะ
  `status`          ENUM('active','graduated','transferred','dropped')
                    NOT NULL DEFAULT 'active'          COMMENT 'สถานะ',
  `enrollment_date` DATE         DEFAULT NULL          COMMENT 'วันที่เข้าเรียน',
  `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_code` (`student_code`, `school_id`),
  KEY `idx_school`  (`school_id`),
  KEY `idx_name`    (`first_name`, `last_name`),
  KEY `idx_status`  (`status`),
  CONSTRAINT `fk_students_school`
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ข้อมูลนักเรียน';


-- ================================================================
-- 14. student_classes — มอบหมายนักเรียนประจำชั้น
-- ================================================================
DROP TABLE IF EXISTS `student_classes`;
CREATE TABLE `student_classes` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`          INT UNSIGNED NOT NULL           COMMENT 'FK นักเรียน',
  `class_assignment_id` INT UNSIGNED NOT NULL           COMMENT 'FK ชั้นเรียน-ปี',
  `student_number`      INT          DEFAULT NULL       COMMENT 'เลขที่ในห้อง',
  `is_new_student`      TINYINT(1)  DEFAULT 0           COMMENT '1=เด็กใหม่',
  `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_class` (`student_id`, `class_assignment_id`),
  KEY `idx_class_assign` (`class_assignment_id`),
  CONSTRAINT `fk_sc_student` FOREIGN KEY (`student_id`)          REFERENCES `students`(`id`)          ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sc_class`   FOREIGN KEY (`class_assignment_id`) REFERENCES `class_assignments`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='มอบหมายนักเรียนเข้าชั้นเรียน';


-- ================================================================
-- 15. teacher_assignments — มอบหมายครูผู้สอน (ครู + วิชา + ห้อง)
-- ================================================================
DROP TABLE IF EXISTS `teacher_assignments`;
CREATE TABLE `teacher_assignments` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`           INT UNSIGNED NOT NULL,
  `user_id`             INT UNSIGNED NOT NULL           COMMENT 'FK ครูผู้สอน (users)',
  `subject_id`          INT UNSIGNED NOT NULL           COMMENT 'FK รายวิชา',
  `class_assignment_id` INT UNSIGNED NOT NULL           COMMENT 'FK ชั้นเรียน-ปี',
  `term_id`             INT UNSIGNED DEFAULT NULL       COMMENT 'FK ภาคเรียน (optional)',
  `status`              ENUM('pending','approved','rejected')
                        DEFAULT 'pending'               COMMENT 'สถานะการอนุมัติ',
  `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_teacher_assign` (`user_id`, `subject_id`, `class_assignment_id`),
  KEY `idx_school` (`school_id`),
  CONSTRAINT `fk_ta_school`  FOREIGN KEY (`school_id`)           REFERENCES `schools`(`id`)            ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ta_user`    FOREIGN KEY (`user_id`)             REFERENCES `users`(`id`)              ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ta_subject` FOREIGN KEY (`subject_id`)          REFERENCES `subjects`(`id`)           ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ta_class`   FOREIGN KEY (`class_assignment_id`) REFERENCES `class_assignments`(`id`)  ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ta_term`    FOREIGN KEY (`term_id`)             REFERENCES `terms`(`id`)              ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='มอบหมายครูผู้สอน (ครู-วิชา-ห้อง)';


-- ================================================================
-- 16. class_teachers — ครูประจำชั้น
-- ================================================================
DROP TABLE IF EXISTS `class_teachers`;
CREATE TABLE `class_teachers` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`           INT UNSIGNED NOT NULL,
  `user_id`             INT UNSIGNED NOT NULL           COMMENT 'FK ครู (users)',
  `class_assignment_id` INT UNSIGNED NOT NULL           COMMENT 'FK ชั้นเรียน-ปี',
  `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_class_teacher` (`class_assignment_id`, `school_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_ct_school` FOREIGN KEY (`school_id`)           REFERENCES `schools`(`id`)            ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ct_user`   FOREIGN KEY (`user_id`)             REFERENCES `users`(`id`)              ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ct_class`  FOREIGN KEY (`class_assignment_id`) REFERENCES `class_assignments`(`id`)  ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ครูประจำชั้น (1 ห้อง = 1 ครู)';


-- ================================================================
-- 17. academic_heads — ครูวิชาการ / ผู้อำนวยการ ประจำปี
-- ================================================================
DROP TABLE IF EXISTS `academic_heads`;
CREATE TABLE `academic_heads` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`        INT UNSIGNED NOT NULL,
  `academic_year_id` INT UNSIGNED NOT NULL,
  `academic_head_id` INT UNSIGNED NOT NULL              COMMENT 'FK ครูวิชาการ (users)',
  `director_id`      INT UNSIGNED NOT NULL              COMMENT 'FK ผู้อำนวยการ (users)',
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_head_year` (`academic_year_id`, `school_id`),
  CONSTRAINT `fk_ah_school`   FOREIGN KEY (`school_id`)        REFERENCES `schools`(`id`)        ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ah_year`     FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ah_academic` FOREIGN KEY (`academic_head_id`) REFERENCES `users`(`id`)          ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ah_director` FOREIGN KEY (`director_id`)      REFERENCES `users`(`id`)          ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ครูวิชาการ / ผู้อำนวยการ ประจำปีการศึกษา';


-- ================================================================
-- 18. grades — คะแนน / เกรดรายวิชา
-- ================================================================
DROP TABLE IF EXISTS `grades`;
CREATE TABLE `grades` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`           INT UNSIGNED NOT NULL,
  `student_id`          INT UNSIGNED NOT NULL           COMMENT 'FK นักเรียน',
  `subject_id`          INT UNSIGNED NOT NULL           COMMENT 'FK รายวิชา',
  `class_assignment_id` INT UNSIGNED NOT NULL           COMMENT 'FK ชั้นเรียน-ปี',
  `term_id`             INT UNSIGNED NOT NULL           COMMENT 'FK ภาคเรียน',
  `academic_year_id`    INT UNSIGNED NOT NULL           COMMENT 'FK ปีการศึกษา',
  `midterm_score`       DECIMAL(6,2) DEFAULT NULL       COMMENT 'คะแนนกลางภาค',
  `final_score`         DECIMAL(6,2) DEFAULT NULL       COMMENT 'คะแนนปลายภาค',
  `total_score`         DECIMAL(6,2) DEFAULT NULL       COMMENT 'คะแนนรวม',
  `grade`               VARCHAR(5)   DEFAULT NULL       COMMENT 'เกรด เช่น 4, 3.5, 3, 2.5, 2, 1.5, 1, 0',
  `grade_status`        ENUM('pass','fail','pending')
                        DEFAULT 'pending'               COMMENT 'สถานะ',
  `remark`              VARCHAR(255) DEFAULT NULL       COMMENT 'หมายเหตุ',
  `graded_by`           INT UNSIGNED DEFAULT NULL       COMMENT 'FK ครูผู้ให้เกรด',
  `graded_at`           TIMESTAMP    NULL DEFAULT NULL,
  `created_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_grade` (`student_id`, `subject_id`, `term_id`, `academic_year_id`),
  KEY `idx_school`  (`school_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_subject` (`subject_id`),
  KEY `idx_class`   (`class_assignment_id`),
  KEY `idx_year`    (`academic_year_id`),
  CONSTRAINT `fk_gr_school`  FOREIGN KEY (`school_id`)           REFERENCES `schools`(`id`)            ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gr_student` FOREIGN KEY (`student_id`)          REFERENCES `students`(`id`)           ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gr_subject` FOREIGN KEY (`subject_id`)          REFERENCES `subjects`(`id`)           ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gr_class`   FOREIGN KEY (`class_assignment_id`) REFERENCES `class_assignments`(`id`)  ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gr_term`    FOREIGN KEY (`term_id`)             REFERENCES `terms`(`id`)              ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gr_year`    FOREIGN KEY (`academic_year_id`)    REFERENCES `academic_years`(`id`)     ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gr_grader`  FOREIGN KEY (`graded_by`)           REFERENCES `users`(`id`)              ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='คะแนน / เกรด รายวิชาต่อนักเรียน';


-- ================================================================
-- 19. assessments — ประเมินคุณลักษณะ / อ่าน-คิด-วิเคราะห์ / กิจกรรม
-- ================================================================
DROP TABLE IF EXISTS `assessments`;
CREATE TABLE `assessments` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`           INT UNSIGNED NOT NULL,
  `student_id`          INT UNSIGNED NOT NULL,
  `class_assignment_id` INT UNSIGNED NOT NULL,
  `academic_year_id`    INT UNSIGNED NOT NULL,
  `term_id`             INT UNSIGNED NOT NULL,
  `desirable_characteristics`
                        ENUM('ดีเยี่ยม','ดี','ผ่าน','ไม่ผ่าน')
                        DEFAULT NULL                    COMMENT 'คุณลักษณะอันพึงประสงค์',
  `reading_analytical`

-- ================================================================
-- 19. assessments (ต่อ) — ประเมินคุณลักษณะ / อ่าน-คิด-วิเคราะห์ / กิจกรรม
-- ================================================================
                        ENUM('ดีเยี่ยม','ดี','ผ่าน','ไม่ผ่าน')
                        DEFAULT NULL                    COMMENT 'การอ่าน คิด วิเคราะห์และเขียน',
  `student_activities`
                        ENUM('ดีเยี่ยม','ดี','ผ่าน','ไม่ผ่าน')
                        DEFAULT NULL                    COMMENT 'กิจกรรมพัฒนาผู้เรียน',
  `assessed_by`        INT UNSIGNED DEFAULT NULL        COMMENT 'FK ครูผู้ประเมิน',
  `remark`             TEXT         DEFAULT NULL,
  `created_at`         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_assess` (`student_id`, `class_assignment_id`, `term_id`, `academic_year_id`),
  KEY `idx_school`  (`school_id`),
  KEY `idx_student` (`student_id`),
  CONSTRAINT `fk_as_school`  FOREIGN KEY (`school_id`)           REFERENCES `schools`(`id`)            ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_as_student` FOREIGN KEY (`student_id`)          REFERENCES `students`(`id`)           ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_as_class`   FOREIGN KEY (`class_assignment_id`) REFERENCES `class_assignments`(`id`)  ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_as_year`    FOREIGN KEY (`academic_year_id`)    REFERENCES `academic_years`(`id`)     ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_as_term`    FOREIGN KEY (`term_id`)             REFERENCES `terms`(`id`)              ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_as_user`    FOREIGN KEY (`assessed_by`)         REFERENCES `users`(`id`)              ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ประเมินคุณลักษณะ / อ่าน-คิด-วิเคราะห์ / กิจกรรม';


-- ================================================================
-- 20. activity_log — บันทึกการใช้งานระบบ
-- ================================================================
DROP TABLE IF EXISTS `activity_log`;
CREATE TABLE `activity_log` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id`   INT UNSIGNED    NOT NULL,
  `user_id`     INT UNSIGNED    DEFAULT NULL           COMMENT 'FK ผู้กระทำ',
  `action`      VARCHAR(50)     NOT NULL               COMMENT 'เช่น create, update, delete, login',
  `module`      VARCHAR(50)     NOT NULL               COMMENT 'เช่น students, grades, subjects',
  `description` TEXT            DEFAULT NULL            COMMENT 'รายละเอียด',
  `target_id`   INT UNSIGNED    DEFAULT NULL           COMMENT 'ID ของ record ที่ถูกกระทำ',
  `ip_address`  VARCHAR(45)     DEFAULT NULL,
  `user_agent`  VARCHAR(500)    DEFAULT NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_school`  (`school_id`),
  KEY `idx_user`    (`user_id`),
  KEY `idx_action`  (`action`),
  KEY `idx_module`  (`module`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_log_school` FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_log_user`   FOREIGN KEY (`user_id`)   REFERENCES `users`(`id`)   ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='บันทึกการใช้งานระบบ (Audit Log)';


-- ================================================================
-- 21. gpa_summary — สรุป GPA รายนักเรียน-ภาคเรียน (cache)
-- ================================================================
DROP TABLE IF EXISTS `gpa_summary`;
CREATE TABLE `gpa_summary` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`          INT UNSIGNED NOT NULL,
  `class_assignment_id` INT UNSIGNED NOT NULL,
  `academic_year_id`    INT UNSIGNED NOT NULL,
  `term_id`             INT UNSIGNED NOT NULL,
  `total_credits`       DECIMAL(5,1) DEFAULT 0         COMMENT 'หน่วยกิตรวม',
  `total_grade_points`  DECIMAL(7,2) DEFAULT 0         COMMENT 'คะแนนเกรดรวม',
  `gpa`                 DECIMAL(4,2) DEFAULT 0         COMMENT 'เกรดเฉลี่ย',
  `pass_count`          INT          DEFAULT 0         COMMENT 'จำนวนวิชาที่ผ่าน',
  `fail_count`          INT          DEFAULT 0         COMMENT 'จำนวนวิชาที่ไม่ผ่าน',
  `calculated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_gpa` (`student_id`, `class_assignment_id`, `term_id`, `academic_year_id`),
  CONSTRAINT `fk_gpa_student` FOREIGN KEY (`student_id`)          REFERENCES `students`(`id`)           ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gpa_class`   FOREIGN KEY (`class_assignment_id`) REFERENCES `class_assignments`(`id`)  ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gpa_year`    FOREIGN KEY (`academic_year_id`)    REFERENCES `academic_years`(`id`)     ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gpa_term`    FOREIGN KEY (`term_id`)             REFERENCES `terms`(`id`)              ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='สรุป GPA รายนักเรียน (สำหรับ Dashboard/Report)';

						
						
						