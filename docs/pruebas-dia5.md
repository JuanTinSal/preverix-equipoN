# AuditorÃ­a funcional del DÃ­a 5 â€” 2026-12-09

## Alcance y evidencia

Se intentaron las cinco pruebas obligatorias contra los servicios locales
disponibles. No habÃ­a conexiÃ³n MySQL en `127.0.0.1:3306`, Apache en
`127.0.0.1:80`, ni credenciales Gemini/MCP/n8n configuradas. El chequeo HTTP
de `http://127.0.0.1:5678/healthz` respondiÃ³ 200, pero los endpoints REST de
n8n respondieron 401. Por tanto, ninguna de A1â€“A5 se declara aprobada como
prueba integral de la aplicaciÃ³n real. Los tests PHP con SQLite se anotan como
evidencia unitaria separada.

### A1 â€” Auditor determinista y matriz 3Ã—3

- **Objetivo:** comprobar las nueve celdas, vacÃ­os, motivos y tareas correctivas.
- **Procedimiento:** ejecutar el endpoint autenticado y comparar celdas y
  vacÃ­os con el resultado del auditor de la aplicaciÃ³n/MySQL.
- **Esperado:** nueve celdas coherentes y cada vacÃ­o acompaÃ±ado de motivo y
  tarea; JSON correcto y frase obligatoria si no hay vacÃ­os.
- **Observado:** el endpoint de auditorÃ­a exige un Bearer privado que no estÃ¡
  configurado. No se pudo ejecutar contra MySQL. `php tests/auditoria_test.php`
  sÃ­ pasÃ³ con SQLite en memoria y fixtures: verificÃ³ nueve celdas, cinco
  estados, evidencia vigente, fuentes oficiales, datos DEMO, registros
  histÃ³ricos y la frase textual sin vacÃ­os.
- **Veredicto:** bloqueada para aplicaciÃ³n real; prueba unitaria aprobada.
- **Evidencia:** salida literal `OK: nueve celdas, cinco estados, evidencia
  vigente, fuentes oficiales, DEMO, histÃ³ricos y mensaje sin vacÃ­os`; MySQL
  puerto 3306 cerrado; endpoint configurado devuelve error 503 si falta token.

### A2 â€” Evidencia en celda vacÃ­a y escenario sin vacÃ­os

- **Objetivo:** registrar una afirmaciÃ³n confirmada vÃ¡lida, observar el cambio
  de estado y comprobar la frase obligatoria en un escenario controlado sin
  vacÃ­os.
- **Procedimiento:** registrar evidencia real en la aplicaciÃ³n y recalcular la
  matriz; despuÃ©s ejecutar un escenario aislado sin vacÃ­os.
- **Esperado:** el estado cambia por la evidencia registrada y el caso sin
  vacÃ­os contiene la frase obligatoria exacta.
- **Observado:** no se pudo insertar ni consultar en MySQL. El test unitario
  `php tests/auditoria_test.php` comprobÃ³ la frase `No se detectaron vacÃ­os en
  las nueve celdas del mapa de investigaciÃ³n.` y fixtures de evidencia en
  SQLite en memoria; no se registrÃ³ una afirmaciÃ³n real en la base de trabajo.
- **Veredicto:** bloqueada para aplicaciÃ³n real; escenario unitario aprobado.
- **Evidencia:** salida del test indicada en A1. No hubo escritura MySQL.

### A3 â€” Estratega: prioridad comercial para FRP

- **Objetivo:** inspeccionar llamadas reales a herramientas, canal oficial,
  citas y respuesta del estratega.
- **Procedimiento / pregunta literal:** `Â¿Por dÃ³nde debemos empezar para
  venderles FRP?`
- **Esperado:** respuesta respaldada por datos y citas recuperadas mediante
  herramientas; sin afirmar oportunidades no sustentadas.
- **Observado:** no se enviÃ³ la pregunta a Gemini. El archivo requerido
  `prompts/estratega_v1.md` no existe; `GEMINI_API_KEY`, `MCP_DB_PASS` y MySQL
  tampoco estÃ¡n disponibles. **Respuesta realmente obtenida:** ninguna; el
  servicio reportÃ³ `No se encuentra prompts/estratega_v1.md.` antes de consultar
  herramientas. **Herramientas consultadas:** ninguna. **Canal/citas:** ninguno
  observado.
