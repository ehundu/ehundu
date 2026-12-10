<?php

declare(strict_types=1);

namespace Ehundu\Pruebas;

use Ehundu\Avisos;
use Ehundu\Imagenes;
use Ehundu\Lector;
use Ehundu\Proyecto;
use Ehundu\Pruebas\Apoyo\CarpetaTemporal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * La sección `imagenes` de `sitio.yml` (formato §2): los anchos y los formatos
 * de las variantes de cada imagen, y el `sizes` por defecto.
 */
final class ImagenesPrueba extends TestCase
{
    use CarpetaTemporal;

    private Avisos $avisos;

    protected function setUp(): void
    {
        $this->avisos = new Avisos();
    }

    #[Test]
    public function sinLaSeccionElSitioNoDeclaraVariantes(): void
    {
        $imagenes = Imagenes::leer(null, null, $this->avisos);

        self::assertFalse($imagenes->activa());
        self::assertSame([], $imagenes->anchos);
        self::assertSame([], $this->avisos());
    }

    #[Test]
    public function conSoloLosAnchosSeUsanWebpYElSizesDeCienViewports(): void
    {
        $imagenes = Imagenes::leer(['anchos' => [1600, 480, 960, 480]], 3, $this->avisos);

        self::assertTrue($imagenes->activa());
        self::assertSame([480, 960, 1600], $imagenes->anchos);
        self::assertSame(['webp'], $imagenes->formatos);
        self::assertSame('100vw', $imagenes->sizes);
        self::assertSame([], $this->avisos());
    }

    #[Test]
    public function seLeenTodosSusCampos(): void
    {
        $imagenes = Imagenes::leer(
            ['anchos' => [480], 'formatos' => ['AVIF', ' webp ', 'avif'], 'sizes' => ' (min-width: 60rem) 50rem, 100vw '],
            3,
            $this->avisos,
        );

        self::assertSame(['avif', 'webp'], $imagenes->formatos);
        self::assertSame('(min-width: 60rem) 50rem, 100vw', $imagenes->sizes);
        self::assertSame('image/avif', Imagenes::tipoDe('avif'));
        self::assertSame('image/jpeg', Imagenes::tipoDe('jpg'));
        self::assertSame('image/jpeg', Imagenes::tipoDe('jpeg'));
        self::assertSame([], $this->avisos());
    }

    #[Test]
    public function sinAnchosLaSeccionSeIgnoraEntera(): void
    {
        foreach ([[], ['formatos' => ['avif']], ['anchos' => []], ['anchos' => 480], ['anchos' => ['480']], ['anchos' => [0, -5, 2.5]]] as $valor) {
            $avisos = new Avisos();
            $imagenes = Imagenes::leer($valor, 4, $avisos);

            self::assertFalse($imagenes->activa(), var_export($valor, true));
            self::assertSame(['webp'], $imagenes->formatos);
            self::assertNotSame([], $avisos->todos(), var_export($valor, true));
        }
    }

    #[Test]
    public function unAnchoQueNoValeSeAvisaYSeIgnoranLosDemas(): void
    {
        $imagenes = Imagenes::leer(['anchos' => [480, 'ancho', 0, 960]], 5, $this->avisos);

        self::assertSame([480, 960], $imagenes->anchos);
        self::assertSame([
            'sitio.yml:5: «imagenes»: «ancho» no es un ancho válido (un número entero mayor que cero); se ignora',
            'sitio.yml:5: «imagenes»: «0» no es un ancho válido (un número entero mayor que cero); se ignora',
        ], $this->avisos());
    }

