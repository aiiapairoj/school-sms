-- ================================================================
--
--   📌  SEED DATA — ข้อมูลตัวอย่างเพื่อทดสอบ
--
-- ================================================================

-- ────────────────────────────────────────────
-- โรงเรียน
-- ────────────────────────────────────────────
INSERT INTO `schools` (`id`, `school_name`, `school_name_en`, `office_area`, `address`, `province`, `phone`, `email`) VALUES
(1, 'โรงเรียนมหาไถ่ศึกษาขอนแก่น', 'Mahathai Sueksa Khon Kaen School', 'สพป.ขอนแก่น เขต 1',
 '123 ถ.ศรีจันทร์ ต.ในเมือง อ.เมือง', 'ขอนแก่น', '043-123456', 'info@mahathai.ac.th');

-- ────────────────────────────────────────────
-- ผู้ใช้งาน (password = bcrypt ของ '1234')
-- ────────────────────────────────────────────
INSERT INTO `users` (`id`, `school_id`, `username`, `password`, `title`, `first_name`, `last_name`, `role`) VALUES
(1, 1, 'admin',      '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นาย',  'ผู้ดูแล',   'ระบบ',        'admin'),
(2, 1, 'teachers1',  '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นาย',  'สมชาย',   'สุขใจ',       'teacher'),
(3, 1, 'teachers2',  '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นาง',  'สมหญิง',  'รักดี',       'teacher'),
(4, 1, 'teachers3',  '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นาย',  'วิชัย',    'มานะ',       'teacher'),
(5, 1, 'director1',  '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นาย',  'ประสิทธิ์', 'ศรีสุวรรณ',  'director');

-- ────────────────────────────────────────────
-- ระดับชั้น
-- ────────────────────────────────────────────
INSERT INTO `class_levels` (`id`, `school_id`, `level_name`, `level_short`, `level_order`) VALUES
(1, 1, 'ประถมศึกษาปีที่ 1', 'ป.1', 1),
(2, 1, 'ประถมศึกษาปีที่ 2', 'ป.2', 2),
(3, 1, 'ประถมศึกษาปีที่ 3', 'ป.3', 3),
(4, 1, 'ประถมศึกษาปีที่ 4', 'ป.4', 4),
(5, 1, 'ประถมศึกษาปีที่ 5', 'ป.5', 5),
(6, 1, 'ประถมศึกษาปีที่ 6', 'ป.6', 6);

-- ────────────────────────────────────────────
-- ภาคเรียน
-- ────────────────────────────────────────────
INSERT INTO `terms` (`id`, `school_id`, `term_name`, `term_order`) VALUES
(1, 1, 'ภาคเรียนที่ 1', 1),
(2, 1, 'ภาคเรียนที่ 2', 2);

-- ────────────────────────────────────────────
-- ปีการศึกษา
-- ────────────────────────────────────────────
INSERT INTO `academic_years` (`id`, `school_id`, `year`, `scoring_type`, `is_current`, `start_date`, `end_date`) VALUES
(1, 1, 2568, 'ภาคเรียนละ 100 คะแนน', 0, '2568-05-16', '2569-03-31'),
(2, 1, 2569, 'ภาคเรียนละ 100 คะแนน', 1, '2569-05-16', '2570-03-31');

-- ────────────────────────────────────────────
-- มอบหมายชั้นเรียน/ปี (ปี 2569 = 6 ชั้น, ห้อง 1)
-- ────────────────────────────────────────────
INSERT INTO `class_assignments` (`id`, `school_id`, `class_level_id`, `academic_year_id`, `section`) VALUES
(1, 1, 1, 2, 1),
(2, 1, 2, 2, 1),
(3, 1, 3, 2, 1),
(4, 1, 4, 2, 1),
(5, 1, 5, 2, 1),
(6, 1, 6, 2, 1);

-- ────────────────────────────────────────────
-- กลุ่มสาระการเรียนรู้ (8 กลุ่มสาระ)
-- ────────────────────────────────────────────
INSERT INTO `subject_groups` (`id`, `school_id`, `group_name`, `group_code`, `sort_order`) VALUES
(1, 1, 'ภาษาไทย',                    'TH', 1),
(2, 1, 'คณิตศาสตร์',                  'MA', 2),
(3, 1, 'วิทยาศาสตร์และเทคโนโลยี',      'SC', 3),
(4, 1, 'สังคมศึกษา ศาสนาและวัฒนธรรม', 'SO', 4),
(5, 1, 'สุขศึกษาและพลศึกษา',          'HE', 5),
(6, 1, 'ศิลปะ',                       'AR', 6),
(7, 1, 'การงานอาชีพ',                 'WO', 7),
(8, 1, 'ภาษาต่างประเทศ',              'EN', 8);

