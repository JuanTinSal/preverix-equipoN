"""Servidor MCP de PREVERIX con herramientas MySQL exclusivamente de lectura."""

import json
import logging
import os
import re
import sys
from pathlib import Path
from typing import Any

import mysql.connector
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP


ROOT = Path(__file__).resolve().parents[1]
load_dotenv(ROOT / ".env")

FAMILIAS = ("compras de bienes", "contratos", "materiales y almacenes")
NIVELES = ("gerencia", "jefatura", "profesional")
EVIDENCIA_CONFIRMADA = "Confirmado por el cliente"
EVIDENCIA_PENDIENTE = "Pendiente"

logging.basicConfig(stream=sys.stderr, level=logging.INFO)
logger = logging.getLogger("preverix.mcp")
mcp = FastMCP("preverix")


def _conectar() -> mysql.connector.MySQLConnection:
    """Conecta usando exclusivamente las credenciales MCP locales."""
    usuario = os.getenv("MCP_DB_USER", "").strip()
    contrasena = os.getenv("MCP_DB_PASS", "")
    if not usuario or not contrasena:
        raise RuntimeError(
            "Configura MCP_DB_USER y MCP_DB_PASS en el archivo .env local."
        )

    return mysql.connector.connect(
        host=os.getenv("DB_HOST", "localhost"),
        port=int(os.getenv("DB_PORT", "3306")),
        database=os.getenv("DB_NAME", "preverix"),
        user=usuario,
        password=contrasena,
        connection_timeout=5,
    )


def _serializar(valor: Any) -> Any:
    """Normaliza fechas y tipos MySQL a valores JSON."""
    return json.loads(json.dumps(valor, default=str, ensure_ascii=False))


def _estado_evidencia(evidencia: str, tipo_fuente: str) -> str:
    if (
        evidencia == EVIDENCIA_CONFIRMADA
        and tipo_fuente != "oficial del cliente"
    ):
        return EVIDENCIA_PENDIENTE
    return evidencia


def _estado_vigencia(vigencia: str, fecha_dato: Any) -> str:
    return EVIDENCIA_PENDIENTE if fecha_dato is None else vigencia


def _ejecutar_lectura(
    cursor: Any, consulta: str, parametros: tuple[Any, ...]
) -> list[dict[str, Any]]:
    cursor.execute(consulta, parametros)
    return cursor.fetchall()


@mcp.tool()
def buscar_cargos(
    familia: str | None = None,
    nivel: str | None = None,
    solo_sin_titular: bool = False,
) -> dict[str, Any]:
    """Busca cargos por familia/nivel y, opcionalmente, sin titular activo."""
    if familia is not None and familia not in FAMILIAS:
        raise ValueError(f"familia debe ser una de estas opciones: {', '.join(FAMILIAS)}.")
    if nivel is not None and nivel not in NIVELES:
        raise ValueError(f"nivel debe ser una de estas opciones: {', '.join(NIVELES)}.")
    if type(solo_sin_titular) is not bool:
        raise ValueError("solo_sin_titular debe ser booleano.")

    condiciones: list[str] = []
    parametros: list[Any] = []
    if familia is not None:
        condiciones.append("c.familia = %s")
        parametros.append(familia)
    if nivel is not None:
        condiciones.append("c.nivel = %s")
        parametros.append(nivel)
    if solo_sin_titular:
        condiciones.append(
            """NOT EXISTS (
                SELECT 1
                FROM vinculo v
                WHERE v.cargo_id = c.id
                  AND v.organizacion_id = c.organizacion_id
                  AND (v.fin IS NULL OR v.fin >= CURDATE())
            )"""
        )

    where_sql = " WHERE " + " AND ".join(condiciones) if condiciones else ""
    consulta = f"""
        SELECT
            c.id,
            c.titulo_original,
            c.traduccion,
            c.familia,
            c.nivel,
            NOT EXISTS (
                SELECT 1
                FROM vinculo v
                WHERE v.cargo_id = c.id
                  AND v.organizacion_id = c.organizacion_id
                  AND (v.fin IS NULL OR v.fin >= CURDATE())
            ) AS sin_titular,
            COALESCE((
                SELECT CASE
                    WHEN a.evidencia = %s AND f.tipo <> 'oficial del cliente'
                    THEN %s
                    ELSE a.evidencia
                END
                FROM afirmacion a
                JOIN fuente f ON f.id = a.fuente_id
                WHERE a.sujeto_tipo = 'cargo'
                  AND a.sujeto_id = c.id
                  AND a.historico = 0
                ORDER BY a.id DESC
                LIMIT 1
            ), %s) AS evidencia
        FROM cargo c
        {where_sql}
        ORDER BY c.familia, c.nivel, c.id
    """
    parametros_completos = [
        EVIDENCIA_CONFIRMADA,
        EVIDENCIA_PENDIENTE,
        EVIDENCIA_PENDIENTE,
        *parametros,
    ]

    conexion = _conectar()
    cursor = None
    try:
        conexion.start_transaction(readonly=True)
        cursor = conexion.cursor(dictionary=True)
        filas = _ejecutar_lectura(cursor, consulta, tuple(parametros_completos))
        cargos = [
            {
                "codigo": f"CARGO-{int(fila['id']):04d}",
                "titulo_original": fila["titulo_original"],
                "traduccion": fila["traduccion"],
                "familia": fila["familia"],
                "nivel": fila["nivel"],
                "sin_titular": bool(fila["sin_titular"]),
                "evidencia": fila["evidencia"],
            }
            for fila in filas
        ]
        return _serializar({"total": len(cargos), "cargos": cargos})
    except mysql.connector.Error as error:
        logger.exception("Falló la búsqueda de cargos en MySQL.")
        raise RuntimeError(
            "No se pudieron consultar los cargos; revisa la conexión y permisos."
        ) from error
    finally:
        if cursor is not None:
            cursor.close()
        conexion.close()


