<?php
// Shared validation. Keep the same configuration format for admin and customer.
function tbSafeTree($v,int $depth=0): void {
 if($depth>24)throw new RuntimeException('JSON nesting limit exceeded.');
 if(is_array($v)){if(count($v)>500)throw new RuntimeException('Too many JSON entries.');foreach($v as $k=>$x){if(is_string($k)&&in_array($k,['__proto__','prototype','constructor'],true))throw new RuntimeException('Reserved JSON key.');tbSafeTree($x,$depth+1);}return;}
 if(is_string($v)){if(strlen($v)>64000||preg_match('~<\s*/?\s*(?:script|iframe|object|embed|svg|foreignobject|style|link|meta)\b|<[^>]*\bon[a-z]+\s*=|(?:javascript|vbscript)\s*:~i',$v))throw new RuntimeException('Unsafe JSON text.');}
}
function tbStyle(array $d,array $extra=[]): array {
 $limits=['radius'=>[0,40],'padding'=>[0,64],'gap'=>[0,40],'fontSize'=>[10,64],'labelSize'=>[10,96],'valueSize'=>[10,96],'columns'=>[1,4]];
 $out=[];foreach($d as $k=>$v){if(in_array($k,$extra,true)){$out[$k]=$v;continue;}if($v==='')continue;
 if(in_array($k,['background','color','borderColor','gradientTo'],true)){if(!is_string($v)||!preg_match('/^#[a-f0-9]{6}$/iD',$v))throw new RuntimeException('Invalid colour: '.$k);}
 elseif(isset($limits[$k])){if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<$limits[$k][0]||(float)$v>$limits[$k][1])throw new RuntimeException('Invalid design range: '.$k);$v=(float)$v;}
 elseif($k==='fontWeight'){if(!in_array((string)$v,['400','500','600','700','800'],true))throw new RuntimeException('Invalid font weight.');}
 elseif($k==='textAlign'){if(!in_array($v,['left','center','right'],true))throw new RuntimeException('Invalid alignment.');}
 elseif($k==='animation'){if(!in_array($v,['fade','scale','slide','none','float'],true))throw new RuntimeException('Invalid animation.');}
 elseif($k==='effect'){if(!in_array($v,['coin','none','card','glass','orb','ring','cube','heart','gem','tilt'],true))throw new RuntimeException('Invalid effect.');}
 elseif($k==='animationDuration'){if(!is_int($v)||$v<1000||$v>12000)throw new RuntimeException('Invalid animation duration.');}
 elseif(in_array($k,['animationLoop','orbit','rotate3D','animatedShadow','sparkle'],true)){if(!is_bool($v))throw new RuntimeException('Invalid animation flag.');}
 elseif($k==='depth'){if(!in_array($v,[true,false,'true','false'],true))throw new RuntimeException('Invalid depth.');$v=$v===true||$v==='true';}
 else continue;$out[$k]=$v;
 }return $out;
}
function tbValidateConfig(array $c): array {
 unset($c['icon'],$c['general']);tbSafeTree($c);
 foreach(['languages','form_config','form_design','engine','output_schema','output_design','sample_output','interconnect'] as $k)if(!is_array($c[$k]??null))throw new RuntimeException('Missing configuration: '.$k);
 $c=array_intersect_key($c,array_flip(['languages','form_config','form_design','engine','output_schema','output_design','sample_output','interconnect']));
 if(!$c['languages']||count($c['languages'])>30)throw new RuntimeException('Invalid languages.');foreach($c['languages'] as $l)if(!is_string($l)||!preg_match('/^[a-z]{2,3}$/D',$l))throw new RuntimeException('Invalid language.');
 if(count($c['form_config'])>80||count($c['output_schema'])>100||count($c['output_design']['blocks']??[])>100)throw new RuntimeException('Too many fields or blocks.');
 foreach($c['output_schema'] as $k=>$v)if(!preg_match('/^[a-z][a-z0-9_]{0,63}$/D',(string)$k)||!in_array($v,['string','number','array','object','boolean','string|null'],true))throw new RuntimeException('Invalid output schema.');
 foreach($c['form_config'] as $i=>$f){if(!is_array($f))throw new RuntimeException('Invalid field.');foreach(['label','placeholder','help'] as $k)if(isset($f[$k])&&(!is_string($f[$k])||strlen($f[$k])>4000))throw new RuntimeException('Invalid field text.');if(isset($f['options'])&&(!is_array($f['options'])||count($f['options'])>100))throw new RuntimeException('Invalid options.');}
 $d=$c['form_design'];$c['form_design']=tbStyle($d,['title','buttonText']);
 foreach(['inputBackground','inputTextColor','labelColor','focusColor','buttonBackground','buttonTextColor'] as $k)if(isset($d[$k])&&$d[$k]!==''){if(!is_string($d[$k])||!preg_match('/^#[a-f0-9]{6}$/iD',$d[$k]))throw new RuntimeException('Invalid form colour');$c['form_design'][$k]=$d[$k];}
 foreach(['height'=>[32,96],'desktop'=>[1,4],'tablet'=>[1,4],'mobile'=>[1,2]] as $k=>$range)if(isset($d[$k])&&$d[$k]!==''){if(!is_numeric($d[$k])||$d[$k]<$range[0]||$d[$k]>$range[1])throw new RuntimeException('Invalid form range');$c['form_design'][$k]=(int)$d[$k];}
 foreach($c['form_config'] as $f){foreach(['timeFormat'=>['12','24'],'timeStyle'=>['native','dropdown','separate'],'dateStyle'=>['native','dropdown'],'choiceStyle'=>['dropdown','card']] as $k=>$allowed)if(isset($f[$k])&&!in_array($f[$k],$allowed,true))throw new RuntimeException('Invalid picker setting');if(isset($f['minuteInterval'])&&!in_array($f['minuteInterval'],[1,5,10,15,30],true))throw new RuntimeException('Invalid minute interval');}
 $c['output_design']=tbStyle($c['output_design'],['title','blocks']);
 foreach($c['output_design']['blocks']??[] as $i=>$b){if(!is_array($b)||!is_array($b['style']??[]))throw new RuntimeException('Invalid block.');foreach(['label','text','key'] as $k)if(isset($b[$k])&&!is_string($b[$k]))throw new RuntimeException('Invalid block text.');$c['output_design']['blocks'][$i]=array_intersect_key($b,array_flip(['type','key','label','text','fullWidth','style']));$c['output_design']['blocks'][$i]['style']=tbStyle($b['style']??[]);}
 foreach(['title','buttonText'] as $k)foreach(['form_design','output_design'] as $section)if(isset($c[$section][$k])&&!is_string($c[$section][$k]))throw new RuntimeException('Invalid design title.');
 return $c;
}
