<?php
declare(strict_types=1);
require dirname(__DIR__).'/app.php';
require dirname(__DIR__).'/lead-import.php';
require dirname(__DIR__).'/billing.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('Referrer-Policy: no-referrer');
ini_set('session.use_strict_mode','1');
session_name('bright_crm');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
$sessionFolder=privateFolder().'/sessions';
if (!is_dir($sessionFolder) && !mkdir($sessionFolder,0700,true) && !is_dir($sessionFolder)) {
    throw new RuntimeException('Session directory could not be created.');
}
session_save_path($sessionFolder);
if (!session_start()) {
    http_response_code(503);
    exit('The session could not be opened.');
}
if (isset($_SESSION['last']) && time()-$_SESSION['last']>3600) {
    $_SESSION=[];
    session_regenerate_id(true);
}
$_SESSION['last']=time();
$_SESSION['csrf']??=bin2hex(random_bytes(32));
$db=database();
$remote=$_SERVER['REMOTE_ADDR']??'';
$local=in_array($remote,['127.0.0.1','::1','::ffff:127.0.0.1'],true);
$setup=!(int)sql('SELECT COUNT(*) FROM users')->fetchColumn();
$user=isset($_SESSION['user']) ? sql('SELECT id,name,role,email FROM users WHERE id=?',[$_SESSION['user']])->fetch() : false;
$role=$user['role']??'';
$m=is_string($_GET['m']??null)?$_GET['m']:'home';
$id=filter_var($_GET['id']??0,FILTER_VALIDATE_INT) ?: 0;
$error='';
$input=[];
$lineInput=null;
$method=$_SERVER['REQUEST_METHOD'];
try {
    if ($m==='lead-import' && $user && $role!=='founder') reject('Lead import is available to the Founder only.',403);
    if ($m==='lead-import' && $role==='founder' && $method==='GET' && isset($_GET['template'])) {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="bright-group-lead-template.csv"');
        echo "Company,Division,Contact name,Email,Phone,Source,Stage,Prospected on,Follow-up\r\n";
        exit;
    }
    if ($method==='GET' && $user && billingDocument($m) && isset($_GET['print'])) {
        $document=record($m,$id);
        if (!$document) reject('Document not found.',404);
        require dirname(__DIR__).'/print-billing.php';
        exit;
    }
    if ($method==='POST') {
        if (!is_string($_POST['csrf']??null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) reject('Reload the page and try again.',403);
        if ($setup) {
            if (!$local) reject('Create the two accounts from the host computer first.',403);
            $accounts=[];
            foreach (['founder','technical'] as $accountRole) {
                $name=trim((string)($_POST[$accountRole.'_name']??''));
                $email=trim((string)($_POST[$accountRole.'_email']??''));
                $password=(string)($_POST[$accountRole.'_password']??'');
                if (!$name || strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<12 || strlen($password)>72 || str_contains($password,"\0")) reject('Enter both names, valid distinct emails and passwords of 12–72 bytes.');
                $accounts[]=[$accountRole,$name,$email,password_hash($password,PASSWORD_DEFAULT)];
            }
            if (strcasecmp($accounts[0][2],$accounts[1][2])===0) reject('Use a different email for each account.');
            $db->exec('BEGIN IMMEDIATE');
            if ((int)sql('SELECT COUNT(*) FROM users')->fetchColumn()) reject('The accounts have already been configured.');
            foreach ($accounts as $account) sql('INSERT INTO users(role,name,email,password) VALUES(?,?,?,?)',$account);
            $db->exec('COMMIT');
            go('home',['welcome'=>1]);
        }
        if (!$user) {
            $attempt=sql('SELECT * FROM login_attempts WHERE origin=?',[$remote])->fetch();
            $now=time();
            if ($attempt && $now-(int)$attempt['since']<900 && (int)$attempt['failures']>=8) reject('Too many attempts. Try again in 15 minutes.',429);
            $account=sql('SELECT * FROM users WHERE email=?',[trim((string)($_POST['email']??''))])->fetch();
            $password=(string)($_POST['password']??'');
            $verified=password_verify($password,$account['password']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            if (!$account || !$verified) {
                sql('INSERT INTO login_attempts VALUES(?,1,?) ON CONFLICT(origin) DO UPDATE SET failures=CASE WHEN since<? THEN 1 ELSE failures+1 END,since=CASE WHEN since<? THEN excluded.since ELSE since END',[$remote,$now,$now-900,$now-900]);
                reject('Check your email and password.',401);
            }
            sql('DELETE FROM login_attempts WHERE origin=?',[$remote]);
            session_regenerate_id(true);
            $_SESSION=['user'=>$account['id'],'last'=>time(),'csrf'=>bin2hex(random_bytes(32))];
            go('home');
        }
        if ($m==='logout') {
            $_SESSION=[];
            session_regenerate_id(true);
            go('home');
        }
        if ($m==='lead-import') {
            $default=is_string($_POST['fields']['division']??null)?$_POST['fields']['division']:'';
            $_SESSION['lead_import_result']=importLeads($_FILES['lead_file']??[],$default,(int)$user['id']);
            go('leads');
        }
        if (!isset($modules[$m]) || !visible($m) || !writable($m)) reject('Your role has view-only access here.',403);
        $db->exec('BEGIN IMMEDIATE');
        $old=$id ? record($m,$id) : null;
        if ($id && !$old) reject('Record not found.',404);
        if ($old && (string)$old['version']!==($_POST['version']??null)) reject('This record changed. Reload it before saving.',409);
        foreach ($modules[$m][2] as $name=>[$type,$required]) {
            $raw=$_POST['fields'][$name]??'';
            $input[$name]=is_string($raw)?trim($raw):'';
        }
        if ($m==='leads' && $role==='technical') {
            if (!$old) reject('The Founder creates and assigns leads.',403);
            $input=$old['data'];
            $input['Follow-up']=is_string($_POST['fields']['Follow-up']??null)?trim($_POST['fields']['Follow-up']):'';
            $input['Stage']=is_string($_POST['fields']['Stage']??null)?trim($_POST['fields']['Stage']):'';
        }
        if (billingDocument($m)) {
            $rawLines=$_POST['lines']??json_decode($old['data']['Line items']??'[]',true);
            $lineInput=is_array($rawLines)?array_slice($rawLines,0,50):[];
            $input=billingValues($m,$input,billingLines($rawLines),$old['data']??null);
        }
        foreach ($modules[$m][2] as $name=>[$type,$required]) {
            $value=$input[$name];
            if (($required && $value==='') || strlen($value)>10000 || ($value!=='' && !valid($type,$value))) reject('Check the '.$name.' field.');
        }
        enforce($m,$input,$id);
        $data=json_encode($input,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $now=date('Y-m-d H:i:s');
        if ($id) {
            sql('UPDATE records SET title=?,payload=?,version=version+1,updated=? WHERE id=?',[reset($input),$data,$now,$id]);
        } else {
            sql('INSERT INTO records(module,title,payload,created,updated) VALUES(?,?,?,?,?)',[$m,reset($input),$data,$now,$now]);
            $id=(int)$db->lastInsertId();
        }
        sql('INSERT INTO audit(user_id,action,module,record_id,timestamp) VALUES(?,?,?,?,?)',[$user['id'],$old?'Updated':'Created',$m,$id,$now]);
        $db->exec('COMMIT');
        go($m,['id'=>$id,'saved'=>1]);
    }
    if ($user && !in_array($m,['home','website','finance','inventory','directory','lead-import'],true) && (!isset($modules[$m]) || !visible($m))) reject('Module unavailable.',404);
} catch (DomainException $exception) {
    try { $db->exec('ROLLBACK'); } catch (PDOException $ignored) {}
    $error=$exception->getMessage();
} catch (Throwable $exception) {
    try { $db->exec('ROLLBACK'); } catch (PDOException $ignored) {}
    error_log((string)$exception);
    http_response_code(500);
    $error='The request could not be completed. Check the server log.';
}
function token(): void {
    echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
require dirname(__DIR__).'/views.php';
