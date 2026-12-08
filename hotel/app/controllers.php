<?php
function home(){
  $r=null;$err=null;$in=$_GET['check_in']??'';$out=$_GET['check_out']??'';$g=(int)($_GET['guests']??2);
  if($in||$out){$err=dates($in,$out);if(!$err&&($g<1||$g>6))$err='Guests must be between 1 and 6.';if(!$err)$r=free_rooms($in,$out,$g);}
  view('home',['r'=>$r,'err'=>$err,'in'=>$in,'out'=>$out,'g'=>$g,'types'=>q('SELECT * FROM room_types WHERE is_active=1')->fetchAll()]);}
function login(){
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $u=q('SELECT *,(locked_until>NOW()) AS locked FROM users WHERE email=?',[$_POST['email']??''])->fetch();
    if($u&&$u['locked'])flash('Too many attempts. Try again in 10 minutes.');
    elseif($u&&$u['is_active']&&password_verify($_POST['password']??'',$u['password_hash'])){
      session_regenerate_id(true);$_SESSION['u']=['id'=>$u['id'],'name'=>$u['full_name'],'role'=>$u['role']];
      q('UPDATE users SET failed_attempts=0,locked_until=NULL WHERE id=?',[$u['id']]);audit('login','user',$u['id']);
      go($u['role']==='customer'?'/account':'/staff');}
    else{if($u)q('UPDATE users SET failed_attempts=failed_attempts+1,locked_until=IF(failed_attempts>=5,DATE_ADD(NOW(),INTERVAL 10 MINUTE),NULL) WHERE id=?',[$u['id']]);flash('Email or password is incorrect.');}}
  view('login');}
function register(){
  $e=[];
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $n=trim($_POST['name']??'');$m=trim($_POST['email']??'');$ph=trim($_POST['phone']??'');$pw=$_POST['password']??'';
    if(!preg_match("/^[A-Za-z][A-Za-z .'-]{1,59}$/",$n))$e[]='Name: letters only, 2-60 characters.';
    if(!filter_var($m,FILTER_VALIDATE_EMAIL))$e[]='Enter a valid email address.';
    if(!preg_match('/^[+]?[0-9]{7,15}$/',$ph))$e[]='Phone: 7-15 digits, optional leading +.';
    if(!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}$/',$pw))$e[]='Password: 8+ characters with upper, lower and a digit.';
    if(!$e){try{q('INSERT INTO users(full_name,email,phone,password_hash) VALUES(?,?,?,?)',[$n,$m,$ph,password_hash($pw,PASSWORD_DEFAULT)]);flash('Account created. Log in to book.');go('/login');}
      catch(PDOException $x){$e[]='That email is already registered.';}}}
  view('register',['e'=>$e]);}
function logout(){session_destroy();go('/');}
function book(){
  need();$rid=(int)($_REQUEST['room']??0);$in=$_REQUEST['check_in']??'';$out=$_REQUEST['check_out']??'';$g=(int)($_REQUEST['guests']??1);
  $room=q('SELECT r.*,t.name,t.base_price,t.capacity FROM rooms r JOIN room_types t ON t.id=r.room_type_id WHERE r.id=?',[$rid])->fetch();
  $err=$room?dates($in,$out):'Room not found.';
  if(!$err&&($g<1||$g>$room['capacity']))$err='This room sleeps up to '.$room['capacity'].' guests.';
  if($err){flash($err);go('/');}
  $n=nights($in,$out);$total=round($n*$room['base_price']*(1+TAX),2);
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $db=db();$db->beginTransaction();
    q('SELECT id FROM rooms WHERE id=? FOR UPDATE',[$rid]);   // lock the room row so two bookings cannot race
    $c=q("SELECT COUNT(*) FROM reservations WHERE room_id=? AND status IN('pending','confirmed','checked_in') AND ?<check_out AND ?>check_in",[$rid,$in,$out])->fetchColumn();
    if($c){$db->rollBack();flash('Sorry, that room was just booked. Search again.');go('/');}
    q('INSERT INTO reservations(booking_ref,user_id,room_id,check_in,check_out,guests,status,total_amount,created_by) VALUES(?,?,?,?,?,?,?,?,?)',['ABR-'.date('Ymd').'-'.random_int(1000,9999),user()['id'],$rid,$in,$out,$g,'confirmed',$total,user()['id']]);
    $id=$db->lastInsertId();audit('booking','reservation',$id);$db->commit();flash('Booking confirmed.');go('/account');}
  view('book',compact('room','in','out','g','n','total'));}
function account(){
  need();$rows=q('SELECT v.*,r.room_number,t.name FROM reservations v JOIN rooms r ON r.id=v.room_id JOIN room_types t ON t.id=r.room_type_id WHERE v.user_id=? ORDER BY v.id DESC',[user()['id']])->fetchAll();
  view('account',compact('rows'));}
