import importlib.util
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


class ServidorMcpTests(unittest.TestCase):
    def test_expone_exactamente_las_dos_herramientas_solicitadas(self) -> None:
        herramientas = {
            herramienta.name: herramienta
            for herramienta in servidor.mcp._tool_manager.list_tools()
        }
        self.assertEqual(set(herramientas), {"buscar_cargos", "ver_afirmaciones"})
        self.assertEqual(
            set(herramientas["buscar_cargos"].parameters["properties"]),
            {"familia", "nivel", "solo_sin_titular"},
        )
        self.assertEqual(
            set(herramientas["ver_afirmaciones"].parameters["properties"]),
            {"codigo"},
        )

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