-- ────────────────────────────────────────────
-- รายวิชา (ตัวอย่าง ป.1 = 5 วิชาพื้นฐาน)
-- ────────────────────────────────────────────
INSERT INTO `subjects` (`id`, `school_id`, `class_level_id`, `subject_group_id`, `subject_code`, `subject_name`, `credits`, `hours_per_week`, `subject_type`) VALUES
(1,  1, 1, 1, 'ท11101', 'ภาษาไทย',                 1.0, 5, 'พื้นฐาน'),
(2,  1, 1, 2, 'ค11101', 'คณิตศาสตร์',               1.0, 5, 'พื้นฐาน'),
(3,  1, 1, 3, 'ว11101', 'วิทยาศาสตร์และเทคโนโลยี',   0.5, 2, 'พื้นฐาน'),
(4,  1, 1, 8, 'อ11101', 'ภาษาอังกฤษ',               0.5, 2, 'พื้นฐาน'),
(5,  1, 1, 4, 'ส11101', 'สังคมศึกษา ศาสนาและวัฒนธรรม', 0.5, 2, 'พื้นฐาน'),
(6,  1, 1, 5, 'พ11101', 'สุขศึกษาและพลศึกษา',         0.5, 2, 'พื้นฐาน'),
(7,  1, 1, 6, 'ศ11101', 'ศิลปะ',                     0.5, 1, 'พื้นฐาน'),
(8,  1, 1, 7, 'ง11101', 'การงานอาชีพ',               0.5, 1, 'พื้นฐาน'),
(9,  1, 2, 1, 'ท12101', 'ภาษาไทย',                 1.0, 5, 'พื้นฐาน'),
(10, 1, 2, 2, 'ค12101', 'คณิตศาสตร์',               1.0, 5, 'พื้นฐาน');

-- ────────────────────────────────────────────
-- ปฏิทินการศึกษา (ปี 2569 ภาคเรียน 1)
-- ────────────────────────────────────────────
INSERT INTO `academic_calendars` (`id`, `school_id`, `academic_year_id`, `term_id`, `total_days`, `start_date`, `end_date`) VALUES
(1, 1, 2, 1, 120, '2569-05-16', '2569-10-10'),
(2, 1, 2, 2, 141, '2569-11-01', '2570-03-31');

-- ────────────────────────────────────────────
-- ตัวอย่างเดือน (มกราคม-มิถุนายน 2569 ภาค 1)
-- ────────────────────────────────────────────
INSERT INTO `calendar_months` (`id`, `calendar_id`, `month_number`, `year_number`, `weekend_days`, `special_holidays`, `leave_days`, `normal_days`) VALUES
(1,  1, 5,  2569, 10, 0, 0, 21),
(2,  1, 6,  2569,  8, 0, 0, 22),
(3,  1, 7,  2569,  8, 1, 0, 22),
(4,  1, 8,  2569, 10, 1, 0, 20),
(5,  1, 9,  2569,  8, 0, 0, 22),
(6,  1, 10, 2569,  9, 1, 0, 21),
(7,  2, 11, 2569,  9, 0, 0, 21),
(8,  2, 12, 2569,  8, 2, 0, 21),
(9,  2, 1,  2570,  9, 1, 0, 21),
(10, 2, 2,  2570,  8, 0, 0, 20),
(11, 2, 3,  2570,  9, 1, 0, 21),
(12, 2, 3,  2570,  8, 0, 0, 16);

