<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AuditorTest extends TestCase
{
    private function crearFixture(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec(<<<'SQL'
CREATE TABLE organizacion (id INTEGER PRIMARY KEY, dominio_oficial TEXT);
CREATE TABLE expediente (id INTEGER PRIMARY KEY, organizacion_id INTEGER NOT NULL);
CREATE TABLE celda_matriz (
    id INTEGER PRIMARY KEY, expediente_id INTEGER NOT NULL, familia TEXT NOT NULL,
    nivel TEXT NOT NULL, aplica INTEGER NOT NULL, prioridad TEXT NOT NULL
);
CREATE TABLE cargo (
    id INTEGER PRIMARY KEY, organizacion_id INTEGER NOT NULL, familia TEXT NOT NULL,
    nivel TEXT NOT NULL, titulo_original TEXT NOT NULL, idioma TEXT,
    traduccion TEXT, simulado INTEGER NOT NULL DEFAULT 0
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
    id INTEGER PRIMARY KEY, codigo TEXT, tipo TEXT NOT NULL, simulada INTEGER NOT NULL DEFAULT 0,
    enlace_documento TEXT, autor TEXT, seccion TEXT, fecha_consulta TEXT, fecha_dato TEXT
);
CREATE TABLE afirmacion (
    id INTEGER PRIMARY KEY, sujeto_tipo TEXT NOT NULL, sujeto_id INTEGER NOT NULL,
    atributo TEXT NOT NULL, fuente_id INTEGER NOT NULL, valor TEXT NOT NULL,
    texto_literal TEXT NOT NULL, evidencia TEXT NOT NULL, vigencia TEXT NOT NULL,
    version INTEGER NOT NULL DEFAULT 1, historico INTEGER NOT NULL DEFAULT 0,
    simulada INTEGER NOT NULL DEFAULT 0, codigo_demo TEXT
);
SQL);
        $pdo->exec("INSERT INTO organizacion VALUES (1, 'cliente.example'); INSERT INTO expediente VALUES (1, 1)");
        $insertar = $pdo->prepare(
            'INSERT INTO celda_matriz (id,expediente_id,familia,nivel,aplica,prioridad) VALUES (?,?,?, ?,1,?)'
        );
        $id = 0;
        foreach (preverix_auditoria_familias() as $familia) {
            foreach (preverix_auditoria_niveles() as $nivel) {
                $insertar->execute([++$id, 1, $familia, $nivel, 'Media']);
            }
        }

        return $pdo;
    }

    private function agregarAfirmacion(
        PDO $pdo,
        string $familia,
        string $nivel,
        string $evidencia,
        string $vigencia = 'Vigente',
        string $tipoFuente = 'oficial del cliente',
        string $enlace = 'https://www.cliente.example/fuente',
        int $simulada = 0
    ): void {
        $cargoId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM cargo')->fetchColumn();
        $fuenteId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM fuente')->fetchColumn();
        $afirmacionId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM afirmacion')->fetchColumn();
        $pdo->prepare(
            'INSERT INTO cargo (id,organizacion_id,familia,nivel,titulo_original,simulado) VALUES (?,1,?,?,?,?)'
        )->execute([$cargoId, $familia, $nivel, 'Cargo de prueba ' . $cargoId, $simulada]);
        $pdo->prepare(
            'INSERT INTO fuente (id,codigo,tipo,simulada,enlace_documento,autor,seccion,fecha_consulta,fecha_dato) '
            . 'VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([
            $fuenteId,
            'FUENTE-' . $fuenteId,
            $tipoFuente,
            $simulada,
            $enlace,
            'Fuente fija de prueba',
            'Sección de prueba',
            '2026-12-10',
            '2026-12-01',
        ]);
        $pdo->prepare(
            'INSERT INTO afirmacion '
            . '(id,sujeto_tipo,sujeto_id,atributo,fuente_id,valor,texto_literal,evidencia,vigencia,simulada) '
            . 'VALUES (?,\'cargo\',?,\'titulo\',?,?,?,?,?,?)'
        )->execute([
            $afirmacionId,
            $cargoId,
            $fuenteId,
            'Cargo de prueba ' . $cargoId,
            'Texto literal fijo de prueba.',
            $evidencia,
            $vigencia,
            $simulada,
        ]);
    }

    private function celda(array $resultado, string $familia, string $nivel): array
    {
        foreach ($resultado['celdas'] as $celda) {
            if ($celda['familia'] === $familia && $celda['nivel'] === $nivel) {
                return $celda;
            }
        }

        self::fail("El auditor no devolvió la celda $familia / $nivel.");
    }

    public function testCeldaSinAfirmacionesVigentesSeClasificaSinEvidencia(): void
    {
        $resultado = preverix_auditar_vacios($this->crearFixture());
        $celda = $this->celda($resultado, 'compras de bienes', 'gerencia');

        self::assertSame('Sin evidencia', $celda['estado']);
        self::assertTrue($celda['vacio']);
        self::assertSame(0, $celda['numero_afirmaciones']);
        self::assertNull($resultado['mensaje']);
    }

    public function testSugerenciasYPendientesSinVigenciaAdmisibleQuedanSoloSugerida(): void
    {
        $pdo = $this->crearFixture();
        $familia = 'compras de bienes';
        $nivel = 'jefatura';
        $this->agregarAfirmacion($pdo, $familia, $nivel, 'Sugerido por PREVERIX', 'Vigente');
        $this->agregarAfirmacion($pdo, $familia, $nivel, 'Pendiente', 'Pendiente');
        $this->agregarAfirmacion(
            $pdo,
            $familia,
            $nivel,
            'Corroborado por fuentes independientes',
            'Pendiente'
        );

        $celda = $this->celda(preverix_auditar_vacios($pdo), $familia, $nivel);

        self::assertSame('Solo sugerida', $celda['estado']);
        self::assertTrue($celda['vacio']);
        self::assertSame(3, $celda['numero_afirmaciones']);
        self::assertStringContainsString('no se modifican los registros', $celda['motivo']);
    }

    public function testConfirmacionOficialYCorroboracionVigentesSonEvidenciaDelCliente(): void
    {
        $pdo = $this->crearFixture();
        $this->agregarAfirmacion(
            $pdo,
            'compras de bienes',
            'gerencia',
            'Confirmado por el cliente'
        );
        $this->agregarAfirmacion(
            $pdo,
            'contratos',
            'gerencia',
            'Corroborado por fuentes independientes',
            'Vigente',
            'externa',
            'https://independiente.example/contratos'
        );

        $resultado = preverix_auditar_vacios($pdo);

        self::assertSame(
            'Con evidencia del cliente',
            $this->celda($resultado, 'compras de bienes', 'gerencia')['estado']
        );
        self::assertSame(
            'Con evidencia del cliente',
            $this->celda($resultado, 'contratos', 'gerencia')['estado']
        );
        self::assertFalse($this->celda($resultado, 'compras de bienes', 'gerencia')['vacio']);
        self::assertFalse($this->celda($resultado, 'contratos', 'gerencia')['vacio']);
    }

    public function testTodasLasCeldasAplicablesConEvidenciaDevuelvenMensajePrescritoExacto(): void
    {
        $pdo = $this->crearFixture();
        foreach (preverix_auditoria_familias() as $familia) {
            foreach (preverix_auditoria_niveles() as $nivel) {
                $this->agregarAfirmacion(
                    $pdo,
                    $familia,
                    $nivel,
                    'Confirmado por el cliente'
                );
            }
        }

        $resultado = preverix_auditar_vacios($pdo);

        self::assertSame([], $resultado['vacios']);
        self::assertSame(
            'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
            $resultado['mensaje']
        );
    }

    public function testCeldaNoAplicaNoSeAgregaComoVacio(): void
    {
        $pdo = $this->crearFixture();
        $pdo->exec("UPDATE celda_matriz SET aplica = 0 WHERE familia = 'contratos' AND nivel = 'gerencia'");

        $resultado = preverix_auditar_vacios($pdo);
        $celda = $this->celda($resultado, 'contratos', 'gerencia');

        self::assertSame('No aplica', $celda['estado']);
        self::assertFalse($celda['vacio']);
        self::assertNotContains($celda['celda'], array_column($resultado['vacios'], 'celda'));
    }

    public function testTercerosYDeclaracionesProfesionalesSonEvidenciaParcial(): void
    {
        $pdo = $this->crearFixture();
        $this->agregarAfirmacion(
            $pdo,
            'compras de bienes',
            'jefatura',
            'Reportado por tercero',
            'Vigente',
            'externa',
            'https://noticias.example/compras'
        );
        $this->agregarAfirmacion(
            $pdo,
            'contratos',
            'profesional',
            'Declarado por el profesional'
        );

        $resultado = preverix_auditar_vacios($pdo);

        foreach ([['compras de bienes', 'jefatura'], ['contratos', 'profesional']] as [$familia, $nivel]) {
            $celda = $this->celda($resultado, $familia, $nivel);
            self::assertSame('Evidencia parcial', $celda['estado']);
            self::assertTrue($celda['vacio']);
        }
    }

    public function testCadaVacioIncluyeMotivoYUnaTareaCorrectiva(): void
    {
        $resultado = preverix_auditar_vacios($this->crearFixture());

        self::assertNotEmpty($resultado['vacios']);
        foreach ($resultado['vacios'] as $vacio) {
            self::assertNotSame('', trim($vacio['motivo']), 'Cada vacío debe explicar su clasificación.');
            self::assertNotNull($vacio['tarea_correctiva']);
            self::assertNotSame('', trim($vacio['tarea_correctiva']));
        }
    }
}
