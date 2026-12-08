<?php
require __DIR__.'/../config/config.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
session_start();
function db(){static $p;return $p??=new PDO(DB_DSN,DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}
function q($s,$a=[]){$t=db()->prepare($s);$t->execute($a);return $t;}   // every query is a prepared statement
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function csrf(){return $_SESSION['t']??=bin2hex(random_bytes(16));}
function field(){return '<input type="hidden" name="t" value="'.csrf().'">';}
function check(){if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals(csrf(),$_POST['t']??'')){http_response_code(419);exit('Invalid CSRF token');}}
function user(){return $_SESSION['u']??null;}
function go($p){header("Location: $p");exit;}
function need(...$roles){if(!user())go('/login');if($roles&&!in_array(user()['role'],$roles)){http_response_code(403);exit('Forbidden');}}
function flash($m=null){if($m!==null){$_SESSION['f']=$m;return;}$f=$_SESSION['f']??'';unset($_SESSION['f']);return $f;}
function audit($a,$en,$id){q('INSERT INTO audit_logs(user_id,action,entity,entity_id,ip_address) VALUES(?,?,?,?,?)',[user()['id']??null,$a,$en,$id,$_SERVER['REMOTE_ADDR']??'']);}
function view($v,$d=[]){extract($d);ob_start();include __DIR__."/views/$v.php";$c=ob_get_clean();include __DIR__.'/views/layout.php';}
function nights($i,$o){return (int)(new DateTime($i))->diff(new DateTime($o))->days;}
function dates($i,$o){
  $a=DateTime::createFromFormat('Y-m-d',$i);$b=DateTime::createFromFormat('Y-m-d',$o);
  if(!$a||!$b||$a->format('Y-m-d')!==$i||$b->format('Y-m-d')!==$o)return 'Enter valid check-in and check-out dates.';
  if($i<date('Y-m-d'))return 'Check-in cannot be in the past.';
  if($o<=$i)return 'Check-out must be after check-in.';
  if(nights($i,$o)>30)return 'Maximum stay is 30 nights.';
  return null;}
// A room is free when no active reservation overlaps: new_in < existing_out AND new_out > existing_in
function free_rooms($in,$out,$g){return q("SELECT r.id,r.room_number,t.name,t.base_price,t.capacity,t.description FROM rooms r JOIN room_types t ON t.id=r.room_type_id WHERE r.status<>'inactive' AND t.capacity>=? AND r.id NOT IN (SELECT room_id FROM reservations WHERE status IN('pending','confirmed','checked_in') AND ?<check_out AND ?>check_in) ORDER BY t.base_price,r.room_number",[$g,$in,$out])->fetchAll();}