-- ────────────────────────────────────────────
-- วันหยุดพิเศษ
-- ────────────────────────────────────────────
INSERT INTO `holidays` (`school_id`, `calendar_id`, `holiday_date`, `holiday_name`, `holiday_type`) VALUES
(1, 2, '2570-01-01', 'วันขึ้นปีใหม่',                    'national'),
(1, 1, '2569-07-11', 'วันอาสาฬหบูชา',                  'national'),
(1, 1, '2569-07-12', 'วันเข้าพรรษา',                    'national'),
(1, 1, '2569-08-12', 'วันแม่แห่งชาติ',                   'national'),
(1, 1, '2569-10-13', 'วันคล้ายวันสวรรคต ร.9',           'national'),
(1, 1, '2569-10-23', 'วันปิยมหาราช',                    'national'),
(1, 2, '2569-12-05', 'วันพ่อแห่งชาติ',                   'national'),
(1, 2, '2569-12-10', 'วันรัฐธรรมนูญ',                   'national'),
(1, 2, '2569-12-31', 'วันสิ้นปี',                        'national'),
(1, 2, '2570-02-12', 'วันมาฆบูชา',                      'national'),
(1, 2, '2570-03-14', 'สอบปลายภาค 2/2569',              'school'),
(1, 2, '2570-03-31', 'ปิดภาคเรียน',                      'school'),
(1, 1, '2569-06-20', 'ประชุมผู้ปกครอง ป.1-3',            'activity'),
(1, 1, '2569-08-08', 'กิจกรรมวันอาเซียน',                'activity'),
(1, 1, '2569-09-15', 'สอบกลางภาค 1/2569',              'school');

-- ────────────────────────────────────────────
-- นักเรียนตัวอย่าง (5 คน)
-- ────────────────────────────────────────────
INSERT INTO `students` (`id`, `school_id`, `student_code`, `title`, `first_name`, `last_name`, `gender`, `date_of_birth`, `username`, `password`, `father_name`, `mother_name`, `status`) VALUES
(1, 1, 'STD-0001', 'เด็กชาย',  'กฤษณะ',   'สุขสวัสดิ์',  'male',   '2560-03-15', 'kitsana.s',   '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นายสมชาย สุขสวัสดิ์',   'นางสมใจ สุขสวัสดิ์',   'active'),
(2, 1, 'STD-0002', 'เด็กหญิง', 'สุภาวดี',   'รักเรียน',    'female', '2560-06-22', 'supavadee.r', '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นายสมศักดิ์ รักเรียน',  'นางสมพร รักเรียน',    'active'),
(3, 1, 'STD-0003', 'เด็กชาย',  'วิชัย',     'ศรีสุวรรณ',   'male',   '2559-01-05', 'wichai.s',    '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นายวิรัตน์ ศรีสุวรรณ',  'นางวิไล ศรีสุวรรณ',   'active'),
(4, 1, 'STD-0004', 'เด็กหญิง', 'พิมพ์ลภัส', 'จันทร์เพ็ญ',  'female', '2558-09-18', 'pimlapat.c',  '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นายพิชัย จันทร์เพ็ญ',  'นางพิมล จันทร์เพ็ญ',  'active'),
(5, 1, 'STD-0005', 'เด็กชาย',  'ธนากร',    'วงศ์ประเสริฐ', 'male',   '2560-11-30', 'thanakorn.w', '$2y$10$HxPGPjGZMke6P.7OkmLTvexjfOAE/JFnGO8bGKy3sSYVh3N/piAEy', 'นายธนวัฒน์ วงศ์ประเสริฐ','นางธนพร วงศ์ประเสริฐ','active');

-- ────────────────────────────────────────────
-- มอบหมายนักเรียนเข้าชั้น (ป.1/1 = 3 คน, ป.2/1 = 1 คน, ป.3/1 = 1 คน)
-- ────────────────────────────────────────────
INSERT INTO `student_classes` (`student_id`, `class_assignment_id`, `student_number`, `is_new_student`) VALUES
(1, 1, 1, 0),
(2, 1, 2, 0),
(5, 1, 3, 1),
(3, 2, 1, 0),
(4, 3, 1, 0);

-- ────────────────────────────────────────────
-- ครูประจำชั้น
-- ────────────────────────────────────────────
INSERT INTO `class_teachers` (`school_id`, `user_id`, `class_assignment_id`) VALUES
(1, 2, 1),
(1, 3, 2),
(1, 4, 3);

-- ────────────────────────────────────────────
-- ครูวิชาการ / ผู้อำนวยการ
-- ────────────────────────────────────────────
INSERT INTO `academic_heads` (`school_id`, `academic_year_id`, `academic_head_id`, `director_id`) VALUES
(1, 2, 2, 5);

