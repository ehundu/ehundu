# CLAUDE.md

Contexto para Claude Code. Léelo entero antes de escribir código.

## Qué es Ehundu

Un generador de sitios estáticos en PHP, al estilo de Eleventy y Lume, pensado
para compilar también dentro de un proceso web y no solo desde la consola.
Compila una carpeta de contenido y plantillas a HTML. Licencia MIT.

La orden de consola es una forma de usarlo; la otra es incrustarlo en un
programa (por ejemplo, una herramienta de edición) que llama a la misma API.
Ese es el rasgo que lo distingue y el criterio para decidir qué entra.

## Documentación

- `docs/formato.md` — **fuente de verdad.** Es el contrato del formato de un
  proyecto: carpetas, ficheros de datos, campos del front matter, URL,
  colecciones, plantillas, Markdown, atajos y multiidioma. Si el código y el
  formato no coinciden, manda el formato.

## Idioma

- Formato del proyecto (carpetas, campos, ficheros de datos): **español**.
  Decisión cerrada y deliberada: el proyecto defiende el español como idioma
  de trabajo. No lo "corrijas" al inglés.
- Documentación, mensajes de consola, mensajes de error y commits: español.
- Identificadores del código (clases, métodos, variables): **español, sin
  tildes ni eñes** (`Pagina`, `Coleccion`, `$pagina->etiquetas`). Los nombres
  que imponen PHP y las dependencias se quedan como vienen. Nada de híbridos
  tipo `PaginaRenderer`.

## Organización

    src/          el motor, espacio de nombres Ehundu\
    pruebas/      pruebas unitarias, espacio de nombres Ehundu\Pruebas\
    bin/ehundu    la orden de consola
    recursos/     plantillas que trae el motor (los atajos incluidos)
    docs/         documentación: el formato (formato.md), la previsualización,
                  la compilación incremental y el despliegue
    marca/        el logotipo de Ehundu en SVG: símbolo, horizontal y vertical,
                  en color y en negativo; en nidel/, las ilustraciones de
                  Nidel en WebP sin pérdida, fuera del paquete de Composer.
                  La licencia MIT no cubre nada de marca/ (marca/README.md)
    herramientas/ lo que sirve para desarrollar el motor, no para usarlo:
                  construir-phar.php
    paquete/      el ehundu.phar construido (no se versiona)

Las clases de prueba llevan el sufijo `Prueba` y los métodos el atributo
`#[Test]`, para que se llamen en español (`fallaSiLaCarpetaNoExiste`). Las
pruebas se ejecutan con `composer pruebas`. Las de FTP necesitan la extensión
`ftp`; si no está activa, se saltan (en Windows:
`php -d extension=ftp vendor/bin/phpunit`).

`composer phar` construye `paquete/ehundu.phar`: el motor, `recursos/` y las
dependencias de producción en un solo fichero, que se usa con
`php ehundu.phar compilar`. `PharPrueba` lo construye y comprueba que compila
igual que la biblioteca; necesita Composer y se salta si no lo encuentra. Lo
que haya en `recursos/` o lo que el motor lea con una ruta relativa a su
código tiene que funcionar también dentro del paquete (rutas `phar://`: nada
de `realpath` ni `glob` sobre ellas).

El trabajo va en la rama `desarrollo`. `main` solo recibe versiones
publicadas, la primera en la 0.1: no hagas commits en `main`.

**Nada privado entra en este repositorio:** ni nombres ni datos de clientes,
ni rutas de máquinas concretas. Los ejemplos de las pruebas y de la
documentación son inventados.

## Reglas que no se rompen

1. **PHP 8.4+** y el mínimo de extensiones. Nada que exija `exec()`,
   `proc_open()` ni binarios externos: el motor tiene que funcionar en un
   alojamiento compartido cualquiera. Si trabajas con PHP 8.5, no uses nada
   exclusivo de 8.5 (operador `|>`, `array_first`/`array_last`, `clone` con
   argumentos, `#[\NoDiscard]`).
2. **Dependencias mínimas.** Previstas: `twig/twig`, `league/commonmark`,
   `symfony/yaml`, y PHPUnit para pruebas. Cualquier otra, justifícala y
   pregunta antes de añadirla. La única opcional es `dompdf/dompdf`, para el
   PDF de una página (decisión 96 del formato): va en `suggest` y en
   `require-dev`, nunca en `require`, y el motor funciona sin ella.
