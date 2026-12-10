<?php

declare(strict_types=1);

namespace Ehundu\Pruebas;

use Ehundu\Avisos;
use Ehundu\ErrorDeProyecto;
use Ehundu\GeneradorDeVariantes;
use Ehundu\Imagenes;
use Ehundu\InformeDeVariantes;
use Ehundu\Proyecto;
use Ehundu\Pruebas\Apoyo\CarpetaTemporal;
use Ehundu\Pruebas\Apoyo\ImagenGd;
use Ehundu\Recorte;
use Ehundu\Variantes;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Generar las variantes de ancho de las imágenes (formato §9.2): lo que hace `ehundu imagenes`.
 */
final class GeneradorDeVariantesPrueba extends TestCase
{
    use CarpetaTemporal;

    protected function setUp(): void
    {
        if (!ImagenGd::disponible()) {
            self::markTestSkipped('Hace falta la extensión GD con JPEG, PNG y WebP');
        }

        $this->crearSitioMinimo();
    }

    #[Test]
    public function generaUnFicheroPorCadaAnchoYCadaFormatoSinAmpliarNunca(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));

        $informe = $this->generar([480, 960, 1600], ['webp', 'jpg']);

        self::assertSame(1, $informe->imagenes);
        self::assertSame(
            ['img/foto-480.webp', 'img/foto-960.webp', 'img/foto-1600.webp', 'img/foto-480.jpg', 'img/foto-960.jpg', 'img/foto-1600.jpg'],
            $informe->generadas,
        );
        self::assertSame(0, $informe->existentes);
        self::assertSame([], $informe->avisos);

        // El nombre lleva el ancho pedido; el fichero, el del original si es más estrecho (§2)
        self::assertSame([480, 240], $this->medidas('img/foto-480.webp'));
        self::assertSame([960, 480], $this->medidas('img/foto-960.jpg'));
        self::assertSame([1000, 500], $this->medidas('img/foto-1600.webp'));
        self::assertSame([1000, 500], $this->medidas('img/foto-1600.jpg'));
        self::assertFileDoesNotExist($this->carpetaTemporal() . '/publico/img/foto-480.webp.parte');
    }

    #[Test]
    public function loQueGeneraLoEncuentraVariantesSinAvisar(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(2000, 1000));
        $imagenes = new Imagenes([480, 960, 1600], ['webp', 'jpg']);

        $this->generar([480, 960, 1600], ['webp', 'jpg']);

        $avisos = [];
        $variantes = (new Variantes(Proyecto::abrir($this->carpetaTemporal()), $imagenes, static fn (string $ruta) => null))
            ->buscar('img/foto', static function (string $aviso) use (&$avisos): void {
                $avisos[] = $aviso;
            });

        self::assertNotNull($variantes);
        self::assertSame([], $avisos);
        self::assertSame('/img/foto-480.jpg 480w, /img/foto-960.jpg 960w, /img/foto-1600.jpg 1600w', $variantes['srcset']);
        self::assertSame('/img/foto-480.webp 480w, /img/foto-960.webp 960w, /img/foto-1600.webp 1600w', $variantes['fuentes'][0]['srcset']);
    }

    #[Test]
    public function noRehaceLoQueYaExisteSalvoConForzar(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));
        $this->crearFichero('publico/img/foto-480.webp', 'a medias');

        $informe = $this->generar([480, 960], ['webp']);

        self::assertSame(['img/foto-960.webp'], $informe->generadas);
        self::assertSame(1, $informe->existentes);
        self::assertSame('a medias', $this->leerFichero('publico/img/foto-480.webp'));

        $informe = $this->generar([480, 960], ['webp'], forzar: true);

        self::assertSame(['img/foto-480.webp', 'img/foto-960.webp'], $informe->generadas);
        self::assertSame(0, $informe->existentes);
        self::assertSame([480, 240], $this->medidas('img/foto-480.webp'));
    }

    #[Test]
    public function repetirLaOrdenNoHaceVariantesDeLasVariantes(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));

        $this->generar([480, 960], ['webp', 'jpg']);
        $segunda = $this->generar([480, 960], ['webp', 'jpg']);

        self::assertSame(1, $segunda->imagenes);
        self::assertSame([], $segunda->generadas);
        self::assertSame(4, $segunda->existentes);
        self::assertFileDoesNotExist($this->carpetaTemporal() . '/publico/img/foto-480-480.webp');
        self::assertFileDoesNotExist($this->carpetaTemporal() . '/publico/img/foto-480-480.jpg');
    }

    #[Test]
    public function unNombreQueAcabaEnUnAnchoQueElSitioNoDeclaraSiEsUnaImagen(): void
    {
        $this->crearFichero('publico/img/banner-300.jpg', ImagenGd::jpeg(1000, 500));
        // jpg no es uno de los formatos: el nombre acaba en un ancho declarado, pero no es una variante
        $this->crearFichero('publico/img/otra-480.jpg', ImagenGd::jpeg(1000, 500));

        $informe = $this->generar([480], ['webp']);

        self::assertSame(2, $informe->imagenes);
        self::assertSame(['img/banner-300-480.webp', 'img/otra-480-480.webp'], $informe->generadas);
    }

    #[Test]
    public function giraLaImagenSegunLaOrientacionDeLaCamara(): void
    {
        // Guardada de 1200 × 800 con la orientación 6: se ve de 800 × 1200
        $this->crearFichero('publico/img/vertical.jpg', ImagenGd::jpeg(1200, 800, 6));

        $this->generar([480, 960], ['webp']);

        self::assertSame([480, 720], $this->medidas('img/vertical-480.webp'));
        // Sin ampliar: el ancho visto es 800
        self::assertSame([800, 1200], $this->medidas('img/vertical-960.webp'));
    }

    #[Test]
    public function laTransparenciaSeConservaEnWebpYPngYEnJpegSaleSobreBlanco(): void
    {
        $this->crearFichero('publico/img/logo.png', ImagenGd::png(800, 400, transparente: true));

        $this->generar([480], ['webp', 'jpg', 'png']);

        $webp = imagecreatefromwebp($this->carpetaTemporal() . '/publico/img/logo-480.webp');
        self::assertSame(127, (imagecolorat($webp, 470, 100) >> 24) & 0x7F, 'la mitad derecha sigue transparente en WebP');
        self::assertSame(0, (imagecolorat($webp, 10, 100) >> 24) & 0x7F, 'la izquierda sigue opaca');

        $jpg = imagecreatefromjpeg($this->carpetaTemporal() . '/publico/img/logo-480.jpg');
        $pixel = imagecolorat($jpg, 470, 100);
        self::assertSame([255, 255, 255], [($pixel >> 16) & 255, ($pixel >> 8) & 255, $pixel & 255], 'lo transparente sale blanco en JPEG');

        // El PNG transparente lleva canal alfa (tipo de color 6)
        self::assertSame(6, ord($this->leerFichero('publico/img/logo-480.png')[25]));
    }

    #[Test]
    public function unPngOpacoSaleSinCanalAlfa(): void
    {
        $this->crearFichero('publico/img/plano.png', ImagenGd::png(800, 400));

        $this->generar([480], ['png']);

        // Tipo de color 2: RGB, sin alfa
        self::assertSame(2, ord($this->leerFichero('publico/img/plano-480.png')[25]));
        self::assertSame([480, 240], $this->medidas('img/plano-480.png'));
    }

    #[Test]
    public function tambienGeneraAvifSiGdLoSabeEscribir(): void
    {
        if (!ImagenGd::sabeAvif()) {
            self::markTestSkipped('Esta instalación de GD no escribe AVIF');
        }

        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));

        $informe = $this->generar([480], ['avif', 'webp']);

        self::assertSame(['img/foto-480.avif', 'img/foto-480.webp'], $informe->generadas);
        self::assertSame([480, 240], $this->medidas('img/foto-480.avif'));
    }

    #[Test]
    public function unaImagenQueNoSePuedeLeerSeAvisaYSigueConLasDemas(): void
    {
        $this->crearFichero('publico/img/malo.jpg', 'esto no es una imagen');
        $this->crearFichero('publico/img/bueno.jpg', ImagenGd::jpeg(1000, 500));

        $informe = $this->generar([480], ['webp']);

        self::assertSame(['img/bueno-480.webp'], $informe->generadas);
        self::assertCount(1, $informe->avisos);
        self::assertStringStartsWith('publico/img/malo.jpg: ', (string) $informe->avisos[0]);
    }

    #[Test]
    public function noTocaLoQueNoEsJpegPngNiWebpNiLoQueSeIgnora(): void
    {
        $this->crearFichero('publico/img/animada.gif', 'GIF89a');
        $this->crearFichero('publico/img/dibujo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        $this->crearFichero('publico/img/Thumbs.db', 'x');
        $this->crearFichero('publico/.git/objeto.jpg', ImagenGd::jpeg(1000, 500));
        $this->crearFichero('publico/css/estilos.css', 'body {}');

        $informe = $this->generar([480], ['webp']);

        self::assertSame(0, $informe->imagenes);
        self::assertSame([], $informe->generadas);
        self::assertSame([], $informe->avisos);
    }

    #[Test]
    public function dosImagenesConElMismoNombreSinExtensionAvisanYSeQuedaLaPrimera(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));
        $this->crearFichero('publico/img/foto.png', ImagenGd::png(600, 300));

        $informe = $this->generar([480], ['webp']);

        self::assertSame(1, $informe->imagenes);
        self::assertCount(1, $informe->avisos);
        self::assertStringContainsString('publico/img/foto.png', (string) $informe->avisos[0]);
        self::assertSame([480, 240], $this->medidas('img/foto-480.webp'));
    }

    #[Test]
    public function recorreTodasLasCarpetasDePublico(): void
    {
        $this->crearFichero('publico/img/a.jpg', ImagenGd::jpeg(1000, 500));
        $this->crearFichero('publico/galeria/2026/b.png', ImagenGd::png(1000, 500));

        $informe = $this->generar([480], ['webp']);

        self::assertSame(['galeria/2026/b-480.webp', 'img/a-480.webp'], $informe->generadas);
    }

    #[Test]
    public function conOriginalesLeeDeSuCarpetaYEscribeEnPublicoSinCopiarElOriginal(): void
    {
        $this->crearFichero('originales/img/foto.png', ImagenGd::png(1000, 500));
        // Allí todo es original, aunque el nombre parezca una variante
        $this->crearFichero('originales/img/otra-480.png', ImagenGd::png(1000, 500));

        $informe = $this->generar([480], ['webp'], originales: 'originales');

        self::assertSame(2, $informe->imagenes);
        self::assertSame(['img/foto-480.webp', 'img/otra-480-480.webp'], $informe->generadas);
        self::assertFileDoesNotExist($this->carpetaTemporal() . '/publico/img/foto.png');
    }

    #[Test]
    public function losOriginalesTienenQueExistirYNoPuedenEstarEnPublicoNiEnSalida(): void
    {
        $this->crearFichero('publico/img/a.jpg', ImagenGd::jpeg(1000, 500));
        $this->crearFichero('salida/img/b.jpg', ImagenGd::jpeg(1000, 500));

        foreach (['no-existe', 'publico', 'publico/img', 'salida', '../fuera'] as $carpeta) {
            try {
                $this->generar([480], ['webp'], originales: $carpeta);
                self::fail("«{$carpeta}» debería rechazarse");
            } catch (ErrorDeProyecto $error) {
                self::assertNotSame('', $error->getMessage(), $carpeta);
            }
        }

        self::assertFileDoesNotExist($this->carpetaTemporal() . '/publico/img/a-480.webp');
    }

    #[Test]
    public function sinLaSeccionImagenesSeDetieneConUnErrorYNoEscribeNada(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));

        try {
            (new GeneradorDeVariantes(Proyecto::abrir($this->carpetaTemporal()), new Imagenes()))->generar();
            self::fail('Sin imagenes tiene que dar un error');
        } catch (ErrorDeProyecto $error) {
            self::assertStringContainsString('«imagenes»', $error->getMessage());
            self::assertSame('sitio.yml', $error->fichero);
        }

        self::assertSame(['foto.jpg'], array_map('basename', glob($this->carpetaTemporal() . '/publico/img/*') ?: []));
    }

    #[Test]
    public function abrirLeeLaSeccionImagenesDeSitioYml(): void
    {
        $this->crearFichero('sitio.yml', "nombre: Prueba\nurl: https://ejemplo.com\nimagenes:\n  anchos: [320, 640]\n  formatos: [webp]\n");
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));

        $informe = GeneradorDeVariantes::abrir(Proyecto::abrir($this->carpetaTemporal()))->generar();

        self::assertSame(['img/foto-320.webp', 'img/foto-640.webp'], $informe->generadas);
    }

    #[Test]
    public function abrirDaLosAvisosDeSitioYmlJuntoConLosDeLaGeneracion(): void
    {
        $this->crearFichero('sitio.yml', "nombre: Prueba\nurl: https://ejemplo.com\nimagenes:\n  anchos: [320]\n  formatos: [webp, bmp]\n");
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));

        $informe = GeneradorDeVariantes::abrir(Proyecto::abrir($this->carpetaTemporal()))->generar();

        self::assertCount(1, $informe->avisos);
        self::assertStringContainsString('bmp', (string) $informe->avisos[0]);
    }

    #[Test]
    public function elResumenCuentaLoHecho(): void
    {
        $informe = new InformeDeVariantes(2, ['a', 'b', 'c'], 2, [], 0.5);
        self::assertSame('Variantes: 2 imágenes, 3 ficheros generados (2 ya existían) en 0,50 s.', $informe->resumen());

        $informe = new InformeDeVariantes(1, ['a'], 1, [], 1.234);
        self::assertSame('Variantes: 1 imagen, 1 fichero generado (1 ya existía) en 1,23 s.', $informe->resumen());

        $informe = new InformeDeVariantes(0, [], 0, [new \Ehundu\Aviso('x')], 0.0);
        self::assertSame('Variantes: 0 imágenes, 0 ficheros generados en 0,00 s, 1 aviso.', $informe->resumen());
    }

    #[Test]
    public function avisaDeCadaFicheroQueEscribeSiSePide(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 500));
        $escritos = [];

        (new GeneradorDeVariantes(Proyecto::abrir($this->carpetaTemporal()), new Imagenes([480, 960], ['webp'])))
            ->generar(alGenerar: static function (string $ruta) use (&$escritos): void {
                $escritos[] = $ruta;
            });

        self::assertSame(['img/foto-480.webp', 'img/foto-960.webp'], $escritos);
    }

    #[Test]
    public function recortaAlCentroALaProporcionDeLaReglaAntesDeReducir(): void
    {
        $this->crearFichero('publico/img/negocio-a.jpg', ImagenGd::jpeg(1000, 1000));

        $informe = $this->generar([480, 960, 1600], ['webp'], recortes: [new Recorte('img/negocio-*', 3, 2)]);

        self::assertSame([], $informe->avisos);
        self::assertSame([480, 320], $this->medidas('img/negocio-a-480.webp'));
        self::assertSame([960, 640], $this->medidas('img/negocio-a-960.webp'));
        // El recorte, de 1000 por 667, es más estrecho que 1600: no se amplía
        self::assertSame([1000, 667], $this->medidas('img/negocio-a-1600.webp'));

        // Sobran el mismo trozo arriba y abajo: la imagen es un degradado de arriba abajo, y el recorte
        // empieza hacia el 17 % de su altura y acaba hacia el 83 %
        $recortada = imagecreatefromwebp($this->carpetaTemporal() . '/publico/img/negocio-a-480.webp');
        self::assertNotFalse($recortada);
        self::assertEqualsWithDelta(42, (imagecolorat($recortada, 240, 1) >> 16) & 0xFF, 12);
        self::assertEqualsWithDelta(212, (imagecolorat($recortada, 240, 318) >> 16) & 0xFF, 12);
    }

    #[Test]
    public function unaImagenQueNoEncajaConNingunaReglaNoSeRecorta(): void
    {
        $this->crearFichero('publico/img/negocio-a.jpg', ImagenGd::jpeg(1000, 1000));
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpeg(1000, 1000));

        $this->generar([480], ['webp'], recortes: [new Recorte('img/negocio-*', 3, 2)]);

        self::assertSame([480, 320], $this->medidas('img/negocio-a-480.webp'));
        self::assertSame([480, 480], $this->medidas('img/foto-480.webp'));
    }

    #[Test]
    public function ganaLaPrimeraReglaQueEncaja(): void
    {
        $this->crearFichero('publico/img/negocio-a.jpg', ImagenGd::jpeg(1000, 500));
        $this->crearFichero('publico/img/otra.jpg', ImagenGd::jpeg(1000, 500));

        $this->generar([480], ['webp'], recortes: [new Recorte('img/negocio-*', 2, 1), new Recorte('img/**', 1, 1)]);

        self::assertSame([480, 240], $this->medidas('img/negocio-a-480.webp'));
        self::assertSame([480, 480], $this->medidas('img/otra-480.webp'));
    }

    #[Test]
    public function elRecorteSeHaceSobreLaImagenYaGiradaPorLaCamara(): void
    {
        // 1200 por 800 con la orientación 6: tal como se ve, es de 800 por 1200
        $this->crearFichero('publico/img/vertical.jpg', ImagenGd::jpeg(1200, 800, 6));

        $this->generar([480, 1600], ['webp'], recortes: [new Recorte('img/*', 3, 2)]);

        // Se recorta a 3:2 apaisado, de 800 por 533, y la variante sale girada
        self::assertSame([480, 320], $this->medidas('img/vertical-480.webp'));
        self::assertSame([800, 533], $this->medidas('img/vertical-1600.webp'));
    }

    #[Test]
    public function unaImagenQueYaTieneLaProporcionSaleComoSinRegla(): void
    {
        $this->crearFichero('publico/img/ajustada.jpg', ImagenGd::jpeg(900, 600));

        $this->generar([480, 1600], ['webp'], recortes: [new Recorte('img/*', 3, 2)]);

        self::assertSame([480, 320], $this->medidas('img/ajustada-480.webp'));
        self::assertSame([900, 600], $this->medidas('img/ajustada-1600.webp'));
    }

    #[Test]
    public function lasVariantesRecortadasLasEncuentraVariantesConSuTamanoReal(): void
    {
        $this->crearFichero('publico/img/negocio-a.jpg', ImagenGd::jpeg(1000, 1000));
        $imagenes = new Imagenes([480, 960, 1600], ['webp'], '100vw', [new Recorte('img/negocio-*', 3, 2)]);

        (new GeneradorDeVariantes(Proyecto::abrir($this->carpetaTemporal()), $imagenes))->generar();

        $avisos = [];
        $variantes = (new Variantes(Proyecto::abrir($this->carpetaTemporal()), $imagenes, static fn (string $ruta) => null))
            ->buscar('img/negocio-a', static function (string $aviso) use (&$avisos): void {
                $avisos[] = $aviso;
            });

        self::assertNotNull($variantes);
        self::assertSame([], $avisos);
        self::assertSame('/img/negocio-a-480.webp 480w, /img/negocio-a-960.webp 960w, /img/negocio-a-1600.webp 1000w', $variantes['srcset']);
        self::assertSame([1000, 667], [$variantes['ancho'], $variantes['alto']]);
    }

    #[Test]
    public function conOriginalesLaReglaSeCompararaConLaRutaDentroDeLaCarpeta(): void
    {
        $this->crearFichero('originales/img/negocio-b.png', ImagenGd::png(1000, 1000));
        $this->crearFichero('originales/img/foto.png', ImagenGd::png(1000, 1000));

        $this->generar([480], ['webp'], originales: 'originales', recortes: [new Recorte('img/negocio-*', 3, 2)]);

        self::assertSame([480, 320], $this->medidas('img/negocio-b-480.webp'));
        self::assertSame([480, 480], $this->medidas('img/foto-480.webp'));
    }

    #[Test]
    public function cambiarUnaReglaNoRehaceLoQueYaExisteSalvoConForzar(): void
    {
        $this->crearFichero('publico/img/negocio-a.jpg', ImagenGd::jpeg(1000, 1000));
        $recortes = [new Recorte('img/negocio-*', 3, 2)];

        $this->generar([480], ['webp']);
        self::assertSame([480, 480], $this->medidas('img/negocio-a-480.webp'));

        $informe = $this->generar([480], ['webp'], recortes: $recortes);
        self::assertSame([], $informe->generadas);
        self::assertSame([480, 480], $this->medidas('img/negocio-a-480.webp'));

        $informe = $this->generar([480], ['webp'], forzar: true, recortes: $recortes);
        self::assertSame(['img/negocio-a-480.webp'], $informe->generadas);
        self::assertSame([480, 320], $this->medidas('img/negocio-a-480.webp'));
    }

    #[Test]
    public function laCalidadDelSitioSeUsaAlEscribirCadaFormato(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpegConRuido(300, 300));

        $this->generar([300], ['webp', 'jpg']);
        $webpDeSiempre = $this->peso('img/foto-300.webp');
        $jpgDeSiempre = $this->peso('img/foto-300.jpg');

        $this->generar([300], ['webp', 'jpg'], forzar: true, calidad: ['webp' => 20, 'jpg' => 20]);
        self::assertLessThan($webpDeSiempre, $this->peso('img/foto-300.webp'));
        self::assertLessThan($jpgDeSiempre, $this->peso('img/foto-300.jpg'));

        // Los formatos que la regla no nombra conservan la de siempre: los mismos bytes
        $this->generar([300], ['webp', 'jpg'], forzar: true, calidad: ['webp' => 20]);
        self::assertLessThan($webpDeSiempre, $this->peso('img/foto-300.webp'));
        self::assertSame($jpgDeSiempre, $this->peso('img/foto-300.jpg'));

        // Y con más calidad, más peso
        $this->generar([300], ['webp'], forzar: true, calidad: ['webp' => 95]);
        self::assertGreaterThan($webpDeSiempre, $this->peso('img/foto-300.webp'));
    }

    #[Test]
    public function tambienEscribeAvifConLaCalidadDelSitio(): void
    {
        if (!ImagenGd::sabeAvif()) {
            self::markTestSkipped('Esta instalación de GD no escribe AVIF');
        }

        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpegConRuido(200, 200));

        $this->generar([200], ['avif']);
        $deSiempre = $this->peso('img/foto-200.avif');

        $this->generar([200], ['avif'], forzar: true, calidad: ['avif' => 20]);
        self::assertLessThan($deSiempre, $this->peso('img/foto-200.avif'));
    }

    #[Test]
    public function cambiarLaCalidadNoRehaceLoQueYaExisteSalvoConForzar(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpegConRuido(300, 300));

        $this->generar([300], ['webp']);
        $deSiempre = $this->peso('img/foto-300.webp');

        $informe = $this->generar([300], ['webp'], calidad: ['webp' => 20]);
        self::assertSame([], $informe->generadas);
        self::assertSame($deSiempre, $this->peso('img/foto-300.webp'));

        $informe = $this->generar([300], ['webp'], forzar: true, calidad: ['webp' => 20]);
        self::assertSame(['img/foto-300.webp'], $informe->generadas);
        self::assertLessThan($deSiempre, $this->peso('img/foto-300.webp'));
    }

    #[Test]
    public function abrirLeeLaCalidadDeSitioYmlYLaAplica(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpegConRuido(300, 300));
        $this->generar([300], ['webp']);
        $deSiempre = $this->peso('img/foto-300.webp');

        $this->crearFichero('sitio.yml', "nombre: Prueba\nurl: https://ejemplo.com\nimagenes:\n  anchos: [300]\n  calidad:\n    webp: 20\n");
        $informe = GeneradorDeVariantes::abrir(Proyecto::abrir($this->carpetaTemporal()))->generar(true);

        self::assertSame([], $informe->avisos);
        self::assertLessThan($deSiempre, $this->peso('img/foto-300.webp'));
    }

    #[Test]
    public function generarDeUsaLaCalidadDelSitio(): void
    {
        $this->crearFichero('publico/img/foto.jpg', ImagenGd::jpegConRuido(300, 300));
        $this->generar([300], ['webp']);
        $deSiempre = $this->peso('img/foto-300.webp');

        $generador = $this->abrir("imagenes:\n  anchos: [300]\n  calidad:\n    webp: 20\n");
        $generador->generarDe('img/foto.jpg', true);

        self::assertLessThan($deSiempre, $this->peso('img/foto-300.webp'));
    }

    #[Test]
    public function abrirLeeLosRecortesDeSitioYmlYLosAplica(): void
    {
        $this->crearFichero(
            'sitio.yml',
            "nombre: Prueba\nurl: https://ejemplo.com\nimagenes:\n  anchos: [480]\n  recortes:\n    - donde: \"img/fotos/negocio-*\"\n      proporcion: 3:2\n",
        );
        $this->crearFichero('publico/img/fotos/negocio-a.jpg', ImagenGd::jpeg(1000, 1000));

        $informe = GeneradorDeVariantes::abrir(Proyecto::abrir($this->carpetaTemporal()))->generar();

        self::assertSame([], $informe->avisos);
        self::assertSame([480, 320], $this->medidas('img/fotos/negocio-a-480.webp'));
    }

    #[Test]
    public function generarDeHaceSoloLasVariantesDeUnaImagenYDaSusRutas(): void
    {
        $this->crearFichero('publico/img/a.jpg', ImagenGd::jpeg(1000, 500));
        $this->crearFichero('publico/img/b.jpg', ImagenGd::jpeg(1000, 500));

        $generadas = $this->abrir("imagenes:\n  anchos: [480, 960]\n  formatos: [webp, jpg]\n")->generarDe('img/a.jpg');

        self::assertSame(['img/a-480.webp', 'img/a-960.webp', 'img/a-480.jpg', 'img/a-960.jpg'], $generadas);
        self::assertSame([480, 240], $this->medidas('img/a-480.webp'));
        self::assertFileDoesNotExist($this->carpetaTemporal() . '/publico/img/b-480.webp');
    }

    #[Test]
    public function generarDeNoRehaceLoQueYaExisteSalvoConForzar(): void
    {
        $this->crearFichero('publico/img/a.jpg', ImagenGd::jpeg(1000, 500));
        $generador = $this->abrir();

        self::assertSame(['img/a-480.webp', 'img/a-960.webp'], $generador->generarDe('img/a.jpg'));
        self::assertSame([], $generador->generarDe('img/a.jpg'));
        self::assertSame(['img/a-480.webp', 'img/a-960.webp'], $generador->generarDe('img/a.jpg', forzar: true));
    }

    #[Test]
    public function generarDeAplicaLosRecortesDelSitio(): void
    {
        $this->crearFichero('publico/img/fotos/negocio-a.jpg', ImagenGd::jpeg(1000, 1000));
        $this->crearFichero('publico/img/fotos/otra.jpg', ImagenGd::jpeg(1000, 1000));

        $generador = $this->abrir("imagenes:\n  anchos: [480]\n  recortes:\n    - donde: \"img/fotos/negocio-*\"\n      proporcion: 3:2\n");

        self::assertSame(['img/fotos/negocio-a-480.webp'], $generador->generarDe('img/fotos/negocio-a.jpg'));
        self::assertSame(['img/fotos/otra-480.webp'], $generador->generarDe('img/fotos/otra.jpg'));
        self::assertSame([480, 320], $this->medidas('img/fotos/negocio-a-480.webp'));
        self::assertSame([480, 480], $this->medidas('img/fotos/otra-480.webp'));
    }

    #[Test]
    public function generarDeAdmiteLaRutaConBarraInicialOInvertida(): void
    {
        $this->crearFichero('publico/img/a.jpg', ImagenGd::jpeg(1000, 500));
        $generador = $this->abrir();

        self::assertSame(['img/a-480.webp', 'img/a-960.webp'], $generador->generarDe('/img\\a.jpg'));
    }

    #[Test]
    public function generarDeNoHaceNadaSiElSitioNoDeclaraImagenes(): void
    {
        $this->crearFichero('publico/img/a.jpg', ImagenGd::jpeg(1000, 500));

        $generador = $this->abrir('');

        self::assertSame([], $generador->generarDe('img/a.jpg'));
        self::assertSame([], $generador->generarDe('img/no-existe.jpg'));
        self::assertSame(['a.jpg'], $this->ficherosDe('publico/img'));
    }

    #[Test]
    public function generarDeDejaPasarLoQueNoTieneVariantes(): void
    {
        $this->crearFichero('publico/img/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        $this->crearFichero('publico/img/a-480.webp', 'ya es una variante');
        $generador = $this->abrir();

        self::assertSame([], $generador->generarDe('img/logo.svg'));
        self::assertSame([], $generador->generarDe('img/a-480.webp'));
        self::assertSame(['a-480.webp', 'logo.svg'], $this->ficherosDe('publico/img'));
    }

    #[Test]
    public function generarDeAvisaDeUnaImagenDanadaYNoEscribeNada(): void
    {
        $this->crearFichero('publico/img/rota.jpg', 'esto no es un JPEG');
        $avisos = new Avisos();

        self::assertSame([], $this->abrir("imagenes:\n  anchos: [480]\n", $avisos)->generarDe('img/rota.jpg'));

        self::assertCount(1, $avisos->todos());
        self::assertStringContainsString('no es una imagen JPEG, PNG o WebP', $avisos->todos()[0]->mensaje);
        self::assertSame(['rota.jpg'], $this->ficherosDe('publico/img'));
    }

    #[Test]
    public function generarDeLanzaErrorSiLaRutaSaleDePublicoOLaImagenNoExiste(): void
    {
        $generador = $this->abrir();

        foreach (['../sitio.yml', 'img/../../sitio.yml', ''] as $ruta) {
            try {
                $generador->generarDe($ruta);
                self::fail("«{$ruta}» tendría que haber lanzado un error");
            } catch (ErrorDeProyecto $error) {
                self::assertStringContainsString('dentro de publico/', $error->getMessage());
            }
        }

        $this->expectException(ErrorDeProyecto::class);
        $this->expectExceptionMessage('No existe la imagen: publico/img/no-existe.jpg');
        $generador->generarDe('img/no-existe.jpg');
    }

    /**
     * Abre el generador sobre el sitio de la prueba, con esta sección `imagenes` en su `sitio.yml`.
     */
    private function abrir(string $imagenes = "imagenes:\n  anchos: [480, 960]\n", ?Avisos $avisos = null): GeneradorDeVariantes
    {
        $this->crearFichero('sitio.yml', "nombre: Prueba\nurl: https://ejemplo.com\n{$imagenes}");

        return GeneradorDeVariantes::abrir(Proyecto::abrir($this->carpetaTemporal()), $avisos);
    }

    /**
     * @return list<string> los ficheros de una carpeta del proyecto, por orden, sin subcarpetas
     */
    private function ficherosDe(string $carpeta): array
    {
        $nombres = array_values(array_diff(scandir($this->carpetaTemporal() . "/{$carpeta}") ?: [], ['.', '..']));
        sort($nombres);

        return $nombres;
    }

    /**
     * @param list<int>     $anchos
     * @param list<string>  $formatos
     * @param list<Recorte> $recortes
     * @param array<string, int> $calidad
     */
    private function generar(array $anchos, array $formatos, bool $forzar = false, ?string $originales = null, array $recortes = [], array $calidad = []): InformeDeVariantes
    {
        return (new GeneradorDeVariantes(Proyecto::abrir($this->carpetaTemporal()), new Imagenes($anchos, $formatos, '100vw', $recortes, $calidad)))
            ->generar($forzar, $originales);
    }

    /**
     * @return int lo que pesa un fichero de `publico/`, en bytes
     */
    private function peso(string $ruta): int
    {
        $peso = filesize($this->carpetaTemporal() . "/publico/{$ruta}");
        self::assertNotFalse($peso, "publico/{$ruta} no existe");

        return $peso;
    }

    /**
     * @return array{int, int} el ancho y el alto de un fichero de `publico/`
     */
    private function medidas(string $ruta): array
    {
        $medidas = getimagesize($this->carpetaTemporal() . "/publico/{$ruta}");
        self::assertIsArray($medidas, "publico/{$ruta} no es una imagen");

        return [$medidas[0], $medidas[1]];
    }
}
