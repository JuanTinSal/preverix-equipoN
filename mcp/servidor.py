"""Servidor MCP de PREVERIX con herramientas MySQL exclusivamente de lectura."""

import json
import logging
import os
import re
import shutil
import subprocess
import sys
from collections.abc import Mapping
from pathlib import Path
from typing import Any, cast

import mysql.connector
from mysql.connector.abstracts import MySQLConnectionAbstract
from mysql.connector.cursor import MySQLCursor, MySQLCursorDict
from mysql.connector.pooling import PooledMySQLConnection
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP


MySQLConnectionType = MySQLConnectionAbstract | PooledMySQLConnection

ROOT = Path(__file__).resolve().parents[1]
load_dotenv(ROOT / ".env")
PHP_AUDITOR = ROOT / "mcp" / "auditoria_cli.php"
EXPEDIENTE_R01_ID = 1

FAMILIAS = ("compras de bienes", "contratos", "materiales y almacenes")
NIVELES = ("gerencia", "jefatura", "profesional")
ACCIONES_R01 = (
    "Registro",
    "Categoría",
    "Interlocutor",
    "Presentación",
    "Evaluación",
    "Solicitud de cotización",
)
EVIDENCIA_CONFIRMADA = "Confirmado por el cliente"
EVIDENCIA_PENDIENTE = "Pendiente"

logging.basicConfig(stream=sys.stderr, level=logging.INFO)
logger = logging.getLogger("preverix.mcp")
mcp = FastMCP("preverix")


def _redactar_credenciales(mensaje: str) -> str:
    for valor in (
        os.getenv("MCP_DB_PASS", ""),
        os.getenv("MCP_DB_USER", ""),
    ):
        if valor:
            mensaje = mensaje.replace(valor, "[redactado]")
    return mensaje


def _normalizar_grant(grant: str) -> str:
    grant = grant.replace("`", "").replace("'", "").replace('"', "")
    return re.sub(r"\s+", " ", grant).strip().upper()


def _validar_grants(grants: list[str]) -> None:
    normalizados = [_normalizar_grant(grant) for grant in grants]
    grantable = [("WITH GRANT OPTION" in grant) for grant in normalizados]
    uso_global = [
        grant.startswith("GRANT USAGE ON *.* TO ")
        for grant in normalizados
    ]
    lectura_bd = [
        grant.startswith("GRANT SELECT ON PREVERIX.* TO ")
        for grant in normalizados
    ]
    if (
        len(normalizados) != 2
        or sum(uso_global) != 1
        or sum(lectura_bd) != 1
        or any(grantable)
    ):
        raise RuntimeError(
            "SHOW GRANTS no confirma permisos exclusivos de USAGE y SELECT sobre preverix.*."
        )


def _validar_cuenta_lectura(
    conexion: MySQLConnectionType, usuario_configurado: str
) -> None:
    cursor = cast(MySQLCursor, conexion.cursor())
    try:
        cursor.execute("SELECT CURRENT_USER()")
        fila_usuario = cursor.fetchone()
        if not fila_usuario:
            raise RuntimeError("MySQL no devolvió CURRENT_USER().")
        usuario_actual = str(fila_usuario[0]).split("@", 1)[0].strip("'` ")
        if usuario_actual.casefold() != usuario_configurado.casefold():
            raise RuntimeError(
                "La identidad autenticada por MySQL no coincide con MCP_DB_USER."
            )

        cursor.execute("SHOW GRANTS FOR CURRENT_USER()")
        grants = [str(fila[0]) for fila in cursor.fetchall()]
        _validar_grants(grants)
    finally:
        cursor.close()


