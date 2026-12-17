<?php
/* AARADHANAI shared deterministic tool data. Same file on admin and customer. */
function tbAstroNames(): array {
    return [
        'rasi'=>[
            'en'=>['Mesha','Vrishabha','Mithuna','Karka','Simha','Kanya','Tula','Vrischika','Dhanu','Makara','Kumbha','Meena'],
            'ta'=>['மேஷம்','ரிஷபம்','மிதுனம்','கடகம்','சிம்மம்','கன்னி','துலாம்','விருச்சிகம்','தனுசு','மகரம்','கும்பம்','மீனம்'],
            'hi'=>['मेष','वृषभ','मिथुन','कर्क','सिंह','कन्या','तुला','वृश्चिक','धनु','मकर','कुंभ','मीन'],
            'ml'=>['മേടം','ഇടവം','മിഥുനം','കർക്കടകം','ചിങ്ങം','കന്നി','തുലാം','വൃശ്ചികം','ധനു','മകരം','കുംഭം','മീനം'],
        ],
        'nakshatra'=>[
            'en'=>['Ashwini','Bharani','Krittika','Rohini','Mrigashira','Ardra','Punarvasu','Pushya','Ashlesha','Magha','Purva Phalguni','Uttara Phalguni','Hasta','Chitra','Swati','Vishakha','Anuradha','Jyeshtha','Mula','Purva Ashadha','Uttara Ashadha','Shravana','Dhanishta','Shatabhisha','Purva Bhadrapada','Uttara Bhadrapada','Revati'],
            'ta'=>['அஸ்வினி','பரணி','கார்த்திகை','ரோகிணி','மிருகசீரிடம்','திருவாதிரை','புனர்பூசம்','பூசம்','ஆயில்யம்','மகம்','பூரம்','உத்திரம்','அஸ்தம்','சித்திரை','சுவாதி','விசாகம்','அனுஷம்','கேட்டை','மூலம்','பூராடம்','உத்திராடம்','திருவோணம்','அவிட்டம்','சதயம்','பூரட்டாதி','உத்திரட்டாதி','ரேவதி'],
            'hi'=>['अश्विनी','भरणी','कृत्तिका','रोहिणी','मृगशिरा','आर्द्रा','पुनर्वसु','पुष्य','आश्लेषा','मघा','पूर्व फाल्गुनी','उत्तर फाल्गुनी','हस्त','चित्रा','स्वाती','विशाखा','अनुराधा','ज्येष्ठा','मूल','पूर्वाषाढ़ा','उत्तराषाढ़ा','श्रवण','धनिष्ठा','शतभिषा','पूर्वभाद्रपद','उत्तरभाद्रपद','रेवती'],
            'ml'=>['അശ്വതി','ഭരണി','കാർത്തിക','രോഹിണി','മകയിരം','തിരുവാതിര','പുണർതം','പൂയം','ആയില്യം','മകം','പൂരം','ഉത്രം','അത്തം','ചിത്തിര','ചോതി','വിശാഖം','അനിഴം','തൃക്കേട്ട','മൂലം','പൂരാടം','ഉത്രാടം','തിരുവോണം','അവിട്ടം','ചതയം','പൂരുരുട്ടാതി','ഉത്രട്ടാതി','രേവതി'],
        ],
    ];
}
function tbAstroName(string $type,int $index,string $lang): string {
    $all=tbAstroNames()[$type]??[];
    return ($all[$lang]??$all['en']??[])[$index]??'';
}
function tbReduceDigit(int $n): int {
    while($n>9) $n=array_sum(str_split((string)$n));
    return $n;
}
function tbValidDate($v): bool {
    return is_string($v)&&preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v,$m)
        &&checkdate((int)$m[2],(int)$m[3],(int)$m[1])
        &&$v>='1900-01-01'&&$v<=(new DateTimeImmutable('today',new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
}
function tbBirthNumber(string $dob): int {
    if(!tbValidDate($dob)) throw new InvalidArgumentException('Invalid birth date.');
    return tbReduceDigit((int)substr($dob,8,2));
}
function tbLifeNumber(string $dob): int {
    if(!tbValidDate($dob)) throw new InvalidArgumentException('Invalid birth date.');
    return tbReduceDigit((int)array_sum(str_split(str_replace('-','',$dob))));
}
/* Prefix discovery is based on actual form fields, not labels or array order.
   Legacy dob/birth_time remains profile "primary". */
function tbProfiles(array $input): array {
    $p=[];
    foreach($input as $k=>$v) {
        if($k==='dob') $id='primary';
        elseif(is_string($k)&&preg_match('/^([a-z][a-z0-9_]{0,40})_dob$/D',$k,$m)&&$m[1]!=='primary') $id=$m[1];
        else continue;
        $prefix=$id==='primary'?'':$id.'_';
        $p[$id]=['dob'=>$v,'birth_time'=>$input[$prefix.'birth_time']??null,
            'birth_time_mode'=>$input[$prefix.'birth_time_mode']??null];
    }
    if(count($p)>12) throw new InvalidArgumentException('Too many birth profiles.');
    return $p;
}
function tbBaseOwnedFields(): array {
    return [
        'rasi'=>['string','astro',fn($f,$i,$l)=>tbAstroName('rasi',$f['natal']['rasi_index'],$l)],
        'rasi_en'=>['string','astro',fn($f,$i,$l)=>tbAstroName('rasi',$f['natal']['rasi_index'],'en')],
        'nakshatra'=>['string','astro',fn($f,$i,$l)=>tbAstroName('nakshatra',$f['natal']['nakshatra_index'],$l)],
        'nakshatra_en'=>['string','astro',fn($f,$i,$l)=>tbAstroName('nakshatra',$f['natal']['nakshatra_index'],'en')],
        'nakshatra_pada'=>['number','astro',fn($f,$i,$l)=>(int)$f['natal']['nakshatra_pada']],
        'life_path_number'=>['number','dob',fn($f,$i,$l)=>tbLifeNumber($i['dob'])],
        'birth_number'=>['number','dob',fn($f,$i,$l)=>tbBirthNumber($i['dob'])],
    ];
}
function tbOwnedFields(array $schema=[],array $input=[]): array {
    $base=tbBaseOwnedFields();$out=$base;
    $ids=array_unique(array_merge(['your','partner','bride','groom','husband','wife','person1','person2'],array_keys(tbProfiles($input))));
    foreach(array_unique($ids) as $id) {
        if($id==='primary')continue;
        foreach($base as $key=>[$type,$needs,$fn]){
            $out[$id.'_'.$key]=[$type,$needs,static function($f,$i,$l)use($id,$needs,$fn){
                $profile=$f['profiles'][$id]??[];
                return $fn($profile,['dob'=>$i[$id.'_dob']??null],$l);
            }];
        }
    }
    return $out;
}
function tbSchemaTypeOk(string $owned,$schemaType): bool {
    return $owned==='number'?$schemaType==='number':in_array($schemaType,['string','string|null'],true);
}
function tbResolveOwned(array $schema,array $input,array $facts,string $lang): array {
    $out=[];$profiles=tbProfiles($input);$base=tbBaseOwnedFields();
    $registry=tbOwnedFields($schema,$input);
    foreach($registry as $key=>[$type,$needs,$fn]){
        if(!array_key_exists($key,$schema)) continue;
        if(!tbSchemaTypeOk($type,$schema[$key])) throw new InvalidArgumentException('Incorrect schema type: '.$key);
        $id='primary';
        if($needs==='astro'||$needs==='dob'){
            if(isset($base[$key])){
                if(count($profiles)!==1||!isset($profiles['primary'])) throw new InvalidArgumentException('Use a person-prefixed result key: '.$key);
            } else {
                foreach(array_keys($base) as $suffix) if(str_ends_with($key,'_'.$suffix)) {
                    $candidate=substr($key,0,-strlen($suffix)-1);
                    if(isset($profiles[$candidate])){$id=$candidate;break;}
                }
                if($id==='primary') throw new InvalidArgumentException('Missing profile for '.$key);
            }
            if($needs==='astro'&&($facts['profiles'][$id]['status']??($id==='primary'?$facts['status']??'':''))!=='available') throw new RuntimeException('Birth chart calculation unavailable: '.$id);
            if($needs==='dob'&&!tbValidDate($profiles[$id]['dob']??null)) throw new InvalidArgumentException('Invalid birth date: '.$id);
        }
        $out[$key]=$fn($facts,$input,$lang);
    }
    return $out;
}
function tbBirthInstant(array $p): ?DateTimeImmutable {
    $date=$p['dob']??null;$time=$p['birth_time']??null;
    if(!tbValidDate($date)||!is_string($time)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D',$time))return null;
    if(in_array($p['birth_time_mode']??null,['unknown','approximate'],true))return null;
    if(strlen($time)===5)$time.=':00';
    $b=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',"$date $time",new DateTimeZone('+05:30'));
    return $b&&$b->format('Y-m-d H:i:s')==="$date $time"&&$b<=new DateTimeImmutable('now')?$b:null;
}
function tbChartGroup($raw,string $lang): ?array {
    if(!is_array($raw)) return null;
    $o=['planets'=>[]];
    foreach(['Sun','Moon','Mercury','Venus','Mars','Jupiter','Saturn'] as $body){
        $x=$raw[$body]??null;
        if((!is_int($x)&&!is_float($x))||!is_finite((float)$x)||$x<0||$x>=360)return null;
        $ri=(int)floor($x/30);
        $o['planets'][$body]=['longitude'=>$x,'rasi_index'=>$ri,'rasi'=>tbAstroName('rasi',$ri,$lang)];
    }
    $m=$o['planets']['Moon']['longitude'];
    $o['rasi_index']=(int)floor($m/30);
    $o['nakshatra_index']=min(26,(int)floor($m/(360/27)));
    $o['nakshatra_pada']=min(4,max(1,(int)floor(fmod($m,360/27)/(360/108))+1));
    $o['rasi_name']=tbAstroName('rasi',$o['rasi_index'],$lang);
    $o['nakshatra_name']=tbAstroName('nakshatra',$o['nakshatra_index'],$lang);
    return $o;
}
function tbPrepareData(array $input,string $prompt,string $lang,array $schema,$raw=null): array {
    $now=new DateTimeImmutable('now',new DateTimeZone('Asia/Kolkata'));
    $profiles=tbProfiles($input);
    $needsAstro=str_contains($prompt,'{{calculated_data}}');
    foreach(tbOwnedFields($schema,$input) as $key=>[$type,$needs]) if($needs==='astro'&&isset($schema[$key]))$needsAstro=true;
    $facts=['status'=>$needsAstro?'unavailable':'not_requested','profiles'=>[]];
    $v=is_string($raw)&&strlen($raw)<=32768?json_decode($raw,true,16):null;
    if(!is_array($v))$v=[];
    if($needsAstro){
        // Keep old browser payload support; never copy the primary chart to another person.
        $charts=isset($v['profiles'])&&is_array($v['profiles'])?$v['profiles']:['primary'=>$v];
        $transit=tbChartGroup($v['transit']??null,$lang);
        $available=0;
        foreach($profiles as $id=>$p){
            $row=['status'=>'unavailable'];
            $birth=tbBirthInstant($p);$r=$charts[$id]??null;
            if($birth&&is_array($r)&&($r['birth']??null)===$birth->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.000\Z')){
                $natal=tbChartGroup($r['natal']??null,$lang);
                if($natal!==null){
                    $row=['status'=>'available','birth'=>$r['birth'],'natal'=>$natal,'source'=>'Unverified browser Astronomy Engine 2.1.19; approximate Lahiri'];
                    if($transit!==null)$row['transit']=$transit;
                    $available++;
                }
            }
            $facts['profiles'][$id]=$row;
        }
        $facts['status']=$available>0?($available===count($profiles)?'available':'partial'):'unavailable';
        if(count($profiles)===1&&isset($profiles['primary'])) $facts=array_replace($facts,$facts['profiles']['primary']);
        if($transit!==null)$facts['transit']=$transit;
    }
    return ['language'=>$lang,'input'=>$input,'output_schema'=>$schema,'calculated_data'=>$facts,'current_date'=>$now->format('Y-m-d'),'current_time'=>$now->format('H:i:s T')];
}
