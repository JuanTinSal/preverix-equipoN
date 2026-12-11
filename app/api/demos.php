<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../src/conexion.php';
function demo_reply(int $code, array $data): never { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function demo_json(?string $value): mixed { return $value === null ? null : json_decode($value, true); }
function demo_next_version(string $version): string {
  if (!preg_match('/^(\d+)\.(\d+)$/', $version, $m)) return '1.1';
  $major=(int)$m[1]; $minor=(int)$m[2]+1;
  return $major.'.'.$minor;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
 try {
  if (isset($_GET['export'])) {
    $q=$pdo->prepare('SELECT codigo,nombre,descripcion,categoria,dia,modulo,objetivo,texto_original,fuente_codigo,datos_entrada,pregunta,resultado_esperado,herramientas,version,simulado FROM demo_ejemplo WHERE id=? AND archivado=0');
    $q->execute([(int)$_GET['export']]); $row=$q->fetch(); if (!$row) demo_reply(404,['error'=>'Ejemplo no encontrado.']);
    foreach (['datos_entrada','herramientas'] as $k) $row[$k]=demo_json($row[$k]);
    demo_reply(200,['schema'=>'preverix.demo.v1','ejemplo'=>$row]);
  }
  if (isset($_GET['historial'])) {
    $q=$pdo->prepare('SELECT codigo_ejecucion,fecha_hora,estado,datos_entrada,resultado_esperado,resultado_observado,herramientas,reglas_aplicadas,errores,veredicto FROM demo_ejecucion WHERE ejemplo_id=? ORDER BY id DESC'); $q->execute([(int)$_GET['historial']]); $runs=$q->fetchAll();
    $q=$pdo->prepare('SELECT version,definicion,guardada_en FROM demo_version_historial WHERE ejemplo_id=? ORDER BY id DESC'); $q->execute([(int)$_GET['historial']]); $versions=$q->fetchAll(); foreach($versions as &$v) $v['definicion']=demo_json($v['definicion']); unset($v);
    demo_reply(200,['historial'=>$runs,'versiones'=>$versions]);
  }
  $where=!empty($_GET['incluir_archivados'])?[]:['archivado=0']; $args=[];
  foreach (['dia','categoria','modulo','estado'] as $field) if (isset($_GET[$field]) && $_GET[$field] !== '') { $where[]="$field=?"; $args[]=$_GET[$field]; }
  if (!empty($_GET['con_ejecuciones'])) $where[]='ejecuciones>0';
  if (!empty($_GET['sin_ejecuciones'])) $where[]='ejecuciones=0';
  if (!empty($_GET['desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$_GET['desde'])) { $where[]='DATE(creado_en)>=?'; $args[]=$_GET['desde']; }
  if (!empty($_GET['hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$_GET['hasta'])) { $where[]='DATE(creado_en)<=?'; $args[]=$_GET['hasta']; }
  if (!empty($_GET['q'])) { $where[]='(codigo LIKE ? OR nombre LIKE ? OR descripcion LIKE ? OR texto_original LIKE ?)'; $term='%'.mb_substr((string)$_GET['q'],0,100).'%'; array_push($args,$term,$term,$term,$term); }
  if (!empty($_GET['favoritos'])) $where[]='favorito=1';
  $sql='SELECT id,codigo,nombre,descripcion,categoria,dia,modulo,objetivo,texto_original,fuente_codigo,datos_entrada,pregunta,resultado_esperado,resultado_obtenido,respuesta_json,herramientas,estado,ejecuciones,version,simulado,favorito,creado_en,ultima_ejecucion FROM demo_ejemplo WHERE '.implode(' AND ',$where).' ORDER BY dia,codigo';
  $q=$pdo->prepare($sql); $q->execute($args); $items=$q->fetchAll(); foreach($items as &$item) foreach(['datos_entrada','respuesta_json','herramientas'] as $k) $item[$k]=demo_json($item[$k]); unset($item);
  $counts=$pdo->query("SELECT (SELECT COUNT(*) FROM demo_ejemplo WHERE archivado=0) total, (SELECT COUNT(*) FROM demo_ejemplo WHERE archivado=0 AND categoria<>'Fuente simulada') ejercicios, (SELECT COUNT(*) FROM demo_ejecucion WHERE estado='Aprobado') aprobadas, (SELECT COUNT(*) FROM demo_ejecucion WHERE estado='Fallido') fallidas, (SELECT COUNT(*) FROM demo_ejemplo WHERE archivado=0 AND estado IN ('Pendiente','En ejecución','No ejecutado')) pendientes, (SELECT COUNT(*) FROM demo_ejecucion) ejecuciones")->fetch();
  demo_reply(200,['ejemplos'=>$items,'indicadores'=>$counts]);
 } catch (Throwable $error) {
  error_log('[PREVERIX][Demo GET] '.$error->getMessage());
  demo_reply(503,['error'=>'Biblioteca no disponible; verifica la migración 20261209_biblioteca_demo.sql.']);
 }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: GET, POST'); demo_reply(405,['error'=>'Método no permitido.']); }
$token=$_SESSION['demo_csrf']??''; $sent=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
if (!is_string($token)||$token===''||!is_string($sent)||!hash_equals($token,$sent)) demo_reply(403,['error'=>'Token de sesión inválido. Recarga la pantalla.']);
$body=file_get_contents('php://input'); if (!is_string($body)||strlen($body)>1200000) demo_reply(413,['error'=>'Solicitud vacía o demasiado grande.']);
try {$data=json_decode($body,true,32,JSON_THROW_ON_ERROR);} catch(Throwable $e){demo_reply(400,['error'=>'JSON inválido.']);}
try {
 require_once __DIR__ . '/../src/demo_escenario_a2.php';
 switch($data['accion']??'') {
  case 'a2_preparar':
   $result=preverix_demo_a2_preparar($pdo);
   demo_reply(200,['ok'=>true,'escenario'=>$result]);
  case 'a2_restaurar':
   if (($data['confirmacion']??'') !== 'RESTAURAR-DEMO-A2') demo_reply(422,['error'=>'Confirma la restauración del escenario A2.']);
   $result=preverix_demo_a2_restaurar($pdo);
   demo_reply(200,['ok'=>true,'escenario'=>$result]);
  case 'guardar':
   $e=$data['ejemplo']??[]; $name=trim((string)($e['nombre']??'')); if($name===''||mb_strlen($name)>200) demo_reply(422,['error'=>'Nombre obligatorio, máximo 200 caracteres.']);
   $code=trim((string)($e['codigo']??'')); if($code==='' ) $code='DEMO-'.strtoupper(bin2hex(random_bytes(5)));
   if(!preg_match('/^DEMO-[A-Z0-9][A-Z0-9._-]{2,55}$/',$code)) demo_reply(422,['error'=>'El código debe comenzar con DEMO- y usar caracteres seguros.']);
   $clean=[]; $limits=['descripcion'=>20000,'categoria'=>80,'modulo'=>80,'objetivo'=>20000,'texto_original'=>100000,'fuente_codigo'=>60,'pregunta'=>5000,'resultado_esperado'=>10000]; foreach($limits as $k=>$limit) $clean[$k]=isset($e[$k])?mb_substr((string)$e[$k],0,$limit):null;
   $input=$e['datos_entrada']??null; if(is_string($input)) {try{$input=json_decode($input,true,32,JSON_THROW_ON_ERROR);}catch(Throwable $x){demo_reply(422,['error'=>'Datos de entrada deben ser JSON válido.']);}}
   if($input!==null&&!is_array($input)) demo_reply(422,['error'=>'Datos de entrada deben ser un objeto JSON.']);
   $tools=$e['herramientas']??[]; if(!is_array($tools)) $tools=[]; $tools=array_values(array_filter(array_map('strval',$tools),fn($v)=>mb_strlen($v)<100));
   $canonical=json_encode([$name,$clean,$input,$tools],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); $fingerprint=hash('sha256',$canonical);
   $editId=(int)($e['id']??0);
   $existing=$pdo->prepare('SELECT id,codigo FROM demo_ejemplo WHERE huella=? AND archivado=0 AND id<>? LIMIT 1'); $existing->execute([$fingerprint,$editId]); $same=$existing->fetch(); if($same) demo_reply(200,['ok'=>true,'duplicado'=>true,'id'=>(int)$same['id'],'codigo'=>$same['codigo'],'mensaje'=>'La definición ya existía; se conservó sin duplicarla.']);
   if(isset($e['dia']) && $e['dia']!==null && ((int)$e['dia']<1||(int)$e['dia']>5)) demo_reply(422,['error'=>'Día fuera del rango disponible (1–5).']);
   $check=$pdo->prepare('SELECT id,codigo FROM demo_ejemplo WHERE codigo=? AND id<>?'); $check->execute([$code,$editId]); if($same=$check->fetch()) demo_reply(200,['ok'=>true,'duplicado'=>true,'id'=>(int)$same['id'],'codigo'=>$same['codigo'],'mensaje'=>'El código DEMO ya existe; abre esa definición para editarla o asígnale otro código.']);
   if($editId>0){
    $pdo->beginTransaction();
    $q=$pdo->prepare('SELECT codigo,nombre,descripcion,categoria,dia,modulo,objetivo,texto_original,fuente_codigo,datos_entrada,pregunta,resultado_esperado,herramientas,version,huella FROM demo_ejemplo WHERE id=? AND archivado=0 FOR UPDATE');$q->execute([$editId]);$previous=$q->fetch();if(!$previous){$pdo->rollBack();demo_reply(404,['error'=>'Ejemplo no encontrado para editar.']);}
    $q=$pdo->prepare('INSERT INTO demo_version_historial(ejemplo_id,version,definicion,huella) VALUES(?,?,?,?)');$q->execute([$editId,$previous['version'],json_encode($previous,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),$previous['huella']]);
    $nextVersion=demo_next_version((string)$previous['version']);
    $q=$pdo->prepare("UPDATE demo_ejemplo SET codigo=?,nombre=?,descripcion=?,categoria=?,dia=?,modulo=?,objetivo=?,texto_original=?,fuente_codigo=?,datos_entrada=?,pregunta=?,resultado_esperado=?,herramientas=?,version=?,huella=? WHERE id=?");$q->execute([$code,$name,$clean['descripcion'],$clean['categoria']?:'Ejercicio',isset($e['dia'])?(int)$e['dia']:null,$clean['modulo'],$clean['objetivo'],$clean['texto_original'],$clean['fuente_codigo'],$input===null?null:json_encode($input,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),$clean['pregunta'],$clean['resultado_esperado'],json_encode($tools,JSON_UNESCAPED_UNICODE),$nextVersion,$fingerprint,$editId]);$pdo->commit();demo_reply(200,['ok'=>true,'id'=>$editId,'codigo'=>$code,'version'=>$nextVersion,'mensaje'=>'Definición actualizada; la versión previa y las ejecuciones se conservaron.']);}
   $q=$pdo->prepare("INSERT INTO demo_ejemplo(codigo,nombre,descripcion,categoria,dia,modulo,objetivo,texto_original,fuente_codigo,datos_entrada,pregunta,resultado_esperado,herramientas,version,simulado,huella) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?, '1.0',1,?)");
   $q->execute([$code,$name,$clean['descripcion'],$clean['categoria']?:'Ejercicio',isset($e['dia'])?(int)$e['dia']:null,$clean['modulo'],$clean['objetivo'],$clean['texto_original'],$clean['fuente_codigo'],$input===null?null:json_encode($input,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),$clean['pregunta'],$clean['resultado_esperado'],json_encode($tools,JSON_UNESCAPED_UNICODE),$fingerprint]); demo_reply(201,['ok'=>true,'id'=>(int)$pdo->lastInsertId(),'codigo'=>$code]);
  case 'ejecutar':
   $id=(int)($data['id']??0); $q=$pdo->prepare('SELECT id,codigo,datos_entrada,resultado_esperado,herramientas FROM demo_ejemplo WHERE id=? AND archivado=0');$q->execute([$id]);$e=$q->fetch();if(!$e)demo_reply(404,['error'=>'Ejemplo no encontrado.']);
   $run='RUN-'.gmdate('YmdHis').'-'.strtoupper(bin2hex(random_bytes(4)));$pdo->beginTransaction();$q=$pdo->prepare("INSERT INTO demo_ejecucion(ejemplo_id,codigo_ejecucion,estado,datos_entrada,resultado_esperado,herramientas,veredicto) VALUES(?,?,'Pendiente',?,?,NULL,'Pendiente')");$q->execute([$id,$run,$e['datos_entrada'],$e['resultado_esperado']]);$pdo->prepare("UPDATE demo_ejemplo SET ejecuciones=ejecuciones+1,ultima_ejecucion=NOW(),estado='Pendiente' WHERE id=?")->execute([$id]);$pdo->commit();demo_reply(201,['ok'=>true,'ejecucion'=>$run,'mensaje'=>'Ejecución registrada como Pendiente. Ejecuta el módulo enlazado y registra el resultado observado; PREVERIX no inventó ni ejecutó una respuesta externa.']);
  case 'resultado':
   $run=trim((string)($data['ejecucion']??''));$obs=trim((string)($data['resultado_observado']??''));$status=$data['estado']??'';$tools=$data['herramientas']??[];if(!is_array($tools))demo_reply(422,['error'=>'Herramientas consultadas debe ser una lista.']);$tools=array_values(array_slice(array_filter(array_map(static fn($v)=>mb_substr(trim((string)$v),0,100),$tools),static fn($v)=>$v!==''),0,30));if($obs===''||mb_strlen($obs)>20000||!in_array($status,['Aprobado','Fallido'],true))demo_reply(422,['error'=>'Indica el resultado observado y un veredicto Aprobado/Fallido validado por una persona.']);
   $pdo->beginTransaction();$q=$pdo->prepare('SELECT ejemplo_id FROM demo_ejecucion WHERE codigo_ejecucion=? FOR UPDATE');$q->execute([$run]);$r=$q->fetch();if(!$r){$pdo->rollBack();demo_reply(404,['error'=>'Ejecución no encontrada.']);}$pdo->prepare('UPDATE demo_ejecucion SET estado=?,resultado_observado=?,herramientas=?,reglas_aplicadas=?,errores=?,veredicto=? WHERE codigo_ejecucion=?')->execute([$status,$obs,json_encode($tools,JSON_UNESCAPED_UNICODE),mb_substr((string)($data['reglas_aplicadas']??''),0,5000),mb_substr((string)($data['errores']??''),0,5000),$status,$run]);$pdo->prepare('UPDATE demo_ejemplo SET estado=?,resultado_obtenido=? WHERE id=?')->execute([$status,$obs,$r['ejemplo_id']]);$pdo->commit();demo_reply(200,['ok'=>true]);
  case 'marcar':
   $id=(int)($data['id']??0);$field=($data['campo']??'')==='favorito'?'favorito':'archivado';$value=!empty($data['valor'])?1:0;$q=$pdo->prepare("UPDATE demo_ejemplo SET $field=? WHERE id=?");$q->execute([$value,$id]);demo_reply(200,['ok'=>true]);
  case 'importar':
   $e=$data['ejemplo']??null;if(!is_array($e)||($data['schema']??'')!=='preverix.demo.v1')demo_reply(422,['error'=>'Formato de exportación PREVERIX no reconocido.']);
   // Imported content is only saved as data. It cannot invoke SQL, PHP, tools or modules.
   $name=trim((string)($e['nombre']??''));if($name===''||mb_strlen($name)>200)demo_reply(422,['error'=>'Nombre inválido.']);
   $allowed=['descripcion','categoria','modulo','objetivo','texto_original','fuente_codigo','pregunta','resultado_esperado'];$limits=['descripcion'=>20000,'categoria'=>80,'modulo'=>80,'objetivo'=>20000,'texto_original'=>100000,'fuente_codigo'=>60,'pregunta'=>5000,'resultado_esperado'=>10000];$c=[];foreach($allowed as $k)$c[$k]=isset($e[$k])?mb_substr((string)$e[$k],0,$limits[$k]):null;$input=$e['datos_entrada']??null;if(is_string($input)){try{$input=json_decode($input,true,32,JSON_THROW_ON_ERROR);}catch(Throwable $x){demo_reply(422,['error'=>'JSON de entrada inválido.']);}}if($input!==null&&!is_array($input))demo_reply(422,['error'=>'datos_entrada debe ser un objeto JSON.']);if(isset($e['dia'])&&$e['dia']!==null&&((int)$e['dia']<1||(int)$e['dia']>5))demo_reply(422,['error'=>'Día fuera del rango disponible (1–5).']);$tools=is_array($e['herramientas']??null)?array_slice($e['herramientas'],0,20):[];$fingerprint=hash('sha256',json_encode([$name,$c,$input,$tools],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));$existing=$pdo->prepare('SELECT id,codigo FROM demo_ejemplo WHERE huella=? AND archivado=0 LIMIT 1');$existing->execute([$fingerprint]);if($same=$existing->fetch())demo_reply(200,['ok'=>true,'duplicado'=>true,'id'=>(int)$same['id'],'codigo'=>$same['codigo'],'mensaje'=>'La definición importada ya existe; no se duplicó.']);$code=$e['codigo']??'DEMO-IMPORT';if(!preg_match('/^DEMO-[A-Z0-9._-]{3,55}$/',$code))$code='DEMO-IMPORT-'.strtoupper(bin2hex(random_bytes(4)));$exists=$pdo->prepare('SELECT id,codigo FROM demo_ejemplo WHERE codigo=?');$exists->execute([$code]);if($same=$exists->fetch())demo_reply(200,['ok'=>true,'duplicado'=>true,'id'=>(int)$same['id'],'codigo'=>$same['codigo'],'mensaje'=>'El código importado ya existe; no se duplicó.']);$q=$pdo->prepare("INSERT INTO demo_ejemplo(codigo,nombre,descripcion,categoria,dia,modulo,objetivo,texto_original,fuente_codigo,datos_entrada,pregunta,resultado_esperado,herramientas,simulado,huella) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)");$q->execute([$code,$name,$c['descripcion'],$c['categoria']?:'Ejercicio',isset($e['dia'])?(int)$e['dia']:null,$c['modulo'],$c['objetivo'],$c['texto_original'],$c['fuente_codigo'],$input===null?null:json_encode($input,JSON_UNESCAPED_UNICODE),$c['pregunta'],$c['resultado_esperado'],json_encode($tools,JSON_UNESCAPED_UNICODE),$fingerprint]);demo_reply(201,['ok'=>true,'id'=>(int)$pdo->lastInsertId(),'codigo'=>$code,'mensaje'=>'JSON importado como datos DEMO; no se ejecutó.']);
  default: demo_reply(400,['error'=>'Acción no reconocida.']);
 }
} catch(Throwable $error) { if($pdo->inTransaction())$pdo->rollBack();error_log('[PREVERIX][Demo] '.$error->getMessage());demo_reply(500,['error'=>'No se pudo completar la operación de biblioteca.']); }
