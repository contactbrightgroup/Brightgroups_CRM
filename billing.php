<?php
function billingDocument(string $module): bool {
    return in_array($module,['quotes','invoices'],true);
}

function billingLines($submitted): array {
    if (!is_array($submitted) || count($submitted)>50) reject('Enter up to 50 line items.');
    $lines=[];
    foreach ($submitted as $row) {
        if (!is_array($row)) reject('Check the line items.');
        $line=[];
        foreach (['description','quantity','rate','gst'] as $field) {
            $value=$row[$field]??'';
            if (!is_string($value)) reject('Check the line items.');
            $line[$field]=trim($value);
        }
        if ($line['description']==='' && $line['quantity']==='' && $line['rate']==='' && $line['gst']==='') continue;
        $line['gst']=$line['gst']===''?'0':$line['gst'];
        if ($line['description']==='' || strlen($line['description'])>500 ||
            !preg_match('/^\d{1,6}(\.\d{1,2})?$/D',$line['quantity']) || cents($line['quantity'])<=0 ||
            !preg_match('/^\d{1,8}(\.\d{1,2})?$/D',$line['rate']) ||
            !valid('money',$line['gst']) || cents($line['gst'])>10000) reject('Each line needs a description, positive quantity, valid rate and GST percentage between 0 and 100.');
        $line['amount']=intdiv(cents($line['quantity'])*cents($line['rate'])+50,100);
        $line['tax']=intdiv($line['amount'],10000)*cents($line['gst']) + intdiv(($line['amount']%10000)*cents($line['gst'])+5000,10000);
        $lines[]=$line;
    }
    return $lines;
}

function billingValues(string $module,array $input,array $lines,?array $previous): array {
    if ($lines) {
        foreach ([$module==='quotes'?'Amount':'Taxable value'=>'amount','GST'=>'tax'] as $field=>$key) {
            $total=array_sum(array_column($lines,$key));
            $input[$field]=intdiv($total,100).'.'.str_pad((string)($total%100),2,'0',STR_PAD_LEFT);
        }
    }
    $client=record('clients',(int)$input['Client']);
    if ($client) {
        $sameClient=$previous && $previous['Client']===$input['Client'];
        foreach (['Company','Billing address','GSTIN'] as $field) {
            $key='Bill to '.$field;
            $input[$key]=$sameClient && array_key_exists($key,$previous)?$previous[$key]:($client['data'][$field]??'');
        }
    }
    $input['Line items']=json_encode($lines,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    return $input;
}

function billingForm(array $lines,bool $editing): void {
    if ($editing) $lines=array_pad($lines,min(50,count($lines)+3),[]);
    if (!$lines) return;
    ?>
    <fieldset class="billing-items"><legend>Line items</legend>
    <?php if ($editing): ?><p>Totals are calculated when you save. Blank lines are ignored. Leave all lines blank to enter totals manually.</p><?php endif ?>
    <div class="table"><table><thead><tr><th>Item or service</th><th>Quantity</th><th>Rate (INR)</th><th>GST %</th></tr></thead><tbody>
    <?php foreach ($lines as $index=>$line): ?><tr><?php foreach (['description'=>'Item description','quantity'=>'Quantity','rate'=>'Rate','gst'=>'GST percentage'] as $key=>$label): ?>
    <td><input name="lines[<?=$index?>][<?=$key?>]" aria-label="<?=h($label.' '.($index+1))?>" value="<?=h($line[$key]??'')?>" <?=$editing?'':'disabled'?>></td>
    <?php endforeach ?></tr><?php endforeach ?>
    </tbody></table></div><?php if ($editing): ?><button type="button" class="secondary" data-add-line>Add line</button><?php endif ?></fieldset>
    <?php if ($editing): ?><script src="billing.js" defer></script><?php endif ?>
    <?php
}