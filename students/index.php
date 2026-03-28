<?php
// ================================================================
//  รายชื่อนักเรียน (Students) — List + CRUD + CSV Import
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$action   = $_POST['action'] ?? '';
$error    = '';

// ─── Handle POST ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {
    if ($action === 'save') {
        $id         = (int)($_POST['id'] ?? 0);
        $code       = trim($_POST['student_code'] ?? '');
        $title      = trim($_POST['title'] ?? '');
        $firstName  = trim($_POST['first_name'] ?? '');
        $lastName   = trim($_POST['last_name'] ?? '');
        $gender     = $_POST['gender'] ?? 'male';
        $dob        = $_POST['date_of_birth'] ?? '';
        $nationalId = trim($_POST['national_id'] ?? '');
        $status     = $_POST['status'] ?? 'active';

        if (empty($code) || empty($firstName) || empty($lastName)) {
            $error = 'กรุณากรอกข้อมูลให้ครบ (รหัส, ชื่อ, นามสกุล)';
        } else {
            $dup = $db->prepare("SELECT COUNT(*) FROM students WHERE student_code=? AND school_id=? AND id!=?");
            $dup->execute([$code,$schoolId,$id]);
            if ($dup->fetchColumn() > 0) {
                $error = "รหัสนักเรียน $code มีอยู่แล้ว";
            } else {
                $fields = [
                    'student_code','title','first_name','last_name','gender',
                    'date_of_birth','national_id','blood_type','nationality','religion',
                    'house_no','village_no','sub_district','district','province','zipcode',
                    'father_name','father_phone','father_occupation',
                    'mother_name','mother_phone','mother_occupation',
                    'guardian_name','guardian_phone','guardian_relation','status','enrollment_date',
                ];
                // NOT NULL columns need a fallback — cannot send null to DB
                $notNullDefaults = [
                    'date_of_birth' => date('Y-m-d'),
                    'gender'        => 'male',
                    'nationality'   => 'ไทย',
                    'religion'      => 'พุทธ',
                    'status'        => 'active',
                ];
                $vals = [];
                foreach ($fields as $f) {
                    $v = trim($_POST[$f] ?? '');
                    $vals[$f] = ($v === '') ? ($notNullDefaults[$f] ?? null) : $v;
                }
                if ($id) {
                    $sets = implode(',', array_map(fn($f) => "$f=?", $fields));
                    $db->prepare("UPDATE students SET $sets,updated_at=NOW() WHERE id=? AND school_id=?")
                       ->execute([...array_values($vals), $id, $schoolId]);
                    activityLog('update','students','แก้ไขนักเรียน: '.$firstName.' '.$lastName,null,$id);
                    setFlash('success','แก้ไขข้อมูลนักเรียน "'.$firstName.' '.$lastName.'" เรียบร้อย');
                } else {
                    $cols = implode(',', $fields);
                    $phs  = implode(',', array_fill(0, count($fields), '?'));
                    $db->prepare("INSERT INTO students(school_id,$cols) VALUES(?,$phs)")
                       ->execute([$schoolId, ...array_values($vals)]);
                    $newId = $db->lastInsertId();
                    activityLog('create','students','เพิ่มนักเรียน: '.$firstName.' '.$lastName,null,$newId);
                    setFlash('success','เพิ่มนักเรียน "'.$firstName.' '.$lastName.'" เรียบร้อย');
                }
                header('Location: index.php'); exit;
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM students WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
        activityLog('delete','students','ลบนักเรียน',null,$id);
        setFlash('success','ลบนักเรียนเรียบร้อย');
        header('Location: index.php'); exit;
    } elseif ($action === 'import_csv') {
        $file = $_FILES['csv_file'] ?? null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $handle = fopen($file['tmp_name'], 'r');
            // Skip BOM
            $bom = fread($handle, 3);
            if ($bom !== "\xef\xbb\xbf") rewind($handle);
            fgetcsv($handle); // header
            $ok = 0; $skip = 0;
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 6) { $skip++; continue; }
                $nationalId = trim($row[0] ?? '');
                $password   = trim($row[1] ?? '1234');
                $code       = trim($row[2] ?? $nationalId);
                $genderTh   = trim($row[3] ?? 'ช');
                $titleTh    = trim($row[4] ?? '');
                $firstName  = trim($row[5] ?? '');
                $lastName   = trim($row[6] ?? '');
                $dob        = trim($row[7] ?? '');
                if (empty($firstName) || empty($code)) { $skip++; continue; }
                $dup = $db->prepare("SELECT COUNT(*) FROM students WHERE student_code=? AND school_id=?");
                $dup->execute([$code,$schoolId]);
                if ($dup->fetchColumn()) { $skip++; continue; }
                $gender = ($genderTh === 'ช') ? 'male' : 'female';
                // Convert Thai date format D/M/Y
                $dobDate = date('Y-m-d'); // fallback: today (date_of_birth is NOT NULL)
                if ($dob) {
                    $parts = explode('/', $dob);
                    if (count($parts) === 3) {
                        $y = (int)$parts[2]; if ($y > 2400) $y -= 543;
                        $dobDate = sprintf('%04d-%02d-%02d', $y, (int)$parts[1], (int)$parts[0]);
                    }
                }
                $hashPw = password_hash($password, PASSWORD_BCRYPT);
                $db->prepare("INSERT INTO students(school_id,student_code,title,first_name,last_name,gender,date_of_birth,national_id,
                    house_no,village_no,sub_district,district,province,
                    father_name,mother_name,guardian_name,guardian_relation,password,status)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$schoolId,$code,$titleTh,$firstName,$lastName,$gender,$dobDate,$nationalId,
                    trim($row[8]??''),trim($row[9]??''),trim($row[11]??''),trim($row[12]??''),trim($row[13]??''),
                    trim($row[17]??'').' '.trim($row[18]??''),trim($row[19]??'').' '.trim($row[20]??''),
                    trim($row[14]??'').' '.trim($row[15]??''),trim($row[16]??''),$hashPw,'active']);
                $ok++;
            }
            fclose($handle);
            setFlash('success',"นำเข้านักเรียนสำเร็จ $ok คน".($skip>0?" (ข้าม $skip)":""));
        } else {
            setFlash('error','ไฟล์ผิดพลาด');
        }
        header('Location: index.php'); exit;
    } elseif ($action === 'export_csv') {
        $rows2 = $db->prepare("SELECT s.*,cl.level_short,ca_year.year as ay FROM students s LEFT JOIN student_classes sc ON sc.student_id=s.id LEFT JOIN class_assignments ca ON ca.id=sc.class_assignment_id LEFT JOIN class_levels cl ON cl.id=ca.class_level_id LEFT JOIN academic_years ca_year ON ca_year.id=ca.academic_year_id WHERE s.school_id=? ORDER BY s.student_code");
        $rows2->execute([$schoolId]);
        $allStu = $rows2->fetchAll();
        $headers = ['รหัสนักเรียน','คำนำหน้า','ชื่อ','นามสกุล','เพศ','วันเกิด','ระดับชั้น','สถานะ'];
        $data = array_map(fn($r)=>[$r['student_code'],$r['title'],$r['first_name'],$r['last_name'],$r['gender']==='male'?'ชาย':'หญิง',dateToThai($r['date_of_birth']??''),$r['level_short']??'-',['active'=>'ปกติ','graduated'=>'จบการศึกษา','transferred'=>'โอนย้าย','dropped'=>'ออกกลางคัน'][$r['status']]??$r['status']],$allStu);
        csvExport('students_'.date('Ymd').'.csv',$headers,$data);
    }
}