def _conectar() -> MySQLConnectionType:
    """Conecta usando exclusivamente las credenciales MCP locales."""
    usuario = os.getenv("MCP_DB_USER", "").strip()
    contrasena = os.getenv("MCP_DB_PASS", "")
    if not usuario or not contrasena:
        raise RuntimeError(
            "Configura MCP_DB_USER y MCP_DB_PASS en el archivo .env local."
        )
    if usuario.casefold() != "preverix_mcp_ro":
        raise RuntimeError(
            "MCP_DB_USER debe ser la cuenta exclusiva preverix_mcp_ro."
        )

    conexion = None
    try:
        conexion = mysql.connector.connect(
            host=os.getenv("DB_HOST", "localhost"),
            port=int(os.getenv("DB_PORT", "3306")),
            database=os.getenv("DB_NAME", "preverix"),
            user=usuario,
            password=contrasena,
            connection_timeout=5,
        )
        _validar_cuenta_lectura(conexion, usuario)
        logger.info("SHOW GRANTS confirmó el acceso exclusivo de lectura.")
        return conexion
    except RuntimeError:
        if conexion is not None:
            conexion.close()
        raise
    except mysql.connector.Error as error:
        if conexion is not None:
            conexion.close()
        detalle = _redactar_credenciales(str(error))
        logger.error("Falló la conexión MCP MySQL: %s", detalle)
        raise RuntimeError(f"Error de conexión MCP MySQL: {detalle}") from error


def _cursor_diccionario(conexion: MySQLConnectionType) -> MySQLCursorDict:
    return cast(MySQLCursorDict, conexion.cursor(dictionary=True))


def _fila_diccionario(cursor: MySQLCursorDict) -> dict[str, Any] | None:
    return cast(dict[str, Any] | None, cursor.fetchone())


def _filas_diccionario(cursor: MySQLCursorDict) -> list[dict[str, Any]]:
    return cast(list[dict[str, Any]], cursor.fetchall())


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


def _php_ejecutable() -> str:
    configurado = os.getenv("PREVERIX_PHP_BIN", "").strip()
    if configurado:
        ruta_configurada = Path(configurado)
        if ruta_configurada.is_file():
            return str(ruta_configurada)
        encontrado = shutil.which(configurado)
        if encontrado:
            return encontrado
        raise RuntimeError(
            "PREVERIX_PHP_BIN está configurado, pero no apunta a un ejecutable PHP."
        )

    encontrado = shutil.which("php")
    if encontrado:
        return encontrado

    php_xampp = Path(r"C:\xampp\php\php.exe")
    if php_xampp.is_file():
        return str(php_xampp)

    raise RuntimeError(
        "No se encontró PHP CLI; define PREVERIX_PHP_BIN o agrega PHP al PATH."
    )


def _ejecutar_auditoria_php() -> dict[str, Any]:
    usuario = os.getenv("MCP_DB_USER", "").strip()
    contrasena = os.getenv("MCP_DB_PASS", "")
    if not usuario or not contrasena:
        raise RuntimeError(
            "Configura MCP_DB_USER y MCP_DB_PASS en el archivo .env local."
        )
    if usuario.casefold() != "preverix_mcp_ro":
        raise RuntimeError(
            "MCP_DB_USER debe ser la cuenta exclusiva preverix_mcp_ro."
        )
    if not PHP_AUDITOR.is_file():
        raise RuntimeError("No se encontró el puente PHP del auditor determinista.")

    entorno = {
        "PATH": os.getenv("PATH", ""),
        "SystemRoot": os.getenv("SystemRoot", ""),
        "TEMP": os.getenv("TEMP", ""),
        "TMP": os.getenv("TMP", ""),
        "DB_HOST": os.getenv("DB_HOST", "localhost"),
        "DB_PORT": os.getenv("DB_PORT", "3306"),
        "DB_NAME": os.getenv("DB_NAME", "preverix"),
        "MCP_DB_USER": usuario,
        "MCP_DB_PASS": contrasena,
    }
    ejecutable = _php_ejecutable()
    try:
        proceso = subprocess.run(
            [ejecutable, str(PHP_AUDITOR)],
            cwd=ROOT,
            env=entorno,
            capture_output=True,
            text=True,
            encoding="utf-8",
            timeout=30,
            check=False,
        )
    except subprocess.TimeoutExpired as error:
        raise RuntimeError(
            "El auditor PHP superó el límite de 30 segundos."
        ) from error
    except OSError as error:
        detalle = _redactar_credenciales(str(error))
        raise RuntimeError(
            f"No se pudo iniciar PHP CLI para el auditor: {detalle}"
        ) from error

    if proceso.returncode != 0:
        detalle = proceso.stderr.strip() or (
            f"PHP terminó con código {proceso.returncode}."
        )
        detalle = _redactar_credenciales(detalle)
        logger.error("Falló la consulta MCP al auditor PHP: %s", detalle)
        raise RuntimeError(f"No se pudo consultar el auditor: {detalle}")

    try:
        resultado = json.loads(proceso.stdout)
    except json.JSONDecodeError as error:
        raise RuntimeError(
            "El puente PHP no devolvió un JSON válido del auditor."
        ) from error
    if not isinstance(resultado, dict):
        raise RuntimeError("El auditor PHP no devolvió un objeto JSON.")
    celdas = resultado.get("celdas")
    if (
        not isinstance(celdas, list)
        or len(celdas) != 9
        or not isinstance(resultado.get("vacios"), list)
    ):
        raise RuntimeError(
            "El auditor PHP no devolvió el contrato esperado de nueve celdas."
        )
    return resultado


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
        cursor = _cursor_diccionario(conexion)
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


