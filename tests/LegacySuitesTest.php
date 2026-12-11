<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class LegacySuitesTest extends TestCase
{
    public function testSuitesPHPExistentesSeEjecutanSinBaseProductivaNiInternet(): void
    {
        $scripts = [
            'afirmacion_test.php',
            'auditoria_test.php',
            'extractor_test.php',
            'estratega_test.php',
            'informe_test.php',
        ];
        $fallos = [];
        foreach ($scripts as $script) {
            $ruta = __DIR__ . DIRECTORY_SEPARATOR . $script;
            $pipes = [];
            $proceso = proc_open(
                [PHP_BINARY, $ruta],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                dirname(__DIR__)
            );
            if (!is_resource($proceso)) {
                $fallos[] = $script . ': no se pudo iniciar PHP CLI.';
                continue;
            }
            fclose($pipes[0]);
            $salida = stream_get_contents($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $codigo = proc_close($proceso);
            if ($codigo !== 0) {
                $fallos[] = $script . ' (código ' . $codigo . '): ' . trim($salida . "\n" . $error);
            }
        }

        self::assertSame([], $fallos, implode("\n\n", $fallos));
    }
}
