<?php
$d=$document['data'];
$quote=$m==='quotes';
$title=$quote?'Quotation':'Invoice';
$subtotal=cents($d[$quote?'Amount':'Taxable value']);
$tax=cents($d['GST']);
$client=record('clients',(int)$d['Client'])['data']??[];
$lines=json_decode($d['Line items']??'[]',true);
$collected=$quote?0:paid((int)$document['id']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($title.' '.$document['title'])?></title><link rel="stylesheet" href="style.css"><script src="billing.js" defer></script></head>
<body><main class="billing-paper">
<div class="bar print-controls"><?= '<a href="'.h(target($m,['id'=>$document['id']])).'">Back to record</a>' ?><button type="button" data-print>Print / Save as PDF</button></div>
<article class="card billing-sheet"><div class="bar"><div><?php if (is_file(__DIR__.'/public/logo.png')): ?><img class="brand-image" src="logo.png" alt="Bright Group"><?php endif ?><h2>Bright Group</h2><p><?=h($d['Seller address']??'')?></p><?php if (!empty($d['Seller GSTIN'])): ?><p>GSTIN <?=h($d['Seller GSTIN'])?></p><?php endif ?></div><div><h1><?=$title?></h1><p><?=h($document['title'])?></p><p>Issued <?=h(($d['Issued on']??'')?:substr($document['created'],0,10))?></p><p><?=$quote?'Valid until':'Due on'?> <?=h($d[$quote?'Valid until':'Due on'])?></p></div></div>
<hr><h2>Bill to</h2><p><strong><?=h($d['Bill to Company']??$client['Company']??'')?></strong></p><p class="billing-note"><?=h($d['Bill to Billing address']??$client['Billing address']??'')?></p>
<?php $gstin=$d['Bill to GSTIN']??$client['GSTIN']??''; if ($gstin!==''): ?><p>GSTIN <?=h($gstin)?></p><?php endif ?>
<h2>Items and services</h2><div class="table"><table><thead><tr><th>Description</th><th>Qty</th><th>Rate</th><th>GST</th><th>Amount before GST</th></tr></thead><tbody>
<?php foreach ($lines as $line): ?><tr><td><?=h($line['description'])?></td><td><?=h($line['quantity'])?></td><td><?=h(rupees(cents($line['rate'])))?></td><td><?=h($line['gst'])?>%</td><td><?=h(rupees($line['amount']))?></td></tr><?php endforeach ?>
<?php if (!$lines): ?><tr><td><?=h($d['Scope']??$d['division'])?></td><td>1</td><td><?=h(rupees($subtotal))?></td><td><?=h(rupees($tax))?></td><td><?=h(rupees($subtotal))?></td></tr><?php endif ?>
</tbody></table></div>
<dl class="billing-totals"><dt>Subtotal</dt><dd><?=h(rupees($subtotal))?></dd><dt>GST</dt><dd><?=h(rupees($tax))?></dd><dt>Total</dt><dd><?=h(rupees($subtotal+$tax))?></dd>
<?php if (!$quote): ?><dt>Paid</dt><dd><?=h(rupees($collected))?></dd><dt>Balance due</dt><dd><?=h(rupees($subtotal+$tax-$collected))?></dd><?php endif ?></dl>
<?php foreach (['Scope','Timeline','Payment terms','Notes'] as $field): if (!empty($d[$field])): ?><h2><?=h($field)?></h2><p class="billing-note"><?=h($d[$field])?></p><?php endif; endforeach ?>
</article></main></body></html>