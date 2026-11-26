<?php
function importKey(string $value): string {
    return preg_replace('/[^a-z0-9]/','',strtolower($value));
}

function workbookElements(DOMNode $node,string $tag): DOMNodeList {
    $document=$node instanceof DOMDocument?$node:$node->ownerDocument;
    return (new DOMXPath($document))->query('.//*[local-name()="'.$tag.'"]',$node);
}

function spreadsheetRows(string $path): iterable {
    if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) reject('Excel import requires the PHP zip and DOM extensions. CSV import is available.');
    $zip=new ZipArchive();
    if ($zip->open($path)!==true) reject('Open the workbook in Excel and save it as .xlsx.');
    $xml=function(string $part,bool $optional=false) use ($zip): ?DOMDocument {
        $stat=$zip->statName($part);
        if (!$stat && $optional) return null;
        if (!$stat || $stat['size']>12000000) reject('This workbook is missing a worksheet or exceeds the import size limit.');
        $raw=$zip->getFromName($part);
        $doc=new DOMDocument();
        if ($raw===false || !$doc->loadXML($raw,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING) || $doc->doctype) reject('This workbook contains invalid XML.');
        return $doc;
    };
    try {
        $workbook=$xml('xl/workbook.xml');
        $sheet=workbookElements($workbook,'sheet')->item(0);
        if (!$sheet) reject('The workbook has no worksheets.');
        $rel=$sheet->getAttribute('r:id');
        if ($rel==='') {
            foreach ($sheet->attributes as $attr) if ($attr->localName==='id') $rel=$attr->value;
        }
        $part='';
        foreach (workbookElements($xml('xl/_rels/workbook.xml.rels'),'Relationship') as $relationship) {
            if ($relationship->getAttribute('Id')===$rel && $relationship->getAttribute('TargetMode')!=='External') {
                $part=$relationship->getAttribute('Target');
                $part=str_starts_with($part,'/')?ltrim($part,'/'):'xl/'.$part;
                break;
            }
        }
        if (!preg_match('~^xl/worksheets/[A-Za-z0-9_.-]+\.xml$~D',$part)) reject('The first workbook tab must be a worksheet.');
        $settings=workbookElements($workbook,'workbookPr')->item(0);
        $epoch=$settings && in_array($settings->getAttribute('date1904'),['1','true'],true)?'1904-01-01':'1899-12-30';
        $strings=[];
        $shared=$xml('xl/sharedStrings.xml',true);
        if ($shared) foreach (workbookElements($shared,'si') as $item) {
            $value='';
            foreach (workbookElements($item,'t') as $text) $value.=$text->textContent;
            $strings[]=$value;
        }
        foreach (workbookElements($xml($part),'row') as $row) {
            $values=[];
            foreach (workbookElements($row,'c') as $cell) {
                if (!preg_match('/^([A-Z]{1,3})[1-9][0-9]*$/D',$cell->getAttribute('r'),$ref)) continue;
                $col=0;
                foreach (str_split($ref[1]) as $letter) $col=$col*26+ord($letter)-64;
                if ($col>128) continue;
                $type=$cell->getAttribute('t');
                $value=workbookElements($cell,'v')->item(0)->textContent??'';
                if ($type==='s') $value=$strings[(int)$value]??'';
                if ($type==='inlineStr') {
                    $value='';
                    foreach (workbookElements($cell,'t') as $text) $value.=$text->textContent;
                }
                $values[$col-1]=$value;
            }
            yield [(int)$row->getAttribute('r'),$values,$epoch];
        }
    } finally {
        $zip->close();
    }
}

function csvLeadRows(string $path): iterable {
    $file=fopen($path,'rb');
    if (!$file) reject('The uploaded CSV could not be opened.');
    try {
        $first=fgets($file);
        if ($first===false) return;
        $delimiter=',';
        foreach ([";", "\t"] as $option) {
            if (count(str_getcsv($first,$option,'"',''))>count(str_getcsv($first,$delimiter,'"',''))) $delimiter=$option;
        }
        rewind($file);
        $number=0;
        while (($values=fgetcsv($file,0,$delimiter,'"',''))!==false) yield [++$number,$values,null];
    } finally {
        fclose($file);
    }
}