    #[Test]
    public function loQueNoValeEnLosFormatosYElSizesSeAvisaYSeIgnora(): void
    {
        $imagenes = Imagenes::leer(['anchos' => [480], 'formatos' => ['gif', 'webp', 7], 'sizes' => ['100vw'], 'otro' => 1], 2, $this->avisos);

        self::assertSame(['webp'], $imagenes->formatos);
        self::assertSame('100vw', $imagenes->sizes);
        self::assertSame([
            'sitio.yml:2: «imagenes» no admite «otro»; se ignora',
            'sitio.yml:2: «imagenes»: «formatos» no admite «gif» (valen avif, webp, jpg, jpeg, png); se ignora',
            'sitio.yml:2: «imagenes»: «formatos» no admite «7» (valen avif, webp, jpg, jpeg, png); se ignora',
            'sitio.yml:2: «imagenes»: «sizes» tiene que ser un texto, por ejemplo "(min-width: 60rem) 50rem, 100vw"; se usa 100vw',
        ], $this->avisos());
    }

    #[Test]
    public function sinNingunFormatoValidoSeUsaWebp(): void
    {
        $imagenes = Imagenes::leer(['anchos' => [480], 'formatos' => ['gif']], 2, $this->avisos);

        self::assertSame(['webp'], $imagenes->formatos);
        self::assertContains('sitio.yml:2: «imagenes»: «formatos» no tiene ningún formato válido; se usa webp', $this->avisos());

        $avisos = new Avisos();
        self::assertSame(['webp'], Imagenes::leer(['anchos' => [480], 'formatos' => 'avif'], 2, $avisos)->formatos);
        self::assertCount(1, $avisos->todos());
    }

    #[Test]
    public function unaSeccionQueNoEsUnMapaSeIgnora(): void
    {
        $imagenes = Imagenes::leer([480, 960], 7, $this->avisos);

        self::assertFalse($imagenes->activa());
        self::assertSame(
            ['sitio.yml:7: «imagenes» tiene que ser un mapa con «anchos», «formatos», «sizes», «recortes» y «calidad»; se ignora'],
            $this->avisos(),
        );
    }

    #[Test]
    public function sinRecortesNingunaImagenSeRecorta(): void
    {
        $imagenes = Imagenes::leer(['anchos' => [480]], 3, $this->avisos);

        self::assertSame([], $imagenes->recortes);
        self::assertNull($imagenes->recorteDe('img/foto'));
        self::assertSame([], $this->avisos());
    }

    #[Test]
    public function seLeenLosRecortesEnOrdenYGanaLaPrimeraQueEncaja(): void
    {
        $imagenes = Imagenes::leer(
            ['anchos' => [480], 'recortes' => [
                ['donde' => 'img/fotos/negocio-*', 'proporcion' => '3:2'],
                ['donde' => '/img/**', 'proporcion' => ' 1 : 1 '],
            ]],
            3,
            $this->avisos,
        );

        self::assertCount(2, $imagenes->recortes);
        self::assertSame('img/**', $imagenes->recortes[1]->donde);
        self::assertSame([], $this->avisos());

        $negocio = $imagenes->recorteDe('img/fotos/negocio-panaderia');
        self::assertNotNull($negocio);
        self::assertSame([3, 2], [$negocio->ancho, $negocio->alto]);

        $otra = $imagenes->recorteDe('img/cabeceras/portada');
        self::assertNotNull($otra);
        self::assertSame([1, 1], [$otra->ancho, $otra->alto]);

        self::assertNull($imagenes->recorteDe('logo'));
    }

