# Validación crítica
## A. Del D0 a la especificación
| D0 | Requisito original | ID estable |
|---|---|---|
| E01 | Cuando se intente guardar una afirmación sin fuente, el sistema debe rechazarla y registrar el motivo. | R-01 |
| E02 | Cuando se registre un cargo y una persona, el sistema debe almacenarlos como entidades separadas. | R-02 |
| E03 | Cuando una búsqueda no devuelva datos, el sistema debe declarar el vacío sin afirmar inexistencia. | R-03 |
| E04 | Cuando una fuente oficial del cliente respalde un atributo, el sistema debe permitir clasificarlo como confirmado por el cliente. | R-04 |
| E05 | Cuando dos fuentes se contradigan, el sistema debe conservar ambas y marcar el atributo como pendiente o en conflicto. | R-05 |
| E06 | Cuando se registre una evidencia, el sistema debe guardar por separado la fecha del dato y la fecha de consulta. | R-06 |
| E07 | Cuando se registre una persona simulada, el sistema debe exigir un identificador DEMO- y nombre ficticio. | R-07 |
| E08 | Cuando el usuario solicite el reporte R01, el sistema debe mostrar acciones sugeridas y vacíos pendientes. | R-08 |
## B. Trazabilidad de los ocho invariantes
| Invariante | Requisito | Elemento de diseño |
|---|---|---|
| INV-1 | R-01, R-12 | afirmacion.fuente_id |
| INV-2 | R-11 | cargo.titulo_original, idioma, traduccion |
| INV-3 | R-02 | persona, cargo, vinculo |
| INV-4 | R-06 | fuente.fecha_consulta, fecha_dato |
| INV-5 | R-04, R-05, R-11 | afirmacion.evidencia, vigencia; directorio |
| INV-6 | R-16 | afirmacion.anterior_id, version, historico |
| INV-7 | R-13, R-15 | contratos extractor y estratega |
| INV-8 | R-07 | persona.identificador, simulada |
## C. Cinco correcciones a resultados de Kiro
Estado general: las cinco correcciones fueron verificadas contra el D0, los steering y los invariantes, y aplicadas al repositorio el 2026-12-05 tras la autorización del estudiante. Cada una es comprobable en los archivos corregidos.
### C-1. Stack obligatorio — Comprobada
- Texto original de Kiro: exportación PDF sin mecanismo definido en design.md; en tech.md, No incorporar React, Node como stack de aplicación ni PostgreSQL junto a n8n para orquestación sin aclaración.
- Motivo: R-08 exige exportar el reporte a PDF con el stack restringido; n8n se ejecuta sobre Node y, sin aclaración, una corrección futura podría alterar el stack obligatorio.
- Resultado corregido y aplicado: design.md fija el PDF con librería PHP sin framework (FPDF) y la nota de que n8n es orquestación, no stack; tech.md incorpora ambas notas y la política de fallo de Gemini.
### C-2. Cargo separado de persona — Comprobada
- Texto original de Kiro (design.md, INV-2): duplicados se revisan por título exacto, sede y familia; CARGO sin campo area.
- Motivo: el D0 §D ordena comparar cargo, sede y área y advierte que un cargo puede figurar con distintos nombres; familia y área son conceptos distintos.
- Resultado corregido y aplicado: design.md deduplica por cargo, sede y área con campo cargo.area y revisión manual sin fusión automática; reglas-preverix.md regla 2 y R-11 recogidos.
### C-3. Fuente obligatoria — Comprobada
- Texto original de Kiro: R-12 exigía fuente válida sin definirla; FUENTE sin campo de tipo; Confirmado por el cliente sin regla de fuente oficial.
- Motivo: R-04 solo permite ese estado con fuente oficial del cliente; organizacion.dominio_oficial existía pero resultaba inaplicable.
- Resultado corregido y aplicado: fuente.tipo (oficial del cliente, externa, otra) en el ER; regla de coincidencia con dominio_oficial en INV-5; fuente válida definida en R-12.
### C-4. Historial sin sobrescritura — Comprobada
- Texto original de Kiro (ADR-002): una fila por versión, con anterior_id y transacción, sin unicidad, sin conservación de conflictos y sin definición de versión vigente.
- Motivo: E05 exige conservar ambas afirmaciones contradictorias; INV-6 exige una transacción verificable que marque la anterior como histórica.
- Resultado corregido y aplicado: ADR-002 con anterior_id UNIQUE, transacción, vigente como mayor versión no histórica y conflictos como afirmaciones distintas.
### C-5. Alcance y privacidad — Comprobada
- Texto original de Kiro: requirements.md sin sección de exclusiones; exclusiones de correos y pagos sin origen en el D0.
- Motivo: el alcance confirmado excluye búsqueda masiva, redes sociales, correos, mensajes automáticos, varios clientes, pagos, mapa interactivo avanzado e investigación automática de vacíos, y debe quedar registrado.
- Resultado corregido y aplicado: sección 3 de requirements.md con las ocho exclusiones y su origen; product.md registra lo mismo.
## D. Uso de IA
- ChatGPT: apoyo inicial; adaptó la especificación al Word del Día 1 (D0) y a la guía del Día 2. Solicitud literal:
> Ok, ahora continua con lo indicado del Día 2, usa de base y guía el documento word llamado: "Reto PREVERIX - Documento 2 - Día 2 Especificar y diseñar" para completar la actividad solicitada en base al DIA 1 del word llamado: "Dia 01 PREVERIX D0" para el día de hoy permiteme descargar el archivo .zip y los promts para pegar en Kiro
- Kiro: análisis, contraste con el D0, los steering y los ocho invariantes; corrección y aplicación de los archivos tras la autorización del estudiante.
### Prompts ejecutados en Kiro (literales)
1. (dos veces) Lee docs/D0.pdf y los cuatro archivos de .kiro/steering. Contrasta el alcance, stack, reglas e invariantes con el D0. Conserva las decisiones estándar, desde cero y PDF, y las tres familias de investigación. Muestra errores reales y propuestas antes de editar. No implementes código.
2. (tres veces) Crea o revisa la especificación preverix-pmv siguiendo los archivos de steering. PREVERIX ayuda al encargado de ventas del proveedor FRP a conocer Minera Las Bambas, identificar un cargo o canal pertinente y avanzar hacia una primera RFQ oficial. Limita el alcance a ficha, base de evidencias, directorio y mapa, extractor, auditor y estratega. Excluye búsqueda masiva, redes sociales, correos, mensajes automáticos, varios clientes, pagos, mapa interactivo avanzado e investigación automática de vacíos. Conserva E01–E08 del D0 como R-01–R-08. Revisa los 16 requisitos, dos por componente como mínimo, historias de usuario, EARS en español y criterios comprobables para los ocho invariantes. Muestra cambios antes de aplicar.
3. (dos veces) Revisa design.md: C4 contexto y contenedores en Mermaid, ER de nueve entidades, restricciones INV-1 a INV-8, tres contratos JSON de entrada y salida y seis pantallas. Verifica sintaxis Mermaid y coherencia con requirements.md. Conserva las prioridades y consultas bilingües del D0 sin ejecutarlas. Respeta PHP/MySQL/XAMPP, HTML/CSS/JS sin frameworks, Gemini JSON, MCP Python solo lectura y n8n. No implementes código.
4. Genera o actualiza tasks.md desde requirements.md y design.md con dependencias e IDs completos. Deja todas las tareas pendientes. Revisa los dos ADR: fuente obligatoria en PHP y MySQL, e historial mediante versiones. Cada ADR debe tener contexto, decisión, alternativas descartadas y consecuencias. No ejecutes tareas.
5. (dos veces) Contrasta el repositorio con el D0 y los ocho invariantes. Revisa los cambios reales de esta sesión; registra en docs/validacion.md cinco correcciones comprobadas a resultados de Kiro, cada una con texto original, motivo y resultado corregido. Si no existen cinco, indica las pendientes y no inventes. Registra literalmente los prompts ejecutados y declara ChatGPT como apoyo inicial. Comprueba los 13 archivos, enlaces README, .gitignore con .env y ausencia de claves. No programes ni publiques todavía.
6. (dos veces) Actúa como un evaluador académico del curso de Inteligencia Artificial del VI ciclo de Ingeniería de Sistemas de la Universidad Nacional de Cañete. Realiza una auditoría exhaustiva del proyecto PREVERIX correspondiente exclusivamente al Día 2, tomando como base docs/D0.pdf y los archivos de steering, especificación y documentación. [Criterios 1 a 6, comprobaciones, tabla con criterio, evidencia, puntaje, error y corrección, aplicación tras aprobación, puntaje sobre 20 y pendientes antes de GitHub.]
7. (una vez) Actúa como un especialista en arquitectura de software, ingeniería de requisitos e inteligencia artificial. Trabaja sobre mi proyecto PREVERIX. [Estructura obligatoria, contenido de cada archivo, coherencia con el Día 1, estilo, validación crítica, evaluación según rúbrica, resultado final con cambios directos en los archivos, árbol de carpetas, tabla de cumplimiento, sin programar el Día 3 ni publicar sin autorización.]
## E. Comprobación del repositorio (2026-12-05, tras la aplicación)
- 13 archivos confirmados: .gitignore, README.md, .kiro/steering/product.md, .kiro/steering/reglas-preverix.md, .kiro/steering/structure.md, .kiro/steering/tech.md, .kiro/specs/preverix-pmv/requirements.md, .kiro/specs/preverix-pmv/design.md, .kiro/specs/preverix-pmv/tasks.md, docs/D0.pdf, docs/validacion.md, docs/adr/ADR-001-fuente-obligatoria.md, docs/adr/ADR-002-historial.md.
- README: 12 enlaces verificados; todos apuntan a archivos existentes.
- .gitignore: incluye .env, .env.* y !.env.example; sin claves en el repositorio (búsqueda de patrones API_KEY, SECRET, TOKEN, PASSWORD, GEMINI y prefijos AIza sin hallazgos).
- Invariantes: los ocho respaldados; INV-2 e INV-5 corregidos en design.md y reglas-preverix.md.
- Especificación: 16 requisitos, dos o más por componente, E01–E08 conservados como R-01–R-08; exclusiones registradas.
- Sin implementación de código ni publicación; Git sin inicializar.
## Notas de origen
El D0.pdf se convirtió desde el Word entregado por Juan Pedro, ajustando únicamente la maquetación a cuatro páginas. El original no contiene sección G ni número de equipo; confirmar y completar con información real si corresponde. No se recibieron observaciones docentes para incorporar.
