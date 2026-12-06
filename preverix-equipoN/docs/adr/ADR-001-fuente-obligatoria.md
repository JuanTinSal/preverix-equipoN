# ADR-001 — Fuente obligatoria
## Contexto
No queremos que una afirmación sin respaldo llegue al directorio (R-01, INV-1; E01 del D0).
## Decisión
Control doble. PHP valida que fuente_id esté presente antes de guardar y, si falta, rechaza y registra el motivo sin exponer secretos. MySQL refuerza con afirmacion.fuente_id NOT NULL y FK, y fuente.fecha_consulta NOT NULL.
## Alternativas descartadas
Solo PHP: otro acceso podría omitir la validación. Solo MySQL: mensajes poco claros y falta de validación semántica. Motivo en un log separado: complica auditar el rechazo desde la aplicación.
## Consecuencias
Mayor consistencia y mensajes útiles; se mantienen dos controles y sus pruebas.