    #[Test]
    public function unaReglaQueNoValeSeAvisaYSeIgnoranLasDemasSiguenValiendo(): void
    {
        $imagenes = Imagenes::leer(
            ['anchos' => [480], 'recortes' => [
                ['donde' => 'img/a-*', 'proporcion' => '3:2'],
                'img/otra',
                ['donde' => 'img/b.jpg', 'proporcion' => '3:2'],
                ['donde' => 'img/c-*'],
                ['proporcion' => '1:1'],
                ['donde' => 'img/d-*', 'proporcion' => 1.5],
                ['donde' => 'img/e-*', 'proporcion' => '0:2'],
                ['donde' => 'img\\f', 'proporcion' => '1:1'],
                ['donde' => 'img/g-*', 'proporcion' => '4:3', 'otro' => 1],
                ['donde' => '/', 'proporcion' => '1:1'],
            ]],
            6,
            $this->avisos,
        );

        self::assertSame(['img/a-*', 'img/g-*'], array_map(static fn ($recorte) => $recorte->donde, $imagenes->recortes));
        self::assertSame([
            'sitio.yml:6: «imagenes»: la regla 2 de «recortes» tiene que ser un mapa con «donde» y «proporcion»; se ignora',
            'sitio.yml:6: «imagenes»: «donde» de la regla 3 de «recortes» se escribe sin la extensión, porque se compara con la ruta sin ella (por ejemplo img/fotos/negocio-*); se ignora la regla',
            'sitio.yml:6: «imagenes»: la regla 4 de «recortes» necesita «proporcion», con la forma ancho:alto (por ejemplo 3:2); se ignora la regla',
            'sitio.yml:6: «imagenes»: la regla 5 de «recortes» necesita «donde», el patrón de las imágenes que recorta (por ejemplo img/fotos/negocio-*); se ignora la regla',
            'sitio.yml:6: «imagenes»: «proporcion» de la regla 6 de «recortes» se escribe ancho:alto, con dos enteros mayores que cero (por ejemplo 3:2), y no «1.5»; se ignora la regla',
            'sitio.yml:6: «imagenes»: «proporcion» de la regla 7 de «recortes» se escribe ancho:alto, con dos enteros mayores que cero (por ejemplo 3:2), y no «0:2»; se ignora la regla',
            'sitio.yml:6: «imagenes»: «donde» de la regla 8 de «recortes» se escribe con barras normales (/), no con «\»; se ignora la regla',
            'sitio.yml:6: «imagenes»: la regla 9 de «recortes» no admite «otro»; se ignora',
            'sitio.yml:6: «imagenes»: «donde» de la regla 10 de «recortes» tiene que ser un texto con el patrón de las imágenes que recorta; se ignora la regla',
        ], $this->avisos());
    }

    #[Test]
    public function unosRecortesQueNoSonUnaListaSeIgnoranYLaSeccionSigueValiendo(): void
    {
        foreach (['3:2', ['donde' => 'img/*', 'proporcion' => '3:2']] as $valor) {
            $avisos = new Avisos();
            $imagenes = Imagenes::leer(['anchos' => [480], 'recortes' => $valor], 8, $avisos);

            self::assertTrue($imagenes->activa());
            self::assertSame([], $imagenes->recortes);
            self::assertSame(
                ['sitio.yml:8: «imagenes»: «recortes» tiene que ser una lista de reglas, cada una con «donde» y «proporcion»; se ignora'],
                array_map(strval(...), $avisos->todos()),
            );
        }
    }

    #[Test]
    public function sinAnchosLosRecortesSeIgnoranConLaSeccion(): void
    {
        $imagenes = Imagenes::leer(['recortes' => [['donde' => 'img/*', 'proporcion' => '3:2']]], 4, $this->avisos);

        self::assertFalse($imagenes->activa());
        self::assertSame([], $imagenes->recortes);
    }

    #[Test]
    public function elLectorLeeLosRecortesDeSitioYmlTalComoSeEscribenEnElContrato(): void
    {
        $this->crearFichero(
            'sitio.yml',
            "nombre: Prueba\nurl: https://ejemplo.com\nimagenes:\n  anchos: [480, 960]\n  recortes:\n    - donde: \"img/fotos/negocio-*\"\n      proporcion: 3:2\n",
        );

        $avisos = new Avisos();
        $sitio = (new Lector())->leerSitio(Proyecto::abrir($this->carpetaTemporal()), $avisos);

        self::assertSame([], $avisos->todos());
        self::assertCount(1, $sitio->imagenes->recortes);
        self::assertSame('img/fotos/negocio-*', $sitio->imagenes->recortes[0]->donde);
        self::assertSame([3, 2], [$sitio->imagenes->recortes[0]->ancho, $sitio->imagenes->recortes[0]->alto]);
    }

