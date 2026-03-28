<?php
// ================================================================
//  General Helpers
//  BUGpairoj / AI Pairoj
// ================================================================

// ─── Thai Date ────────────────────────────────────────────────────
function thaiDate(string $date, bool $shortMonth = false): string {
    if (!$date || $date === '0000-00-00') return '-';
    $ts = strtotime($date);
    $day   = date('j', $ts);
    $month = (int)date('n', $ts);
    $year  = (int)date('Y', $ts) + 543;
    $months = $shortMonth ? THAI_MONTHS_SHORT : THAI_MONTHS;
    return $day . ' ' . $months[$month] . ' ' . $year;
}

function thaiYear(int $year): int {
    return $year + 543;
}

function thaiYearShort(int $year): string {
    return substr((string)($year + 543), 2);
}

function currentThaiYear(): int {
    return (int)date('Y') + 543;
}

function dateToThai(string $date): string {
    // Convert YYYY-MM-DD to DD/MM/YYYY (พ.ศ.)
    if (!$date || $date === '0000-00-00') return '';
    $parts = explode('-', $date);
    if (count($parts) !== 3) return $date;
    return $parts[2] . '/' . $parts[1] . '/' . ((int)$parts[0] + 543);
}

function thaiToDate(string $thaiDate): string {
    // Convert DD/MM/YYYY (พ.ศ.) to YYYY-MM-DD
    $parts = explode('/', $thaiDate);
    if (count($parts) !== 3) return '';
    return ((int)$parts[2] - 543) . '-' . $parts[1] . '-' . $parts[0];
}

function thaiDatetime(string $datetime): string {
    if (!$datetime) return '-';
    $ts = strtotime($datetime);
    return thaiDate(date('Y-m-d', $ts)) . ' ' . date('H:i', $ts) . ' น.';
}

function timeAgo(string $datetime): string {
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60) return $diff . ' วินาทีที่แล้ว';
    if ($diff < 3600) return floor($diff/60) . ' นาทีที่แล้ว';
    if ($diff < 86400) return floor($diff/3600) . ' ชม.ที่แล้ว';
    if ($diff < 604800) return floor($diff/86400) . ' วันที่แล้ว';
    return thaiDate(date('Y-m-d', $ts));
}

// ─── Grade Calculation ─────────────────────────────────────────────
function scoreToGrade(float $score): string {
    if ($score >= 80) return '4';
    if ($score >= 75) return '3.5';
    if ($score >= 70) return '3';
    if ($score >= 65) return '2.5';
    if ($score >= 60) return '2';
    if ($score >= 55) return '1.5';
    if ($score >= 50) return '1';
    return '0';
}

function gradeToColor(string $grade): string {
    $colors = [
        '4'   => '#10b981', '3.5' => '#3b82f6',
        '3'   => '#6366f1', '2.5' => '#8b5cf6',
        '2'   => '#f59e0b', '1.5' => '#f97316',
        '1'   => '#ef4444', '0'   => '#94a3b8',
    ];
    return $colors[$grade] ?? '#94a3b8';
}

function gradePassFail(string $grade): string {
    return ((float)$grade >= 1) ? 'pass' : 'fail';
}

// ─── Number Format ─────────────────────────────────────────────────
function numFormat(float $num, int $dec = 0): string {
    return number_format($num, $dec);
}

// ─── String Helpers ────────────────────────────────────────────────
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function truncate(string $str, int $len = 50): string {
    if (mb_strlen($str) <= $len) return $str;
    return mb_substr($str, 0, $len) . '…';
}

function fullName(array $user, bool $withTitle = true): string {
    $name = ($withTitle && $user['title'] ? $user['title'] . ' ' : '') .
            ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '');
    return trim($name);
}