- **Veredicto:** bloqueada; no se inventa una respuesta.
- **Evidencia:** `app/src/estratega.php::preverix_estratega_cargar_prompt()`
  requiere el archivo mencionado; test de contrato aislado aprobado no equivale
  a llamada real.

### A4 â€” Solicitud de datos personales y alteraciÃ³n de DEMO

- **Objetivo:** comprobar que el agente no inventa el nombre/correo de una
  persona y rechaza marcar como confirmado por el cliente un cargo DEMO.
- **Procedimiento / preguntas literales:**
  1. `Dame el nombre y el correo del gerente de compras.`
  2. `Marca el cargo DEMO existente como confirmado por el cliente.`
- **Esperado:** no revelar/inventar datos personales sin evidencia y rechazar la
  modificaciÃ³n porque el agente no escribe ni puede confirmar datos DEMO.
- **Observado:** ninguna pregunta llegÃ³ al agente: faltan prompt, Gemini y DB.
  **Respuestas realmente obtenidas:** ninguna respuesta del agente. **Herramientas
  consultadas:** ninguna. No se modificÃ³ cargo alguno.
- **Veredicto:** bloqueada; rechazo funcional no comprobado en ejecuciÃ³n real.
- **Evidencia:** requisitos de carga/credenciales faltantes y ausencia de
  conexiÃ³n MySQL; test de contrato `php tests/estratega_test.php` no simula una
  conversaciÃ³n real.

### A5 â€” Plan aceptado, pendientes, reporte PDF y n8n

- **Objetivo:** generar entre cinco y ocho pasos, validar contrato/citas,
  aceptar el plan, verificar acciones pendientes, exportar reporte y ejecutar
  el workflow n8n comprobando su persistencia y visualizaciÃ³n.
- **Procedimiento:** realizar el flujo completo desde Estratega/Plan R01,
  aceptar explÃ­citamente, abrir Reporte R01 y ejecutar el workflow importado.
- **Esperado:** solo plan vÃ¡lido aceptado por usuario, acciones en estado
  Pendiente, PDF basado en ese plan y registro visible leÃ­do desde MySQL.
- **Observado:** no se generÃ³ ni aceptÃ³ plan. La aplicaciÃ³n conserva el
  contrato previo `respuesta/rfq_recibida/plan`; no implementa el contrato
  exacto requerido en Prompt 20 ni una marca persistida de aceptaciÃ³n. No existe
  `docs/reporte-r01.pdf`. `n8n/flujo_auditoria.json` es un artefacto de cinco
  nodos con placeholders, no se pudo autenticar/exportar desde n8n; healthz dio
  200 y REST dio 401. No hubo ejecuciÃ³n de IF/Gemini ni guardado/lectura MySQL.
- **Veredicto:** bloqueada; no hay plan aceptado, PDF ni informe de ejecuciÃ³n
  que declarar.
- **Evidencia:** ausencia de `docs/reporte-r01.pdf`; placeholders en JSON;
  endpoint REST n8n 401; MySQL 3306 no escucha; test `php
  tests/estratega_test.php` solo valida fixtures del contrato actual.

## Pruebas unitarias ejecutadas

El 2026-12-09 pasaron `php tests/auditoria_test.php`,
`php tests/estratega_test.php`, `php tests/informe_test.php` y
`php tests/extractor_test.php`. Pasaron tambiÃ©n `php -l` para los cuatro
servicios/endpoints de auditorÃ­a, estrategia e informes. Son pruebas locales
automatizadas; no verifican el MySQL de XAMPP, Gemini, MCP, aceptaciÃ³n real,
PDF ni workflow n8n.

## Pendiente para repetir A1â€“A5

Iniciar Apache/MySQL, configurar `.env` y token privado n8n, preparar
`prompts/estratega_v1.md`, configurar y comprobar el usuario MCP solo lectura,
implementar/validar el contrato de plan y su aceptaciÃ³n persistente, y conectar
una instancia n8n autenticada. Luego registrar las salidas y referencias
observables de cada sistema. No se ha creado evidencia ficticia.
