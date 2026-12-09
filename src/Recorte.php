<?php

declare(strict_types=1);

namespace Ehundu;

/**
 * Una regla de `recortes`, en la sección `imagenes` de `sitio.yml` (formato §2): un patrón sobre el
 * tronco de las imágenes y la proporción `ancho:alto` a la que `ehundu imagenes` las recorta (§9.2).
 *
 * En el patrón, `*` vale por cualquier tramo de un nombre, sin barras, y `**`, por cualquier tramo,
 * también con barras; todo lo demás es literal.
 *
 * @internal
 */
final readonly class Recorte
{
    /** @var non-empty-string */
    private string $expresion;

    /**
     * @param string $donde el patrón sobre el tronco de la imagen, sin barra inicial
     * @param int    $ancho el ancho de la proporción, mayor que cero
     * @param int    $alto  el alto de la proporción, mayor que cero
     */
    public function __construct(
        public string $donde,
        public int $ancho,
        public int $alto,
    ) {
        $this->expresion = self::expresionDe($donde);
    }

    /**
     * Si el tronco de una imagen (su ruta sin la extensión, relativa a `publico/`) encaja con el patrón.
     */
    public function coincide(string $tronco): bool
    {
        return preg_match($this->expresion, $tronco) === 1;
    }

    /**
     * El mayor rectángulo de esa proporción que cabe en una imagen de $ancho por $alto, centrado.
     * Si la imagen ya tiene la proporción, es la imagen entera.
     *
     * @return array{int, int, int, int} la esquina de arriba a la izquierda (x, y), el ancho y el alto
     */
    public function sobre(int $ancho, int $alto): array
    {
        if ($ancho * $this->alto > $alto * $this->ancho) {
            // Más ancha que la proporción: sobran los lados
            $nuevoAncho = max(1, min($ancho, (int) round($alto * $this->ancho / $this->alto)));
            $nuevoAlto = $alto;
        } else {
            // Más alta, o igual: sobran arriba y abajo
            $nuevoAncho = $ancho;
            $nuevoAlto = max(1, min($alto, (int) round($ancho * $this->alto / $this->ancho)));
        }

        return [intdiv($ancho - $nuevoAncho, 2), intdiv($alto - $nuevoAlto, 2), $nuevoAncho, $nuevoAlto];
    }

    /**
     * @return non-empty-string
     */
    private static function expresionDe(string $patron): string
    {
        $expresion = '';

        foreach (preg_split('/(\*\*|\*)/', $patron, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $parte) {
            $expresion .= match ($parte) {
                '**' => '.*',
                '*' => '[^/]*',
                default => preg_quote($parte, '#'),
            };
        }

        return '#^' . $expresion . '$#D';
    }
}
