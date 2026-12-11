import importlib.util
import json
import subprocess
import unittest
from datetime import date
from pathlib import Path
from unittest.mock import patch


SERVER_PATH = Path(__file__).resolve().parents[1] / "mcp" / "servidor.py"
SPEC = importlib.util.spec_from_file_location("preverix_mcp_server", SERVER_PATH)
if SPEC is None or SPEC.loader is None:
    raise RuntimeError("No se pudo cargar el módulo MCP de PREVERIX.")
servidor = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(servidor)


class CursorFalso:
    def __init__(self, resultados: list[list[dict[str, object]]]) -> None:
        self.resultados = resultados
        self.actual: list[dict[str, object]] = []
        self.consultas: list[tuple[str, tuple[object, ...]]] = []

    def execute(self, consulta: str, parametros: tuple[object, ...]) -> None:
        self.consultas.append((consulta, parametros))
        self.actual = self.resultados.pop(0)

    def fetchall(self) -> list[dict[str, object]]:
        return self.actual

    def fetchone(self) -> dict[str, object] | None:
        return self.actual[0] if self.actual else None

    def close(self) -> None:
        pass


class ConexionFalsa:
    def __init__(self, resultados: list[list[dict[str, object]]]) -> None:
        self.cursor_falso = CursorFalso(resultados)
        self.solo_lectura = False
        self.cerrada = False

    def start_transaction(self, readonly: bool) -> None:
        self.solo_lectura = readonly

    def cursor(self, dictionary: bool) -> CursorFalso:
        if not dictionary:
            raise AssertionError("El cursor debe devolver filas por nombre de columna.")
        return self.cursor_falso

    def close(self) -> None:
        self.cerrada = True


class CursorPermisosFalso:
    def __init__(self, grants: list[str], usuario: str = "preverix_mcp_ro@localhost") -> None:
        self.grants = grants
        self.usuario = usuario
        self.ultima_consulta = ""
        self.consultas: list[str] = []
        self.cerrado = False

    def execute(self, consulta: str) -> None:
        self.ultima_consulta = consulta
        self.consultas.append(consulta)

    def fetchone(self) -> tuple[str]:
        return (self.usuario,)

    def fetchall(self) -> list[tuple[str]]:
        return [(grant,) for grant in self.grants]

    def close(self) -> None:
        self.cerrado = True


class ConexionPermisosFalsa:
    def __init__(self, grants: list[str]) -> None:
        self.cursor_falso = CursorPermisosFalso(grants)
        self.cerrada = False

    def cursor(self) -> CursorPermisosFalso:
        return self.cursor_falso

    def close(self) -> None:
        self.cerrada = True