3. **Todo lo que afecta al resultado vive en la carpeta del proyecto.** El
   motor solo lee de ella y solo escribe en `salida/` y, en una compilación
   por lotes o incremental entre procesos (formato §10.4 y §10.5), en
   `.ehundu/`, que no afecta al resultado.
4. **El Markdown no pasa por Twig.** Los atajos (`[imagen ...]`) son un
   vocabulario cerrado, se resuelven sobre el HTML ya convertido y no admiten
   expresiones ni lógica. Ver §8.1 del formato.
5. **Las imágenes no se procesan en el build.** Se copian tal cual desde
   `publico/`. Las variantes de ancho las genera `ehundu imagenes`, una orden
   aparte que usa GD si está, que las recorta a una proporción si una regla de
   `recortes` lo pide, que da a cada formato la `calidad` que diga el sitio y
   que `compilar` no llama (formato §9.2, decisiones 153, 154 y 157). Nada de
   Imagick.
6. **Sin pipeline de assets.** El CSS y el JS llegan escritos; el motor solo
   los copia, los incrusta o los reúne en un fichero con la huella de su
   contenido cuando una página lo declara. No los transforma.
7. **Nada de código propio por sitio.** El motor no carga ni ejecuta PHP que
   venga del proyecto que compila, y no lo hará dentro de una versión mayor del
   formato (formato §12, regla 4).
8. **La orden de consola es una envoltura fina** sobre una API de biblioteca.
   Un programa que incruste el motor llamará a esa misma API desde un proceso
   web, así que el motor no puede depender de nada propio de la consola.
9. **La compilación es una interfaz.** La previsualización ya compila de
   forma incremental y tiene que dar siempre lo mismo que una compilación
   completa (ver `docs/compilacion.md`). Cualquier cosa nueva que una
   plantilla, un atajo o el Markdown puedan leer (un fichero, una colección,
   otra página) tiene que anotarse en el registro de la página, y las pruebas
   de equivalencia tienen que cubrirla. Repartir el trabajo en llamadas ya
   existe (formato §10.4 y §10.5): no mezcles decidir qué se rehace con
   rehacerlo, ni al compilar ni al desplegar.
10. **Errores claros y en español**, con fichero y línea cuando se pueda. Un
    valor que no vale en un campo reservado avisa; no rompe el build salvo
    que sea imprescindible (§4 del formato).

## Fuera de alcance (todavía)

No implementes nada de esto aunque parezca fácil: catálogo de componentes con
parámetros, tokens de estilo, generación de imágenes, paginación,
procesadores sobre el HTML generado, pasos posteriores al build, búsqueda.
No está descartado para siempre (formato §13): es lo que no se hace sin que
se decida antes.
El PDF de una página (§10.3 del formato) no es un procesador: es una salida
más de la página, con su propia plantilla.

El multiidioma entra en la 0.3, tal como lo define el §15 del formato
(decisiones 72 a 81).

El despliegue (carpeta, FTP, SFTP, S3) está en el motor: ver
`docs/despliegue.md`. Nada de APIs propias de un proveedor ni de pasos
después de desplegar.

## Orden de trabajo de las primeras versiones

1. Esqueleto: `composer.json`, autoload, PHPUnit y la orden `ehundu` con
   `compilar` como único comando.
2. Lectura del proyecto: `sitio.yml`, `datos/`, front matter con los alias
   ingleses aceptados, cascada de `_datos.yml`.
3. URL: derivada de la ruta, patrón con filtro `slug`, `url: false` para
   fragmentos.
4. Colecciones por etiqueta con los filtros del §6.
5. Twig: plantillas, parciales, variables y funciones del §7.
6. Markdown: figuras desde imágenes, enlaces externos, atajos `imagen`,
   `video` y `archivo`.
7. Copia de `publico/`, CSS por página, `sitemap.xml` y `feed.xml`.

Cada paso con sus pruebas antes de pasar al siguiente.

## Forma de trabajar

- Pasos pequeños y verificables. Ejecuta las pruebas tú mismo.
- Si al implementar algo el formato resulta ambiguo, incompleto o
  contradictorio, **para y pregunta**. No lo resuelvas por tu cuenta en el
  código: la decisión se toma, se anota en `docs/formato.md` y luego se
  implementa.
- Si una decisión de diseño no está en la documentación, propón opciones con
  sus consecuencias en lugar de elegir en silencio.
- Las explicaciones, mejor en prosa que en listas de viñetas.