def _afirmacion_publica(fila: dict[str, Any]) -> dict[str, Any]:
    fecha_dato = fila["fecha_dato"]
    return {
        "id": fila["id"],
        "atributo": fila["atributo"],
        "valor": fila["valor"],
        "texto_literal": fila["texto_literal"],
        "evidencia_registrada": fila["evidencia"],
        "evidencia": _estado_evidencia(fila["evidencia"], fila["fuente_tipo"]),
        "vigencia_registrada": fila["vigencia"],
        "vigencia": _estado_vigencia(fila["vigencia"], fecha_dato),
        "version": fila["version"],
        "historico": bool(fila["historico"]),
        "fuente": {
            "id": fila["fuente_id"],
            "codigo": fila["fuente_codigo"],
            "tipo": fila["fuente_tipo"],
            "autor": fila["fuente_autor"],
            "seccion": fila["fuente_seccion"],
            "enlace_documento": fila["fuente_enlace"],
            "simulada": bool(fila["fuente_simulada"]),
        },
        "fecha_consulta": fila["fecha_consulta"],
        "fecha_dato": fecha_dato,
    }


@mcp.tool()
def ver_afirmaciones(codigo: str) -> dict[str, Any]:
    """Devuelve afirmaciones y metadatos de fuente para un cargo o persona."""
    if not isinstance(codigo, str):
        raise ValueError("codigo debe ser texto.")
    codigo = codigo.strip()
    if not codigo or len(codigo) > 50:
        raise ValueError("codigo debe contener entre 1 y 50 caracteres.")

    coincidencia_cargo = re.fullmatch(r"CARGO-(\d{1,10})", codigo, re.IGNORECASE)
    if codigo.upper().startswith("CARGO-") and coincidencia_cargo is None:
        raise ValueError("El código de cargo debe tener el formato CARGO-0001.")

    conexion = _conectar()
    cursor = None
    try:
        conexion.start_transaction(readonly=True)
        cursor = conexion.cursor(dictionary=True)

        if coincidencia_cargo is not None:
            sujeto_tipo = "cargo"
            sujeto_id = int(coincidencia_cargo.group(1))
            cursor.execute(
                "SELECT id, titulo_original AS sujeto "
                "FROM cargo WHERE id = %s LIMIT 1",
                (sujeto_id,),
            )
            cargo = cursor.fetchone()
            if cargo is None:
                raise ValueError(f"No existe el cargo {codigo}.")
            nombre_sujeto = cargo["sujeto"]
            codigo_canonico = f"CARGO-{sujeto_id:04d}"
        else:
            cursor.execute(
                "SELECT id, identificador, nombre FROM persona "
                "WHERE identificador = %s LIMIT 1",
                (codigo,),
            )
            persona = cursor.fetchone()
            if persona is None:
                raise ValueError(f"No existe el cargo o persona {codigo}.")
            sujeto_tipo = "persona"
            sujeto_id = int(persona["id"])
            nombre_sujeto = persona["nombre"]
            codigo_canonico = persona["identificador"]

        cursor.execute(
            """
            SELECT
                a.id,
                a.atributo,
                a.valor,
                a.texto_literal,
                a.evidencia,
                a.vigencia,
                a.version,
                a.historico,
                f.id AS fuente_id,
                f.codigo AS fuente_codigo,
                f.tipo AS fuente_tipo,
                f.autor AS fuente_autor,
                f.seccion AS fuente_seccion,
                f.enlace_documento AS fuente_enlace,
                f.fecha_consulta,
                f.fecha_dato,
                f.simulada AS fuente_simulada
            FROM afirmacion a
            JOIN fuente f ON f.id = a.fuente_id
            WHERE a.sujeto_tipo = %s
              AND a.sujeto_id = %s
            ORDER BY a.historico ASC, a.version DESC, a.id DESC
            """,
            (sujeto_tipo, sujeto_id),
        )
        afirmaciones = [
            _afirmacion_publica(fila) for fila in cursor.fetchall()
        ]
        return _serializar(
            {
                "codigo": codigo_canonico,
                "sujeto_tipo": sujeto_tipo,
                "sujeto": nombre_sujeto,
                "total": len(afirmaciones),
                "afirmaciones": afirmaciones,
            }
        )
    except mysql.connector.Error as error:
        logger.exception("Falló la consulta de afirmaciones para %s.", codigo)
        raise RuntimeError(
            "No se pudieron consultar las afirmaciones; revisa la conexión y permisos."
        ) from error
    finally:
        if cursor is not None:
            cursor.close()
        conexion.close()


if __name__ == "__main__":
    mcp.run(transport="stdio")
