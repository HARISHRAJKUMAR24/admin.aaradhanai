<?php
function tbPrepareData(array $input, string $prompt, string $lang, array $schema, $raw = null): array {
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
    $needed = str_contains($prompt, '{{calculated_data}}') || isset($schema['rasi'], $schema['nakshatra']);
    $facts = ['status'=>$needed?'unavailable':'not_requested'];
    if ($needed && isset($input['dob'],$input['birth_time'])) {
        $date=$input['dob']; $time=$input['birth_time'];
        if (!is_string($date)||!is_string($time)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D',$time)) throw new RuntimeException('Invalid birth date or time.');
        if(strlen($time)===5)$time.=':00';
        $birth=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',"$date $time",$now->getTimezone());
        if(!$birth||$birth->format('Y-m-d H:i:s')!=="$date $time"||$birth>$now||$date<'1900-01-01')throw new RuntimeException('Invalid birth instant.');
        $v=is_string($raw)&&strlen($raw)<=4096?json_decode($raw,true,8):null;
        if(is_array($v)&&($v['birth']??null)===$birth->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.000\Z')) {
            $facts=['status'=>'available','source'=>'Unverified browser Astronomy Engine 2.1.19; approximate Lahiri'];
            foreach(['natal','transit'] as $group){
                foreach(['Sun','Moon','Mercury','Venus','Mars','Jupiter','Saturn'] as $body){
                    $x=$v[$group][$body]??null;
                    if((!is_int($x)&&!is_float($x))||!is_finite((float)$x)||$x<0||$x>=360){$facts=['status'=>'unavailable'];break 2;}
                    $facts[$group]['planets'][$body]=['longitude'=>$x,'rasi_index'=>(int)floor($x/30)];
                }
                $m=$facts[$group]['planets']['Moon']['longitude'];
                $facts[$group]['rasi_index']=(int)floor($m/30);
                $facts[$group]['nakshatra_index']=(int)floor($m/(360/27));
            }
        }
    }
    return ['language'=>$lang,'input'=>$input,'output_schema'=>$schema,'calculated_data'=>$facts,'current_date'=>$now->format('Y-m-d'),'current_time'=>$now->format('H:i:s T')];
}
