# Guía de grabación — video Día 4 (4:00)

## Preparación

- Duración final: **4 minutos exactos**. Usa un temporizador y respeta los
  intervalos indicados; termina cada sección antes de cambiar de pantalla.
- Graba la pantalla completa o una ventana maximizada, con audio claro y sin
  cortes que alteren el orden de las pruebas. Configura zoom legible antes de
  grabar.
- Abre el proyecto existente en VS Code, la aplicación PREVERIX, esta guía,
  `docs/pruebas-dia4.md`, `docs/bitacora-dia4.md` y una terminal en la raíz.
- Cierra o tapa gestores de contraseñas y archivos privados. Nunca muestres
  `.env`, claves API, contraseñas, tokens ni credenciales en la grabación.
- La auditoría actual tiene E1–E5 bloqueadas. No ejecutes una extracción de
  demostración, no pegues respuestas inventadas y no presentes pruebas unitarias
  como llamadas reales a Gemini, MySQL o MCP.
- Si haces una nueva ejecución real antes de grabar, actualiza primero la tabla
  E1–E5 con evidencia auténtica. No conserves el guion de bloqueo si el estado
  verificable cambió.

## Guion cronometrado

| Tiempo | Pantalla y acción | Narración sugerida |
|---|---|---|
| **0:00–0:20** | Mostrar la aplicación PREVERIX y su menú lateral. | “Este es el Día 4 de PREVERIX, el motor de IA. El principio que guía la implementación es: la IA propone y el código decide. Esta entrega no avanza al Día 5.” |
| **0:20–0:50** | Abrir **Evidencias** y mostrar los códigos de las fuentes DEMO A, B y C. No es necesario exponer todo el texto de C. | “Se registraron tres fuentes de prueba simuladas, identificadas con códigos DEMO. Se conservaron sus textos como datos no confiables y no se inventaron enlaces oficiales.” |
| **0:50–1:20** | Abrir **Extractor IA**. Mostrar el selector y el área de texto sin presionar **Extraer afirmaciones**. | “La pantalla permite seleccionar una fuente y revisar el texto. El extractor usa el prompt del estudiante y la respuesta pasa por el verificador antes de guardarse. En esta auditoría no llamé a Gemini: falta la configuración local de la clave.” |
| **1:20–1:55** | Mostrar en terminal las pruebas PHP y MCP locales; deja que cada comando termine y muestra su salida real. | “Estas son pruebas automatizadas locales: verifican el código sin invocar Gemini ni consultar la base MySQL mediante MCP. Sus resultados no se reportan como las pruebas end-to-end E1 a E5.” |
| **1:55–2:25** | Abrir `docs/bitacora-dia4.md` en la tabla VR-1 a VR-8. | “El verificador determinista implementa ocho reglas: contrato JSON, citas, estados, experiencia y vacantes, instrucciones incrustadas, duplicados y auditoría de descartes. Los estados son calculados por código; los descartes no crean registros secundarios.” |
| **2:25–2:55** | Mostrar `mcp/README.md` y `.vscode/mcp.json`. Señalar los nombres de las dos herramientas, sin revelar variables privadas. | “El servidor FastMCP usa transporte stdio y ofrece exactamente dos herramientas de lectura: buscar cargos y ver afirmaciones. Está preparado para una cuenta MySQL exclusiva de solo lectura; no se ejecuta con root.” |
| **2:55–3:30** | Abrir `docs/pruebas-dia4.md` y recorrer la tabla E1–E5, incluida la observación MCP real. | “E1 a E4 permanecen bloqueadas porque no hubo una llamada real a Gemini. En E5, buscar_cargos devolvió un error de configuración al faltar las credenciales MCP. No se consultó MySQL; tampoco se ejecutaron SHOW GRANTS, ver_afirmaciones ni el INSERT de permisos. No invento conteos: están como N/D.” |
| **3:30–3:50** | Mostrar el apartado de configuración y evidencia pendiente en `docs/pruebas-dia4.md`. | “Para completar la auditoría se deben configurar las claves de forma local, repetir las pruebas desde la aplicación y el cliente MCP de VS Code, y registrar las respuestas observadas. Las credenciales no deben aparecer en Git ni en el video.” |
| **3:50–4:00** | Volver a la pantalla de la aplicación o al título del proyecto. | “El Día 4 queda preparado y documentado con sus bloqueos explícitos. No se han simulado resultados ni implementado funciones del Día 5.” |

## Comandos locales que se pueden mostrar

Ejecuta estos comandos desde la raíz, durante el intervalo 1:20–1:55. No
continúes la narración hasta ver el resultado del comando:

```powershell
php tests\extractor_test.php
php tests\afirmacion_test.php
.\.venv\Scripts\python.exe -m unittest discover -s tests -p "test_mcp_servidor.py"
```

Si un comando no está disponible o falla, muestra el error y descríbelo como
fallido/bloqueado; no reemplaces su salida en edición. Estos comandos no
demuestran que Gemini, Groq o la conexión MCP a MySQL hayan funcionado.

## Lista de control final

- [ ] Duración final 4:00.
- [ ] Se ve PREVERIX y se conserva su navegación actual.
- [ ] Se distingue el resultado de pruebas automatizadas del de E1–E5.
- [ ] Las pruebas sin ejecución real permanecen bloqueadas y sus cantidades N/D.
- [ ] No se muestran `.env`, contraseñas, claves, tokens ni datos privados.
- [ ] No se muestran respuestas de IA inventadas ni una falsa denegación de INSERT.
- [ ] No se afirma que `SHOW GRANTS`, `ver_afirmaciones` o E1–E4 se ejecutaron.
- [ ] Se indica que el Día 5 está fuera del alcance.