// ─── Search & Filter ─────────────────────────────────────────────
$search      = trim($_GET['q'] ?? '');
$filterStatus= $_GET['status'] ?? '';
$filterClass = (int)($_GET['class_id'] ?? 0);
$page        = max(1,(int)($_GET['page'] ?? 1));
$perPage     = 25;

// Lookup classes (current year)
$curYear  = getCurrentYear($db,$schoolId);
$classes  = $db->prepare("SELECT ca.*,cl.level_short,cl.level_name FROM class_assignments ca JOIN class_levels cl ON cl.id=ca.class_level_id WHERE ca.school_id=? AND ca.academic_year_id=? ORDER BY cl.level_order,ca.section");
$classes->execute([$schoolId,$curYear['id']??0]);
$classOptions = $classes->fetchAll();

$where  = "WHERE s.school_id=?";
$params = [$schoolId];
if ($search)       { $where .= " AND (s.student_code LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)"; $params=array_merge($params,["%$search%","%$search%","%$search%"]); }
if ($filterStatus) { $where .= " AND s.status=?"; $params[] = $filterStatus; }
if ($filterClass)  { $where .= " AND sc.class_assignment_id=?"; $params[] = $filterClass; }

$countQ = $db->prepare("SELECT COUNT(DISTINCT s.id) FROM students s LEFT JOIN student_classes sc ON sc.student_id=s.id $where");
$countQ->execute($params);
$total = (int)$countQ->fetchColumn();
$pager = paginate($total,$page,$perPage);

