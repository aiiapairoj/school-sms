<?php
// ================================================================
//  ปฏิทินการศึกษา (Academic Calendar)
//  Fixed: holidays has no academic_year_id — uses calendar_id FK
//  BUGpairoj / AI Pairoj
// ================================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
requireLogin();

$db       = getDB();
$schoolId = currentSchoolId();
$action   = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfVerify()) {

    if ($action === 'save_calendar') {
        $yearId    = (int)($_POST['academic_year_id'] ?? 0);
        $termId    = (int)($_POST['term_id']          ?? 0);
        $totalDays = (int)($_POST['total_days']        ?? 200);
        $startDate = $_POST['start_date'] ?? '';
        $endDate   = $_POST['end_date']   ?? '';
        if ($yearId && $termId && $startDate && $endDate) {
            $db->prepare("
                INSERT INTO academic_calendars(school_id,academic_year_id,term_id,total_days,start_date,end_date)
                VALUES(?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE total_days=VALUES(total_days),start_date=VALUES(start_date),
                                        end_date=VALUES(end_date),updated_at=NOW()
            ")->execute([$schoolId,$yearId,$termId,$totalDays,$startDate,$endDate]);
            setFlash('success','บันทึกปฏิทินภาคเรียนเรียบร้อย');
        }
        header('Location: index.php'); exit;

    } elseif ($action === 'add_holiday') {
        $yearId  = (int)($_POST['academic_year_id'] ?? 0);
        $termId  = (int)($_POST['term_id']          ?? 0);
        $name    = trim($_POST['holiday_name']       ?? '');
        $date    = $_POST['holiday_date']             ?? '';
        $type    = $_POST['holiday_type']             ?? 'national';
        $desc    = trim($_POST['description']        ?? '');
        if ($name && $date) {
            // Link to calendar if available
            $calId = null;
            if ($yearId && $termId) {
                $cQ = $db->prepare("SELECT id FROM academic_calendars WHERE school_id=? AND academic_year_id=? AND term_id=? LIMIT 1");
                $cQ->execute([$schoolId,$yearId,$termId]);
                $calId = $cQ->fetchColumn() ?: null;
            } elseif ($yearId) {
                $cQ = $db->prepare("SELECT id FROM academic_calendars WHERE school_id=? AND academic_year_id=? ORDER BY id LIMIT 1");
                $cQ->execute([$schoolId,$yearId]);
                $calId = $cQ->fetchColumn() ?: null;
            }
            $db->prepare("INSERT INTO holidays(school_id,calendar_id,holiday_date,holiday_name,holiday_type,description) VALUES(?,?,?,?,?,?)")
               ->execute([$schoolId,$calId,$date,$name,$type,$desc]);
            setFlash('success','เพิ่มวันหยุด/กิจกรรมเรียบร้อย');
        }
        header('Location: index.php'); exit;

    } elseif ($action === 'delete_holiday') {
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM holidays WHERE id=? AND school_id=?")->execute([$id,$schoolId]);
        setFlash('success','ลบรายการเรียบร้อย');
        header('Location: index.php'); exit;
    }
}

// ─── Filters ─────────────────────────────────────────────────────
$curYear    = getCurrentYear($db, $schoolId);
$filterYear = (int)($_GET['year_id'] ?? $curYear['id'] ?? 0);

$allYears = $db->prepare("SELECT * FROM academic_years WHERE school_id=? ORDER BY year DESC");
$allYears->execute([$schoolId]); $allYears = $allYears->fetchAll();

$allTerms = $db->prepare("SELECT * FROM terms WHERE school_id=? ORDER BY term_order");
$allTerms->execute([$schoolId]); $allTerms = $allTerms->fetchAll();

// Term calendars (start/end dates) for this year
$termCals = $db->prepare("
    SELECT ac.*, t.term_name FROM academic_calendars ac
    JOIN terms t ON t.id=ac.term_id
    WHERE ac.school_id=? AND ac.academic_year_id=? ORDER BY t.term_order
");
$termCals->execute([$schoolId,$filterYear]); $termCals = $termCals->fetchAll();

// Holidays: get via calendar_id of this year's calendars, plus unlinked ones
$calIds = array_column($termCals,'id');
if (!empty($calIds)) {
    $ph = implode(',', array_fill(0,count($calIds),'?'));
    $hQ = $db->prepare("
        SELECT * FROM holidays
        WHERE school_id=? AND (calendar_id IN ($ph) OR calendar_id IS NULL)
        ORDER BY holiday_date
    ");
    $hQ->execute(array_merge([$schoolId],$calIds));
} else {
    $hQ = $db->prepare("SELECT * FROM holidays WHERE school_id=? ORDER BY holiday_date");
    $hQ->execute([$schoolId]);
}
$holidays = $hQ->fetchAll();

// Calendar month view
$viewMonth = (int)($_GET['m'] ?? date('n'));
$viewYear  = (int)($_GET['y'] ?? date('Y'));
if ($viewMonth < 1)  { $viewMonth = 12; $viewYear--; }
if ($viewMonth > 12) { $viewMonth = 1;  $viewYear++; }
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $viewMonth, $viewYear);
$firstDow    = (int)date('w', mktime(0,0,0,$viewMonth,1,$viewYear));

$holidayByDate = [];
foreach ($holidays as $h) $holidayByDate[$h['holiday_date']][] = $h;

$typeLabels = ['national'=>'วันหยุดราชการ','school'=>'วันหยุดโรงเรียน','activity'=>'กิจกรรม','other'=>'อื่นๆ'];
$typeColors = ['national'=>'#ef4444','school'=>'#f59e0b','activity'=>'#3b82f6','other'=>'#64748b'];
$thMonths   = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
$selectedYear = null; foreach($allYears as $y){if($y['id']==$filterYear){$selectedYear=$y;break;}}

$pageTitle='ปฏิทินการศึกษา';$currentModule='calendar';$breadcrumb=['ปฏิทิน'=>null];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="page-header-icon"><i class="fas fa-calendar-alt"></i></div>
    <div><h1>ปฏิทินการศึกษา</h1><p>วันเปิด-ปิดภาคเรียน วันหยุด และกิจกรรม</p></div>
  </div>
  <div class="page-header-right">
    <select class="form-control" style="width:160px;" onchange="location.href='?year_id='+this.value">
      <?php foreach($allYears as $y): ?>
      <option value="<?=$y['id']?>" <?=$filterYear==$y['id']?'selected':''?>><?=$y['year']?> พ.ศ.<?=$y['is_current']?' ★':''?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline" onclick="openModal('modalCalendar')"><i class="fas fa-calendar-plus"></i> กำหนดภาคเรียน</button>
    <button class="btn btn-outline" onclick="openModal('modalHoliday')"><i class="fas fa-plus"></i> วันหยุด/กิจกรรม</button>
  </div>
</div>

<!-- Term Calendar Cards -->
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
  <?php if (empty($termCals)): ?>
  <div class="card" style="flex:1;text-align:center;padding:24px;">
    <div style="color:#94a3b8;margin-bottom:10px;"><i class="fas fa-calendar" style="font-size:32px;"></i></div>
    <div style="font-weight:600;margin-bottom:6px;">ยังไม่ได้กำหนดปฏิทินภาคเรียน</div>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalCalendar')"><i class="fas fa-calendar-plus"></i> กำหนดเลย</button>
  </div>
  <?php else: foreach($termCals as $tc): ?>
  <div class="card" style="flex:1;min-width:220px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <div style="font-weight:700;font-size:15px;"><?=h($tc['term_name'])?></div>
      <span class="badge badge-blue"><?=$tc['total_days']?> วัน</span>
    </div>
    <div style="display:flex;gap:16px;">
      <div><div style="font-size:10px;color:#94a3b8;">เปิดเรียน</div><div style="font-weight:600;font-size:13px;"><?=thaiDate($tc['start_date'],true)?></div></div>
      <div><div style="font-size:10px;color:#94a3b8;">ปิดเรียน</div><div style="font-weight:600;font-size:13px;"><?=thaiDate($tc['end_date'],true)?></div></div>
    </div>
  </div>
  <?php endforeach; endif; ?>
</div>

<div class="grid-2">
  <!-- Calendar Grid -->
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
      <a href="?year_id=<?=$filterYear?>&m=<?=$viewMonth-1?>&y=<?=$viewYear?>" class="btn btn-secondary btn-sm"><i class="fas fa-chevron-left"></i></a>
      <strong style="font-size:16px;"><?=$thMonths[$viewMonth]?> <?=$viewYear+543?></strong>
      <a href="?year_id=<?=$filterYear?>&m=<?=$viewMonth+1?>&y=<?=$viewYear?>" class="btn btn-secondary btn-sm"><i class="fas fa-chevron-right"></i></a>
    </div>
    <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;text-align:center;">
      <?php foreach(['อา.','จ.','อ.','พ.','พฤ.','ศ.','ส.'] as $i=>$d): ?>
      <div style="padding:5px;font-size:11px;font-weight:600;color:<?=$i===0||$i===6?'#ef4444':'#64748b'?>;"><?=$d?></div>
      <?php endforeach; ?>
      <?php
        for($i=0;$i<$firstDow;$i++) echo '<div style="padding:5px;"></div>';
        $today=date('Y-m-d');
        for($d=1;$d<=$daysInMonth;$d++):
          $ds=sprintf('%04d-%02d-%02d',$viewYear,$viewMonth,$d);
          $dw=(int)date('w',mktime(0,0,0,$viewMonth,$d,$viewYear));
          $hols=$holidayByDate[$ds]??[];
          $isToday=$ds===$today;
          $isWknd=$dw===0||$dw===6;
      ?>
      <div style="padding:3px;border-radius:6px;min-height:46px;
                  background:<?=$isToday?'#3b82f6':($hols?'#fef2f2':($isWknd?'#fafafa':'#f8fafc'))?>;
                  color:<?=$isToday?'#fff':($isWknd?'#ef4444':'#374151')?>;">
        <div style="font-size:12px;font-weight:<?=$isToday?700:500?>;"><?=$d?></div>
        <?php foreach(array_slice($hols,0,1) as $hol): $c=$typeColors[$hol['holiday_type']]??'#64748b'; ?>
        <div style="font-size:8px;background:<?=$c?>;color:#fff;border-radius:3px;padding:1px 2px;margin-top:1px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;"><?=h(mb_substr($hol['holiday_name'],0,5))?></div>
        <?php endforeach; ?>
      </div>
      <?php endfor; ?>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px;padding-top:10px;border-top:1px solid #f1f5f9;">
      <?php foreach($typeColors as $k=>$c): ?>
      <div style="display:flex;align-items:center;gap:4px;font-size:10px;">
        <div style="width:8px;height:8px;border-radius:50%;background:<?=$c?>;"></div><?=$typeLabels[$k]?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- List -->
  <div class="card">
    <div class="table-toolbar" style="margin-bottom:12px;">
      <div class="card-title"><i class="fas fa-list"></i> รายการ (<?=count($holidays)?> รายการ)</div>
      <button class="btn btn-primary btn-sm" onclick="openModal('modalHoliday')"><i class="fas fa-plus"></i></button>
    </div>
    <?php if(empty($holidays)): ?>
    <div style="text-align:center;padding:32px;color:#94a3b8;"><i class="fas fa-calendar" style="font-size:32px;margin-bottom:8px;"></i><div>ยังไม่มีรายการ</div></div>
    <?php else: ?>
    <div style="max-height:500px;overflow-y:auto;">
      <?php foreach($holidays as $h): $clr=$typeColors[$h['holiday_type']]??'#64748b'; $lbl=$typeLabels[$h['holiday_type']]??'-'; ?>
      <div style="display:flex;gap:8px;align-items:flex-start;padding:8px 0;border-bottom:1px solid #f1f5f9;">
        <div style="width:8px;height:8px;border-radius:50%;background:<?=$clr?>;margin-top:5px;flex-shrink:0;"></div>
        <div style="flex:1;">
          <div style="font-weight:600;font-size:13px;"><?=h($h['holiday_name'])?></div>
          <div style="font-size:11px;color:#94a3b8;"><?=thaiDate($h['holiday_date'],true)?> &nbsp;·&nbsp; <span style="color:<?=$clr?>;"><?=$lbl?></span></div>
        </div>
        <form method="POST" id="dh<?=$h['id']?>" style="display:inline;">
          <?=csrfField()?>
          <input type="hidden" name="action" value="delete_holiday">
          <input type="hidden" name="id" value="<?=$h['id']?>">
          <button type="button" class="btn-icon btn-icon-delete" style="width:24px;height:24px;font-size:11px;"
                  onclick="confirmDelete('dh<?=$h['id']?>','<?=h($h['holiday_name'])?>')">
            <i class="fas fa-times"></i>
          </button>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Modal: ปฏิทินภาคเรียน -->
<div class="modal-overlay" id="modalCalendar"><div class="modal">
  <div class="modal-header"><div class="modal-title"><i class="fas fa-calendar-plus"></i> กำหนดวันเปิด-ปิดภาคเรียน</div><button class="modal-close" onclick="closeModal('modalCalendar')">&times;</button></div>
  <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="save_calendar">
    <div class="form-group" style="margin-bottom:12px;"><label class="required">ปีการศึกษา</label>
      <select name="academic_year_id" class="form-control" required><?php foreach($allYears as $y):?><option value="<?=$y['id']?>" <?=$filterYear==$y['id']?'selected':''?>><?=$y['year']?> พ.ศ.</option><?php endforeach;?></select></div>
    <div class="form-group" style="margin-bottom:12px;"><label class="required">ภาคเรียน</label>
      <select name="term_id" class="form-control" required><option value="">เลือกภาคเรียน</option><?php foreach($allTerms as $t):?><option value="<?=$t['id']?>"><?=h($t['term_name'])?></option><?php endforeach;?></select></div>
    <div class="form-grid" style="margin-bottom:12px;">
      <div class="form-group"><label class="required">วันเปิดเรียน</label><input type="date" name="start_date" class="form-control" required></div>
      <div class="form-group"><label class="required">วันปิดเรียน</label><input type="date" name="end_date" class="form-control" required></div>
    </div>
    <div class="form-group" style="margin-bottom:20px;"><label>วันสอน</label><input type="number" name="total_days" class="form-control" value="200" min="1"></div>
    <div class="modal-footer" style="padding-top:0;border-top:none;margin-top:0;"><button type="button" class="btn btn-secondary" onclick="closeModal('modalCalendar')">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button></div>
  </form></div></div>

<!-- Modal: วันหยุด/กิจกรรม -->
<div class="modal-overlay" id="modalHoliday"><div class="modal">
  <div class="modal-header"><div class="modal-title"><i class="fas fa-plus"></i> เพิ่มวันหยุด / กิจกรรม</div><button class="modal-close" onclick="closeModal('modalHoliday')">&times;</button></div>
  <form method="POST"><?=csrfField()?><input type="hidden" name="action" value="add_holiday">
    <div class="form-grid" style="margin-bottom:12px;">
      <div class="form-group"><label>ปีการศึกษา</label>
        <select name="academic_year_id" class="form-control"><?php foreach($allYears as $y):?><option value="<?=$y['id']?>" <?=$filterYear==$y['id']?'selected':''?>><?=$y['year']?> พ.ศ.</option><?php endforeach;?></select></div>
      <div class="form-group"><label>ภาคเรียน</label>
        <select name="term_id" class="form-control"><option value="">ไม่ระบุ</option><?php foreach($allTerms as $t):?><option value="<?=$t['id']?>"><?=h($t['term_name'])?></option><?php endforeach;?></select></div>
    </div>
    <div class="form-group" style="margin-bottom:12px;"><label class="required">ชื่อ</label><input type="text" name="holiday_name" class="form-control" placeholder="เช่น วันสงกรานต์ / ค่ายวิชาการ" required></div>
    <div class="form-grid" style="margin-bottom:12px;">
      <div class="form-group"><label class="required">วันที่</label><input type="date" name="holiday_date" class="form-control" required></div>
      <div class="form-group"><label>ประเภท</label>
        <select name="holiday_type" class="form-control"><?php foreach($typeLabels as $k=>$v):?><option value="<?=$k?>"><?=$v?></option><?php endforeach;?></select></div>
    </div>
    <div class="form-group" style="margin-bottom:20px;"><label>รายละเอียด</label><textarea name="description" class="form-control" rows="2"></textarea></div>
    <div class="modal-footer" style="padding-top:0;border-top:none;margin-top:0;"><button type="button" class="btn btn-secondary" onclick="closeModal('modalHoliday')">ยกเลิก</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button></div>
  </form></div></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