@mcp.tool()
def ver_vacios() -> dict[str, Any]:
    """Devuelve las nueve celdas del auditor determinista PHP/MySQL."""
    return _ejecutar_auditoria_php()


@mcp.tool()
def ver_expediente() -> dict[str, Any]:
    """Devuelve el expediente R01 y sus seis acciones con estado."""
    conexion = _conectar()
    cursor = None
    try:
        conexion.start_transaction(readonly=True)
        cursor = _cursor_diccionario(conexion)
        cursor.execute(
            """
            SELECT
                e.id,
                o.razon_social AS cliente,
                e.oferta,
                e.ruta,
                e.objetivo
            FROM expediente e
            JOIN organizacion o ON o.id = e.organizacion_id
            WHERE e.id = %s
            LIMIT 1
            """,
            (EXPEDIENTE_R01_ID,),
        )
        expediente = _fila_diccionario(cursor)
        if expediente is None:
            raise RuntimeError(
                f"No existe el expediente R01 con ID {EXPEDIENTE_R01_ID}."
            )

        cursor.execute(
            """
            SELECT id, paso, estado
            FROM accion
            WHERE expediente_id = %s
            ORDER BY id
            """,
            (int(expediente["id"]),),
        )
        filas_accion = _filas_diccionario(cursor)
        if len(filas_accion) != len(ACCIONES_R01):
            raise RuntimeError(
                "El expediente R01 debe tener exactamente seis acciones; "
                f"MySQL devolvió {len(filas_accion)}."
            )

        acciones = [
            {
                "id": int(fila["id"]),
                "categoria": categoria,
                "paso": fila["paso"],
                "estado": fila["estado"],
            }
            for categoria, fila in zip(ACCIONES_R01, filas_accion, strict=True)
        ]
        return _serializar(
            {
                "codigo_expediente": f"EXP-{int(expediente['id']):04d}",
                "cliente": expediente["cliente"],
                "oferta_comercial": expediente["oferta"],
                "ruta": expediente["ruta"],
                "objetivo": expediente["objetivo"],
                "acciones": acciones,
            }
        )
    except mysql.connector.Error as error:
        detalle = _redactar_credenciales(str(error))
        logger.error("Falló la consulta del expediente R01: %s", detalle)
        raise RuntimeError(f"No se pudo consultar el expediente R01: {detalle}") from error
    finally:
        if cursor is not None:
            cursor.close()
        conexion.close()


def _afirmacion_publica(fila: Mapping[str, Any]) -> dict[str, Any]:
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
        cursor = _cursor_diccionario(conexion)

        if coincidencia_cargo is not None:
            sujeto_tipo = "cargo"
            sujeto_id = int(coincidencia_cargo.group(1))
            cursor.execute(
                "SELECT id, titulo_original AS sujeto "
                "FROM cargo WHERE id = %s LIMIT 1",
                (sujeto_id,),
            )
            cargo = _fila_diccionario(cursor)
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
            persona = _fila_diccionario(cursor)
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
            _afirmacion_publica(fila) for fila in _filas_diccionario(cursor)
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