$stmt = $db->prepare("
    SELECT s.*, sc.student_number,
           cl.level_short, cl.level_name, ca.section,
           ay.year as academic_year
    FROM students s
    LEFT JOIN student_classes sc ON sc.student_id=s.id
    LEFT JOIN class_assignments ca ON ca.id=sc.class_assignment_id
    LEFT JOIN class_levels cl ON cl.id=ca.class_level_id
    LEFT JOIN academic_years ay ON ay.id=ca.academic_year_id
    $where
    GROUP BY s.id
    ORDER BY s.student_code
    LIMIT {$pager['per_page']} OFFSET {$pager['offset']}
");
$stmt->execute($params);
$students = $stmt->fetchAll();

$editRow = null;
if (isset($_GET['edit'])) {
    $s2 = $db->prepare("SELECT * FROM students WHERE id=? AND school_id=?");
    $s2->execute([(int)$_GET['edit'],$schoolId]);
    $editRow = $s2->fetch();
}

$statusLabels = ['active'=>'ปกติ','graduated'=>'จบการศึกษา','transferred'=>'โอนย้าย','dropped'=>'ออกกลางคัน'];
$statusColors = ['active'=>'badge-green','graduated'=>'badge-blue','transferred'=>'badge-yellow','dropped'=>'badge-red'];

$pageTitle     = 'รายชื่อนักเรียน';
$currentModule = 'students';
$breadcrumb    = ['ข้อมูลนักเรียน' => null, 'รายชื่อนักเรียน' => null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-user-graduate"></i></div>
    <div>
      <h1>รายชื่อนักเรียน</h1>
      <p>จัดการข้อมูลนักเรียนทั้งหมด รองรับนำเข้าจาก CSV (DMC Format)</p>
    </div>
  </div>
  <div class="page-header-right">
    <form method="POST" style="display:inline;">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="export_csv">
      <button type="submit" class="btn btn-outline"><i class="fas fa-download"></i> Export CSV</button>
    </form>
    <button class="btn btn-outline" onclick="openModal('modalImportStu')">
      <i class="fas fa-upload"></i> นำเข้า CSV
    </button>
    <button class="btn btn-outline" onclick="openModal('modalStudent')">
      <i class="fas fa-plus"></i> เพิ่มนักเรียน
    </button>
  </div>
</div>

<!-- Stats chips -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
  <?php
  $statStu = $db->prepare("SELECT status,COUNT(*) as cnt FROM students WHERE school_id=? GROUP BY status");
  $statStu->execute([$schoolId]);
  foreach ($statStu->fetchAll() as $st): ?>
  <span class="badge <?= $statusColors[$st['status']] ?? 'badge-gray' ?>">
    <?= $statusLabels[$st['status']] ?? $st['status'] ?>: <?= $st['cnt'] ?>
  </span>
  <?php endforeach; ?>
</div>

<!-- Filter bar -->
<div class="filter-bar">
  <div class="search-input-wrap">
    <i class="fas fa-search"></i>
    <input type="text" class="search-input" id="searchInput" placeholder="รหัสนักเรียน / ชื่อ / นามสกุล..."
           value="<?= h($search) ?>">
  </div>
  <select class="form-control" id="filterStatus" style="width:160px;">
    <option value="">ทุกสถานะ</option>
    <?php foreach ($statusLabels as $k => $v): ?>
    <option value="<?= $k ?>" <?= $filterStatus===$k ? 'selected' : '' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>
  <select class="form-control" id="filterClass" style="width:160px;">
    <option value="">ทุกห้องเรียน</option>
    <?php foreach ($classOptions as $c): ?>
    <option value="<?= $c['id'] ?>" <?= $filterClass==$c['id'] ? 'selected' : '' ?>>
      <?= h($c['level_short']) ?>/<?= $c['section'] ?>
    </option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-secondary btn-sm" onclick="applyFilter()"><i class="fas fa-filter"></i> กรอง</button>
  <?php if ($search||$filterStatus||$filterClass): ?>
  <a href="?" class="btn btn-sm" style="color:#94a3b8;"><i class="fas fa-times"></i> ล้าง</a>
  <?php endif; ?>
</div>

<div class="table-wrap">
  <div class="table-toolbar">
    <div class="card-title"><i class="fas fa-user-graduate"></i> นักเรียน (<?= numFormat($total) ?> คน)</div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th class="col-num">เลขที่</th>
          <th>รหัสนักเรียน</th>
          <th>ชื่อ-นามสกุล</th>
          <th>เพศ</th>
          <th>วันเกิด</th>
          <th>ห้องเรียน</th>
          <th>สถานะ</th>
          <th style="width:120px;">จัดการ</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
        <tr>
          <td colspan="8" class="table-empty">
            <i class="fas fa-user-graduate"></i>
            <div>ไม่พบนักเรียน</div>
            <?php if ($search||$filterStatus): ?><div class="text-muted fs-12">ลองเปลี่ยนคำค้นหา</div><?php endif; ?>
          </td>
        </tr>
        <?php else: ?>
        <?php foreach ($students as $i => $row): ?>
        <tr>
          <td class="col-num text-muted"><?= $row['student_number'] ?? ($pager['offset']+$i+1) ?></td>
          <td>
            <code style="background:#f1f5f9;padding:2px 8px;border-radius:6px;font-size:12px;">
              <?= h($row['student_code']) ?>
            </code>
          </td>
          <td>
            <div style="display:flex;align-items:center;gap:10px;">
              <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,<?= $row['gender']==='male'?'#3b82f6,#60a5fa':'#ec4899,#f9a8d4'?>);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:14px;flex-shrink:0;">
                <?= mb_substr($row['first_name'],0,1) ?>
              </div>
              <div>
                <div style="font-weight:600;"><?= h($row['title'].' '.$row['first_name'].' '.$row['last_name']) ?></div>
              </div>
            </div>
          </td>
          <td>
            <span style="font-size:18px;"><?= $row['gender']==='male' ? '👦' : '👧' ?></span>
          </td>
          <td class="text-muted"><?= thaiDate($row['date_of_birth']??'',true) ?></td>
          <td>
            <?php if ($row['level_short']): ?>
            <span class="badge badge-blue"><?= h($row['level_short']) ?>/<?= $row['section'] ?></span>
            <span class="text-muted fs-12"> ปี <?= $row['academic_year'] ?></span>
            <?php else: ?>
            <span class="badge badge-yellow"><i class="fas fa-exclamation"></i> ยังไม่ได้มอบหมาย</span>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= $statusColors[$row['status']] ?? 'badge-gray' ?>">
              <?= $statusLabels[$row['status']] ?? $row['status'] ?>
            </span>
          </td>
          <td>
            <div style="display:flex;gap:5px;">
              <a href="detail.php?id=<?= $row['id'] ?>" class="btn-icon btn-icon-view" title="ดูรายละเอียด">
                <i class="fas fa-eye"></i>
              </a>
              <button class="btn-icon btn-icon-edit" title="แก้ไข"
                      onclick="editStudent(<?= $row['id'] ?>)">
                <i class="fas fa-pen"></i>
              </button>
              <form method="POST" id="del<?= $row['id'] ?>" style="display:inline;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <button type="button" class="btn-icon btn-icon-delete" title="ลบ"
                        onclick="confirmDelete('del<?= $row['id'] ?>','<?= h($row['first_name'].' '.$row['last_name']) ?>')">
                  <i class="fas fa-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pager, '?q='.urlencode($search).'&status='.urlencode($filterStatus).'&class_id='.$filterClass) ?>
</div>

<!-- Modal Add/Edit Student -->
<div class="modal-overlay" id="modalStudent">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title" id="modalStudentTitle"><i class="fas fa-user-plus"></i> เพิ่มนักเรียน</div>
      <button class="modal-close" onclick="closeModal('modalStudent')">&times;</button>
    </div>
    <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
    <form method="POST" id="studentForm">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="editStuId" value="0">

      <!-- Tab navigation -->
      <div class="tab-nav" style="margin-bottom:20px;">
        <button type="button" class="tab-btn active" data-tab="tabBasic" onclick="switchTab('tabBasic')">ข้อมูลพื้นฐาน</button>
        <button type="button" class="tab-btn" data-tab="tabAddress" onclick="switchTab('tabAddress')">ที่อยู่</button>
        <button type="button" class="tab-btn" data-tab="tabFamily" onclick="switchTab('tabFamily')">ครอบครัว</button>
      </div>

      <div id="tabBasic" class="tab-content active">
        <div class="form-grid">
          <div class="form-group">
            <label class="required">รหัสนักเรียน</label>
            <input type="text" name="student_code" id="editStuCode" class="form-control" placeholder="เช่น 123456789" required>
          </div>
          <div class="form-group">
            <label class="required">สถานะ</label>
            <select name="status" id="editStuStatus" class="form-control">
              <?php foreach ($statusLabels as $k=>$v): ?>
              <option value="<?= $k ?>"><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="required">คำนำหน้า</label>
            <select name="title" id="editStuTitle" class="form-control">
              <option value="เด็กชาย">เด็กชาย</option>
              <option value="เด็กหญิง">เด็กหญิง</option>
              <option value="นาย">นาย</option>
              <option value="นางสาว">นางสาว</option>
            </select>
          </div>
          <div class="form-group">
            <label class="required">เพศ</label>
            <select name="gender" id="editStuGender" class="form-control">
              <option value="male">ชาย</option>
              <option value="female">หญิง</option>
            </select>
          </div>
          <div class="form-group">
            <label class="required">ชื่อ</label>
            <input type="text" name="first_name" id="editStuFname" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="required">นามสกุล</label>
            <input type="text" name="last_name" id="editStuLname" class="form-control" required>
          </div>
          <div class="form-group">
            <label>วันเกิด</label>
            <input type="date" name="date_of_birth" id="editStuDob" class="form-control">
          </div>
          <div class="form-group">
            <label>เลขบัตรประชาชน</label>
            <input type="text" name="national_id" id="editStuNid" class="form-control" maxlength="13">
          </div>
          <div class="form-group">
            <label>หมู่เลือด</label>
            <select name="blood_type" id="editStuBlood" class="form-control">
              <option value="">ไม่ทราบ</option>
              <?php foreach (['A','B','AB','O'] as $bt): ?><option value="<?= $bt ?>"><?= $bt ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>วันที่เข้าเรียน</label>
            <input type="date" name="enrollment_date" id="editStuEnroll" class="form-control">
          </div>
          <div class="form-group">
            <label>สัญชาติ</label>
            <input type="text" name="nationality" id="editStuNation" class="form-control" value="ไทย">
          </div>
          <div class="form-group">
            <label>ศาสนา</label>
            <input type="text" name="religion" id="editStuReligion" class="form-control" value="พุทธ">
          </div>
        </div>
      </div>

      <div id="tabAddress" class="tab-content">
        <div class="form-grid form-grid-3">
          <div class="form-group">
            <label>บ้านเลขที่</label>
            <input type="text" name="house_no" id="editStuHouse" class="form-control">
          </div>
          <div class="form-group">
            <label>หมู่ที่</label>
            <input type="text" name="village_no" id="editStuVillage" class="form-control">
          </div>
          <div class="form-group">
            <label>ตำบล</label>
            <input type="text" name="sub_district" id="editStuSubDistrict" class="form-control">
          </div>
          <div class="form-group">
            <label>อำเภอ</label>
            <input type="text" name="district" id="editStuDistrict" class="form-control">
          </div>
          <div class="form-group">
            <label>จังหวัด</label>
            <input type="text" name="province" id="editStuProvince" class="form-control">
          </div>
          <div class="form-group">
            <label>รหัสไปรษณีย์</label>
            <input type="text" name="zipcode" id="editStuZip" class="form-control">
          </div>
        </div>
      </div>

      <div id="tabFamily" class="tab-content">
        <div class="form-grid form-grid-3">
          <div class="form-group">
            <label>ชื่อบิดา</label>
            <input type="text" name="father_name" id="editStuFather" class="form-control">
          </div>
          <div class="form-group">
            <label>เบอร์โทรบิดา</label>
            <input type="text" name="father_phone" id="editStuFatherPhone" class="form-control">
          </div>
          <div class="form-group">
            <label>อาชีพบิดา</label>
            <input type="text" name="father_occupation" id="editStuFatherOcc" class="form-control">
          </div>
          <div class="form-group">
            <label>ชื่อมารดา</label>
            <input type="text" name="mother_name" id="editStuMother" class="form-control">
          </div>
          <div class="form-group">
            <label>เบอร์โทรมารดา</label>
            <input type="text" name="mother_phone" id="editStuMotherPhone" class="form-control">
          </div>
          <div class="form-group">
            <label>อาชีพมารดา</label>
            <input type="text" name="mother_occupation" id="editStuMotherOcc" class="form-control">
          </div>
          <div class="form-group">
            <label>ชื่อผู้ปกครอง</label>
            <input type="text" name="guardian_name" id="editStuGuardian" class="form-control">
          </div>
          <div class="form-group">
            <label>เบอร์โทรผู้ปกครอง</label>
            <input type="text" name="guardian_phone" id="editStuGuardianPhone" class="form-control">
          </div>
          <div class="form-group">
            <label>ความสัมพันธ์</label>
            <input type="text" name="guardian_relation" id="editStuGuardianRel" class="form-control" placeholder="เช่น บิดา มารดา ปู่">
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalStudent')">ยกเลิก</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Import CSV -->
<div class="modal-overlay" id="modalImportStu">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-upload"></i> นำเข้านักเรียนจาก CSV (DMC Format)</div>
      <button class="modal-close" onclick="closeModal('modalImportStu')">&times;</button>
    </div>
    <div class="alert alert-info" style="margin-bottom:16px;">
      <i class="fas fa-info-circle"></i>
      <div>
        <div style="font-weight:600;">รูปแบบไฟล์ CSV (DMC)</div>
        <code style="font-size:11px;display:block;margin-top:4px;">เลขประจำตัวประชาชน, password, รหัสนักเรียน, เพศ(ช/ห), คำนำหน้า, ชื่อ, นามสกุล, วันเกิด(D/M/Y พ.ศ.), บ้านเลขที่, หมู่, ถนน, ตำบล, อำเภอ, จังหวัด, ชื่อผู้ปกครอง, ...</code>
      </div>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="import_csv">
      <div class="form-group">
        <label class="required">เลือกไฟล์ CSV</label>
        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalImportStu')">ยกเลิก</button>
        <button type="submit" class="btn btn-success"><i class="fas fa-upload"></i> นำเข้า</button>
      </div>
    </form>
  </div>
</div>

<script>
async function editStudent(id) {
  const res = await fetch(`<?= APP_URL ?>/api/student.php?id=${id}`);
  const row = await res.json();
  if (!row.id) return;
  document.getElementById('modalStudentTitle').innerHTML = '<i class="fas fa-pen"></i> แก้ไขนักเรียน';
  const fields = {
    'editStuId':'id','editStuCode':'student_code','editStuTitle':'title',
    'editStuFname':'first_name','editStuLname':'last_name','editStuGender':'gender',
    'editStuStatus':'status','editStuDob':'date_of_birth','editStuNid':'national_id',
    'editStuBlood':'blood_type','editStuEnroll':'enrollment_date','editStuNation':'nationality',
    'editStuReligion':'religion','editStuHouse':'house_no','editStuVillage':'village_no',
    'editStuSubDistrict':'sub_district','editStuDistrict':'district','editStuProvince':'province',
    'editStuZip':'zipcode','editStuFather':'father_name','editStuFatherPhone':'father_phone',
    'editStuFatherOcc':'father_occupation','editStuMother':'mother_name','editStuMotherPhone':'mother_phone',
    'editStuMotherOcc':'mother_occupation','editStuGuardian':'guardian_name',
    'editStuGuardianPhone':'guardian_phone','editStuGuardianRel':'guardian_relation',
  };
  for (const [elId, field] of Object.entries(fields)) {
    const el = document.getElementById(elId);
    if (el) el.value = row[field] || '';
  }
  switchTab('tabBasic');
  openModal('modalStudent');
}

function applyFilter() {
  const p = new URLSearchParams();
  const q = document.getElementById('searchInput').value;
  const s = document.getElementById('filterStatus').value;
  const c = document.getElementById('filterClass').value;
  if(q) p.set('q',q); if(s) p.set('status',s); if(c) p.set('class_id',c);
  location.href='?'+p.toString();
}
document.getElementById('searchInput').addEventListener('keydown',e=>{ if(e.key==='Enter') applyFilter(); });

<?php if ($error): ?>openModal('modalStudent');<?php endif; ?>
<?php if (isset($_GET['action']) && $_GET['action']==='add'): ?>openModal('modalStudent');<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