    #[Test]
    public function sinCalidadCadaFormatoUsaLaDeSiempre(): void
    {
        $imagenes = Imagenes::leer(['anchos' => [480]], 3, $this->avisos);

        self::assertSame([], $imagenes->calidad);
        self::assertSame(80, $imagenes->calidadDe('webp'));
        self::assertSame(55, $imagenes->calidadDe('avif'));
        self::assertSame(82, $imagenes->calidadDe('jpg'));
        self::assertSame(82, $imagenes->calidadDe('jpeg'));
        self::assertSame([], $this->avisos());
    }

    #[Test]
    public function seLeeLaCalidadDeCadaFormatoYLosQueFaltanConservanLaSuya(): void
    {
        $imagenes = Imagenes::leer(
            ['anchos' => [480], 'calidad' => ['webp' => 85, 'AVIF' => 60, ' JPEG ' => 90]],
            3,
            $this->avisos,
        );

        self::assertSame(['webp' => 85, 'avif' => 60, 'jpg' => 90], $imagenes->calidad);
        self::assertSame(85, $imagenes->calidadDe('webp'));
        self::assertSame(60, $imagenes->calidadDe('avif'));
        self::assertSame(90, $imagenes->calidadDe('jpg'));
        self::assertSame(90, $imagenes->calidadDe('jpeg'));
        self::assertSame([], $this->avisos());

        // Un formato que no está en `formatos` se acepta sin aviso: cambiar esa lista no obliga a tocar la calidad
        $soloWebp = Imagenes::leer(['anchos' => [480], 'formatos' => ['webp'], 'calidad' => ['avif' => 60]], 3, $this->avisos);
        self::assertSame(60, $soloWebp->calidadDe('avif'));
        self::assertSame(80, $soloWebp->calidadDe('webp'));
        self::assertSame([], $this->avisos());

        // Si están jpg y jpeg, vale el último
        $los2 = Imagenes::leer(['anchos' => [480], 'calidad' => ['jpg' => 70, 'jpeg' => 75]], 3, $this->avisos);
        self::assertSame(75, $los2->calidadDe('jpg'));
        self::assertSame([], $this->avisos());
    }

    #[Test]
    public function unaCalidadQueNoValeSeAvisaYEseFormatoUsaLaDeSiempre(): void
    {
        $imagenes = Imagenes::leer(
            ['anchos' => [480], 'calidad' => ['webp' => 101, 'avif' => '60', 'jpg' => 70.5, 'jpeg' => 0]],
            4,
            $this->avisos,
        );

        self::assertSame([], $imagenes->calidad);
        self::assertSame(80, $imagenes->calidadDe('webp'));
        self::assertSame(55, $imagenes->calidadDe('avif'));
        self::assertSame(82, $imagenes->calidadDe('jpg'));
        self::assertSame(
            [
                'sitio.yml:4: «imagenes»: la calidad de «webp» tiene que ser un entero de 1 a 100, y no «101»; se usa 80',
                'sitio.yml:4: «imagenes»: la calidad de «avif» tiene que ser un entero de 1 a 100, y no «60»; se usa 55',
                'sitio.yml:4: «imagenes»: la calidad de «jpg» tiene que ser un entero de 1 a 100, y no «70.5»; se usa 82',
                'sitio.yml:4: «imagenes»: la calidad de «jpg» tiene que ser un entero de 1 a 100, y no «0»; se usa 82',
            ],
            $this->avisos(),
        );
    }

