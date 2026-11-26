<?php
function linkTo(string $m,string $label,array $args=[]): string {
    return '<a href="'.h(target($m,$args)).'">'.h($label).'</a>';
}
function invoiceSummary(array $row): array {
    $d=$row['data'];
    $total=cents($d['Taxable value'])+cents($d['GST']);
    $paid=paid((int)$row['id']);
    $balance=$total-$paid;
    $status=$balance<=0?'Paid':($d['Due on']<date('Y-m-d')?'Overdue':($paid?'Part paid':'Unpaid'));
    return [$total,$paid,$balance,$status];
}
function control(string $name,string $type,bool $required,string $value,bool $locked): void {
    $field=' name="fields['.h($name).']"'.($required?' required':'').($locked?' disabled':'');
    echo '<label>'.h($name);
    if (str_contains($type,'/') || str_starts_with($type,'@')) {
        echo '<select'.$field.'><option value="">Select</option>';
        foreach (choices($type) as $key=>$label) {
            echo '<option value="'.h($key).'"'.((string)$key===$value?' selected':'').'>'.h($label).'</option>';
        }
        echo '</select>';
    } elseif ($type==='text') {
        echo '<textarea'.$field.' rows="4" maxlength="10000">'.h($value).'</textarea>';
    } else {
        $htmlType=in_array($type,['date','month','email','url'],true)?$type:'text';
        echo '<input'.$field.' type="'.$htmlType.'" value="'.h($value).'" maxlength="10000">';
    }
    echo '</label>';
}
$groups=[
 'Sales'=>['leads','clients','contacts','opportunities','assessments','activities','quotes','targets','services','directory'],
 'Delivery'=>['projects','reviews','milestones','tasks','tickets','visits','contracts','assets'],
 'Commerce'=>['products','stores','orders','stock','inventory'],
 'Finance'=>['finance','invoices','payments','expenses'],
 'Settings'=>['website']
];
$pages=['lead-import'=>'Import leads','home'=>'Overview','finance'=>'Finance & collections','inventory'=>'Stock on hand','directory'=>'Division service directory','website'=>'Website enquiries'];
$title=$pages[$m]??($modules[$m][0]??'Bright Group CRM');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($title)?> · Bright Group CRM</title><link rel="stylesheet" href="style.css"></head><body>
<?php if (!$user): ?>
<main class="auth"><section class="card">
<?php if (is_file(__DIR__.'/public/logo.png')): ?><img class="brand-image" src="logo.png" alt="Bright Group"><?php endif ?>
<p class="eyebrow">BRIGHT GROUP</p><h1><?=$setup?'Set up your workspace':'Sign in to CRM'?></h1>
<?php if ($error): ?><p class="notice error" role="alert"><?=h($error)?></p><?php endif ?>
<?php if ($setup && !$local): ?><p>Open the host computer’s localhost address to create the two accounts.</p>
<?php else: ?><form method="post"><?php token() ?>
<?php if ($setup): foreach (['founder'=>'Founder','technical'=>'Co-founder'] as $key=>$label): ?>
<fieldset><legend><?=$label?></legend><label>Name<input name="<?=$key?>_name" required maxlength="100"></label><label>Email<input type="email" name="<?=$key?>_email" required></label><label>Password<input type="password" name="<?=$key?>_password" minlength="12" maxlength="72" autocomplete="new-password" required></label></fieldset>
<?php endforeach; else: ?>
<?php if (isset($_GET['welcome'])): ?><p class="notice">Both accounts are ready. Sign in to continue.</p><?php endif ?>
<label>Email<input type="email" name="email" autocomplete="username" required></label><label>Password<input name="password" type="password" autocomplete="current-password" required></label>
<?php endif ?><button><?=$setup?'Create accounts':'Sign in'?></button></form><?php endif ?>
</section></main>
<?php else: ?>
<div class="layout"><aside>
<div class="brand"><?php if (is_file(__DIR__.'/public/logo.png')): ?><img src="logo.png" alt=""><?php else: ?><b>BG</b><?php endif ?><span>Bright Group<small>Local CRM</small></span></div>
<nav aria-label="Workspace"><a class="<?=$m==='home'?'active':''?>" href="<?=h(target('home'))?>">Overview</a>
<?php foreach ($groups as $group=>$keys): ?><details <?=in_array($m,$keys,true)||$group==='Sales'?'open':''?>><summary><?=h($group)?></summary>
<?php foreach ($keys as $key): if (!visible($key)) continue; ?><a class="<?=$key===$m?'active':''?>" href="<?=h(target($key))?>"><?=h($pages[$key]??$modules[$key][0])?></a><?php endforeach ?></details><?php endforeach ?></nav>
</aside><div class="workspace"><header><span>Workspace / <?=h($title)?></span><div class="account"><span><?=h($user['name'])?> <small><?=$role==='founder'?'Founder':'Co-founder'?></small></span><form method="post" action="<?=h(target('logout'))?>"><?php token() ?><button class="secondary">Sign out</button></form></div></header>
<main><h1><?=h($title)?></h1>
<?php if ($error): ?><p class="notice error" role="alert"><?=h($error)?></p><?php elseif (isset($_GET['saved'])): ?><p class="notice">Record saved.</p><?php endif ?>
<?php if ($m==='leads' && $role==='founder' && isset($_SESSION['lead_import_result'])):
[$imported,$skipped]=$_SESSION['lead_import_result']; unset($_SESSION['lead_import_result']); ?>
<p class="notice" role="status"><?=h($imported)?> imported, <?=h($skipped)?> duplicates skipped.</p>
<?php endif ?>
<?php if ($m==='lead-import' && $role==='founder'): ?>
<section class="card"><div class="bar"><h2>Upload leads</h2><?=linkTo('lead-import','Download CSV template',['template'=>1])?></div>
<p class="sub">Use a CSV or the first worksheet of an Excel .xlsx file. Include Company and Division headers, or choose a default division below. Use YYYY-MM-DD for dates entered as text.</p>
<form method="post" enctype="multipart/form-data"><?php token() ?>
<label>Spreadsheet<input type="file" name="lead_file" accept=".csv,.xlsx" required></label>
<label>Default division<select name="fields[division]"><option value="">Use each row's division</option><?php foreach($divisionLabels as $key=>$label): ?><option value="<?=h($key)?>"><?=h($label)?></option><?php endforeach ?></select></label>
<button>Import leads</button> <?=linkTo('leads','Back to leads')?></form></section>
<?php elseif ($m==='home'):
$month=is_string($_GET['month']??null)&&valid('month',$_GET['month'])?$_GET['month']:date('Y-m');
$leads=rows('leads'); $projects=rows('projects'); $invoices=rows('invoices'); $tickets=rows('tickets');
$openProjects=count(array_filter($projects,fn($r)=>$r['data']['Status']!=='Delivered'));
$openTickets=count(array_filter($tickets,fn($r)=>$r['data']['Status']!=='Resolved'));
$balance=array_sum(array_map(fn($r)=>invoiceSummary($r)[2],$invoices));
?>
<p class="sub">Sales, delivery, service and collections across all four divisions.</p>
<div class="stats"><?php foreach (['Leads'=>count($leads),'Open projects'=>$openProjects,'Open tickets'=>$openTickets,'Outstanding'=>rupees($balance)] as $label=>$value): ?><div class="card"><p><?=h($label)?></p><strong><?=h($value)?></strong></div><?php endforeach ?></div>
<section class="card"><div class="bar"><h2>Monthly sales targets</h2><form method="get" class="inline"><input type="hidden" name="m" value="home"><input type="month" name="month" aria-label="Reporting month" value="<?=h($month)?>"><button class="secondary">Apply</button></form></div>
<?php
$targets=['Technology'=>100,'AMC'=>50,'SMM/Media'=>100,'E-commerce'=>50,'Referrals'=>20,'Meetings'=>20,'Proposals'=>15];
$actual=array_fill_keys(array_keys($targets),0);
$map=['Technology'=>'Technology','AMC'=>'AMC','SMM / Media & Digital'=>'SMM/Media','E-commerce & Commerce'=>'E-commerce'];
foreach ($leads as $r) if (str_starts_with($r['data']['Prospected on'],$month)) $actual[$map[$r['data']['division']]]++;
foreach (rows('activities') as $r) if (str_starts_with($r['data']['Occurred on'],$month)) $actual[$r['data']['Type']==='Qualified client meeting'?'Meetings':'Referrals']++;
foreach (rows('quotes') as $r) if (str_starts_with($r['data']['Sent on'],$month)) $actual['Proposals']++;
foreach (rows('targets') as $r) if ($r['data']['Month']===$month) $targets[$r['data']['Metric']]=(int)$r['data']['Goal'];
?>
<div class="table"><table><thead><tr><th>Activity</th><th>Actual</th><th>Target</th><th>Progress</th></tr></thead><tbody>
<?php foreach ($targets as $label=>$goal): ?><tr><td><?=h($divisionLabels[array_search($label,$map,true)]??$label)?></td><td><?=$actual[$label]?></td><td><?=$goal?></td><td><progress max="<?=$goal?>" value="<?=$actual[$label]?>"></progress></td></tr><?php endforeach ?></tbody></table></div></section>
<div class="split"><section class="card"><h2>Lead pipeline</h2><div class="table"><table><tr><th>Division</th><th>Active</th><th>Confirmed</th><th>Lost</th><th>Conversion</th></tr>
<?php foreach ($divisions as $division): $counts=array_count_values(array_column(array_map(fn($r)=>$r['data'],array_filter($leads,fn($r)=>$r['data']['division']===$division)),'Stage')); $won=$counts['Confirmed']??0;$lost=$counts['Lost']??0; ?>
<tr><td><?=h($divisionLabels[$division])?></td><td><?=array_sum($counts)-$won-$lost?></td><td><?=$won?></td><td><?=$lost?></td><td><?=$won+$lost?round(100*$won/($won+$lost)).'%':'—'?></td></tr><?php endforeach ?></table></div></section>
<section class="card"><h2>Due and overdue</h2><?php $due=[]; foreach (['leads'=>'Follow-up','tasks'=>'Deadline','projects'=>'Deadline','tickets'=>'Due on','contracts'=>'Renewal reminder','invoices'=>'Due on'] as $key=>$field) foreach (rows($key) as $r) {
$d=$r['data']; if (in_array($d['Status']??$d['Stage']??'', ['Delivered','Done','Resolved','Renewed','Expired','Confirmed','Lost'],true)) continue;
if ($key==='invoices' && invoiceSummary($r)[2]<=0) continue;
if ($d[$field]<=date('Y-m-d',strtotime('+7 days'))) $due[]=[$d[$field],$key,$r];
} usort($due,fn($a,$b)=>$a[0]<=>$b[0]); ?>
<?php if (!$due): ?><p class="sub">No items due within seven days.</p><?php endif ?>
<ul class="due"><?php foreach (array_slice($due,0,15) as [$date,$key,$r]): ?><li><?=linkTo($key,$r['title'],['id'=>$r['id']])?><small><?=h($modules[$key][0].' · '.$date)?></small></li><?php endforeach ?></ul></section></div>
<?php elseif ($m==='directory'): ?><div class="split">
<?php foreach ($catalog as $division=>$services): ?><section class="card"><h2><?=h($divisionLabels[$division])?></h2><ul><?php foreach($services as $service): ?><li><?=h($service)?></li><?php endforeach ?></ul></section><?php endforeach ?></div>
<?php elseif ($m==='website'): ?><section class="card"><h2>Offline enquiry handoff</h2><p>Copy website enquiries into Leads and use Website as the source. Record the public form reference in Website reference and include the message in Problem.</p><div class="table"><table><tr><th>Website data</th><th>CRM field</th></tr><?php foreach (['Business name'=>'Company','Contact person'=>'Contact name','Email and phone'=>'Email and Phone','Requested service'=>'Division','Enquiry message'=>'Problem','Submission page'=>'Website reference'] as $a=>$b): ?><tr><td><?=h($a)?></td><td><?=h($b)?></td></tr><?php endforeach ?></table></div><p><?=linkTo('leads','Open leads')?></p></section>
<?php elseif ($m==='finance'): ?>
<?php $invoices=rows('invoices'); $expenses=$role==='founder'?rows('expenses'):[]; ?>
<section class="card"><h2>Collections by division</h2><div class="table"><table><tr><th>Division</th><th>Billed incl. GST</th><th>Collected</th><th>Outstanding</th></tr>
<?php foreach ($divisions as $division): $totals=[0,0,0];foreach ($invoices as $r) if ($r['data']['division']===$division) foreach (array_slice(invoiceSummary($r),0,3) as $i=>$amount) $totals[$i]+=$amount; ?>
<tr><td><?=h($divisionLabels[$division])?></td><?php foreach ($totals as $amount): ?><td><?=h(rupees($amount))?></td><?php endforeach ?></tr><?php endforeach ?></table></div></section>
<?php if ($role==='founder'): ?><section class="card"><h2>Project profitability</h2><p class="sub">Invoiced taxable value less recorded project expenses.</p><div class="table"><table><tr><th>Project</th><th>Invoiced ex. GST</th><th>Expenses</th><th>Difference</th></tr>
<?php foreach (rows('projects') as $r): $idString=(string)$r['id']; $revenue=0;$cost=0; foreach ($invoices as $i) if ($i['data']['Project']===$idString) $revenue+=cents($i['data']['Taxable value']); foreach ($expenses as $e) if ($e['data']['Project']===$idString) $cost+=cents($e['data']['Amount']); ?><tr><td><?=linkTo('projects',$r['title'],['id'=>$r['id']])?></td><td><?=h(rupees($revenue))?></td><td><?=h(rupees($cost))?></td><td><?=h(rupees($revenue-$cost))?></td></tr><?php endforeach ?></table></div></section><?php endif ?>
<?php elseif ($m==='inventory'): ?>
<section class="card"><h2>Current stock by store</h2><div class="table"><table><tr><th>SKU</th><th>Store</th><th>On hand</th></tr>
<?php foreach (stockBalances() as $key=>$balance): [$product,$store]=explode('/',$key,2); ?><tr><td><?=linkTo('products',record('products',(int)$product)['title'],['id'=>$product])?></td><td><?=h(record('stores',(int)$store)['title'])?></td><td><?=$balance?></td></tr><?php endforeach ?></table></div></section>
<?php elseif (isset($modules[$m]) && visible($m)):
$fields=$modules[$m][2]; $entry=$id?record($m,$id):null; $editing=writable($m)&&($m!=='leads'||$role==='founder'||$entry);
if (($id && $entry) || isset($_GET['new'])): ?>
<section class="card"><div class="bar"><h2><?=h($entry['title']??'New record')?></h2><span><?php if ($entry && billingDocument($m)): ?><?=linkTo($m,'Print / Save as PDF',['id'=>$id,'print'=>1])?> · <?php endif ?><?=linkTo($m,'Back to list')?></span></div>
<?php if ($m==='invoices'&&$entry): [$total,$collected,$outstanding,$status]=invoiceSummary($entry); ?><p class="notice"><?=h($status.' · Total '.rupees($total).' · Collected '.rupees($collected).' · Balance '.rupees($outstanding))?></p><?php endif ?>
<form method="post" class="form-grid"><?php token() ?><input type="hidden" name="version" value="<?=h($entry['version']??'')?>">
<?php foreach ($fields as $name=>[$type,$required]) control($name,$type,$required&&(!billingDocument($m)||!in_array($name,['Amount','Taxable value','GST'],true)),$input[$name]??$entry['data'][$name]??'',!$editing||($m==='leads'&&$role==='technical'&&!in_array($name,['Follow-up','Stage'],true))); ?>
<?php if (billingDocument($m)) billingForm($lineInput??json_decode($entry['data']['Line items']??'[]',true),$editing); ?>
<?php if ($editing): ?><div><button>Save record</button></div><?php endif ?></form></section>
<?php if ($entry): ?><section class="card"><h2>Record history</h2><ul class="due"><?php foreach (sql('SELECT audit.*,users.name FROM audit LEFT JOIN users ON users.id=audit.user_id WHERE module=? AND record_id=? ORDER BY audit.id DESC LIMIT 20',[$m,$id]) as $event): ?><li><?=h($event['action'].' by '.$event['name'])?><small><?=h($event['timestamp'])?></small></li><?php endforeach ?></ul></section><?php endif ?>
<?php else:
$q=is_string($_GET['q']??null)?trim($_GET['q']):'';
$division=is_string($_GET['division']??null)?$_GET['division']:'';
$items=array_filter(rows($m),fn($r)=>($q===''||mb_stripos(implode(' ',$r['data']),$q)!==false)&&($division===''||($r['data']['division']??'')===$division));
$columns=array_slice(array_keys($fields),0,5);
foreach (['Status','Stage','Deadline'] as $key) if (isset($fields[$key])&&!in_array($key,$columns,true)) $columns[]=$key;
?>
<section class="card"><div class="bar"><form method="get" class="inline"><input type="hidden" name="m" value="<?=h($m)?>"><input name="q" placeholder="Search records" aria-label="Search records" value="<?=h($q)?>">
<?php if (isset($fields['division'])): ?><select name="division" aria-label="Filter by division"><option value="">All divisions</option><?php foreach($divisionLabels as $name=>$label): ?><option value="<?=h($name)?>" <?=$division===$name?'selected':''?>><?=h($label)?></option><?php endforeach ?></select><?php endif ?><button class="secondary">Filter</button></form>
<?php if ($m==='leads' && $role==='founder'): ?><a class="button secondary" href="<?=h(target('lead-import'))?>">Import leads</a><?php endif ?>
<?php if ($editing): ?><a class="button" href="<?=h(target($m,['new'=>1]))?>">New record</a><?php endif ?></div>
<?php if ($id): ?><p class="notice error">Record unavailable.</p><?php endif ?>
<?php if (!$items): ?><p class="sub">No matching records.</p><?php else: ?><div class="table"><table><thead><tr><?php foreach($columns as $name): ?><th><?=h(ucfirst($name))?></th><?php endforeach ?><?php if ($m==='invoices'): ?><th>Payment status</th><?php endif ?></tr></thead><tbody>
<?php $lookup=[];foreach($columns as $name) if(str_starts_with($fields[$name][0],'@')) $lookup[$name]=choices($fields[$name][0]); foreach ($items as $r): ?><tr><?php foreach ($columns as $i=>$name): $value=$r['data'][$name]??''; ?><td><?=$i===0?linkTo($m,$value,['id'=>$r['id']]):h(($lookup[$name][$value]??$value)?:'—')?></td><?php endforeach ?><?php if ($m==='invoices'): ?><td><?=h(invoiceSummary($r)[3])?></td><?php endif ?></tr><?php endforeach ?></tbody></table></div><?php endif ?></section>
<?php endif; endif ?>
</main></div></div><?php endif ?></body></html>
