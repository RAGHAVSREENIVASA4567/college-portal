<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
require __DIR__.'/config.php';

function out($ok, $msg = '', $data = null, $code = 200) {
    http_response_code($code);
    echo json_encode(['ok'=>$ok,'message'=>$msg,'data'=>$data]); exit;
}
function clean($k) { return trim(strip_tags($_POST[$k] ?? '')); }   // sanitize input (output is escaped in JS too)
function sid() { if (empty($_SESSION['sid'])) out(false,'Please log in with your register number first.',null,401); return (int)$_SESSION['sid']; }
function q($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
function feeSummary($sid) {
    $r = q("SELECT c.course_name, c.total_fee, COALESCE((SELECT SUM(amount) FROM FeePayments WHERE student_id=s.student_id),0) paid
            FROM Students s JOIN Courses c ON c.course_id=s.course_id WHERE s.student_id=?", [$sid])->fetch();
    $r['pending'] = $r['total_fee'] - $r['paid']; return $r;
}
function syncAdmissionStatus($sid) {
    $fee = feeSummary($sid);
    if ((float)$fee['pending'] <= 0) {
        q("UPDATE Admissions SET status='Approved' WHERE student_id=? AND status='Pending'", [$sid]);
    }
}
function refno($prefix, $table, $col) {
    do { $n = $prefix.date('Y').'-'.random_int(1000,9999); } while (q("SELECT 1 FROM $table WHERE $col=?", [$n])->fetch());
    return $n;
}

try {
    $a = $_REQUEST['action'] ?? '';
    switch ($a) {

    case 'courses':
        out(true,'',q("SELECT course_id, course_name FROM Courses ORDER BY course_name")->fetchAll());

    case 'login':
        $r = q("SELECT student_id FROM Students WHERE register_no=?", [strtoupper(clean('register_no'))])->fetch();
        if (!$r) out(false,'Register number not found. Apply through the Admission tab or try JIT2026001.');
        $_SESSION['sid'] = $r['student_id']; out(true,'Logged in successfully.');

    case 'logout': session_destroy(); out(true,'Logged out.');

    case 'admission':
        $d = ['name'=>clean('name'),'dob'=>clean('dob'),'gender'=>clean('gender'),'email'=>clean('email'),'mobile'=>clean('mobile'),
              'address'=>clean('address'),'exam'=>clean('exam'),'percentage'=>clean('percentage'),'course'=>(int)clean('course'),'mode'=>clean('mode')];
        foreach ($d as $k=>$v) if ($v === '' || $v === 0) out(false,"Field '$k' is required.");
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) out(false,'Invalid email address.');
        if (!preg_match('/^[6-9]\d{9}$/', $d['mobile'])) out(false,'Mobile must be a valid 10-digit number.');
        if (!is_numeric($d['percentage']) || $d['percentage'] < 0 || $d['percentage'] > 100) out(false,'Percentage must be between 0 and 100.');
        if (!in_array($d['gender'],['Male','Female','Other']) || !in_array($d['mode'],['Full-time','Part-time','Online'])) out(false,'Invalid gender or study mode.');
        if (strtotime($d['dob']) === false || strtotime($d['dob']) > time()) out(false,'Invalid date of birth.');
        if (q("SELECT 1 FROM Students WHERE email=?", [$d['email']])->fetch()) out(false,'This email is already registered.');
        if (!q("SELECT 1 FROM Courses WHERE course_id=?", [$d['course']])->fetch()) out(false,'Invalid course.');
        $pdo = db(); $pdo->beginTransaction();
        $reg = 'JIT'.date('Y').str_pad((string)random_int(1,99999),5,'0',STR_PAD_LEFT);
        q("INSERT INTO Students (register_no,name,email,course_id) VALUES (?,?,?,?)", [$reg,$d['name'],$d['email'],$d['course']]);
        $sid = (int)$pdo->lastInsertId();
        q("INSERT INTO StudentProfiles (student_id,dob,gender,mobile,address) VALUES (?,?,?,?,?)", [$sid,$d['dob'],$d['gender'],$d['mobile'],$d['address']]);
        $ref = refno('APP','Admissions','reference_no');
        q("INSERT INTO Admissions (reference_no,student_id,qualifying_exam,percentage,study_mode) VALUES (?,?,?,?,?)", [$ref,$sid,$d['exam'],$d['percentage'],$d['mode']]);
        $pdo->commit(); $_SESSION['sid'] = $sid;
        out(true,"Application submitted! Reference No: $ref", admissionSummary($ref));

    case 'admission_summary': sid(); out(true,'',admissionSummary(clean('ref'), sid()));

    case 'dashboard':
        $s = sid();
        syncAdmissionStatus($s);
        $st = q("SELECT s.name,s.register_no,s.email,c.course_name FROM Students s JOIN Courses c USING(course_id) WHERE s.student_id=?", [$s])->fetch();
        $adm = q("SELECT reference_no,status FROM Admissions WHERE student_id=? ORDER BY admission_id DESC LIMIT 1", [$s])->fetch();
        $leave = q("SELECT status,COUNT(*) n FROM LeaveApplications WHERE student_id=? GROUP BY status", [$s])->fetchAll();
        out(true,'',['student'=>$st,'admission'=>$adm,'fee'=>feeSummary($s),'leave'=>$leave]);

    case 'fee_info': out(true,'',feeSummary(sid()));

    case 'pay':
        $s = sid(); $amt = clean('amount'); $m = clean('method'); $f = feeSummary($s);
        if (!is_numeric($amt) || $amt <= 0) out(false,'Enter a valid payment amount.');
        if ($amt > $f['pending']) out(false,'Amount exceeds the pending fee of ₹'.number_format($f['pending'],2));
        if (!in_array($m,['UPI','Credit Card','Debit Card','Net Banking'])) out(false,'Select a payment method.');
        $rc = refno('RCT','FeePayments','receipt_no');
        q("INSERT INTO FeePayments (receipt_no,student_id,amount,method) VALUES (?,?,?,?)", [$rc,$s,$amt,$m]);  // simulated - no gateway
        $remaining = (float)feeSummary($s)['pending'];
        if ($remaining <= 0) {
            syncAdmissionStatus($s);
        }
        out(true,"Payment recorded (simulated). Receipt No: $rc", receipt($rc,$s));

    case 'receipt': out(true,'',receipt(clean('no'),sid()));

    case 'leave':
        $s = sid(); $t = clean('type'); $sd = clean('start'); $ed = clean('end'); $rs = clean('reason'); $reg = strtoupper(clean('register_no'));
        $me = q("SELECT register_no FROM Students WHERE student_id=?", [$s])->fetch();
        if ($reg !== $me['register_no']) out(false,'Register number does not match the logged-in student.');
        if (!in_array($t,['Sick','Casual','Emergency','Academic']) || !$sd || !$ed || $rs==='') out(false,'All fields are required.');
        if (strtotime($ed) < strtotime($sd)) out(false,'End date cannot be earlier than start date.');
        $ref = refno('LV','LeaveApplications','reference_no');
        q("INSERT INTO LeaveApplications (reference_no,student_id,leave_type,start_date,end_date,reason) VALUES (?,?,?,?,?,?)", [$ref,$s,$t,$sd,$ed,$rs]);
        out(true,"Leave request submitted. Reference No: $ref");

    case 'leave_cancel':   // DELETE operation (only pending requests)
        $n = q("DELETE FROM LeaveApplications WHERE reference_no=? AND student_id=? AND status='Pending'", [clean('ref'),sid()])->rowCount();
        out($n>0, $n ? 'Leave request cancelled.' : 'Only pending requests can be cancelled.');

    case 'leave_review':   // demo "admin" action so Approved / Rejected states can be shown
        $st = clean('status'); if (!in_array($st,['Approved','Rejected'])) out(false,'Invalid status.');
        q("UPDATE LeaveApplications SET status=? WHERE reference_no=? AND student_id=?", [$st,clean('ref'),sid()]);
        out(true,"Leave marked $st.");

    case 'profile_get':
        out(true,'',q("SELECT s.name,s.register_no,s.email,c.course_name,a.qualifying_exam,a.percentage,a.study_mode,p.dob,p.gender,p.mobile,p.address
            FROM Students s JOIN Courses c USING(course_id) JOIN StudentProfiles p USING(student_id) LEFT JOIN Admissions a USING(student_id)
            WHERE s.student_id=? LIMIT 1", [sid()])->fetch());

    case 'profile_update':
        $s = sid(); $em = clean('email'); $mo = clean('mobile'); $ad = clean('address');
        if (!filter_var($em, FILTER_VALIDATE_EMAIL)) out(false,'Invalid email address.');
        if (!preg_match('/^[6-9]\d{9}$/', $mo)) out(false,'Mobile must be a valid 10-digit number.');
        if (strlen($ad) < 5) out(false,'Address is too short.');
        if (q("SELECT 1 FROM Students WHERE email=? AND student_id<>?", [$em,$s])->fetch()) out(false,'Email is used by another student.');
        q("UPDATE Students SET email=? WHERE student_id=?", [$em,$s]);
        q("UPDATE StudentProfiles SET mobile=?, address=? WHERE student_id=?", [$mo,$ad,$s]);
        out(true,'Profile updated successfully.');

    case 'status':
        $s = sid();
        syncAdmissionStatus($s);
        out(true,'',['admissions'=>q("SELECT reference_no,qualifying_exam,percentage,study_mode,status,applied_on FROM Admissions WHERE student_id=?", [$s])->fetchAll(),
                     'payments'=>q("SELECT receipt_no,amount,method,paid_on FROM FeePayments WHERE student_id=? ORDER BY payment_id DESC", [$s])->fetchAll(),
                     'leaves'=>q("SELECT reference_no,leave_type,start_date,end_date,reason,status FROM LeaveApplications WHERE student_id=? ORDER BY leave_id DESC", [$s])->fetchAll()]);

    default: out(false,'Unknown action.',null,400);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    out(false,'A database error occurred. Please try again.',null,500);
}

function admissionSummary($ref, $sid = null) {
    $sql = "SELECT a.reference_no,a.status,a.applied_on,a.qualifying_exam,a.percentage,a.study_mode,s.name,s.register_no,s.email,c.course_name,p.dob,p.gender,p.mobile,p.address
            FROM Admissions a JOIN Students s USING(student_id) JOIN Courses c USING(course_id) JOIN StudentProfiles p USING(student_id) WHERE a.reference_no=?";
    $p = [$ref]; if ($sid) { $sql .= " AND a.student_id=?"; $p[] = $sid; }
    return q($sql, $p)->fetch();
}
function receipt($no, $sid) {
    $r = q("SELECT f.receipt_no,f.amount,f.method,f.paid_on,s.name,s.register_no,c.course_name FROM FeePayments f JOIN Students s USING(student_id) JOIN Courses c USING(course_id) WHERE f.receipt_no=? AND f.student_id=?", [$no,$sid])->fetch();
    if ($r) $r['pending_after'] = feeSummary($sid)['pending']; return $r;
}
