# PREVERIX – Auditoría automatizada

Importa `flujo_auditoria.json` desde n8n. El archivo tiene cinco nodos y no incluye secretos ni credenciales funcionales.

## Preparación privada

1. En `app/config/config.php` (archivo local excluido de Git), agrega `n8n_api_token` con un valor aleatorio de al menos 32 caracteres. No lo escribas en este archivo ni en el workflow exportado. También puede configurarse en PHP como `PREVERIX_N8N_API_TOKEN`.
2. En n8n crea una credencial **Header Auth** llamada `PREVERIX n8n Bearer token`, con encabezado `Authorization` y valor `Bearer <mismo secreto>`. Asigna esa credencial a los nodos HTTP de auditoría e informe.
3. Crea una credencial **Header Auth** llamada `PREVERIX Gemini API key`, con encabezado `x-goog-api-key` y la clave de Gemini. Asígnala solo al nodo Gemini.
4. Inicia Apache y MySQL en XAMPP. Aplica `database/migrations/20261209_dia5_informes_auditoria.sql` una vez a la base `preverix`.
5. En n8n local, importa y ejecuta manualmente el flujo. Las URLs de localhost presuponen que n8n y XAMPP comparten host. Si n8n corre dentro de contenedor, cambia `localhost` por el nombre de host accesible de XAMPP y confirma la ruta desde el contenedor.

La API no permite acceso anónimo. La autenticación es Bearer y se compara en tiempo constante; el navegador nunca recibe el token. El endpoint de informes valida las nueve celdas y un resumen de hasta 1000 caracteres antes de guardar. El resumen se almacena como texto de datos, nunca se ejecuta como instrucción.

En n8n alojado en nube, `localhost` apunta al propio servicio n8n y no a XAMPP. No se configuró ni probó una instancia cloud ni ngrok en este entorno. Antes de cualquier túnel temporal debe habilitarse autenticación Bearer, restringirse duración y acceso y comprobarse que no se publica phpMyAdmin ni MySQL; no se abrió un túnel durante esta tarea.