function importLeads(array $file,string $default,int $owner): array {
    global $db,$modules,$divisions;
    if (($file['error']??null)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']??'')) reject('Choose a CSV or Excel (.xlsx) file up to 2 MB.');
    if ($file['size']>2000000) reject('Choose a file up to 2 MB.');
    $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    if (!in_array($ext,['csv','xlsx'],true)) reject('Choose CSV or Excel (.xlsx). Save older .xls files as .xlsx first.');
    if ($default!=='' && !in_array($default,$divisions,true)) reject('Select one of the four divisions.');
    $aliases=[];
    foreach (array_keys($modules['leads'][2]) as $field) $aliases[importKey($field)]=$field;
    $aliases+=['businessname'=>'Company','companyname'=>'Company','leadname'=>'Company','contact'=>'Contact name','contactperson'=>'Contact name','mobile'=>'Phone','phonenumber'=>'Phone','emailaddress'=>'Email','leadsource'=>'Source','status'=>'Stage','date'=>'Prospected on','prospectdate'=>'Prospected on','followupdate'=>'Follow-up','website'=>'Website reference','notes'=>'Problem'];
    $divisionNames=['tech'=>'Technology','technology'=>'Technology','amc'=>'AMC','smm'=>'SMM / Media & Digital','socialmediamanagement'=>'SMM / Media & Digital','socialmediamanagament'=>'SMM / Media & Digital','smmmediadigital'=>'SMM / Media & Digital','ecommerce'=>'E-commerce & Commerce','ecommercecommerce'=>'E-commerce & Commerce','ecommercecommerceoperation'=>'E-commerce & Commerce','ecommerceandcommerceoperation'=>'E-commerce & Commerce','ecommerceandcommerceoperations'=>'E-commerce & Commerce','ecommercecommerceoperations'=>'E-commerce & Commerce'];
    $stream=$ext==='csv'?csvLeadRows($file['tmp_name']):spreadsheetRows($file['tmp_name']);
    $columns=[];$prepared=[];$errors=[];$seen=0;
    $today=date('Y-m-d');
    foreach ($stream as [$row,$values,$epoch]) {
        if (!array_filter($values,fn($v)=>trim((string)$v)!=='')) continue;
        if (++$seen>5001) reject('Import at most 5,000 leads per file.');
        if (!$columns) {
            foreach ($values as $index=>$value) {
                $field=$aliases[importKey((string)$value)]??null;
                if (!$field || $field==='Owner') continue;
                if (in_array($field,$columns,true)) reject('The file has more than one '.$field.' column.');
                $columns[$index]=$field;
            }
            if (!in_array('Company',$columns,true)) reject('The first row must include a Company header.');
            if ($default==='' && !in_array('division',$columns,true)) reject('Include a Division column or choose a default division.');
            continue;
        }
        $data=array_fill_keys(array_keys($modules['leads'][2]),'');
        foreach ($columns as $index=>$field) $data[$field]=trim((string)($values[$index]??''));
        $data['division']=$data['division']===''?$default:($divisionNames[importKey($data['division'])]??$data['division']);
        $data['Owner']=(string)$owner;
        foreach (['Source'=>'Spreadsheet import','Stage'=>'New','Prospected on'=>$today,'Follow-up'=>$today] as $field=>$fallback) {
            if ($data[$field]==='') $data[$field]=$fallback;
        }
        foreach (['Prospected on','Follow-up'] as $field) {
            $value=$data[$field];
            if ($epoch && ctype_digit($value) && (int)$value>59 && (int)$value<2958466) {
                $data[$field]=(new DateTimeImmutable($epoch))->modify('+'.(int)$value.' days')->format('Y-m-d');
            }
        }
        foreach ($modules['leads'][2] as $field=>[$type,$required]) {
            $value=$data[$field];
            if (($required && $value==='') || strlen($value)>10000 || !mb_check_encoding($value,'UTF-8') || ($value!=='' && !valid($type,$value))) {
                $errors[]='Row '.$row.': check '.$field.'.';
                break;
            }
        }
        if (count($errors)>=12) break;
        $prepared[]=$data;
    }
    if ($errors) reject(implode(' ',$errors).' No leads were imported.');
    if (!$prepared) reject('The file contains no lead rows.');
    $fingerprint=static function(array $data): string {
        return json_encode(array_map(static fn($key)=>mb_strtolower(trim($data[$key]??'')),['Company','division','Contact name','Email','Phone']),JSON_THROW_ON_ERROR);
    };
    $db->exec('BEGIN IMMEDIATE');
    $existing=[];
    foreach (rows('leads') as $lead) $existing[$fingerprint($lead['data'])]=true;
    $imported=0;$skipped=0;
    $now=date('Y-m-d H:i:s');
    foreach ($prepared as $data) {
        $key=$fingerprint($data);
        if (isset($existing[$key])) { $skipped++; continue; }
        sql("INSERT INTO records(module,title,payload,created,updated) VALUES('leads',?,?,?,?)",[$data['Company'],json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$now,$now]);
        sql("INSERT INTO audit(user_id,action,module,record_id,timestamp) VALUES(?,'Imported','leads',?,?)",[$owner,(int)$db->lastInsertId(),$now]);
        $existing[$key]=true;
        $imported++;
    }
    $db->exec('COMMIT');
    return [$imported,$skipped];
}