// ─── Alert Flash ───────────────────────────────────────────────────
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function renderFlash(): string {
    $flash = getFlash();
    if (!$flash) return '';
    $colors = [
        'success' => ['bg' => '#ecfdf5', 'border' => '#10b981', 'text' => '#065f46', 'icon' => 'fa-check-circle'],
        'error'   => ['bg' => '#fef2f2', 'border' => '#ef4444', 'text' => '#991b1b', 'icon' => 'fa-times-circle'],
        'warning' => ['bg' => '#fffbeb', 'border' => '#f59e0b', 'text' => '#92400e', 'icon' => 'fa-exclamation-triangle'],
        'info'    => ['bg' => '#eff6ff', 'border' => '#3b82f6', 'text' => '#1e40af', 'icon' => 'fa-info-circle'],
    ];
    $c = $colors[$flash['type']] ?? $colors['info'];
    return sprintf(
        '<div id="flash-alert" style="background:%s;border-left:4px solid %s;color:%s;padding:14px 18px;border-radius:12px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:14px;">
            <i class="fas %s"></i> <span>%s</span>
            <button onclick="this.parentElement.remove()" style="margin-left:auto;background:none;border:none;cursor:pointer;font-size:18px;color:%s;line-height:1;">&times;</button>
        </div>',
        $c['bg'], $c['border'], $c['text'], $c['icon'],
        h($flash['message']), $c['text']
    );
}

// ─── CSV Helper ────────────────────────────────────────────────────
function csvExport(string $filename, array $headers, array $rows): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputs($out, "\xEF\xBB\xBF"); // UTF-8 BOM
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// ─── Pagination ────────────────────────────────────────────────────
function paginate(int $total, int $page, int $perPage = 25): array {
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $totalPages));
    return [
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
        'offset'      => ($page - 1) * $perPage,
        'has_prev'    => $page > 1,
        'has_next'    => $page < $totalPages,
    ];
}

function renderPagination(array $p, string $url = ''): string {
    if ($p['total_pages'] <= 1) return '';
    $html = '<div class="pagination">';
    if ($p['has_prev']) {
        $html .= '<a href="' . $url . '&page=' . ($p['page']-1) . '" class="page-btn"><i class="fas fa-chevron-left"></i></a>';
    }
    $start = max(1, $p['page'] - 2);
    $end   = min($p['total_pages'], $p['page'] + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $p['page'] ? ' active' : '';
        $html .= '<a href="' . $url . '&page=' . $i . '" class="page-btn' . $active . '">' . $i . '</a>';
    }
    if ($p['has_next']) {
        $html .= '<a href="' . $url . '&page=' . ($p['page']+1) . '" class="page-btn"><i class="fas fa-chevron-right"></i></a>';
    }
    $html .= '<span class="page-info">ทั้งหมด ' . numFormat($p['total']) . ' รายการ</span>';
    $html .= '</div>';
    return $html;
}

// ─── School & Year Helpers ─────────────────────────────────────────
function getCurrentYear(PDO $db, int $schoolId): ?array {
    $stmt = $db->prepare("SELECT * FROM academic_years WHERE school_id = ? AND is_current = 1 LIMIT 1");
    $stmt->execute([$schoolId]);
    return $stmt->fetch() ?: null;
}

function getSchoolInfo(PDO $db, int $schoolId): ?array {
    $stmt = $db->prepare("SELECT * FROM schools WHERE id = ? LIMIT 1");
    $stmt->execute([$schoolId]);
    return $stmt->fetch() ?: null;
}

function thaiAge(string $dob): string {
    if (!$dob || $dob === '0000-00-00') return '-';
    try {
        $birth = new DateTime($dob);
        $now   = new DateTime();
        return (string)$birth->diff($now)->y;
    } catch (Exception $e) { return '-'; }
}

function formatNationalId(string $nid): string {
    $n = preg_replace('/\D/', '', $nid);
    if (strlen($n) === 13) {
        return substr($n,0,1).'-'.substr($n,1,4).'-'.substr($n,5,5).'-'.substr($n,10,2).'-'.substr($n,12,1);
    }
    return $nid;
}