-- ────────────────────────────────────────────
-- มอบหมายครูผู้สอน (ครู 2 สอนคณิต+ไทย ป.1)
-- ────────────────────────────────────────────
INSERT INTO `teacher_assignments` (`school_id`, `user_id`, `subject_id`, `class_assignment_id`, `term_id`, `status`) VALUES
(1, 2, 1, 1, 1, 'approved'),
(1, 2, 2, 1, 1, 'approved'),
(1, 3, 3, 1, 1, 'approved'),
(1, 3, 4, 1, 1, 'approved'),
(1, 4, 5, 1, 1, 'approved');

-- ────────────────────────────────────────────
-- คะแนน / เกรด ตัวอย่าง (นักเรียน 1-2, ป.1, ภาค 1)
-- ────────────────────────────────────────────
INSERT INTO `grades` (`school_id`, `student_id`, `subject_id`, `class_assignment_id`, `term_id`, `academic_year_id`, `midterm_score`, `final_score`, `total_score`, `grade`, `grade_status`, `graded_by`) VALUES
-- กฤษณะ (STD-0001)
(1, 1, 1, 1, 1, 2, 40, 45, 85, '4',   'pass', 2),
(1, 1, 2, 1, 1, 2, 38, 40, 78, '3.5', 'pass', 2),
(1, 1, 3, 1, 1, 2, 35, 38, 73, '3',   'pass', 3),
(1, 1, 4, 1, 1, 2, 42, 46, 88, '4',   'pass', 3),
(1, 1, 5, 1, 1, 2, 36, 42, 78, '3.5', 'pass', 4),
-- สุภาวดี (STD-0002)
(1, 2, 1, 1, 1, 2, 38, 42, 80, '3.5', 'pass', 2),
(1, 2, 2, 1, 1, 2, 42, 48, 90, '4',   'pass', 2),
(1, 2, 3, 1, 1, 2, 37, 40, 77, '3.5', 'pass', 3),
(1, 2, 4, 1, 1, 2, 34, 36, 70, '3',   'pass', 3),
(1, 2, 5, 1, 1, 2, 43, 45, 88, '4',   'pass', 4);

-- ────────────────────────────────────────────
-- ประเมินคุณลักษณะ
-- ────────────────────────────────────────────
INSERT INTO `assessments` (`school_id`, `student_id`, `class_assignment_id`, `academic_year_id`, `term_id`, `desirable_characteristics`, `reading_analytical`, `student_activities`, `assessed_by`) VALUES
(1, 1, 1, 2, 1, 'ดีเยี่ยม', 'ดีเยี่ยม', 'ผ่าน', 2),
(1, 2, 1, 2, 1, 'ดี',       'ดีเยี่ยม', 'ผ่าน', 2),
(1, 5, 1, 2, 1, 'ดี',       'ดี',       'ผ่าน', 2),
(1, 3, 2, 2, 1, 'ดี',       'ดี',       'ผ่าน', 3),
(1, 4, 3, 2, 1, 'ผ่าน',     'ผ่าน',     'ผ่าน', 4);

-- ────────────────────────────────────────────
-- GPA Summary (cache)
-- ────────────────────────────────────────────
INSERT INTO `gpa_summary` (`student_id`, `class_assignment_id`, `academic_year_id`, `term_id`, `total_credits`, `total_grade_points`, `gpa`, `pass_count`, `fail_count`) VALUES
(1, 1, 2, 1, 3.5, 12.60, 3.60, 5, 0),
(2, 1, 2, 1, 3.5, 12.60, 3.60, 5, 0);


-- ════════════════════════════════════════════
-- VIEWS — มุมมองสำเร็จรูปสำหรับ Report
-- ════════════════════════════════════════════

-- View: รายชื่อนักเรียนพร้อมชั้นเรียน
CREATE OR REPLACE VIEW `v_student_class_list` AS
SELECT
  sc.id AS student_class_id,
  s.id AS student_id,
  s.student_code,
  CONCAT(s.title, s.first_name, ' ', s.last_name) AS full_name,
  s.gender,
  s.date_of_birth,
  cl.level_name,
  cl.level_short,
  ca.section,
  ay.year AS academic_year,
  ay.is_current,
  sc.student_number
FROM student_classes sc
JOIN students s          ON sc.student_id = s.id
JOIN class_assignments ca ON sc.class_assignment_id = ca.id
JOIN class_levels cl     ON ca.class_level_id = cl.id
JOIN academic_years ay   ON ca.academic_year_id = ay.id
ORDER BY ay.year DESC, cl.level_order, ca.section, sc.student_number;

