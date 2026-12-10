<?php

declare(strict_types=1);

namespace Ehundu;

/**
 * La sección `imagenes` de `sitio.yml` (formato §2): los anchos y los formatos
 * en que otra herramienta deja las variantes de cada imagen de `publico/`, y el
 * `sizes` que llevan las del atajo `imagen` y las figuras del Markdown (§7.3, §8),
 * y las reglas de `recortes` y la `calidad` de cada formato, que solo lee `ehundu imagenes` (§9.2).
 *
 * El motor no genera ninguna variante al compilar: las busca (`Variantes`). Sin la
 * sección, o sin ningún ancho válido, las imágenes salen como siempre.
 *
 * @internal
 */
final readonly class Imagenes
{
    /** El `sizes` de una imagen si el sitio no dice otro: nunca pide menos imagen de la que hace falta. */
    public const string SIZES_POR_DEFECTO = '100vw';

    /** Los formatos que se pueden pedir, con su tipo MIME. */
    public const array FORMATOS = [
        'avif' => 'image/avif',
        'webp' => 'image/webp',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    public const array FORMATOS_POR_DEFECTO = ['webp'];

    /**
     * La calidad con que `ehundu imagenes` escribe cada formato con pérdida si el sitio no dice otra (formato §2 y §9.2).
     * No son comparables entre formatos: un AVIF de 55 se ve como un WebP de 80. `jpeg` es `jpg`, y el PNG no tiene calidad.
     */
    public const array CALIDAD_POR_DEFECTO = ['webp' => 80, 'avif' => 55, 'jpg' => 82];

    private const array CAMPOS = ['anchos', 'formatos', 'sizes', 'recortes', 'calidad'];

    private const array CAMPOS_DE_UN_RECORTE = ['donde', 'proporcion'];

    /**
     * @param list<int>     $anchos   los anchos pedidos, de menor a mayor; vacío si no hay sección o no vale
     * @param list<string>  $formatos de más a menos preferido; el último es el de reserva
     * @param string        $sizes    el de las imágenes del atajo y de las figuras si no dicen otro
     * @param list<Recorte> $recortes las reglas de recorte de `ehundu imagenes`, en el orden en que se escribieron
     * @param array<string, int> $calidad la calidad que el sitio da a algunos formatos (`webp`, `avif`, `jpg`); los
     *                                    que no están usan `CALIDAD_POR_DEFECTO`
     */
    public function __construct(
        public array $anchos = [],
        public array $formatos = self::FORMATOS_POR_DEFECTO,
        public string $sizes = self::SIZES_POR_DEFECTO,
        public array $recortes = [],
        public array $calidad = [],
    ) {
    }

    /**
     * La calidad con que se escribe un formato con pérdida: la que dice el sitio o, si no dice ninguna, la de por
     * defecto. `jpeg` es `jpg`.
     *
     * @throws \InvalidArgumentException si el formato no tiene calidad (el PNG se escribe sin pérdida)
     */
    public function calidadDe(string $formato): int
    {
        $formato = $formato === 'jpeg' ? 'jpg' : $formato;

        return $this->calidad[$formato]
            ?? self::CALIDAD_POR_DEFECTO[$formato]
            ?? throw new \InvalidArgumentException("El formato «{$formato}» no tiene calidad");
    }

    /**
     * Si el sitio declara variantes de imagen.
     */
    public function activa(): bool
    {
        return $this->anchos !== [];
    }

    /**
     * La regla de recorte que toca a una imagen: la primera que encaja con su tronco (su ruta sin la
     * extensión, relativa a `publico/`), o null si no la toca ninguna.
     */
    public function recorteDe(string $tronco): ?Recorte
    {
        foreach ($this->recortes as $recorte) {
            if ($recorte->coincide($tronco)) {
                return $recorte;
            }
        }

        return null;
    }

    /**
     * El tipo MIME de un formato de los que se pueden pedir.
     */
    public static function tipoDe(string $formato): string
    {
        return self::FORMATOS[$formato] ?? 'application/octet-stream';
    }

    /**
     * Lee la sección tal como sale del YAML. Lo que no vale se avisa, con la
     * línea de `imagenes`, y se ignora: nunca detiene la compilación.
     *
     * @param int|null $linea la de `imagenes` en `sitio.yml`
     */
    public static function leer(mixed $valor, ?int $linea, Avisos $avisos): self
    {
        if ($valor === null) {
            return new self();
        }

        $fichero = Proyecto::SITIO;

        if (!is_array($valor) || ($valor !== [] && array_is_list($valor))) {
            $avisos->registrar('«imagenes» tiene que ser un mapa con «anchos», «formatos», «sizes», «recortes» y «calidad»; se ignora', $fichero, $linea);

            return new self();
        }

        foreach (array_keys($valor) as $campo) {
            if (!in_array($campo, self::CAMPOS, true)) {
                $avisos->registrar("«imagenes» no admite «{$campo}»; se ignora", $fichero, $linea);
            }
        }

        $anchos = self::leerAnchos($valor['anchos'] ?? null, $linea, $avisos);

        if ($anchos === []) {
            return new self();
        }

        return new self(
            $anchos,
            self::leerFormatos($valor['formatos'] ?? null, $linea, $avisos),
            self::leerSizes($valor['sizes'] ?? null, $linea, $avisos),
            self::leerRecortes($valor['recortes'] ?? null, $linea, $avisos),
            self::leerCalidad($valor['calidad'] ?? null, $linea, $avisos),
        );
    }

    /**
     * La `calidad` de cada formato con pérdida. Una entrada que no vale se avisa y se ignora (ese formato usa la de por
     * defecto); las demás siguen valiendo. Si `jpg` y `jpeg` están las dos, vale la última.
     *
     * @return array<string, int> con las claves `webp`, `avif` y `jpg`
     */
    private static function leerCalidad(mixed $valor, ?int $linea, Avisos $avisos): array
    {
        if ($valor === null || $valor === []) {
            return [];
        }

        $fichero = Proyecto::SITIO;

        if (!is_array($valor) || array_is_list($valor)) {
            $avisos->registrar('«imagenes»: «calidad» tiene que ser un mapa con la calidad de cada formato (webp, avif, jpg), por ejemplo {webp: 85}, porque un mismo número no vale para todos; se ignora', $fichero, $linea);

            return [];
        }

        $calidad = [];

        foreach ($valor as $clave => $numero) {
            $formato = strtolower(trim((string) $clave));
            $formato = $formato === 'jpeg' ? 'jpg' : $formato;

            if ($formato === 'png') {
                $avisos->registrar('«imagenes»: «calidad» no admite «png», que se escribe sin pérdida y no tiene calidad; se ignora', $fichero, $linea);

                continue;
            }

            if (!isset(self::CALIDAD_POR_DEFECTO[$formato])) {
                $avisos->registrar("«imagenes»: «calidad» no admite «{$clave}» (valen webp, avif, jpg y jpeg); se ignora", $fichero, $linea);

                continue;
            }

            if (!is_int($numero) || $numero < 1 || $numero > 100) {
                $texto = is_scalar($numero) ? (string) $numero : get_debug_type($numero);
                $avisos->registrar("«imagenes»: la calidad de «{$formato}» tiene que ser un entero de 1 a 100, y no «{$texto}»; se usa " . self::CALIDAD_POR_DEFECTO[$formato], $fichero, $linea);

                continue;
            }

            $calidad[$formato] = $numero;
        }

        return $calidad;
    }

    /**
     * Las reglas de `recortes`. Una regla que no vale se avisa y se ignora; las demás siguen valiendo.
     *
     * @return list<Recorte>
     */
    private static function leerRecortes(mixed $valor, ?int $linea, Avisos $avisos): array
    {
        if ($valor === null) {
            return [];
        }

        $fichero = Proyecto::SITIO;

        if (!is_array($valor) || !array_is_list($valor)) {
            $avisos->registrar('«imagenes»: «recortes» tiene que ser una lista de reglas, cada una con «donde» y «proporcion»; se ignora', $fichero, $linea);

            return [];
        }

        $recortes = [];

        foreach ($valor as $posicion => $regla) {
            $cual = 'la regla ' . ($posicion + 1) . ' de «recortes»';

            if (!is_array($regla) || $regla === [] || array_is_list($regla)) {
                $avisos->registrar("«imagenes»: {$cual} tiene que ser un mapa con «donde» y «proporcion»; se ignora", $fichero, $linea);

                continue;
            }

            foreach (array_keys($regla) as $campo) {
                if (!in_array($campo, self::CAMPOS_DE_UN_RECORTE, true)) {
                    $avisos->registrar("«imagenes»: {$cual} no admite «{$campo}»; se ignora", $fichero, $linea);
                }
            }

            $donde = self::leerDonde($regla['donde'] ?? null, $cual, $linea, $avisos);
            $proporcion = self::leerProporcion($regla['proporcion'] ?? null, $cual, $linea, $avisos);

            if ($donde !== null && $proporcion !== null) {
                $recortes[] = new Recorte($donde, $proporcion[0], $proporcion[1]);
            }
        }

        return $recortes;
    }

    /**
     * El patrón de una regla, sin la barra inicial; null, con su aviso, si no vale.
     */
    private static function leerDonde(mixed $valor, string $cual, ?int $linea, Avisos $avisos): ?string
    {
        $fichero = Proyecto::SITIO;

        if ($valor === null) {
            $avisos->registrar("«imagenes»: {$cual} necesita «donde», el patrón de las imágenes que recorta (por ejemplo img/fotos/negocio-*); se ignora la regla", $fichero, $linea);

            return null;
        }

        $patron = is_string($valor) ? ltrim(trim($valor), '/') : '';

        if ($patron === '') {
            $avisos->registrar("«imagenes»: «donde» de {$cual} tiene que ser un texto con el patrón de las imágenes que recorta; se ignora la regla", $fichero, $linea);

            return null;
        }

        if (str_contains($patron, '\\')) {
            $avisos->registrar("«imagenes»: «donde» de {$cual} se escribe con barras normales (/), no con «\\»; se ignora la regla", $fichero, $linea);

            return null;
        }

        if (preg_match('/\.(?:jpe?g|png|webp|gif|avif|svg)$/i', $patron) === 1) {
            $avisos->registrar("«imagenes»: «donde» de {$cual} se escribe sin la extensión, porque se compara con la ruta sin ella (por ejemplo img/fotos/negocio-*); se ignora la regla", $fichero, $linea);

            return null;
        }

        return $patron;
    }

    /**
     * La proporción `ancho:alto` de una regla; null, con su aviso, si no vale.
     *
     * @return array{int, int}|null
     */
    private static function leerProporcion(mixed $valor, string $cual, ?int $linea, Avisos $avisos): ?array
    {
        $fichero = Proyecto::SITIO;

        if ($valor === null) {
            $avisos->registrar("«imagenes»: {$cual} necesita «proporcion», con la forma ancho:alto (por ejemplo 3:2); se ignora la regla", $fichero, $linea);

            return null;
        }

        if (is_string($valor) && preg_match('/^(\d{1,5})\s*:\s*(\d{1,5})$/', trim($valor), $partes) === 1 && (int) $partes[1] > 0 && (int) $partes[2] > 0) {
            return [(int) $partes[1], (int) $partes[2]];
        }

        $texto = is_scalar($valor) ? (string) $valor : get_debug_type($valor);
        $avisos->registrar("«imagenes»: «proporcion» de {$cual} se escribe ancho:alto, con dos enteros mayores que cero (por ejemplo 3:2), y no «{$texto}»; se ignora la regla", $fichero, $linea);

        return null;
    }

    /**
     * @return list<int>
     */
    private static function leerAnchos(mixed $valor, ?int $linea, Avisos $avisos): array
    {
        $fichero = Proyecto::SITIO;

        if ($valor === null) {
            $avisos->registrar('«imagenes» necesita «anchos», la lista de anchos de las variantes (por ejemplo [480, 960, 1600]); se ignora la sección', $fichero, $linea);

            return [];
        }

        if (!is_array($valor) || !array_is_list($valor)) {
            $avisos->registrar('«imagenes»: «anchos» tiene que ser una lista de números enteros mayores que cero; se ignora la sección', $fichero, $linea);

            return [];
        }

        $anchos = [];

        foreach ($valor as $ancho) {
            if (is_int($ancho) && $ancho > 0) {
                $anchos[] = $ancho;

                continue;
            }

            $texto = is_scalar($ancho) ? (string) $ancho : get_debug_type($ancho);
            $avisos->registrar("«imagenes»: «{$texto}» no es un ancho válido (un número entero mayor que cero); se ignora", $fichero, $linea);
        }

        if ($anchos === []) {
            $avisos->registrar('«imagenes»: «anchos» no tiene ningún ancho válido; se ignora la sección', $fichero, $linea);

            return [];
        }

        $anchos = array_values(array_unique($anchos));
        sort($anchos);

        return $anchos;
    }

    /**
     * @return list<string>
     */
    private static function leerFormatos(mixed $valor, ?int $linea, Avisos $avisos): array
    {
        if ($valor === null) {
            return self::FORMATOS_POR_DEFECTO;
        }

        $fichero = Proyecto::SITIO;
        $admitidos = implode(', ', array_keys(self::FORMATOS));

        if (!is_array($valor) || !array_is_list($valor)) {
            $avisos->registrar("«imagenes»: «formatos» tiene que ser una lista ({$admitidos}); se usa webp", $fichero, $linea);

            return self::FORMATOS_POR_DEFECTO;
        }

        $formatos = [];

        foreach ($valor as $formato) {
            $limpio = is_string($formato) ? strtolower(trim($formato)) : null;

            if ($limpio === null || !isset(self::FORMATOS[$limpio])) {
                $texto = is_scalar($formato) ? (string) $formato : get_debug_type($formato);
                $avisos->registrar("«imagenes»: «formatos» no admite «{$texto}» (valen {$admitidos}); se ignora", $fichero, $linea);

                continue;
            }

            if (!in_array($limpio, $formatos, true)) {
                $formatos[] = $limpio;
            }
        }

        if ($formatos === []) {
            $avisos->registrar('«imagenes»: «formatos» no tiene ningún formato válido; se usa webp', $fichero, $linea);

            return self::FORMATOS_POR_DEFECTO;
        }

        return $formatos;
    }

    private static function leerSizes(mixed $valor, ?int $linea, Avisos $avisos): string
    {
        if ($valor === null) {
            return self::SIZES_POR_DEFECTO;
        }

        if (is_string($valor) && trim($valor) !== '') {
            return trim($valor);
        }

        $avisos->registrar('«imagenes»: «sizes» tiene que ser un texto, por ejemplo "(min-width: 60rem) 50rem, 100vw"; se usa ' . self::SIZES_POR_DEFECTO, Proyecto::SITIO, $linea);

        return self::SIZES_POR_DEFECTO;
    }
}