    #[Test]
    public function unaEntradaQueNoEsDeUnFormatoConPerdidaSeAvisaYLasDemasSiguenValiendo(): void
    {
        $imagenes = Imagenes::leer(
            ['anchos' => [480], 'calidad' => ['png' => 9, 'gif' => 50, 'webp' => 85, 3 => 40]],
            6,
            $this->avisos,
        );

        self::assertSame(['webp' => 85], $imagenes->calidad);
        self::assertSame(
            [
                'sitio.yml:6: «imagenes»: «calidad» no admite «png», que se escribe sin pérdida y no tiene calidad; se ignora',
                'sitio.yml:6: «imagenes»: «calidad» no admite «gif» (valen webp, avif, jpg y jpeg); se ignora',
                'sitio.yml:6: «imagenes»: «calidad» no admite «3» (valen webp, avif, jpg y jpeg); se ignora',
            ],
            $this->avisos(),
        );
    }

    #[Test]
    public function unaCalidadQueNoEsUnMapaSeIgnoraYLaSeccionSigueValiendo(): void
    {
        foreach ([80, [80, 60], 'alta'] as $calidad) {
            $avisos = new Avisos();
            $imagenes = Imagenes::leer(['anchos' => [480], 'calidad' => $calidad], 5, $avisos);

            self::assertTrue($imagenes->activa());
            self::assertSame([], $imagenes->calidad);
            self::assertSame(
                ['sitio.yml:5: «imagenes»: «calidad» tiene que ser un mapa con la calidad de cada formato (webp, avif, jpg), por ejemplo {webp: 85}, porque un mismo número no vale para todos; se ignora'],
                array_map(strval(...), $avisos->todos()),
            );
        }

        // Vacía no es un error: es lo mismo que no ponerla
        $vacia = Imagenes::leer(['anchos' => [480], 'calidad' => []], 5, $this->avisos);
        self::assertSame([], $vacia->calidad);
        self::assertSame([], $this->avisos());
    }

    #[Test]
    public function sinAnchosLaCalidadSeIgnoraConLaSeccion(): void
    {
        $imagenes = Imagenes::leer(['calidad' => ['webp' => 85]], 3, $this->avisos);

        self::assertFalse($imagenes->activa());
        self::assertSame([], $imagenes->calidad);
    }

    #[Test]
    public function elPngNoTieneCalidad(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Imagenes([480]))->calidadDe('png');
    }

    #[Test]
    public function elLectorLeeLaCalidadDeSitioYmlTalComoSeEscribeEnElContrato(): void
    {
        $this->crearFichero(
            'sitio.yml',
            "nombre: Prueba\nurl: https://ejemplo.com\nimagenes:\n  anchos: [480, 960]\n  formatos: [avif, webp]\n  calidad:\n    webp: 85\n    avif: 60\n",
        );

        $avisos = new Avisos();
        $sitio = (new Lector())->leerSitio(Proyecto::abrir($this->carpetaTemporal()), $avisos);

        self::assertSame([], $avisos->todos());
        self::assertSame(['webp' => 85, 'avif' => 60], $sitio->imagenes->calidad);
        self::assertSame(82, $sitio->imagenes->calidadDe('jpg'));
    }

    #[Test]
    public function elLectorLaTomaDeSitioYml(): void
    {
        $this->crearFichero(
            'sitio.yml',
            "nombre: Prueba\nurl: https://ejemplo.com\nimagenes:\n  anchos: [480, 960]\n  formatos: [avif, webp]\n  sizes: \"(min-width: 60rem) 50rem, 100vw\"\n",
        );

        $sitio = (new Lector())->leerSitio(Proyecto::abrir($this->carpetaTemporal()));

        self::assertSame([480, 960], $sitio->imagenes->anchos);
        self::assertSame(['avif', 'webp'], $sitio->imagenes->formatos);
        self::assertSame('(min-width: 60rem) 50rem, 100vw', $sitio->imagenes->sizes);
    }

    #[Test]
    public function sinLaSeccionElLectorDejaElSitioSinVariantes(): void
    {
        $this->crearSitioMinimo();

        self::assertFalse((new Lector())->leerSitio(Proyecto::abrir($this->carpetaTemporal()))->imagenes->activa());
    }

    /**
     * @return list<string>
     */
    private function avisos(): array
    {
        return array_map(strval(...), $this->avisos->todos());
    }
}