class ServidorMcpTests(unittest.TestCase):
    def test_expone_exactamente_las_cuatro_herramientas_solicitadas(self) -> None:
        herramientas = {
            herramienta.name: herramienta
            for herramienta in servidor.mcp._tool_manager.list_tools()
        }
        self.assertEqual(
            set(herramientas),
            {"buscar_cargos", "ver_afirmaciones", "ver_vacios", "ver_expediente"},
        )
        self.assertEqual(
            set(herramientas["buscar_cargos"].parameters["properties"]),
            {"familia", "nivel", "solo_sin_titular"},
        )
        self.assertEqual(
            set(herramientas["ver_afirmaciones"].parameters["properties"]),
            {"codigo"},
        )
        self.assertEqual(
            herramientas["ver_vacios"].parameters["properties"],
            {},
        )
        self.assertEqual(
            herramientas["ver_expediente"].parameters["properties"],
            {},
        )

    def test_solo_acepta_grants_de_uso_y_select_sobre_preverix(self) -> None:
        servidor._validar_grants(
            [
                "GRANT USAGE ON *.* TO 'preverix_mcp_ro'@'localhost'",
                "GRANT SELECT ON `preverix`.* TO 'preverix_mcp_ro'@'localhost'",
            ]
        )
        with self.assertRaisesRegex(RuntimeError, "SHOW GRANTS"):
            servidor._validar_grants(
                [
                    "GRANT USAGE ON *.* TO 'preverix_mcp_ro'@'localhost'",
                    "GRANT SELECT, INSERT ON `preverix`.* TO 'preverix_mcp_ro'@'localhost'",
                ]
            )
        with self.assertRaisesRegex(RuntimeError, "SHOW GRANTS"):
            servidor._validar_grants(
                [
                    "GRANT USAGE ON *.* TO 'preverix_mcp_ro'@'localhost' WITH GRANT OPTION",
                    "GRANT SELECT ON `preverix`.* TO 'preverix_mcp_ro'@'localhost'",
                ]
            )

    def test_conectar_comprueba_identidad_y_show_grants(self) -> None:
        conexion = ConexionPermisosFalsa(
            [
                "GRANT USAGE ON *.* TO 'preverix_mcp_ro'@'localhost'",
                "GRANT SELECT ON `preverix`.* TO 'preverix_mcp_ro'@'localhost'",
            ]
        )
        with patch.dict(
            servidor.os.environ,
            {"MCP_DB_USER": "preverix_mcp_ro", "MCP_DB_PASS": "clave-de-prueba"},
        ):
            with patch.object(
                servidor.mysql.connector, "connect", return_value=conexion
            ) as conectar:
                resultado = servidor._conectar()

        self.assertIs(resultado, conexion)
        self.assertEqual(
            conexion.cursor_falso.consultas,
            ["SELECT CURRENT_USER()", "SHOW GRANTS FOR CURRENT_USER()"],
        )
        self.assertTrue(conexion.cursor_falso.cerrado)
        conectar.assert_called_once()

    def test_conectar_rechaza_root_sin_intentar_conectar(self) -> None:
        with patch.dict(
            servidor.os.environ,
            {"MCP_DB_USER": "root", "MCP_DB_PASS": "clave-de-prueba"},
        ):
            with patch.object(servidor.mysql.connector, "connect") as conectar:
                with self.assertRaisesRegex(RuntimeError, "preverix_mcp_ro"):
                    servidor._conectar()
        conectar.assert_not_called()

    def test_valida_filtros_antes_de_conectar(self) -> None:
        with patch.object(servidor, "_conectar") as conectar:
            casos = (
                ("familia", {"familia": "otra"}),
                ("nivel", {"nivel": "director"}),
                ("booleano", {"solo_sin_titular": "true"}),
            )
            for nombre, argumentos in casos:
                with self.subTest(nombre=nombre):
                    with self.assertRaises(ValueError):
                        servidor.buscar_cargos(**argumentos)
        conectar.assert_not_called()

    def test_busca_cargos_con_filtros_parametrizados_y_solo_lectura(self) -> None:
        conexion = ConexionFalsa(
            [[
                {
                    "id": 2,
                    "titulo_original": "FRP/PRFV Materials Buyer",
                    "traduccion": "Comprador de Materiales FRP/PRFV",
                    "familia": "compras de bienes",
                    "nivel": "profesional",
                    "sin_titular": 1,
                    "evidencia": "Pendiente",
                }
            ]]
        )
        with patch.object(servidor, "_conectar", return_value=conexion):
            resultado = servidor.buscar_cargos(
                "compras de bienes", "profesional", True
            )

        self.assertTrue(conexion.solo_lectura)
        self.assertTrue(conexion.cerrada)
        consulta, parametros = conexion.cursor_falso.consultas[0]
        self.assertIn("c.familia = %s", consulta)
        self.assertIn("c.nivel = %s", consulta)
        self.assertIn("NOT EXISTS", consulta)
        self.assertEqual(
            parametros,
            (
                "Confirmado por el cliente",
                "Pendiente",
                "Pendiente",
                "compras de bienes",
                "profesional",
            ),
        )
        self.assertEqual(
            resultado["cargos"][0],
            {
                "codigo": "CARGO-0002",
                "titulo_original": "FRP/PRFV Materials Buyer",
                "traduccion": "Comprador de Materiales FRP/PRFV",
                "familia": "compras de bienes",
                "nivel": "profesional",
                "sin_titular": True,
                "evidencia": "Pendiente",
            },
        )

    def test_ver_afirmaciones_de_cargo_incluye_fuente_y_fechas(self) -> None:
        conexion = ConexionFalsa(
            [
                [{"id": 2, "sujeto": "FRP/PRFV Materials Buyer"}],
                [
                    {
                        "id": 5,
                        "atributo": "responsabilidad",
                        "valor": "Responsable de compras FRP/PRFV",
                        "texto_literal": "Cita de prueba",
                        "evidencia": "Confirmado por el cliente",
                        "vigencia": "Vigente",
                        "version": 1,
                        "historico": 0,
                        "fuente_id": 4,
                        "fuente_codigo": "DEMO-F01",
                        "fuente_tipo": "externa",
                        "fuente_autor": "Autor de prueba",
                        "fuente_seccion": "Sección",
                        "fuente_enlace": None,
                        "fecha_consulta": date(2026, 12, 7),
                        "fecha_dato": None,
                        "fuente_simulada": 1,
                    }
                ],
            ]
        )
        with patch.object(servidor, "_conectar", return_value=conexion):
            resultado = servidor.ver_afirmaciones("CARGO-0002")

        self.assertTrue(conexion.solo_lectura)
        self.assertTrue(conexion.cerrada)
        self.assertEqual(resultado["codigo"], "CARGO-0002")
        self.assertEqual(resultado["sujeto"], "FRP/PRFV Materials Buyer")
        afirmacion = resultado["afirmaciones"][0]
        self.assertEqual(afirmacion["evidencia_registrada"], "Confirmado por el cliente")
        self.assertEqual(afirmacion["evidencia"], "Pendiente")
        self.assertEqual(afirmacion["vigencia"], "Pendiente")
        self.assertEqual(afirmacion["fecha_consulta"], "2026-12-07")
        self.assertIsNone(afirmacion["fecha_dato"])
        self.assertEqual(afirmacion["fuente"]["codigo"], "DEMO-F01")
        self.assertTrue(afirmacion["fuente"]["simulada"])
        self.assertEqual(
            conexion.cursor_falso.consultas[0],
            (
                "SELECT id, titulo_original AS sujeto "
                "FROM cargo WHERE id = %s LIMIT 1",
                (2,),
            ),
        )
        self.assertEqual(
            conexion.cursor_falso.consultas[1][1],
            ("cargo", 2),
        )

    def test_ver_afirmaciones_resuelve_identificador_de_persona(self) -> None:
        conexion = ConexionFalsa(
            [
                [{"id": 1, "identificador": "DEMO-P01", "nombre": "Persona DEMO"}],
                [],
            ]
        )
        with patch.object(servidor, "_conectar", return_value=conexion):
            resultado = servidor.ver_afirmaciones("DEMO-P01")

        self.assertEqual(resultado["codigo"], "DEMO-P01")
        self.assertEqual(resultado["sujeto_tipo"], "persona")
        self.assertEqual(resultado["sujeto"], "Persona DEMO")
        self.assertEqual(resultado["afirmaciones"], [])
        self.assertEqual(
            conexion.cursor_falso.consultas[0],
            (
                "SELECT id, identificador, nombre FROM persona "
                "WHERE identificador = %s LIMIT 1",
                ("DEMO-P01",),
            ),
        )
        self.assertEqual(
            conexion.cursor_falso.consultas[1][1],
            ("persona", 1),
        )

    def test_ver_vacios_reutiliza_el_json_del_auditor_php(self) -> None:
        resultado_esperado = {
            "celdas": [{"estado": "Sin evidencia"} for _ in range(9)],
            "vacios": [],
            "mensaje": "Sin vacíos detectados en las fuentes registradas",
        }
        proceso = subprocess.CompletedProcess(
            args=["php"],
            returncode=0,
            stdout=json.dumps(resultado_esperado),
            stderr="",
        )
        with patch.dict(
            servidor.os.environ,
            {"MCP_DB_USER": "preverix_mcp_ro", "MCP_DB_PASS": "clave-de-prueba"},
        ):
            with patch.object(servidor, "_php_ejecutable", return_value="php"):
                with patch.object(
                    servidor.subprocess, "run", return_value=proceso
                ) as ejecutar:
                    resultado = servidor.ver_vacios()

        self.assertEqual(resultado, resultado_esperado)
        argumentos = ejecutar.call_args.args[0]
        self.assertEqual(argumentos, ["php", str(servidor.PHP_AUDITOR)])
        self.assertTrue(ejecutar.call_args.kwargs["capture_output"])
        self.assertEqual(ejecutar.call_args.kwargs["timeout"], 30)

    def test_ver_expediente_mapea_las_seis_acciones_en_orden_r01(self) -> None:
        filas_accion = [
            {"id": indice, "paso": f"Paso de prueba {indice}", "estado": "pendiente"}
            for indice in range(1, 7)
        ]
        conexion = ConexionFalsa(
            [[
                {
                    "id": 1,
                    "cliente": "Minera Las Bambas S.A.",
                    "oferta": "Rejillas, plataformas y tuberías FRP/PRFV",
                    "ruta": "R01",
                    "objetivo": "Preparar la primera RFQ oficial.",
                }
            ], filas_accion]
        )
        with patch.object(servidor, "_conectar", return_value=conexion):
            resultado = servidor.ver_expediente()

        self.assertTrue(conexion.solo_lectura)
        self.assertTrue(conexion.cerrada)
        self.assertEqual(resultado["codigo_expediente"], "EXP-0001")
        self.assertEqual(resultado["cliente"], "Minera Las Bambas S.A.")
        self.assertEqual(resultado["oferta_comercial"], "Rejillas, plataformas y tuberías FRP/PRFV")
        self.assertEqual(
            [accion["categoria"] for accion in resultado["acciones"]],
            list(servidor.ACCIONES_R01),
        )
        self.assertEqual(
            [accion["estado"] for accion in resultado["acciones"]],
            ["pendiente"] * 6,
        )
        self.assertEqual(resultado["advertencias"], [])
        self.assertEqual(
            [consulta[1] for consulta in conexion.cursor_falso.consultas],
            [(1,), (1,)],
        )

    def test_ver_expediente_preserva_acciones_extra_sin_inferir_categoria(self) -> None:
        filas_accion = [
            {"id": indice, "paso": f"Paso {indice}", "estado": "pendiente"}
            for indice in range(1, 8)
        ]
        conexion = ConexionFalsa(
            [[{
                "id": 1,
                "cliente": "Cliente",
                "oferta": "FRP",
                "ruta": "R01",
                "objetivo": "RFQ",
            }], filas_accion]
        )
        with patch.object(servidor, "_conectar", return_value=conexion):
            resultado = servidor.ver_expediente()

        self.assertEqual(len(resultado["acciones"]), 7)
        self.assertEqual(
            [accion["categoria"] for accion in resultado["acciones"]],
            ["No clasificada"] * 7,
        )
        self.assertEqual(resultado["acciones"][-1]["id"], 7)
        self.assertEqual(len(resultado["advertencias"]), 1)
        self.assertIn("Se conservaron todas las filas", resultado["advertencias"][0])

    def test_ver_expediente_preserva_un_conjunto_incompleto_sin_inferir_categoria(self) -> None:
        conexion = ConexionFalsa(
            [[{
                "id": 1,
                "cliente": "Cliente",
                "oferta": None,
                "ruta": "R01",
                "objetivo": None,
            }], [{"id": 1, "paso": "Paso", "estado": "pendiente"}]]
        )
        with patch.object(servidor, "_conectar", return_value=conexion):
            resultado = servidor.ver_expediente()
        self.assertEqual(len(resultado["acciones"]), 1)
        self.assertEqual(resultado["acciones"][0]["categoria"], "No clasificada")
        self.assertTrue(resultado["advertencias"])
        self.assertTrue(conexion.cerrada)

    def test_rechaza_formato_de_codigo_de_cargo_sin_conectar(self) -> None:
        with patch.object(servidor, "_conectar") as conectar:
            with self.assertRaises(ValueError):
                servidor.ver_afirmaciones("CARGO-X")
        conectar.assert_not_called()

    def test_no_conecta_sin_credenciales_mcp_locales(self) -> None:
        with patch.dict(
            servidor.os.environ,
            {"MCP_DB_USER": "", "MCP_DB_PASS": ""},
        ):
            with patch.object(servidor.mysql.connector, "connect") as conectar:
                with self.assertRaisesRegex(RuntimeError, "MCP_DB_USER"):
                    servidor._conectar()
        conectar.assert_not_called()


if __name__ == "__main__":
    unittest.main()
