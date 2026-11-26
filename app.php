<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');
$definitions = require __DIR__.'/modules.php';
$modules = [];
foreach ($definitions as $key => [$label,$role,$pattern]) {
    $fields = [];
    foreach (explode('|',$pattern) as $field) {
        $required = !str_ends_with($field,'?');
        [$name,$type] = array_pad(explode(':',rtrim($field,'?'),2),2,'string');
        $fields[$name] = [$type,$required];
    }
    $modules[$key] = [$label,$role,$fields];
}

function privateFolder(): string {
    $folder = getenv('BRIGHT_CRM_DATA') ?: __DIR__.'/data';
    if (!is_dir($folder) && !mkdir($folder,0700,true) && !is_dir($folder)) {
        throw new RuntimeException('Data directory could not be created.');
    }
    return $folder;
}
function database(): PDO {
    $folder=privateFolder();
    $db = new PDO('sqlite:'.$folder.'/bright.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON;');
    $db->exec(file_get_contents(__DIR__.'/schema.sql'));
    return $db;
}
function sql(string $query,array $arguments=[]): PDOStatement {
    global $db;
    $statement = $db->prepare($query);
    $statement->execute($arguments);
    return $statement;
}
function h($value): string {
    return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}
function target(string $module, array $args=[]): string {
    return '?'.http_build_query(['m'=>$module]+$args);
}
function go(string $module,array $args=[]): void {
    header('Location: '.target($module,$args),true,303);
    exit;
}
function reject(string $message,int $code=422): void {
    http_response_code($code);
    throw new DomainException($message);
}
function writable(string $key): bool {
    global $modules,$role;
    return in_array($modules[$key][1],['both',$role],true);
}
function visible(string $key): bool {
    global $role;
    return $role==='founder' || $key!=='expenses';
}
function decodeRecord(array $record): array {
    $record['data'] = json_decode($record['payload'],true,512,JSON_THROW_ON_ERROR);
    return $record;
}
function rows(string $module): array {
    return array_map('decodeRecord',sql('SELECT * FROM records WHERE module=? ORDER BY id DESC',[$module])->fetchAll());
}
function record(string $module,int $id): ?array {
    $row=sql('SELECT * FROM records WHERE module=? AND id=?',[$module,$id])->fetch();
    return $row ? decodeRecord($row) : null;
}
function choices(string $type): array {
    global $divisions,$catalog;
    if ($type==='@division') return $GLOBALS['divisionLabels'];
    if ($type==='@catalog') {
        $options=[];
        foreach ($catalog as $division=>$services) foreach ($services as $service) {
            $options[$division.' · '.$service]=$division.' · '.$service;
        }
        return $options;
    }
    if ($type==='@users') return sql('SELECT id,name FROM users ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
    if (str_starts_with($type,'@')) {
        $module=substr($type,1);
        return sql('SELECT id,title FROM records WHERE module=? ORDER BY title,id',[$module])->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    if (!str_contains($type,'/')) return [];
    $options=array_map('rawurldecode',explode('/',$type));
    return array_combine($options,$options);
}
function valid(string $type,string $value): bool {
    if (str_starts_with($type,'@') || str_contains($type,'/')) return array_key_exists($value,choices($type));
    switch ($type) {
        case 'email': return filter_var($value,FILTER_VALIDATE_EMAIL)!==false;
        case 'url': return filter_var($value,FILTER_VALIDATE_URL)!==false && in_array(parse_url($value,PHP_URL_SCHEME),['https','http'],true);
        case 'date': $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value); return $d && $d->format('Y-m-d')===$value;
        case 'month': return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$value);
        case 'money': return (bool)preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$value);
        case 'quantity': return (bool)preg_match('/^[1-9]\d{0,8}$/D',$value);
        case 'percent': return ctype_digit($value) && (int)$value<=100;
        default: return true;
    }
}
function cents($amount): int {
    [$whole,$fraction]=array_pad(explode('.',(string)$amount,2),2,'');
    return (int)$whole*100+(int)str_pad($fraction,2,'0');
}
function rupees(int $cents): string {
    return '₹'.number_format($cents/100,2);
}
function paid(int $invoice): int {
    return (int)sql("SELECT COALESCE(SUM(CAST(ROUND(CAST(json_extract(payload,'$.Amount') AS REAL)*100) AS INTEGER)),0) FROM records WHERE module='payments' AND json_extract(payload,'$.Invoice')=?",[(string)$invoice])->fetchColumn();
}
function stockBalances(?array $change=null,int $replace=0): array {
    $balances=[];
    foreach (rows('stock') as $row) {
        if ($row['id']===$replace) continue;
        $data=$row['data'];
        foreach (['From store'=>-1,'To store'=>1] as $field=>$direction) {
            if ($data[$field]!=='') {
                $key=$data['Product'].'/'.$data[$field];
                $balances[$key]=($balances[$key]??0)+$direction*(int)$data['Quantity'];
            }
        }
    }
    if ($change) foreach (['From store'=>-1,'To store'=>1] as $field=>$direction) {
        if ($change[$field]!=='') {
            $key=$change['Product'].'/'.$change[$field];
            $balances[$key]=($balances[$key]??0)+$direction*(int)$change['Quantity'];
        }
    }
    return $balances;
}
function enforce(string $m,array $d,int $id): void {
    if ($m==='quotes' && in_array($d['Status'],['Sent','Accepted'],true) && !$d['Sent on']) reject('Enter the proposal sent date.');
    if ($m==='quotes' && $d['Status']==='Accepted' && !$d['Written approval reference']) reject('Enter the written approval reference.');
    if ($m==='projects') {
        if ($d['Quote']) {
            $quote=record('quotes',(int)$d['Quote'])['data'];
            if ($quote['Client']!==$d['Client'] || $quote['division']!==$d['division'] || $quote['Status']!=='Accepted') reject('Select an accepted quotation for this client and division.');
        }
        if ($d['Status']==='Delivered') {
            if (!$d['Final approval reference'] || !$d['Client sign-off reference']) reject('Enter founder approval and client sign-off references.');
            $passed=sql("SELECT json_extract(payload,'$.Outcome') FROM records WHERE module='reviews' AND json_extract(payload,'$.Project')=? ORDER BY updated DESC,id DESC LIMIT 1",[(string)$id])->fetchColumn();
            if ($passed!=='Passed') reject('Record a passed technical verification before delivery.');
        }
    }
    if ($m==='tickets') {
        if ($d['Status']==='Escalated' && $d['Level']!=='L2') reject('Select L2 when escalating a ticket.');
        if ($d['Status']==='Resolved' && !$d['Resolution']) reject('Enter a resolution before closing the ticket.');
    }
    if ($m==='visits' && $d['Status']==='Completed' && !$d['Service report']) reject('Enter the completed visit report.');
    if ($m==='contracts' && !($d['Start date'] <= $d['Renewal reminder'] && $d['Renewal reminder'] <= $d['Expiry date'])) reject('Place the renewal reminder between the start and expiry dates.');
    if ($m==='invoices' && ($d['Due on']<$d['Issued on'] || cents($d['Taxable value'])+cents($d['GST'])<paid($id))) reject('Check the due date and ensure the total covers payments already recorded.');
    if ($m==='payments') {
        $invoice=record('invoices',(int)$d['Invoice'])['data'];
        $old=record('payments',$id)['data']??null;
        $current=paid((int)$d['Invoice']);
        if ($old && $old['Invoice']===$d['Invoice']) $current-=cents($old['Amount']);
        if (cents($d['Amount'])<=0 || $current+cents($d['Amount'])>cents($invoice['Taxable value'])+cents($invoice['GST'])) reject('Enter a positive payment within the invoice balance.');
    }
    if ($m==='stock') {
        $from=$d['From store']; $to=$d['To store'];
        $valid=match ($d['Type']) {
            'Transfer' => $from && $to && $from!==$to,
            'Dispatch' => $from && !$to,
            default => !$from && $to
        };
        if (!$valid) reject('Supply the appropriate source and destination stores.');
        if ($d['Order'] && record('orders',(int)$d['Order'])['data']['Product']!==$d['Product']) reject('The linked order must contain the selected product.');
        foreach (stockBalances($d,$id) as $balance) if ($balance<0) reject('This movement would leave a store with negative stock.');
    }
    if (in_array($m,['invoices','quotes','products','orders','payments','targets'],true)) {
        $unique = $m==='targets'
            ? sql("SELECT id FROM records WHERE module=? AND id<>? AND json_extract(payload,'$.Month')=? AND json_extract(payload,'$.Metric')=?",[$m,$id,$d['Month'],$d['Metric']])->fetchColumn()
            : sql('SELECT id FROM records WHERE module=? AND id<>? AND title=? COLLATE NOCASE',[$m,$id,reset($d)])->fetchColumn();
        if ($unique) reject('This reference already exists.');
    }
}
