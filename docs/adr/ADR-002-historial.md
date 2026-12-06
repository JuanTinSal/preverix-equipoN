# ADR-002 — Historial de afirmaciones
## Contexto
Las fuentes cambian y necesitamos conservar lo que se conocía antes (R-16, INV-6; conflictos de E05).
## Decisión
Una fila por versión con anterior_id (UNIQUE cuando no es nulo) y una transacción que crea la versión siguiente y marca la anterior como histórica. La versión vigente es la de mayor número no histórica. Las contradicciones entre fuentes se conservan como afirmaciones distintas, nunca se sobrescriben.
## Alternativas descartadas
Sobrescribir pierde evidencia. Log separado complica consultar versiones. Historial embebido en una columna JSON impide consultar y versionar parcialmente.
## Consecuencias
Podemos revisar cambios y resolver conflictos con trazabilidad; aumenta el almacenamiento y exige control de concurrencia en la transacción.
