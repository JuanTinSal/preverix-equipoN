<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/src/afirmacion.php';
require_once __DIR__ . '/../app/src/directorio.php';

final class SeguridadAplicacionTest extends TestCase
{
    private function crearBaseDemo(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->sqliteCreateFunction('CURDATE', static fn(): string => date('Y-m-d'));
        $pdo->exec(<<<'SQL'
CREATE TABLE organizacion (
    id INTEGER PRIMARY KEY, razon_social TEXT NOT NULL, dominio_oficial TEXT
);
CREATE TABLE expediente (id INTEGER PRIMARY KEY, organizacion_id INTEGER NOT NULL);
CREATE TABLE cargo (
    id INTEGER PRIMARY KEY, organizacion_id INTEGER NOT NULL, titulo_original TEXT NOT NULL,
    idioma TEXT, traduccion TEXT, sede TEXT, area TEXT, familia TEXT, nivel TEXT,
    simulado INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE persona (
    id INTEGER PRIMARY KEY, identificador TEXT NOT NULL, nombre TEXT NOT NULL,
    simulada INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE vinculo (
    id INTEGER PRIMARY KEY, persona_id INTEGER NOT NULL, organizacion_id INTEGER NOT NULL,
    cargo_id INTEGER, inicio TEXT, fin TEXT
);
CREATE TABLE fuente (
    id INTEGER PRIMARY KEY, codigo TEXT, enlace_documento TEXT, autor TEXT, seccion TEXT,
    contenido TEXT, tipo TEXT NOT NULL, fecha_consulta TEXT NOT NULL, fecha_dato TEXT,
    simulada INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE afirmacion (
    id INTEGER PRIMARY KEY AUTOINCREMENT, fuente_id INTEGER NOT NULL, expediente_id INTEGER NOT NULL,
    sujeto_tipo TEXT NOT NULL, sujeto_id INTEGER NOT NULL, atributo TEXT NOT NULL,
    valor TEXT NOT NULL, texto_literal TEXT NOT NULL, evidencia TEXT NOT NULL,
    vigencia TEXT NOT NULL, version INTEGER NOT NULL, anterior_id INTEGER UNIQUE,
    historico INTEGER NOT NULL DEFAULT 0, codigo_demo TEXT, simulada INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE accion (
    id INTEGER PRIMARY KEY AUTOINCREMENT, expediente_id INTEGER NOT NULL, paso TEXT NOT NULL,
    fecha TEXT, estado TEXT, canal TEXT, pertinencia TEXT, confianza TEXT, cargo_id INTEGER,
    fuente_id INTEGER
);
INSERT INTO organizacion VALUES (1, 'DEMO PREVERIX', 'cliente.example');
INSERT INTO expediente VALUES (1, 1);
INSERT INTO cargo VALUES (1, 1, 'Comprador DEMO', 'español', NULL, NULL, NULL,
    'compras de bienes', 'profesional', 1);
INSERT INTO fuente VALUES (1, 'DEMO-F-SEC-1', 'https://tercero.example/prueba',
    'Fuente de prueba DEMO', 'Sección controlada', 'Contenido DEMO', 'externa',
    '2026-12-10', '2026-12-10', 1);
SQL);

        return $pdo;
    }

    private function entradaDemo(string $valor): array
    {
        return [
            'modo' => 'nueva',
            'sujeto' => 'cargo:1',
            'atributo' => 'titulo',
            'valor' => $valor,
            'texto_literal' => 'Cita literal de la fuente DEMO.',
            'fuente_id' => '1',
            'evidencia' => 'Reportado por tercero',
            'vigencia' => 'Vigente',
        ];
    }

    public function testInyeccionSqlEnFiltroYFormularioP4SeTrataComoDato(): void
    {
        $pdo = $this->crearBaseDemo();
        $ataque = "' OR '1'='1";

        $filasAntes = listar_cargos($pdo, ['q' => $ataque]);
        $guardada = guardar_afirmacion_p4($pdo, $this->entradaDemo($ataque));
        $filasDespues = $pdo->query('SELECT id, valor FROM afirmacion')->fetchAll();

        self::assertSame([], $filasAntes, 'El filtro no debe convertir el texto de búsqueda en SQL ejecutable.');
        self::assertSame(1, $guardada['id']);
        self::assertCount(1, $filasDespues, 'P4 debe insertar solo la afirmación DEMO solicitada.');
        self::assertSame($ataque, $filasDespues[0]['valor'], 'El payload debe permanecer como dato literal.');
        self::assertSame(1, (int)$pdo->query('SELECT COUNT(*) FROM cargo')->fetchColumn());
    }

    public function testValorScriptEnAfirmacionDemoSeRenderizaComoTextoEnDirectorio(): void
    {
        $pdo = $this->crearBaseDemo();
        $payload = '<script>alert(1)</script>';
        guardar_afirmacion_p4($pdo, $this->entradaDemo($payload));

        $getAnterior = $_GET ?? null;
        $metodoAnterior = $_SERVER['REQUEST_METHOD'] ?? null;
        $_GET = ['tab' => 'cargos', 'detalle' => 'cargo', 'id' => 1];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        ob_start();
        include __DIR__ . '/../app/views/directorio.php';
        $html = (string)ob_get_clean();
        if ($getAnterior === null) {
            unset($_GET);
        } else {
            $_GET = $getAnterior;
        }
        if ($metodoAnterior === null) {
            unset($_SERVER['REQUEST_METHOD']);
        } else {
            $_SERVER['REQUEST_METHOD'] = $metodoAnterior;
        }

        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringNotContainsString($payload, $html);
        self::assertSame(1, (int)$pdo->query('SELECT COUNT(*) FROM afirmacion')->fetchColumn());
    }
}