function cancel(){
  need();if($_SERVER['REQUEST_METHOD']!=='POST')go('/');
  $id=(int)$_POST['id'];$v=q('SELECT * FROM reservations WHERE id=?',[$id])->fetch();$cust=user()['role']==='customer';
  if(!$v||($cust&&$v['user_id']!=user()['id'])){http_response_code(403);exit('Forbidden');}
  if($cust&&strtotime($v['check_in'])-time()<172800){flash('Free cancellation ends 48 hours before check-in.');go('/account');}
  if(in_array($v['status'],['pending','confirmed'])){q("UPDATE reservations SET status='cancelled',cancelled_at=NOW() WHERE id=?",[$id]);audit('cancel','reservation',$id);flash('Reservation cancelled.');}
  go($cust?'/account':'/staff');}
function staff(){
  need('receptionist','admin');
  $total=q("SELECT COUNT(*) FROM rooms WHERE status<>'inactive'")->fetchColumn();$occ=q("SELECT COUNT(*) FROM reservations WHERE status='checked_in'")->fetchColumn();
  $rev=q('SELECT COALESCE(SUM(amount),0) FROM payments WHERE MONTH(paid_at)=MONTH(CURDATE()) AND YEAR(paid_at)=YEAR(CURDATE())')->fetchColumn();
  $arr=q("SELECT COUNT(*) FROM reservations WHERE check_in=CURDATE() AND status='confirmed'")->fetchColumn();
  $rows=q('SELECT v.*,u.full_name,r.room_number,COALESCE((SELECT SUM(amount) FROM payments WHERE reservation_id=v.id),0) paid FROM reservations v JOIN users u ON u.id=v.user_id JOIN rooms r ON r.id=v.room_id ORDER BY v.check_in DESC LIMIT 50')->fetchAll();
  view('staff',compact('total','occ','rev','arr','rows'));}
function checkin(){
  need('receptionist','admin');if($_SERVER['REQUEST_METHOD']!=='POST')go('/staff');
  $id=(int)$_POST['id'];$v=q('SELECT * FROM reservations WHERE id=?',[$id])->fetch();$a=$_POST['a']??'';
  if($v&&$a==='in'&&$v['status']==='confirmed'){q("UPDATE reservations SET status='checked_in' WHERE id=?",[$id]);q("UPDATE rooms SET status='occupied' WHERE id=?",[$v['room_id']]);audit('check_in','reservation',$id);}
  elseif($v&&$a==='out'&&$v['status']==='checked_in'){q("UPDATE reservations SET status='checked_out' WHERE id=?",[$id]);q("UPDATE rooms SET status='available' WHERE id=?",[$v['room_id']]);audit('check_out','reservation',$id);}
  go('/staff');}
function pay(){
  need('receptionist','admin');if($_SERVER['REQUEST_METHOD']!=='POST')go('/staff');
  $id=(int)$_POST['id'];$amt=$_POST['amount']??'';$m=$_POST['method']??'';
  if(!is_numeric($amt)||$amt<=0||!in_array($m,['cash','card','bank_transfer'])){flash('Enter a positive amount and a payment method.');go('/staff');}
  q('INSERT INTO payments(reservation_id,amount,method,recorded_by) VALUES(?,?,?,?)',[$id,$amt,$m,user()['id']]);audit('payment','reservation',$id);flash('Payment recorded.');go('/staff');}
function admin_rooms(){
  need('admin');
  if($_SERVER['REQUEST_METHOD']==='POST'){
    if(($_POST['a']??'')==='add'){$n=trim($_POST['num']??'');
      if(!preg_match('/^[0-9]{3,4}[A-Z]?$/',$n))flash('Room number must look like 101 or 1204A.');
      else{try{q('INSERT INTO rooms(room_number,floor,room_type_id) VALUES(?,?,?)',[$n,(int)$_POST['floor'],(int)$_POST['type']]);audit('room_add','room',db()->lastInsertId());flash('Room added.');}catch(PDOException $x){flash('That room number or type is not valid.');}}}
    else{$s=in_array($_POST['s']??'',['available','maintenance','inactive'])?$_POST['s']:'available';q('UPDATE rooms SET status=? WHERE id=?',[$s,(int)$_POST['id']]);audit('room_status','room',(int)$_POST['id']);flash('Room updated.');}
    go('/admin/rooms');}
  view('admin_rooms',['rooms'=>q('SELECT r.*,t.name FROM rooms r JOIN room_types t ON t.id=r.room_type_id ORDER BY r.room_number')->fetchAll(),'types'=>q('SELECT id,name FROM room_types')->fetchAll()]);}
function api_avail(){
  header('Content-Type: application/json');$in=$_GET['check_in']??'';$out=$_GET['check_out']??'';
  if($m=dates($in,$out)){http_response_code(422);echo json_encode(['error'=>$m]);return;}
  echo json_encode(free_rooms($in,$out,max(1,(int)($_GET['guests']??1))));}
function api_stats(){need('receptionist','admin');header('Content-Type: application/json');echo json_encode(q('SELECT status,COUNT(*) n FROM reservations GROUP BY status')->fetchAll());}