-- View: เกรดรายวิชาพร้อมชื่อ
CREATE OR REPLACE VIEW `v_grade_report` AS
SELECT
  g.id AS grade_id,
  s.student_code,
  CONCAT(s.title, s.first_name, ' ', s.last_name) AS student_name,
  cl.level_short,
  ca.section,
  subj.subject_code,
  subj.subject_name,
  subj.credits,
  sg.group_name AS subject_group,
  t.term_name,
  ay.year AS academic_year,
  g.midterm_score,
  g.final_score,
  g.total_score,
  g.grade,
  g.grade_status
FROM grades g
JOIN students s          ON g.student_id = s.id
JOIN subjects subj       ON g.subject_id = subj.id
JOIN class_assignments ca ON g.class_assignment_id = ca.id
JOIN class_levels cl     ON ca.class_level_id = cl.id
JOIN terms t             ON g.term_id = t.id
JOIN academic_years ay   ON g.academic_year_id = ay.id
LEFT JOIN subject_groups sg ON subj.subject_group_id = sg.id
ORDER BY ay.year DESC, cl.level_order, ca.section, s.student_code, subj.subject_code;

-- View: สรุป Dashboard
CREATE OR REPLACE VIEW `v_dashboard_stats` AS
SELECT
  sch.id AS school_id,
  sch.school_name,
  (SELECT COUNT(*) FROM students st WHERE st.school_id = sch.id AND st.status = 'active') AS total_students,
  (SELECT COUNT(*) FROM users u WHERE u.school_id = sch.id AND u.is_active = 1) AS total_staff,
  (SELECT COUNT(*) FROM class_levels cl2 WHERE cl2.school_id = sch.id AND cl2.is_active = 1) AS total_levels,
  (SELECT COUNT(*) FROM subjects su WHERE su.school_id = sch.id AND su.is_active = 1) AS total_subjects,
  (SELECT COUNT(*) FROM class_assignments cax WHERE cax.school_id = sch.id) AS total_classrooms
FROM schools sch;


-- ════════════════════════════════════════════
-- INDEXES เพิ่มเติมสำหรับ Performance
-- ════════════════════════════════════════════
CREATE INDEX idx_students_status_school ON students(school_id, status);
CREATE INDEX idx_grades_year_term       ON grades(academic_year_id, term_id);
CREATE INDEX idx_grades_student_year    ON grades(student_id, academic_year_id);


-- ════════════════════════════════════════════
-- เปิด Foreign Key Checks กลับ
-- ════════════════════════════════════════════
SET FOREIGN_KEY_CHECKS = 1;


-- ================================================================
-- ✅  COMPLETE! Database พร้อมใช้งาน
--
--  สรุปตาราง: 21 ตาราง + 3 Views
--  ─────────────────────────────────────
--  1.  schools              ข้อมูลโรงเรียน
--  2.  users                ผู้ใช้งาน (admin/ครู/ผอ.)
--  3.  class_levels         ระดับชั้น
--  4.  terms                ภาคเรียน
--  5.  academic_years       ปีการศึกษา
--  6.  class_assignments    มอบหมายชั้นเรียน/ปี
--  7.  subject_groups       กลุ่มสาระการเรียนรู้
--  8.  subjects             รายวิชา
--  9.  academic_calendars   ปฏิทินการศึกษา
--  10. calendar_months      รายเดือนในปฏิทิน
--  11. calendar_days        รายวันในแต่ละเดือน
--  12. holidays             วันหยุดพิเศษ / กิจกรรม
--  13. students             ข้อมูลนักเรียน
--  14. student_classes      มอบหมายนักเรียน-ชั้น
--  15. teacher_assignments  มอบหมายครูผู้สอน
--  16. class_teachers       ครูประจำชั้น
--  17. academic_heads       ครูวิชาการ / ผอ.
--  18. grades               คะแนน / เกรด
--  19. assessments          ประเมินคุณลักษณะ
--  20. activity_log         บันทึกการใช้งาน
--  21. gpa_summary          สรุป GPA (cache)
--
--  Views:
--  - v_student_class_list   รายชื่อนักเรียน+ชั้น
--  - v_grade_report         รายงานเกรด
--  - v_dashboard_stats      สรุป Dashboard
--
--  Default Login:
--  Admin    → admin / 1234
--  Teacher  → teachers1 / 1234
--