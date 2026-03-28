-- ================================================================
--  ระบบบริหารงานโรงเรียน — Full Installation SQL
--  BUGpairoj / AI Pairoj
--  
--  วิธีใช้:
--    mysql -u root -p < install.sql
--    หรือ Import ผ่าน phpMyAdmin
-- ================================================================

-- รวม schema.sql + seed.sql ไว้ในไฟล์เดียว
-- ดู schema.sql สำหรับ CREATE TABLE ทั้งหมด
-- ดู seed.sql สำหรับข้อมูลทดสอบ

SOURCE schema.sql;
SOURCE seed.sql;

SELECT 'ติดตั้งฐานข้อมูลสำเร็จ!' AS result;
