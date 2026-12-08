"""
PREVERIX — MCP (Model Context Protocol) de solo lectura
INV-7: solo SELECT; usuario MySQL restringido; sin escritura.
Stack: Python 3; libreria mysql-connector-python.
Implementacion completa en T-11.
"""

import os
import json
import sys

try:
    import mysql.connector
except ImportError:
    print(json.dumps({"error": "Instala mysql-connector-python: pip install mysql-connector-python"}))
    sys.exit(1)

# Tablas permitidas para consulta (solo las 9 del ER)
TABLAS_PERMITIDAS = {
    "organizacion", "cargo", "persona", "vinculo",
    "fuente", "afirmacion", "expediente", "celda_matriz", "accion",
}


def get_connection():
    """Conecta con el usuario restringido (solo SELECT)."""
    return mysql.connector.connect(
        host=os.getenv("DB_HOST", "localhost"),
        port=int(os.getenv("DB_PORT", 3306)),
        database=os.getenv("DB_NAME", "preverix"),
        user=os.getenv("MCP_DB_USER", "preverix_readonly"),
        password=os.getenv("MCP_DB_PASS", ""),
    )


def query(tabla: str, limit: int = 100) -> list:
    """
    Ejecuta un SELECT sobre una tabla permitida, sin aceptar SQL del solicitante.
    """
    if tabla not in TABLAS_PERMITIDAS:
        raise ValueError(f"Tabla no permitida: {tabla}")
    limite = int(limit)
    if not 1 <= limite <= 500:
        raise ValueError("El límite debe estar entre 1 y 500.")

    sql = f"SELECT * FROM `{tabla}`"
    sql += " LIMIT %s"

    conn = get_connection()
    try:
        cur = conn.cursor(dictionary=True)
        cur.execute(sql, (limite,))
        return cur.fetchall()
    finally:
        conn.close()


def handle_request(req: dict) -> dict:
    """
    Punto de entrada para n8n o cualquier orquestador.
    req = {"tabla": "cargo", "where": "organizacion_id = %s", "params": [1]}
    """
    try:
        tabla  = req.get("tabla", "")
        if "where" in req or "params" in req:
            raise ValueError("No se aceptan filtros SQL; consulta la tabla permitida completa.")
        limit  = int(req.get("limit", 100))
        rows   = query(tabla, limit)
        return {"ok": True, "rows": rows, "count": len(rows)}
    except ValueError as e:
        return {"ok": False, "error": str(e)}
    except Exception as e:
        return {"ok": False, "error": "Error interno del MCP."}


if __name__ == "__main__":
    # Ejemplo de uso por linea de comandos para pruebas:
    # echo '{"tabla":"celda_matriz"}' | python mcp.py
    raw = sys.stdin.read()
    try:
        req = json.loads(raw)
    except json.JSONDecodeError:
        req = {}
    result = handle_request(req)
    print(json.dumps(result, default=str, ensure_ascii=False))