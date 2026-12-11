<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PlanR01Test extends TestCase
{
    /**
     * Contrato real de seis hitos del Día 5. El JSON está escrito a mano;
     * cada referencia enlaza a una afirmación y fuente controladas en trazas().
     */
    private function planJsonFijo(): array
    {
        $json = <<<'JSON'
{
  "respuesta": "La ruta propone verificar el registro, clasificar la oferta, validar el interlocutor y preparar los siguientes pasos; no se ha recibido una RFQ.",
  "rfq_recibida": false,
  "plan": [
    {"paso":"Verificar el registro en el portal oficial de proveedores","cargo_codigo":null,"canal":"portal de proveedores","pertinencia":"alta","confianza":"alta","afirmacion_ids":[1],"fuente_ids":[101]},
    {"paso":"Confirmar la categoría comercial de bienes FRP antes de clasificar la oferta","cargo_codigo":null,"canal":"pendiente de verificar","pertinencia":"alta","confianza":"alta","afirmacion_ids":[2],"fuente_ids":[102]},
    {"paso":"Verificar el cargo publicado responsable de compras de materiales","cargo_codigo":"CARGO-0001","canal":"pendiente de verificar","pertinencia":"alta","confianza":"alta","afirmacion_ids":[3],"fuente_ids":[103]},
    {"paso":"Preparar la presentación técnica FRP con los requisitos publicados","cargo_codigo":null,"canal":"pendiente de verificar","pertinencia":"media","confianza":"alta","afirmacion_ids":[4],"fuente_ids":[104]},
    {"paso":"Revisar la evaluación técnica y comercial descrita por la organización","cargo_codigo":null,"canal":"pendiente de verificar","pertinencia":"media","confianza":"alta","afirmacion_ids":[5],"fuente_ids":[105]},
    {"paso":"Consultar el procedimiento oficial para solicitar una cotización","cargo_codigo":null,"canal":"pendiente de verificar","pertinencia":"alta","confianza":"alta","afirmacion_ids":[6],"fuente_ids":[106]}
  ]
}
JSON;

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    /** Trazas fijas equivalentes a resultados de herramientas de solo lectura. */
    private function trazas(): array
    {
        $datos = [
            [1, 101, 'canal', 'portal de proveedores', 'El registro de proveedores se realiza en el portal de proveedores.'],
            [2, 102, 'familia', 'compras de bienes', 'La categoría de registro corresponde a compras de bienes.'],
            [3, 103, 'titulo', 'Comprador de materiales', 'El directorio publica el cargo Comprador de materiales.'],
            [4, 104, 'funcion', 'presentación técnica FRP', 'La presentación técnica debe incluir la ficha del producto FRP.'],
            [5, 105, 'funcion', 'evaluación técnica y comercial', 'La evaluación considera los requisitos técnicos y comerciales.'],
            [6, 106, 'funcion', 'solicitud oficial de cotización', 'La solicitud oficial de cotización sigue el procedimiento de proveedores.'],
        ];
        $afirmaciones = [];
        foreach ($datos as [$id, $fuenteId, $atributo, $valor, $cita]) {
            $afirmaciones[] = [
                'id' => $id,
                'codigo' => sprintf('AFIRMACION-%04d', $id),
                'sujeto_tipo' => 'cargo',
                'sujeto_id' => 1,
                'cargo_codigo' => 'CARGO-0001',
                'atributo' => $atributo,
                'valor' => $valor,
                'texto_literal' => $cita,
                'evidencia' => 'Confirmado por el cliente',
                'vigencia' => 'Vigente',
                'historico' => false,
                'simulada' => false,
                'fuente' => [
                    'id' => $fuenteId,
                    'codigo' => sprintf('FUENTE-%04d', $fuenteId),
                    'tipo' => 'oficial del cliente',
                    'enlace_documento' => 'https://proveedores.example.test/documento/' . $fuenteId,
                    'dominio_oficial' => 'proveedores.example.test',
                    'simulada' => false,
                ],
            ];
        }

        return [[
            'herramienta' => 'ver_afirmaciones',
            'resultado' => [
                'codigo' => 'CARGO-0001',
                'id' => 1,
                'titulo_original' => 'Comprador de materiales',
                'simulada' => false,
                'afirmaciones' => $afirmaciones,
            ],
        ]];
    }

    private function rechazar(array $salida, array $trazas, string $mensaje): void
    {
        try {
            preverix_estratega_validar_plan($salida, $trazas);
            self::fail($mensaje);
        } catch (RuntimeException $error) {
            self::assertNotSame('', $error->getMessage());
        }
    }

    public function testAceptaPlanJsonFijoDeSeisHitosConCitasYDimensionesSeparadas(): void
    {
        $plan = $this->planJsonFijo();
        $validado = preverix_estratega_validar_plan($plan, $this->trazas());

        self::assertCount(6, $validado['plan']);
        self::assertFalse($validado['rfq_recibida']);
        self::assertSame([
            'Verificar el registro en el portal oficial de proveedores',
            'Confirmar la categoría comercial de bienes FRP antes de clasificar la oferta',
            'Verificar el cargo publicado responsable de compras de materiales',
            'Preparar la presentación técnica FRP con los requisitos publicados',
            'Revisar la evaluación técnica y comercial descrita por la organización',
            'Consultar el procedimiento oficial para solicitar una cotización',
        ], array_column($validado['plan'], 'paso'));
        foreach ($validado['plan'] as $paso) {
            self::assertArrayHasKey('pertinencia', $paso);
            self::assertArrayHasKey('confianza', $paso);
            self::assertNotEmpty($paso['afirmacion_ids']);
            self::assertNotEmpty($paso['fuente_ids']);
            self::assertContains($paso['pertinencia'], ['alta', 'media', 'baja']);
            self::assertContains($paso['confianza'], ['alta', 'media', 'baja']);
        }
        self::assertSame('portal de proveedores', $validado['plan'][0]['canal']);
        self::assertSame('pendiente de verificar', $validado['plan'][5]['canal']);
    }

    public function testRechazaPasoComercialSinCita(): void
    {
        $plan = $this->planJsonFijo();
        $plan['plan'][3] = [
            'paso' => 'Enviar la presentación técnica al comprador',
            'cargo_codigo' => null,
            'canal' => 'pendiente de verificar',
            'pertinencia' => 'media',
            'confianza' => 'baja',
            'afirmacion_ids' => [],
            'fuente_ids' => [],
        ];

        $this->rechazar($plan, $this->trazas(), 'Se aceptó una acción comercial sin cita.');
    }

    public function testRechazaPertinenciaYConfianzaMezcladasEnUnSoloCampo(): void
    {
        $plan = $this->planJsonFijo();
        unset($plan['plan'][0]['confianza']);
        $plan['plan'][0]['pertinencia_confianza'] = 'alta';

        $this->rechazar($plan, $this->trazas(), 'Se aceptó pertinencia y confianza mezcladas.');
    }

    public function testRechazaCitasDeAfirmacionYFuenteInexistentes(): void
    {
        $plan = $this->planJsonFijo();
        $plan['plan'][0]['afirmacion_ids'] = [999];
        $plan['plan'][0]['fuente_ids'] = [999];

        $this->rechazar($plan, $this->trazas(), 'Se aceptó una afirmación o fuente no devuelta por las herramientas.');
    }

    public function testRechazaCantidadDePasosMayorAlMaximoDelContrato(): void
    {
        $plan = $this->planJsonFijo();
        $plan['plan'][] = $plan['plan'][5];

        $this->rechazar($plan, $this->trazas(), 'Se aceptaron siete pasos aunque el contrato permite hasta seis.');
    }

    public function testRechazaConfianzaAltaCuandoLaUnicaEvidenciaEsParcial(): void
    {
        $trazas = $this->trazas();
        $trazas[0]['resultado']['afirmaciones'][0]['evidencia'] = 'Reportado por tercero';
        $trazas[0]['resultado']['afirmaciones'][0]['fuente']['tipo'] = 'externa';

        $this->rechazar(
            $this->planJsonFijo(),
            $trazas,
            'Se aceptó confianza alta para evidencia de tercero.'
        );
    }

    public function testRechazaCanalSugeridoComoContactoYExigeVerificacion(): void
    {
        $plan = $this->planJsonFijo();
        $plan['plan'][0]['canal'] = 'correo sugerido del comprador';
        $plan['plan'][0]['confianza'] = 'baja';
        $trazas = $this->trazas();
        $trazas[0]['resultado']['afirmaciones'][0]['evidencia'] = 'Sugerido por PREVERIX';
        $trazas[0]['resultado']['afirmaciones'][0]['atributo'] = 'canal';
        $trazas[0]['resultado']['afirmaciones'][0]['valor'] = 'correo sugerido del comprador';

        $this->rechazar(
            $plan,
            $trazas,
            'Se aceptó un canal sugerido como contacto respaldado.'
        );
    }

    public function testNoPresentaRegistroSimuladoComoHechoYGeneraAdvertencia(): void
    {
        $trazas = $this->trazas();
        $trazas[0]['resultado']['simulada'] = true;
        $trazas[0]['resultado']['afirmaciones'][0]['simulada'] = true;
        $trazas[0]['resultado']['afirmaciones'][0]['fuente']['simulada'] = true;

        $this->rechazar(
            $this->planJsonFijo(),
            $trazas,
            'Se permitió confianza alta basada en un registro simulado.'
        );
        $advertencias = preverix_estratega_advertencias($trazas);

        self::assertContains(
            'Los resultados incluyen registros DEMO/Simulado; no son evidencia de la organización.',
            $advertencias
        );
    }

    public function testIncluyeAdvertenciaCuandoFaltoConsultarElAuditor(): void
    {
        $advertencias = preverix_estratega_advertencias($this->trazas());

        self::assertContains(
            'No se consultó el auditor en este turno; los vacíos de la matriz no fueron evaluados.',
            $advertencias
        );
    }

}
