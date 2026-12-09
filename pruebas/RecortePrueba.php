<?php

declare(strict_types=1);

namespace Ehundu\Pruebas;

use Ehundu\Recorte;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Una regla de `recortes` (formato §2): a qué imágenes se aplica y qué rectángulo conserva.
 */
final class RecortePrueba extends TestCase
{
    #[Test]
    public function unAsteriscoValePorUnTramoDeUnNombreSinBarras(): void
    {
        $regla = new Recorte('img/fotos/negocio-*', 3, 2);

        self::assertTrue($regla->coincide('img/fotos/negocio-panaderia'));
        self::assertTrue($regla->coincide('img/fotos/negocio-'));
        self::assertFalse($regla->coincide('img/fotos/negocio-panaderia/detalle'));
        self::assertFalse($regla->coincide('img/fotos/otro'));
        self::assertFalse($regla->coincide('img/negocio-panaderia'));
    }

    #[Test]
    public function dosAsteriscosValenTambienPorLasBarras(): void
    {
        $regla = new Recorte('img/**', 1, 1);

        self::assertTrue($regla->coincide('img/foto'));
        self::assertTrue($regla->coincide('img/a/b/c'));
        self::assertFalse($regla->coincide('otra/img/foto'));

        self::assertTrue((new Recorte('**/portada', 1, 1))->coincide('img/cabeceras/portada'));
    }

    #[Test]
    public function todoLoDemasDelPatronEsLiteralYDebeEncajarEntero(): void
    {
        $regla = new Recorte('img/foto.1+(a)', 1, 1);

        self::assertTrue($regla->coincide('img/foto.1+(a)'));
        self::assertFalse($regla->coincide('img/fotoX1+(a)'));
        self::assertFalse($regla->coincide('img/foto.1+(a)-2'));
        self::assertFalse($regla->coincide('x/img/foto.1+(a)'));
        self::assertFalse((new Recorte('img/foto', 1, 1))->coincide("img/foto\n"));
    }

    #[Test]
    public function unaImagenMasAltaQueLaProporcionPierdeArribaYAbajoYSeCentra(): void
    {
        self::assertSame([0, 166, 1000, 667], (new Recorte('x', 3, 2))->sobre(1000, 1000));
        self::assertSame([0, 500, 1000, 1000], (new Recorte('x', 1, 1))->sobre(1000, 2000));
        self::assertSame([0, 22, 100, 56], (new Recorte('x', 16, 9))->sobre(100, 100));
    }

    #[Test]
    public function unaImagenMasAnchaQueLaProporcionPierdeLosLados(): void
    {
        self::assertSame([250, 0, 1500, 1000], (new Recorte('x', 3, 2))->sobre(2000, 1000));
        self::assertSame([250, 0, 500, 500], (new Recorte('x', 1, 1))->sobre(1000, 500));
        self::assertSame([0, 0, 500, 1000], (new Recorte('x', 1, 2))->sobre(500, 1000));
    }

    #[Test]
    public function unaImagenQueYaTieneLaProporcionSeQuedaEntera(): void
    {
        self::assertSame([0, 0, 1500, 1000], (new Recorte('x', 3, 2))->sobre(1500, 1000));
        self::assertSame([0, 0, 900, 600], (new Recorte('x', 3, 2))->sobre(900, 600));
        // Un píxel de más o de menos por el redondeo no recorta nada
        self::assertSame([0, 0, 1000, 667], (new Recorte('x', 3, 2))->sobre(1000, 667));
    }

    #[Test]
    public function elRecorteNuncaDejaMenosDeUnPixelNiSeSaleDeLaImagen(): void
    {
        self::assertSame([0, 0, 1, 1], (new Recorte('x', 3, 2))->sobre(1, 1));

        [$x, $y, $ancho, $alto] = (new Recorte('x', 1, 100))->sobre(10, 10);
        self::assertGreaterThanOrEqual(1, $ancho);
        self::assertGreaterThanOrEqual(1, $alto);
        self::assertLessThanOrEqual(10, $x + $ancho);
        self::assertLessThanOrEqual(10, $y + $alto);
    }
}
