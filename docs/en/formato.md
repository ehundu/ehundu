# The format of a project, version 1

> This is a translation of [`formato.md`](../formato.md), which is in Spanish and is the one that prevails if the two differ. Names that belong to the format (folders, fields, commands, functions, shortcodes) are kept in Spanish, as in the code; the first time one appears in a section its meaning is given. The register of decisions (appendix A, §14) and the schema (§11, [`esquema.md`](../esquema.md)) are not translated: they are in Spanish.

This document is the contract of the format of an Ehundu project: how it is
organized, which fields it accepts and what each thing means. Ehundu implements
it, an editing tool can write it and anyone can write and compile a project
with a text editor and the command line.

Status: stable since Ehundu 1.0. Within major version 1 the contract only
grows (§12, rule 5). The closed decisions are in appendix A (§14).

---

## 1. Project structure

    mi-sitio/
      sitio.yml              site configuration
      contenido/             content: pages and articles
        _datos.yml           data inherited by this folder
        index.md
        blog/
          _datos.yml
          un-articulo.md
      datos/                 global data
        cliente.yml
        menus.yml
      plantillas/            templates: layouts
        base.twig
        pagina.twig
      parciales/             partials: reusable fragments
        cabecera.twig
        listado-articulos.twig
      publico/               public: copied as is to the root of the site
        css/
        img/
        favicon.ico
      esquema.json           content types and fields (used by editors)
      .secretos.yml          deployment credentials (never versioned)
      salida/                output: the result of the build (never versioned)
      .ehundu/               what the engine remembers between builds: the memory of the
                             incremental build (§10.5) and the state of a batch (never versioned)

Rules:

- Everything that affects the result lives inside this folder, except the
  moment at which it is compiled (§12, rule 3).
- When compiling, the engine only reads from here and only writes to `salida/`
  and to `.ehundu/`, what it remembers between builds (§10.5). Outside the
  project it only writes dompdf's font cache, if PDFs are requested (§10.3), in
  the system's temporary folder. The deployment (§2, `despliegue`) writes to the
  destination it is given, and reads from disk the private key file if it is
  given one.
- `.ehundu/` belongs to the engine: it creates it, it carries its own
  `.gitignore` inside so that it is not versioned, it is not published or read
  as content, and it does not affect the result. It can be deleted whenever you
  want: the only thing lost is what the engine remembered (what had been
  advanced in a half-done batch build, the memory of the incremental build), and
  the next build will be a full one.
- Folder names are fixed; they are not configured. A project is always
  recognized the same way, and you can move from one to another, or migrate
  many, without finding out how each one is organized.
- Every text file in the project (YAML, JSON, Markdown, templates, CSS,
  JavaScript, SVG) is UTF-8. The engine ignores a BOM at the start and turns
  `\r\n` and `\r` into `\n`; if a file is not UTF-8, the build stops with an
  error that names the file.

**Closed:** folder names in Spanish. The documentation is in Spanish, like the
format. There are translations of part of it into English, but they are a
courtesy: they are not promised and, if they differ from the original, the
original prevails (decision 140).

---

## 2. `sitio.yml`

    formato: 1
    nombre: Librería La Esquina
    url: https://www.ejemplo.com
    idioma: es
    zonaHoraria: Europe/Madrid

    despliegue:
      destino: sftp
      servidor: sftp.ejemplo.com
      usuario: esquina
      ruta: /home/esquina/www
      huella: SHA256:OgR5PWmWkjC9MJd/4ChYsOklVAXnzl8AMwJFqb0rAgY
      # the password goes in .secretos.yml, never here

`sitio.yml` is mandatory and has to carry at least `nombre` (name) and `url`.
`url` is the address of the site's domain, with `http://` or `https://` and no
path: `https://www.ejemplo.com`, with or without the trailing slash. A site
inside a subfolder (`https://ejemplo.com/sub/`) is not supported and is an error
(decision 130). Templates see `sitio.url` without the trailing slash, so a full
address is written `{{ sitio.url }}{{ pagina.url }}`. If the file or either of
those two fields is missing, the build stops with an error: without them neither
the sitemap nor the feed can be generated.

`formato` is the version of this format that the project is written for: an
integer, `1`. There is no minor version, because within a major version the
format only grows (§12): a project written for format 1 keeps meaning the same
in any later Ehundu that understands 1 (the HTML may vary in what Twig or
CommonMark decide, §12, rule 3). One that uses something added in a minor
version needs an engine that has it: an earlier one ignores the fields it does
not know. If it is missing, it is `1`, with no warning, so projects written
before the key existed do not change. A value that is not an integer greater
than zero (`"2"` in quotes, `0`) stops the build with an error: taking it as `1`
could pass off a project of another format as good. If it is greater than the
version that this version of Ehundu understands, the build stops with an error
that says so (`ehundu compilar`, `servir` and `desplegar`): compiling a
different format blindly would produce a badly made site without anyone
noticing. It is the first thing that is checked, before `nombre` and `url`.

`nombre` is a text: `nombre: 2024`, without quotes, is a number and stops the
build (in the front matter, by contrast, a number is accepted as text, §4).

`zonaHoraria` (time zone) is the zone in which all the site's dates are read and
written, with its standard name (`Europe/Madrid`, `America/Mexico_City`). If it
is missing, it is UTC. A zone that does not exist stops the build.

**What stops the build in `sitio.yml` and what is only warned about.** `nombre`,
`url`, `zonaHoraria`, `idiomas` and `formato`, if badly written, stop the build:
a value that was taken for another would change, without anyone noticing, what
is read or what comes out across the whole site. With `idioma`, `generador`,
`feed`, `enlacesExternos`, `encabezados` and `imagenes`, which only adjust an
extra, a warning is given and the default value is used, or the section is
ignored.

**Reserved keys.** The ones the engine reads from `sitio.yml` are `formato`,
`nombre`, `url`, `idioma`, `idiomas`, `zonaHoraria`, `despliegue`, `generador`,
`feed`, `enlacesExternos`, `encabezados` and `imagenes`. Any other key reaches
the templates as `sitio.<clave>` (§7.2), and belongs to the site. A new key that
a later engine reserves is announced in a minor version, and that engine warns
the sites that were already using it as their own (§12, rule 5).

**An empty section.** A section with no value (`encabezados:`) is the same as not
writing it. An empty map (`encabezados: {}`) sets it with everything at its
defaults: in `encabezados` it enables the `id`s of level 2 to 6, and in
`enlacesExternos` it changes nothing; in `imagenes` and in `feed`, which need
`anchos` or `coleccion`, it warns and is ignored.

`idioma` (language) is the code of the site's language: two or three lowercase
letters, such as `es`, `eu` or `en`. `fecha()` (§7.3) and the feed use it, and
templates see it too in `pagina.idioma`. If it is missing, it is `es` (or the
first of `idiomas`, if the site declares them, §15.1); if it is not a code like
that, a warning is given and `es` is used. A site in several languages declares
them in `idiomas`.

The `feed` section asks for a `feed.xml` and says which collection it comes from
(§10.2).

The `enlacesExternos` (external links) section adjusts how links to other
domains that are written in Markdown come out (§8):

    enlacesExternos:
      aviso: (abre en ventana nueva)
      clase: visually-hidden
      noreferrer: sí

Without it, those links carry `target="_blank"` and `rel="noopener"` and nothing
else. All its fields are optional:

- `aviso` (notice) is a text that is added inside the link, after its own, in a
  `<span>`, so that screen readers announce that it opens another tab. The
  engine puts a space in front; the parentheses, if wanted, go in the text. A
  link that only wraps an image (a figure, §8) does not carry it. A site with
  several languages (§15.1) gives one text per language, with its code as the
  key:

      aviso:
        es: (abre en ventana nueva)
        eu: (leiho berrian irekitzen da)

  A language without a text carries no notice, and a warning is given about it.
  A single text in a site with several languages is used in all of them and a
  warning is also given, because it is almost never what is wanted. A code that
  the site does not declare is warned about and ignored.
- `clase` (class) is the class of the `<span>`, and `visually-hidden` by default.
  The engine ships no CSS: the site has to define it so that it hides the text
  from sight and not from screen readers (the usual `.visually-hidden` or
  `.sr-only`). If it does not, the notice is visible.
- `noreferrer`, with `sí`, adds `noreferrer` to `rel` (`rel="noopener noreferrer"`):
  the destination site does not know which page the visit comes from. Not by
  default.

A value that is not valid in any of them is warned about and ignored. Changing
this section rebuilds all the pages, like any other change to `sitio.yml`.

The `encabezados` (headings) section gives an `id` to Markdown headings, to link
to a part of a page and to build an index with them (§7.2, §8):

    encabezados:
      niveles: [2]
      enlace: ¶
      clase: ancla
      etiqueta: Enlace a «{texto}»

Without it, headings come out without an `id`. All its fields are optional:

- `niveles` (levels) is the list of heading levels that get an `id`, from 1 to 6.
  By default, 2 to 6: 1 is usually the page's title, and the template writes it.
- `enlace` (link) is the text of a permanent link to the section, which is added
  at the end of the heading. Without it, there is no link.
- `clase` is the class of that link, and `ancla` by default. The engine ships no
  CSS: if the site wants the link to show only on mouse-over, it defines that
  itself.
- `etiqueta` (label) is the link's accessible name (`aria-label`), and `{texto}`
  is replaced by the heading's text. A site with several languages (§15.1) gives
  one text per language, with the same rules as `aviso` of `enlacesExternos`.
  Without it, the link carries no `aria-label` and a screen reader reads only its
  symbol.

A value that is not valid in any of them is warned about and ignored. A valid
`clase` or `etiqueta` without `enlace` has nothing to apply to, and is ignored
without a warning; if they are not valid, a warning is still given.
With `niveles: []` no heading gets an `id`. Changing this section rebuilds all
the pages.

The `imagenes` (images) section says which width variants the site's images have,
so that `variantes()` (§7.3), the `imagen` shortcode and Markdown figures (§8)
write the `srcset`. The engine does not generate them when compiling (§9): it
looks for them, with the name `<tronco>-<ancho>.<formato>` (stem, width and
format), in `publico/`, and `ehundu imagenes` (§9.2) generates them.

    imagenes:
      anchos: [480, 960, 1600]
      formatos: [avif, webp]
      sizes: "(min-width: 60rem) 50rem, 100vw"
      recortes:
        - donde: "img/fotos/negocio-*"
          proporcion: 3:2
      calidad:
        webp: 85
        avif: 60

Without it, images come out without `srcset`. With it:

- `anchos` (widths) is the list of widths, in pixels, that the site's images
  have. It is mandatory: a section without it is warned about and ignored
  entirely. A value that is not a positive integer is warned about and ignored;
  repeated ones are merged, and they are used from smallest to largest.
- `formatos` (formats) is the list of formats, from most to least preferred,
  because the browser uses the first one it understands. `avif`, `webp`, `jpg`,
  `jpeg` and `png` are valid, which are also the file extension. By default,
  `[webp]`. A format that is not valid is warned about and ignored. The fallback
  is the last one in the list that has any variant of the image in `publico/`:
  the one used in the `<img>`, and the only one the PDFs would see (§10.3),
  which only read JPEG, PNG and SVG well. A site with PDFs that show the body of
  a page with figures ends the list with `jpg` or `png`.
- `sizes` is the value of `sizes` carried by the images of the `imagen`
  shortcode and by Markdown figures when they do not say another. By default,
  `100vw`, which never asks for less image than is needed.
- `recortes` (“crops”) is a list of rules that `ehundu imagenes` (§9.2) applies
  when it generates the variants, so that some images come out with an aspect
  ratio other than their own. The build does not look at it: `variantes()` reads
  the real size of each file. Each rule is a map with two keys, both required.
  `donde` (“where”) is a pattern over the stem of the image (its path without
  the extension, relative to `publico/`; a leading slash is ignored):
  `img/fotos/negocio-*` matches `img/fotos/negocio-panaderia.jpg`. In it, `*`
  stands for any stretch of a name, without slashes, and `**` for any stretch,
  slashes included; everything else is literal. `proporcion` (“aspect ratio”) is
  written `ancho:alto` (“width:height”), with two integers greater than zero, as
  in the `video` shortcode (§8.2). The first rule that matches wins, and an image
  that matches none is not cropped. A rule that is not valid (without one of the
  keys, with a `donde` that ends in the extension of an image, with a
  `proporcion` that is not `ancho:alto`) is warned about and ignored, and so is a
  key that is neither of the two.
- `calidad` (“quality”) is the quality with which `ehundu imagenes` (§9.2) writes
  the lossy formats: a map with one entry per format, `webp`, `avif` and `jpg`
  (`jpeg` is the same; if both are there, the last one counts). Each value is an
  integer from 1 to 100, and the formats that are not named keep the usual quality:
  WebP 80, AVIF 55 and JPEG 82. It is not one number for all of them because they
  are not comparable: an AVIF at 55 looks like a WebP at 80. PNG has no quality,
  because it is written losslessly. The build does not look at it. A value that is
  not an integer from 1 to 100 is warned about and that format uses the usual one;
  a key that is not one of those formats, `png` included, is warned about and
  ignored, and a `calidad` that is not a map is warned about and ignored as a whole.
  A format that is not in `formatos` is accepted without a warning, so that changing
  that list does not force you to touch the quality. Changing it does not redo the
  variants that already exist: `--forzar` is needed (§9.2).

The stem of an image is its path without the extension: that of `img/foto.jpg` is
`img/foto`, and its variants are `img/foto-480.avif`, `img/foto-480.webp`,
`img/foto-960.avif`… Whoever generates them (`ehundu imagenes`, §9.2; an editor
when the image is uploaded, or a separate program) leaves one file for each
width and each format, and never enlarges: if the original is narrower than a
width, the file for that width comes out at the original's width. The number in
the name is the width that was asked for; the one that counts in the `srcset` is
the one the file has, which the engine reads (`dimensiones()`, §7.3). If two
requested widths give the same real width, only the smaller one goes in, so as
not to repeat the image.

Changing this section rebuilds all the pages, and a page depends on each variant
file it looks at, as on any other file in `publico/`.

`generador` (generator) marks pages as made with Ehundu. By default, the engine
adds `<meta name="generator" content="Ehundu">` to the `<head>` of every HTML
page, and this key removes it:

    generador: no

- **Where.** In every page that the engine writes as an HTML file (its URL ends
  in `/`, `.html` or `.htm`) and that has a `</head>` (case-insensitive), in the
  first one. The tag goes right before it, on its own line and with the
  indentation of `</head>` plus two spaces; if `</head>` is not at the start of
  its line, the tag goes attached to it. What has no `</head>` does not change: a
  fragment, a page with `plantilla: false` that is not a document. What is not
  an HTML file does not change either, even if its text contains a `</head>`
  (the index of a search in `.json`, an `llms-full.txt` with template examples):
  a `.json`, a `.txt`, an XML, a fragment with no URL. A page's PDF, the sitemap
  and the feed do not change either.
- **If the template already puts it.** A page that already has a `<meta>` tag
  with `name="generator"` is not touched: the template rules.
- **No version.** The content is always `Ehundu`. With the version, every
  update of the engine would change all the pages of all the sites and force
  them to be uploaded again (decision 127).
- **Values.** `no` or `false` removes it; `sí`, `true` or not writing the key are
  the same: the tag comes out. Any other value is warned about and ignored.
  Changing the key rebuilds all the pages, like any other change to `sitio.yml`.

The `despliegue` (deployment) section says where `ehundu desplegar` publishes (see
`despliegue.md`). Destinations of format 1: `carpeta` (folder), `ftp`, `sftp` and
`s3`; others may be added (§12, rule 5). Its fields:

| Field      | Destinations    | Meaning                                                      |
|------------|-----------------|--------------------------------------------------------------|
| `destino`  | all             | `carpeta`, `ftp`, `sftp` or `s3`                             |
| `ruta`     | all             | the destination folder; in `carpeta`, a local path outside the project, relative to it if it is not absolute; in `s3`, the folder inside the bucket |
| `servidor` | ftp, sftp, s3   | the server; in `s3`, the address of the service (`s3.fr-par.scw.cloud`) |
| `puerto`   | ftp, sftp       | if it is not the usual one (21 and 22)                       |
| `usuario`  | ftp, sftp, s3   | the user; in `s3`, the identifier of the access key          |
| `huella`   | sftp            | the fingerprint of the server's key, as `ssh-keygen -l` gives it |
| `cifrado`  | ftp             | `no` for unencrypted FTP; FTPS by default                    |
| `region`   | s3              | the bucket's region (`fr-par`)                               |
| `cubo`     | s3              | the bucket's name                                            |

Secrets go in `.secretos.yml`, with the same shape and only with them:

    despliegue:
      clave: 'la-contraseña'                   # in s3, the secret key
      clavePrivada: '~/.ssh/id_ed25519'        # sftp, instead of clave
      frase: 'la-de-la-clave-privada'          # if it has one

`clavePrivada` is the path of a file with the key (relative to the project,
absolute or starting with `~/`), not its content. Secrets go in single quotes,
and a single quote inside is written double (`'l''arte'`). Without quotes, YAML
reads some passwords in another way without warning: what comes after ` #` is a
comment and is lost, `1e3` is the number 1000, and one that starts with `!`, `*`,
`@` or `%` is not even read. If `.secretos.yml` is not valid YAML, the error
says the file, the line and what is wrong, but never shows the line.

A secret in `sitio.yml` stops the deployment: that file is shared and versioned.
`.secretos.yml` is never versioned or published. A program that embeds the
engine can give it the secrets directly, without a file; its own win. A field
that does not correspond to the destination, or that does not exist, warns and
is ignored.

---

## 3. Data

**Global.** Every `.yml` or `.json` file in `datos/` (the data folder) is exposed
in templates by its name: `datos/cliente.yml` is available as `datos.cliente`.
The name `cliente.yml` (client) is reserved for the data of whoever owns the
site (name, domain, logos, phone numbers, address, social networks, legal
details), so that templates always find them in the same place.

If a `.yml` and a `.json` give the same name, the `.yml` wins and a warning is
given. Subfolders of `datos/` and files with another extension are not read; a
warning is also given. What starts with a dot (`.gitkeep`) is ignored without a
warning.

Templates read it as `datos.nombre`. A name with hyphens (`mi-menu.yml`) is
written `datos['mi-menu']` in Twig, so to use it comfortably a one-word name is
best, with letters, numbers and underscores.

In a site in several languages, a file can carry a language's code before the
extension (`menus.eu.yml`): in the pages of that language it is merged with the
common one (§15.6). The dot in the name is reserved for that: one that is not a
language's (`menus.v2.yml`, `tabla.csv.yml`) stops the build (§15.2).

**Per folder.** A `_datos.yml` inside any folder of `contenido/` (the content
folder) applies to everything that hangs from it, subfolders included. The
values closest to the file win, and the page's front matter wins over all of
them.

Example, `contenido/blog/_datos.yml`:

    plantilla: articulo
    etiquetas: [blog]
    url: "/blog/{{ titulo|slug }}/"

With that, a new article only needs a title and a body.

The exceptions to “the closest wins” are `etiquetas` (tags), `css` and `js`:
those of each level are added to the inherited ones, without repeating and from
the most general to the most specific. An article that declares
`etiquetas: [novela, recomendaciones]` is still in the `blog` collection that its
folder gives it, and the CSS that a section adds is added to that of the whole
site. The other fields, lists and maps included, are replaced whole; they are
not merged inside. A blank field (`plantilla:`) counts as one more value: it
replaces the inherited one, except in `etiquetas`, `css` and `js`, where it adds
nothing (decision 145).

In a site in several languages, each folder can also have a `_datos.yml` per
language (`_datos.eu.yml`), and each page, a `.yml` with its fields common to all
languages (§15.6, §15.7).

---

## 4. Content files

Recognized extensions: `.md` (Markdown) and `.twig` (template), in lowercase: a
`.MD`, a `.TWIG` or a `.markdown` is not compiled, it is copied like any other
file and a warning is given. The dot in a page's name is reserved for the
language (`contacto.eu.md`, §15.2): one that is not (`guia.v2.md`) stops the
build, and so does a name with the extension of a file that is meant to be
generated (`robots.txt.twig`, `sitemap.xml.twig`): to produce a `robots.txt`,
the page is called `robots.twig` and carries `url: /robots.txt` (decision 143).
Anything else inside `contenido/` (the content folder) is copied as is to
`salida/` (the output folder), with the same path (`contenido/blog/foto.jpg` →
`blog/foto.jpg`), except files that start with an underscore, such as
`_datos.yml`, and the `.yml` that carries a page's name, which are its common
fields (§15.7). What starts with a dot (`.gitkeep`, `.git/`), `Thumbs.db` and
`desktop.ini` are ignored. The templates and data of other generators (`.njk`,
`.liquid`, `.vto`, `.webc`, `.11ty.js`, `.11tydata.js`, `.11tydata.json`) are
never copied, and a warning is given: publishing a template's code is not what
is wanted, and in a migration it is easy for one to be left behind. PHP files
are not copied either, and they stop the build (§9).

The front matter goes between `---`, in YAML. If it is not valid YAML, the build
stops with an error that gives the file and line: carrying on without that page
would make the deployment delete it from the published site.

Reserved fields:

| Field         | Type    | Meaning                                                  |
|---------------|---------|----------------------------------------------------------|
| `titulo`      | text    | Title of the page. If it generates HTML and it is missing, a warning is given. |
| `subtitulo`   | text    | Lead-in or short description.                            |
| `descripcion` | text    | Description for search engines (`meta description`).     |
| `fecha`       | date    | Publication date (`AAAA-MM-DD`: year, month, day).       |
| `url`         | text    | Final URL or pattern. If it is missing, it is derived from the path. |
| `plantilla`   | text    | Name of the layout, without extension. `false`: no layout. |
| `etiquetas`   | list    | Collections it belongs to.                               |
| `listada`     | yes/no  | If it is `no`, it is published but does not enter collections or the sitemap. |
| `css`         | list    | CSS files in `publico/` that the page needs (§9).        |
| `js`          | list    | JavaScript files in `publico/` that it needs (§9).       |
| `imagen`      | text    | Main image, relative to `publico/`.                      |
| `imagenAlt`   | text    | Alternative text of that image.                          |
| `icono`       | text    | SVG, relative to `publico/`.                             |
| `orden`       | number  | Manual order within a collection.                        |
| `borrador`    | yes/no  | If it is `sí`, it is not published.                      |
| `publicar`    | date    | Not published before that date.                          |
| `publicarHasta` | date  | Published until the end of that day, and not after (below). |
| `publicarEnSuFecha` | yes/no | If it is `sí`, not published before its `fecha` (below). |
| `pdf`         | yes/no  | If it is `sí`, the page also comes out as a PDF (§10.3). |
| `componentes` | —       | Reserved for the component catalogue (§13): it does nothing, and warns if a page uses it. |
| `agrupar`     | map     | The page is a template that repeats for each value of a field (§6.3). |
| `paginar`     | map     | The page splits a collection into chunks and repeats once for each one (§6.4). |

`idioma` is also reserved, but it is not written: it comes from the file name
(`contacto.eu.md`, §15.2).

Any other field is passed to the template as YAML reads it, unless it has the
name of one of those that the engine writes in `pagina` (§7.2) and except for
days without a time, which arrive in the site's zone (**date**, below). The
engine does not validate unknown fields: that is the job of the schema (§11) and
of the editor. A field with a misspelled name is, for the engine, one more
unknown field.

What it does check is the value of the reserved fields. If it is not valid (an
impossible date, an `orden` that is not a number), it warns with the file and,
when possible, the line, and treats the field as if it were not there. It never
stops the build because of that. A blank field (`imagen:`) is not an error: it
passes empty and without a warning, and counts as a value that replaces the
inherited one (§3). The exception is `titulo`: a page that generates HTML
without a title, or with an empty title, warns, because its `<title>` would come
out empty. A fragment (`url: false`) or a page that generates something else
(`/robots.txt`) do not need it.

A `.md` or `.twig` file whose name, or that of its folder, starts with an
underscore (`_portada/index.md`) is a page like any other, as in Eleventy. The
underscore only prevents files that are not pages from being copied.

Details of the types:

- **yes/no** accepts `sí`, `si`, `no`, `true` and `false`, regardless of case or
  extra spaces (`Sí`, `NO`). YAML only recognizes the last two, so the engine
  translates the other three; and `true` and `false` only count without quotes,
  as YAML reads them: `"true"` in quotes is a text and is warned about. All this
  is only for reserved fields. In any other field (of a page, of a `_datos.yml`
  or of `datos/`), `sí` and `no` reach the template as the text they are,
  because YAML does not read them as true and false: `destacado: sí` is the text
  “sí”, and `no` is a text, which a template takes as true. To filter by it you
  compare with the text, `donde('destacado', 'sí')`, and for a real true or
  false you write `true` or `false`, without quotes (decision 149).
- **date** is written `AAAA-MM-DD`, with or without quotes, with two digits for
  the month and the day (without quotes, YAML also reads `2026-1-5`, but in
  quotes it does not). It is that day in the site's time zone (§2), from its
  midnight: `publicar: 2026-10-01` publishes at 00:00 on 1 October in that zone,
  and `publicarHasta: 2026-10-01` stops publishing at 00:00 on the 2nd. It is a
  day and nothing more: if a time is also written (`2026-10-01 18:30:00`,
  `2026-10-01T18:30`) or a zone, the time does not count, only the day is taken
  and a warning is given (decision 129). A date without quotes that does not
  exist (`2026-13-01`) is read as the text that it is: in `fecha`, `publicar` and
  `publicarHasta` it warns, like any impossible date, and in a field that is not
  reserved it reaches the template like that, without a warning (decision 88). A
  date reaches the template as a date, not as a text: it is written with the
  `fecha` filter or with `date` (§7.3), and `{{ pagina.fecha }}` without a
  filter stops the build. In any other field, in `datos/` and in `sitio.yml`, a
  day without a time and without quotes (`inicio: 2026-10-17`) is also that day
  in the site's zone; with a time, it is the instant that YAML reads (decision
  144).
- **text** accepts a number, which is taken as text (`titulo: 2024`).
- **number** accepts a number in quotes (`orden: "2"`).
- **`etiquetas`**, **`css`** and **`js`** accept a single text, which counts as a
  list of one element: `etiquetas: servicio` is the same as
  `etiquetas: [servicio]`.
- **`plantilla`** empty (`plantilla: ""`) is the same as `plantilla: false`.

**Publishing on its date.** A future `fecha` hides nothing: it is just another
date, like that of an event in a calendar. For a blog that is written in advance
there is `publicarEnSuFecha: sí`, which makes the page not be published before
its `fecha`: it is the same as writing `publicar` with that date, without
repeating it. It goes where any common value would go, in the folder's
`_datos.yml` (§3), and a subfolder removes it with `publicarEnSuFecha: no`. A
page with no `fecha`, or with a `fecha` that has already passed, is not
affected.

- **Who wins.** If the page carries `publicar`, `publicar` wins, also when it is
  earlier than the `fecha`: a date written on purpose is not contradicted by
  one that is deduced. `borrador` wins over both.
- **At what time.** Like `publicar`: from midnight of the day of the `fecha` in
  the site's time zone (§2). The site is static, so the page comes out when the
  site is built again after that moment (§11, *Programar*, “scheduling”).
- **The rest.** Everything this document says about a page with `publicar` in
  the future (§5.3, §6, §10, §15.8) is also true of one with `publicarEnSuFecha`
  and its `fecha` in the future: it generates no file and does not appear in
  collections, sitemap, feed or translations. In a site in several languages
  each translation looks at its own `fecha`, which is normally that of the
  page's common `.yml` (§15.7), so they come out on the same day.
- **Preview with drafts** (`ehundu servir --borradores`) treats it like
  `publicar`: it shows everything.

**Ending publication.** `publicarHasta` is the last day on which the page is seen:
`publicarHasta: 2026-10-31` publishes it until the end of 31 October and
withdraws it at 00:00 on 1 November, in the site's time zone (§2). It is for what
expires and nobody will remember to take down, like the “registration period
open” notice on a front page: a fragment (`url: false`) of a collection that the
front page lists. It goes where any common value would go, in the page or in the
folder's `_datos.yml` (§3); a page changes it with another date, or removes it by
leaving it blank (`publicarHasta:`).

- **With `publicar`.** The two together give a window: `publicar: 2026-10-05` and
  `publicarHasta: 2026-10-12` publish from the 5th to the 12th, both days
  included. If `publicarHasta` is earlier than `publicar`, the window is empty and
  the page is never published, without a warning: the two can come from different
  layers of the cascade and the engine sees them already merged. It also
  combines with `publicarEnSuFecha`, which fixes the start with the `fecha`.
- **Who wins.** `borrador` wins over everything: a page in draft is not published
  even if it is inside its window.
- **At what time.** The date is a day, as in `publicar`: a time does not count and
  a warning is given (decision 129). The page goes at the midnight that closes
  that day, which is that of the next calendar day in the site's zone, also when
  the day lasts twenty-five hours because of the clock change. The site is
  static, so it disappears when it is built again after that moment (§11,
  *Programar*, “scheduling”), and from the web when it is deployed again
  (despliegue.md: what Ehundu uploaded and is no longer generated is deleted).
- **The rest.** Everything this document says about a draft or about a page with
  `publicar` in the future (§5.3, §6, §10, §15.8) is also true of one with
  `publicarHasta` in the past: it generates no file and does not appear in
  collections, sitemap, feed or translations, and an expired fragment stops
  being in its collection. It is decided on every build, also in the incremental
  one and the one split into batches (§10.4, §10.5): what the page lists is
  rebuilt even if no file has changed.
- **Preview with drafts** (`ehundu servir --borradores`) treats it like
  `publicar`: it shows everything, expired content too.

The English names that are usual in Eleventy and Lume (`title`, `subtitle`,
`description`, `date`, `tags`, `layout`, `permalink`) are accepted as aliases, so
as not to have to rewrite the front matter when migrating. If a page carries both
the English and the Spanish name, the Spanish one wins and a warning is given.
Aliases also work in `_datos.yml`.

The alias is for the field's name, not for its value. `layout: post` works, but
`layout: post.njk` does not: `plantilla` is the name of an Ehundu template,
without extension, and a template that does not exist stops the build (§7.1). The
error says what the name would look like without the extension. When migrating,
template names are chosen anew when they are moved to Twig.

---

## 5. URLs

By default, the URL comes from the path inside `contenido/` (content), with the
extension removed (and the language code, if there is one: §15.2) and a trailing
slash added. An `index` gives the URL of its folder, at any level:

    contenido/servicios/encuadernacion.md  →  /servicios/encuadernacion/
    contenido/blog/index.md                 →  /blog/
    contenido/index.md                      →  /

The path is used as it is. If it gives a bad URL (spaces, capital letters,
accents or `ñ`), the engine warns: it is better to rename the file or give it a
`url`.

The `url` field replaces it. It has to start with `/`; if it does not, a warning
is given and one is added. What is written to `salida/` (output) depends on how
it ends:

- in `/`: an `index.html` inside that folder (`/contacto/` →
  `contacto/index.html`);
- in a name with an extension, that is, whose last segment ends in a dot
  followed by letters or digits: that file as it is (`/404.html`, `/robots.txt`,
  `/v1.2`; `/foo.bar-baz` does not have one);
- in anything else (`/contacto`): a warning is given and it is taken as
  `/contacto/`.

A URL never writes outside `salida/`. If it contains `.` or `..` segments, or
characters that do not fit in a file name (`\ ? # : * " < > |`), a warning is
given and the URL that comes from the path is used. A blank `url`, or one made
only of spaces, also leaves the one from the path, and repeated slashes are
merged into one (`/x//y/` gives `/x/y/`).

In a site in several languages, the pages that are not in the default language
carry the prefix of their language in front, also when their URL is written in
`url` (§15.3).

### 5.1 Patterns

`url` accepts a pattern with values from the page's own front matter:

    url: "/blog/{{ titulo|slug }}/"

The vocabulary is closed: `{{ campo }}` puts in the value of a field and
`{{ campo|slug }}` passes it through the `slug` filter first. There are no more
filters, no expressions and no conditions. The English aliases (`title`,
`slugify`) are also accepted inside the pattern.

Besides the fields, the pattern has `{{ nombreDeFichero }}` (file name): the
page's file name, without folder, without extension and without the language
code (`contenido/blog/un-articulo.eu.md` gives `un-articulo`). It is useful for
publishing the pages of a folder without the folder in the URL: with this in the
`_datos.yml` of `contenido/posts/`,

    url: "/{{ nombreDeFichero }}/"

`contenido/posts/mi-entrada.md` comes out as `/mi-entrada/` and not as
`/posts/mi-entrada/`, and a new post does not have to write anything. It is not
a field: the front matter and the cascade do not change it, and if a page has a
field with that name, in the pattern the file's one wins. It accepts `|slug`,
which is advisable if file names can contain capital letters or spaces, because
without it they are used as they are. An `index` has `index` as its name: whoever
wants the URL of its folder, in a folder with this pattern, writes a `url` of
their own.

If the pattern uses a field that the page does not have, or that is not a text
or a number, if a `slug` comes out empty, or if there is anything else between
the braces, a warning is given and the URL that comes from the path is used.

In a page with `agrupar` (group, §6.3), `{{ grupo }}` (group) is also valid: the
value of the group of each page it generates, and the pattern has to use it. In
such a page, `{{ nombreDeFichero }}` is that of the file that generates the
pages.

In the `url` of `paginar` (paginate, §6.4), `{{ numero }}` (number) is valid: the
number of each page it generates, starting from 2, and the pattern has to use
it. It is the only pattern where it exists: the `url` of the page itself does
not have it.

### 5.2 The `slug` filter

It turns a text into a URL segment:

- it goes to lowercase and converts the letters in the table below, which removes
  accents and diaereses (`ü` → `u`, `ñ` → `n`, `ç` → `c`, `ș` → `s`) and
  decomposes some ligatures (`ß` → `ss`, `æ` → `ae`, `œ` → `oe`);
- `&` becomes the word `y` (Spanish for “and”), with hyphens around it
  (`Tom&Jerry` → `tom-y-jerry`), and the Catalan middle dot disappears
  (`col·legi` → `collegi`); the loose combining marks of a decomposed text (an
  `n` and a separate tilde) are removed before the table is applied;
- any other character that is not a letter `a` to `z` or a digit becomes a
  hyphen, with no repeated hyphens and none at the ends. That includes the
  letters of other alphabets (Greek, Cyrillic…), those of the Latin alphabet that
  the table does not cover (the Vietnamese ones, for example), symbols such as
  `€` and the apostrophe: `abcβdef` gives `abc-def` and `Don't` gives `don-t`.

`Cómo elegir un buen libro: guía` gives `como-elegir-un-buen-libro-guia`.

The table of letters is this one, with what comes out on the left and the letters
that give it on the right (each of them, in capitals too):

    a   àáâãäåāăą
    c   çćĉċč
    d   ďđð
    e   èéêëēĕėęě
    g   ĝğġģ
    h   ĥħ
    i   ìíîïĩīĭįı
    j   ĵ
    k   ķ
    l   ĺļľŀł
    n   ñńņňŉ
    o   òóôõöøōŏő
    r   ŕŗř
    s   śŝşšſș
    t   ţťŧț
    u   ùúûüũūŭůűų
    w   ŵ
    y   ýÿŷ
    z   źżž
    ss  ß
    ae  æ
    oe  œ
    th  þ
    ij  ĳ

**The table and the conversion of `&` into `y` are part of the contract and do
not change within a major version** (decision 134). Adding a letter would change
the address of every page whose title contains it, which today comes out with a
hyphen. The same filter fixes the alphabetical order of texts (§6.2), the groups
of `agrupar` (§6.3) and the `id` of headings (§8): what is decided here holds for
them too.

For the usual titles in Spanish it gives the same as Eleventy's `slugify` filter.
It differs in the diaeresis (Eleventy gives `ue`: `bilingüe` → `bilinguee`), in
`&` (Eleventy gives `and`), in symbols such as `€` (Eleventy gives `e`; here, a
hyphen) and in the apostrophe (Eleventy removes it: `Don't` → `dont`; here,
`don-t`). When migrating, the pages affected keep their address with an explicit
`url`.

### 5.3 Fragments and collisions

`url: false` produces a fragment: it is read, it can be queried from other pages
and it can be edited from an editor, but it does not generate a file.

If two pages that are published go to the same output file, the build stops with
an error that names both. Capital letters do not count, because on Windows and
macOS `/Blog/` and `/blog/` are the same folder. Fragments, drafts, pages with
`publicar` in the future and those that have already passed their
`publicarHasta` do not generate a file, so they do not collide with anything.

---

## 6. Collections

A collection is the set of pages that share a tag. They are declared with
`etiquetas` (tags), normally from the folder's `_datos.yml`. Fragments enter the
collections of their tags.

Every page with a URL is also in the implicit collection `todo` (all). That is
why `todo` cannot be used as a tag: if it appears, a warning is given and it is
removed.

In a site in several languages, collections are limited to the language of the
page that queries them, and another one can be asked for (§15.5). The name of a
collection is compared exactly, with capital letters and without trimming
spaces: `coleccion('Blog')` is not `coleccion('blog')`.

Drafts, pages with `publicar` in the future, those that have already passed their
`publicarHasta` and those with `listada: no` (listed: no) are not in any
collection, not even `todo`. The last case is that of legal texts, the error
page or `robots.txt`: they are published, but they do not appear in listings or
in the sitemap.

From a template:

    {% for articulo in coleccion('blog')|orden('fecha desc')|limite(6) %}

### 6.1 The order of a collection

`coleccion()` returns the pages by date, from the oldest to the most recent, and
with the same date by path: the file's one, with its extension and its language
code, compared byte by byte (`blog/a-b.md` goes before `blog/a.md`, because `-`
is less than `.`). Those without a date go at the end, also by path.

It is the same order that Eleventy uses, except for pages without a date:
Eleventy gives them the file's creation date, which changes from one machine to
another, and a project has to give the same result on any of them.

### 6.2 Filters

- `orden(criterio)` (sort) sorts by one or several fields separated by commas,
  each one optionally followed by `asc` or `desc` (`asc` if none is given):
  `orden('orden, titulo')`. Without a criterion it is `orden('fecha desc')`.
  Pages that lack the field go to the end in both directions. Numbers are
  compared as numbers, dates as dates and texts without distinguishing capital
  letters or accents (with the `slug` table, §5.2), with `ñ` after `n` and
  without counting the signs `¿` and `¡`: “¿Cómo llegar?” goes among the “c”s,
  not before the “a”s. It is a comparison of the value of each character, not
  that of a whole dictionary: a number written in a text is compared as text
  (“Capítulo 10” goes before “Capítulo 2”) and letters of other alphabets are
  ordered by their code. Two values of different type are compared as text, and
  between two yes/no values the `no` goes first. With a tie, the pages stay in
  the order they had. A criterion that is not valid
  (`orden('fecha descendente')`) stops the build; `paginar.orden` (§6.4), on the
  other hand, warns and uses that of `coleccion()`.
- `limite(n)` (limit) keeps the first `n`.
- `invertir` (reverse) turns the list around.
- `sin(pagina)` (without) removes a page, normally the current one.
- `donde(campo, valor)` (where) keeps the pages in which the field equals that.
  If the field is a list, those that contain it: `donde('etiquetas', 'novela')`.
  A date is compared with its day (`donde('fecha', '2025-03-15')`). If both
  values look like numbers, they are compared as numbers (`donde('codigo', '7')`
  finds `codigo: "007"`); other texts are compared exactly: with capital
  letters, accents and spaces.
- `anterior(pagina)` and `siguiente(pagina)` (previous and next) do not filter:
  they return the page that comes before or after the given one in the list, or
  nothing if it is the first, the last or is not there. With the order of
  `coleccion()`, the previous one is the older one.

The filters also accept the English aliases of the fields (`date`, `title`).

`orden` and `donde` see each page as templates see it (§7.2): the front matter
fields, with the cascade, and also `url`, the URL already resolved (empty in a
fragment), `ruta`, the file's one inside `contenido/`, and `idioma`, the code of
the page's language (§15.8). `donde('url', '/contacto/')` finds the page even if
its URL comes from the path and is not written in the front matter.
`contenido`, `markdown`, `encabezados` and `traducciones` do not count (§7.2): to
filter or sort by `contenido`, the body of every page in the list would have to
be converted.

Since `orden` respects the previous order in ties, `orden('fecha desc')` is not
the same as `invertir` when there are pages with the same date: the first leaves
them by path and the second, the other way round. What in Eleventy is
`collections.blog | reverse | head(6)` is here `coleccion('blog')|invertir|limite(6)`.

### 6.3 One page for each value

A blog with open tags cannot have a hand-written page for each tag: the next
post may bring a new one. For that, a page with `agrupar` (group) is not a page
but a template of pages: the engine repeats it once for each distinct value of a
field of the pages in a collection.

    ---
    plantilla: etiqueta
    agrupar:
      coleccion: blog       # where the pages come from; required
      campo: etiquetas      # the field they are grouped by; required
      excluir: [blog]       # values that do not generate a page; optional
    url: "/etiqueta/{{ grupo|slug }}/"
    etiquetas: [temas]
    ---

The page with `agrupar` does not generate a file, nor does it appear in
collections or in the sitemap. Each page it generates carries the fields of the
one that defines it (with the cascade of §3, like any other) and also:

- `grupo`: the name of the group, as text;
- `paginas`: the pages of the group, with the shape of those that `coleccion()`
  gives (§7.2) and in the same order, so the filters of §6.2 apply:
  `pagina.paginas|orden('fecha desc')`.

Like `contenido` (§7.2), the two cover a front matter field with the same name,
only in the generated pages.

Rules:

- **What enters.** The pages of the collection, as `coleccion()` gives them
  (§6): without drafts, without those with `publicar` in the future or that have
  already passed their `publicarHasta`, and without those with `listada: no`, and
  in the language of the page that defines the group (§15.5). That is why a value
  that is used only by pages that are not published yet has no page until the
  first one comes out, and there is never an empty group.
- **The values.** `campo` is a field of the pages in the collection, as it
  reaches the template (§7.2), with the cascade. A list gives one value per
  element; a single text, one, as in `etiquetas` (§4). A value that is neither
  text nor a number, or that is blank, is ignored and a warning is given. If the
  field is `etiquetas`, remember `excluir`: the folder puts on each article the
  name of its collection (§3), and without `excluir: [blog]` there would be a
  group with the whole blog.
- **Variants.** Values are grouped by their `slug` (§5.2): `Cultura pop`,
  `cultura-pop` and `Cultura Pop` are one group. It is the only coherent rule,
  because the URL comes from the `slug` and two groups with the same one would
  go to the same file. `grupo` is the variant that most pages use and, in a tie,
  the first in the order of `orden` (§6.2); if they still tie (`Ideas` and
  `ideas`), the one with the lowest character code, so that the name does not
  depend on the order in which the pages arrive. `excluir` also compares by
  `slug`. A value whose `slug` comes out empty is ignored and a warning is given.
- **The URL.** It has to use `{{ grupo }}`, almost always as `{{ grupo|slug }}`
  (§5.1), which is what gives a valid URL segment: without the filter, the value
  is written as it is. Without `url`, or with one that does not use it, all the
  pages would go to the same file: a warning is given and none is generated. The
  rest of §5 applies: the language prefix (§15.3) and the error if two pages go
  to the same file.
- **The title.** If the page that defines the group has no `titulo`, that of each
  generated page is its `grupo`, and it gives no warning. Any other field is
  passed as it is: what has to be composed with the group (`Etiqueta: …`) is
  written in the template with `pagina.grupo`.
- **Sitemap and `todo`.** The generated pages appear in the sitemap and in
  `todo`, and in the collections that their `etiquetas` declare. If the page that
  defines them carries `listada: no`, they inherit it like any other field (§3)
  and appear in neither.
- **The order.** The generated pages have no `fecha` unless the page that defines
  them inherits one; in a collection they go, like any page without a date, at
  the end, and among themselves by the `slug` of their group. With
  `etiquetas: [temas]`, the index of all the groups is `coleccion('temas')` and
  their count, `tema.paginas|length`, without repeating in a data file what the
  pages already say.
- **Languages.** Each language has its own page with `agrupar` (`etiqueta.md`,
  `etiqueta.eu.md`) and groups the pages of that language. In a generated page,
  `pagina.traducciones` brings only itself (§15.8): the groups of one language do
  not correspond to those of another.
- **Warnings and errors.** An `agrupar` that lacks `coleccion` or `campo` warns,
  with its line, and generates nothing. A key it does not accept is warned about
  and ignored. If it is not even a map (`agrupar: sí`), a warning is given, it is
  ignored and the page is an ordinary one. A collection without pages is not an
  error: there are no groups. `excluir` accepts, like `etiquetas`, a single text.
  `agrupar` is not inherited: in a `_datos.yml` it is warned about and ignored,
  because all the pages in the folder would be templates of pages and none would
  come out.
- **No loops.** A page with `agrupar` cannot depend on the pages it generates
  itself, nor on those another such page generates (`coleccion: todo`, or a
  collection that the generated pages belong to): the build stops with an error
  that shows the chain, as in §7.2.
- **It is not pagination.** It splits a set into groups; it does not split a long
  list into chunks. That is `paginar` (§6.4).

`grupo` and `paginas` are also present in the generated pages when they come out
of `coleccion()` (§7.2), which is what makes the index above possible.

The incremental build always gives the same as the full one. A generated page is
rebuilt when a page enters or leaves its group or the fields of any of them
change; if only the body of one of them changes, it is not, unless the template
shows it. The pages that are generated, or stop being generated, are decided
anew on every build. How this is achieved is a matter for `docs/compilacion.md`.

The schema (§11) knows nothing of `agrupar`. It is a matter for whoever develops
the site, and an editor neither shows it nor touches it; what it does do is let
the editor write a new tag in an entry without anybody having to create its page
beforehand.

### 6.4 Splitting a list into pages

A long listing is split into chunks, one per page. A page with `paginar`
(paginate) is, as with `agrupar`, a template of pages: it is itself the first
one, at its `url`, and the engine generates the others.

    ---
    plantilla: blog
    url: /blog/
    paginar:
      coleccion: blog          # where the pages come from; required
      porPagina: 10            # how many each page carries; required
      orden: fecha desc        # an orden() criterion (§6.2); optional
      url: "/blog/{{ numero }}/"   # that of the pages from the second on; optional
    ---

A new post that fills the last page opens the next one without anybody creating
anything, and one that is removed closes it.

- **What enters.** The pages of the collection, as `coleccion()` gives them
  (§6): without drafts, without those with `publicar` in the future or that have
  already passed their `publicarHasta`, and without those with `listada: no`, and
  in the language of the page (§15.5). The page that paginates does not enter its
  own collection, even if it carries its tag, nor do those it generates:
  `blog/index.md` inherits the tag `blog` from its folder (§3) and does not list
  itself because of that.
- **The order.** That of `orden`, which is written like the criterion of the
  `orden()` filter; without it, that of `coleccion()` (§6.1), from the oldest to
  the most recent. A blog usually wants `fecha desc`. It is applied before
  splitting.
- **The chunks.** `porPagina` is an integer greater than zero. Each chunk carries
  at most that number, and the last one, whatever is left. A collection without
  pages is not an error: there is a single chunk, empty, and the page comes out,
  so that a listing without entries still exists. A `porPagina` that is not an
  integer greater than zero is warned about and the page is an ordinary one, not
  split.
- **The URL.** The first is the `url` of the page (§5), with the usual rules. The
  following ones, that of `paginar.url`, which is a pattern from §5.1 with
  `{{ numero }}` (the number of the page, from 2) and which has to use it;
  without `paginar.url`, that of the first plus `pagina/2/`, `pagina/3/`…
  (`/blog/` gives `/blog/pagina/2/`). That default form requires the `url` of the
  first to end in `/`: if it does not, and there is no `paginar.url`, a warning is
  given and the page is an ordinary one, not split, even if today everything fits
  in one chunk (with the entry that fills it, the page would stop being split).
  Without `{{ numero }}` in the pattern they would all go to the same file: a
  warning is given and the same happens. The rest of §5 applies: the language
  prefix (§15.3) and the error if two pages go to the same file. `paginar.url`
  exists for whoever migrates and already has another form (`/blog/2/`,
  `/page/2/`) and does not want to lose addresses.
- **What the template sees.** Each page, the first one too, carries the fields of
  the one that defines it (with the cascade of §3) and also:
    - `paginas`: the pages of its chunk, with the shape of those that
      `coleccion()` gives (§7.2) and in the requested order;
    - `paginacion` (pagination): `actual` (current) and `total` (how many pages
      there are), `porPagina`, `entradas` (entries: how many there are in the
      collection, spread over those pages), `primera` and `ultima` (first and
      last: their URLs), `anterior` and `siguiente` (previous and next: the URL,
      or nothing in the first and in the last; the filters of the same name,
      §6.2, return a page) and `enlaces` (links), a list with one element per
      page, with `numero`, `url` and `actual` (`true` in the one you are on), to
      draw the index of pages.

  Like `contenido` (§7.2), the two cover a front matter field with the same name.
  The title is that of the page that defines it: the template adds “Página 2”
  with `pagina.paginacion.actual`.
- **Collections and sitemap.** The first is a page like any other, with the tag
  and the sitemap that apply to it. Those it generates do not enter any
  collection, not even `todo`, nor the sitemap, like those with `listada: no`
  (§4): they are reached through the pagination links.
- **Languages.** Each language has its own page with `paginar` (`blog.md`,
  `blog.eu.md`) and splits the pages of that language. In a generated page,
  `pagina.traducciones` brings only itself; the first one, which is the one that
  defines the page, has its own (§15.8).
- **With `agrupar`.** A page cannot carry both keys: a warning is given and
  `paginar` is ignored. Splitting each group into pages is reserved, undefined.
  `paginar` is not inherited: in a `_datos.yml` it is warned about and ignored,
  because all the pages in the folder would be templates of pages.
- **Warnings and errors.** A `paginar` that lacks `coleccion` or `porPagina`
  warns, with its line, and splits nothing. A key it does not accept is warned
  about and ignored. If it is not even a map (`paginar: sí`), a warning is given,
  it is ignored and the page is an ordinary one. An `orden` that is not a valid
  criterion is warned about and that of `coleccion()` is used. In a fragment
  (`url: false`) there is nowhere to put the first page: a warning is given and
  nothing is split.
- **No loops.** The pages it generates are in no collection, so no page can
  depend on them through a collection: there are no chains to check, unlike
  `agrupar` (§6.3). The page itself does not enter its chunk either, even if it
  inherits the tag of its collection.

The incremental build always gives the same as the full one. The pages that are
generated, or stop being generated, are decided anew on every build, and one is
rebuilt when what defines it changes, or its chunk: a page entering, leaving or
changing place, or the fields of any of them changing. How this is achieved is a
matter for `docs/compilacion.md`.

The schema (§11) knows nothing of `paginar`: it is a matter for whoever develops
the site, and an editor neither shows it nor touches it. What it does achieve is
that whoever edits adds an entry and the list is divided up by itself.

---

## 7. Templates

Engine: **Twig**. Layouts live in `plantillas/` (templates) and reusable
fragments in `parciales/` (partials).

### 7.1 Templates and partials

Inside Twig, templates and partials are named by their path from the root of the
project, and Twig cannot read anything outside those two folders, except the
templates of the shortcodes that the engine brings, under `@ehundu/`: they are
its own, a site should not include them (to change a shortcode, §8.1) and they
may change or be removed in any version (decision 145):

    {% extends 'plantillas/base.twig' %}
    {% include 'parciales/cabecera.twig' %}

A page's layout is chosen with `plantilla`, by its name without folder or
extension: `plantilla: articulo` is `plantillas/articulo.twig`. If it is not
given, `pagina` is used. With `plantilla: false` the page comes out as it is,
without a layout, which is what a `robots.txt` needs. If the template that a
page uses does not exist, the build stops: publishing the content without its
layout would be worse than not publishing it.

Templates carry no front matter. They are nested with `{% extends %}` and
blocks, as in any Twig project. The body of the page is always in
`{{ pagina.contenido }}`:

    {# plantillas/articulo.twig #}
    {% extends 'plantillas/base.twig' %}
    {% block cuerpo %}
      <article>{{ pagina.contenido }}</article>
    {% endblock %}

The `.twig` pages in `contenido/` are Twig templates with the same variables;
their result is `pagina.contenido` and goes inside their layout like that of any
other page.

### 7.2 Variables

- `sitio` (site): what is in `sitio.yml` without the `despliegue` section, with
  `url` without the trailing slash and with `idioma` (the default one) and
  `idiomas` (the list of `{codigo, nombre, url}`, §15.8) always, even if the file
  does not declare them. Days without a time, in the site's time zone (§4).
- `datos` (data): the files in `datos/`, with those of the page's language
  (§15.6).
- `pagina` (page): the front matter of the current page, plus `pagina.url`,
  `pagina.contenido` (the body already converted to HTML), `pagina.ruta`,
  `pagina.idioma` and `pagina.traducciones` (§15.8).

The pages that `coleccion()` and its filters give have the same shape:
`articulo.titulo`, `articulo.url`. Also `articulo.contenido`, which is converted
the first time somebody asks for it. If a page ends up needing its own content in
order to be built (a `.twig` page that lists a collection that it itself is in
and asks for the content of each one), the build stops with an error that shows
the chain of pages.

`pagina.markdown` is the body of a page in Markdown as it is written: without the
front matter and unconverted, with the shortcodes unresolved. The pages of a
collection have it too (`articulo.markdown`). It is what an `llms-full.txt`
needs, which gathers the text of several articles. Twig escapes it like any text:
in a file that is not HTML it is written with `|raw`. It does not exist in a
`.twig` page, whose body is a template. Whoever reads it depends on that page's
file: if it changes, the page that shows it is rebuilt. Like `contenido`, it
covers a front matter field with the same name, and is no use for filtering or
sorting (§6.2).

`pagina.encabezados` (headings) are the headings of the body that receive an `id`
(§2, §8), in the order in which they appear, each with `nivel` (level), `texto`
(text) and `id`. The `texto` is plain text, without links or emphasis and without
the permanent link. It is what an index of sections needs. The pages of a
collection have it too (`articulo.encabezados`) and, like `contenido`, it is
calculated the first time somebody asks for it, with the same error if a page
ends up needing itself. Without the `encabezados` section in `sitio.yml` it is
empty; in a `.twig` page, whose body is a template, too. Whoever reads it depends
on the content of that page: if it changes, the page that shows it is rebuilt.
Like `contenido`, it covers a front matter field with the same name, and is no
use for filtering or sorting (§6.2).

A page that generates another with `agrupar` (§6.3) also has `pagina.grupo`, the
value, and `pagina.paginas`, the pages of the group. The generated pages have
them too when they come out of `coleccion()`. A page with `paginar` (§6.4), and
those it generates, have `pagina.paginas`, those of its chunk, and
`pagina.paginacion`.

The names that the engine writes into `pagina` are these, and only these. If the
front matter of a page has a field with the same name, the engine's covers its
own (decision 133):

| Name           | What it is                                      | When   | A field of your own with that name |
|----------------|-------------------------------------------------|--------|------------------------------------|
| `url`          | its address (§5)                                | always | reserved (§4)                      |
| `idioma`       | its language (§15.2)                            | always | reserved: a warning is given and it is ignored |
| `pdf`          | the address of its PDF (§10.3)                  | with `pdf: sí` | reserved: in the front matter it is yes/no |
| `ruta`         | its file, from `contenido/`; in what `agrupar` or `paginar` generate, that of the file that defines it, with `#` and the `slug` of the group or the number (`etiqueta.md#cultura-pop`, `blog/index.md#2`) | always | a warning is given and it is ignored |
| `contenido`    | its body already converted to HTML              | always | a warning is given and it is ignored |
| `markdown`     | its body in Markdown, unconverted               | in a `.md` page | a warning is given and it is ignored |
| `encabezados`  | its headings with `id` (§8)                     | always, empty if there are none | a warning is given and it is ignored |
| `traducciones` | its translations (§15.8)                        | always, empty if there are none | a warning is given and it is ignored |
| `grupo`        | the value of its group (§6.3)                   | in what `agrupar` generates | it is only covered in those pages |
| `paginas`      | the pages of the group or of the chunk (§6.3, §6.4) | in what `agrupar` or `paginar` generate | it is only covered in those pages |
| `paginacion`   | where it is in the split list (§6.4)            | in what `paginar` generates | it is only covered in those pages |

A new name is not added without announcing it (§12, rule 5).

A field that is missing comes out empty, as in Nunjucks: `{% if pagina.imagen %}`
works without checking first whether it exists. Twig escapes the HTML of
everything it writes, except what is already HTML made by the engine:
`pagina.contenido` (also the `articulo.contenido` of the pages of a collection
and the `contenido` and `pie` that shortcodes receive, §8.1), what `svg()`,
`css()`, `js()`, `css_fichero()` and `js_fichero()` return, and the result of the
`markdown` filter (§7.3). Any other text, a front matter field for example, is
escaped unless the template asks otherwise with `|raw`.

### 7.3 Functions and filters

- `coleccion(nombre)` and the collection filters of §6.2.

The functions that name a file in `publico/` (`svg`, `dimensiones`, `variantes`,
`css`, `js`, `css_fichero`, `js_fichero` and `version`) accept the path with or
without a leading `/`.

- `svg(ruta)` embeds an SVG from `publico/`, as it is; it only removes the
  `<?xml ?>` declaration and the `DOCTYPE` (with its internal subset, if it has
  one), which do not fit inside HTML, wherever they are before the `<svg>` tag;
  comments are left: `{{ svg('svg/telefono.svg') }}`. If the file does not exist,
  is not an `.svg` or the path leaves `publico/`, a warning is given and nothing
  is inserted.
- `dimensiones(ruta)` (dimensions) gives the width and the height of an image in
  `publico/`, in pixels, for `width`, `height` or `aspect-ratio`:
  `{% set d = dimensiones('img/sede.jpg') %}` and then `{{ d.ancho }}` (width)
  and `{{ d.alto }}` (height). It reads the file's header with what PHP provides
  (JPEG, PNG, GIF, WebP, AVIF); it does not process the image. For an SVG or a
  file that is not an image it gives `null`, without a warning. If the file does
  not exist or the path leaves `publico/`, it warns and gives `null`.
- `variantes(ruta)` (variants) gives the width variants of an image, those that
  the `imagenes` section of `sitio.yml` declares (§2), for writing `srcset`. It
  accepts the stem (`img/foto`) or the file (`img/foto.jpg`): it removes the
  extension if it is that of an image. It gives a map with:
    - `src`, the address of the widest variant of the last format, with `/` in
      front, and `ancho` and `alto` of that file;
    - `srcset`, the variants of the last format, from narrowest to widest and with
      their real width: `/img/foto-480.webp 480w, /img/foto-960.webp 960w`;
    - `fuentes` (sources), a list with one element for each format before the
      last, in the order of `formatos`, each with its `tipo` (type,
      `image/avif`) and its `srcset`. With a single format it is empty.

  The template writes the HTML and decides the `sizes`, which the engine does not
  know:

      {% set f = variantes('img/foto') %}
      <picture>
        {% for fuente in f.fuentes %}<source type="{{ fuente.tipo }}" srcset="{{ fuente.srcset }}" sizes="100vw">{% endfor %}
        <img src="{{ f.src }}" srcset="{{ f.srcset }}" sizes="100vw" width="{{ f.ancho }}" height="{{ f.alto }}" alt="">
      </picture>

  It warns and gives `null` if the site does not declare `imagenes`, if the path
  leaves `publico/` or if there is no variant of the image. It warns about each
  variant file that is missing, and goes on with those that exist; a format
  without any variant does not enter. For an SVG it gives nothing, without a
  warning.
- `activo(url)` (active) says whether the current page is that URL or is inside
  it: `activo('/blog/')` is true at `/blog/` and at `/blog/un-articulo/`. `/` is
  only active on the home page, and the root of each language (`/eu/`), on its own
  (§15.8). To compare exactly, `pagina.url == url`.
- `version(ruta)` gives the address of a file in `publico/` with its fingerprint:
  `{{ version('css/estilo.css') }}` gives `/css/estilo.css?v=3fa9c1d2ab`. The
  fingerprint is the first 10 hexadecimal characters of the file's SHA-256, so it
  changes when its content changes and not before. It is for linking the CSS, the
  JS, the typefaces and the images that do not go through `css()` or
  `css_fichero()` (§9.1): the browser can keep them for a long time without
  anybody seeing an old version after a deployment. It accepts the path with or
  without a leading `/`. If the file does not exist or the path leaves
  `publico/`, a warning is given and it gives the address without a fingerprint.
  Whoever uses it depends on the file: if it changes, the page is rebuilt.
- `slug` (§5.2).
- `fecha(formato)` (date) writes a date with the same letters as Twig's `date`
  filter, but with the names of months and days in the page's language (§15.9). In
  Spanish, `pagina.fecha|fecha('d F Y')` gives `18 marzo 2025`, and without a
  format, `18 de marzo de 2025`. A letter that has to come out as it is, is
  escaped with two backslashes inside the template, as with `date`:
  `fecha('j \\d\\e F')` gives `18 de marzo`. An empty value gives nothing; one that
  is not a date stops the build.
- `markdown` converts a text in Markdown to HTML, for the front matter or
  `datos/` fields that carry formatting: a headline with an italic word, a summary
  with a bold. With `titular: "Una cocina que *viaja*"`,
  `{{ pagina.titular|markdown }}` gives `Una cocina que <em>viaja</em>`. Without
  an argument it is inline, the Markdown of §8 without blocks: there is no `<p>`,
  no headings, lists, quotes, tables or figures, and shortcodes (§8.1) are not
  recognised, because they only live in the body. With `markdown('bloque')`
  (block) it is block mode: whatever is in the field is converted like the body,
  with paragraphs, lists, quotes and headings, for a text with several
  paragraphs inside a block that the template provides
  (`{{ pagina.intro|markdown('bloque') }}`). Block mode still has no shortcodes,
  and neither does it convert tables or footnotes, nor give an `id` to headings
  (§2, §8), nor make figures of images: all that belongs to the body.
  `markdown('linea')` (line) is the same as without an argument; any other mode
  warns and the inline one is used. In both modes emphasis, bold, strikethrough,
  code, links (external ones are treated as in the body, with their `target` and
  `rel`, and the notice of `enlacesExternos`), automatic links and hand-written
  HTML (`<mark>`, `<br>`) are valid. A line break written as a backslash or as
  two spaces at the end of the line comes out as `<br>`, followed by the text's
  line break, as in the body; a bare one comes out as a break in the HTML, which
  the browser reads as a space. The result is HTML already made: Twig does not
  escape it again, and what is written by hand passes as it is, as in the body.
  An empty or missing value gives nothing, without a warning; a number is taken as
  text; a list, a map or a boolean warn and give nothing. For a text without
  formatting, the template keeps using `{{ campo }}`, which does escape.

All dates are written in the site's time zone (§2), also those of Twig's `date`
filter, which on its own would use the machine's.

Templates can use Twig's `random()` to choose at random, and the current date
(`'now'|date('Y')`, for the year in the footer). With the same version of the
engine and of its dependencies, they are the only two ways for the same project
to give a different HTML in the pages that come out (§12, rule 3), and they have
a price: with `random()`, every full build chooses anew, so that page changes and
is uploaded again on every deployment. The preview, which builds incrementally,
keeps what was chosen, or the date, as long as nothing that the page uses
changes.

---

## 8. Markdown

CommonMark, plus tables, footnotes, strikethrough (`~~texto~~`) and autolinks: an
address written as it is (`https://ejemplo.com`, `www.ejemplo.com`) becomes a link,
and so does an email one (`info@ejemplo.com` becomes `mailto:`) or an `ftp://` one,
which is an external link. Hand-written HTML is allowed.
Empty tags come out as in HTML5, without a trailing slash: `<img …>`, `<br>`.

CommonMark's indented code blocks are also supported: a paragraph that starts with
four spaces, or a tab, after a blank line, is code. Eleventy turns them off, so when
migrating from it you remove the indentation that was not meant to mean code.

**Closed:** Markdown does NOT go through Twig. Instead there are shortcodes (`atajos`),
with a closed vocabulary (§8.1).

Two additions are part of the contract:

- **Figures.** An image alone in its paragraph, linked or not, is a figure, and it is
  built the same way as the `imagen` (“image”) shortcode (§8.2). Its alternative
  text gives both the image's `alt`, in plain text, and the caption, with its Markdown
  converted: `![El **escaparate** en otoño](/img/escaparate.jpg)` gets
  `alt="El escaparate en otoño"` and the caption `El <strong>escaparate</strong> en otoño`.
  Links inside the alternative text do not reach the caption (their text comes out),
  and the quoted title of the image in Markdown is not used. If the address starts
  with `/` and it is an image in `publico/` (“public”, the folder that is copied as it is),
  it also gets its width and height, like the shortcode, and, if the site declares
  the `imagenes` (“images”) section (§2) and the image has variants, its `srcset` (§8.2).
  A site that wants different markup for its figures (a class, a `loading="lazy"`)
  provides it with its own `imagen` template.
- **External links.** A link written in Markdown to another domain gets
  `target="_blank"` and `rel="noopener"`. The site's domain is the one in `url`
  in `sitio.yml`, with and without `www.`: a link is to another domain if its address
  starts with `http://`, `https://` or another scheme with a domain, or with `//`, and
  that domain is not the site's, regardless of case (a subdomain such as
  `blog.ejemplo.com` is another one). A path, an anchor, a `mailto:` or a `tel:` are not,
  and a link with an unsafe scheme (`javascript:`, `vbscript:`, `file:`, and `data:`
  except in images) comes out without an address. Hand-written HTML
  and the links in templates are not touched. The `enlacesExternos` (“external links”)
  section of `sitio.yml` (§2) adds `noreferrer` and a notice for screen readers. An
  image linked to another domain, whether a figure or the `imagen` shortcode with
  `enlace` (§8.2), also gets `target` and `rel`, but not the notice, which a link that
  only wraps an image does not have (decision 131).

And an optional addition, which only exists if the site asks for it with the
`encabezados` (“headings”) section of `sitio.yml` (§2):

- **Headings with `id`.** The headings in the Markdown at the levels that are
  indicated get an `id`: the `slug` (§5.2) of their plain text, without links or
  emphasis, and without the alternative text of images or the inline shortcodes
  (`## Con ![foto](/a.png) imagen` gives `con-imagen`); inline code does count. If
  there is already another one the same in the page, `-2`, `-3`… is added, up to the
  first free number; and if the `slug` comes out empty, the `id` is `seccion`. With
  `enlace`, the heading ends in a permalink, attached to its text:
  `<h2 id="un-apartado">Un apartado<a class="ancla" href="#un-apartado" aria-label="Enlace a «Un apartado»">¶</a></h2>`.
  Only the headings that the body's Markdown writes count: not those of hand-written
  HTML, nor those inside a shortcode that wraps content (§8.1), nor those that a
  template puts, which decides its own. Templates read the list in
  `pagina.encabezados` (§7.2).

### 8.1 Shortcodes

A shortcode is a call with a name and named attributes inside the Markdown:

    [imagen fichero="img/escaparate.jpg" alt="Escaparate de la librería" pie="La tienda en otoño"]

And with content, when it wraps it:

    [aviso tipo="importante"]
    Las plazas son limitadas.
    [/aviso]

Rules:

- Only registered names are recognized: those the engine brings and those the site
  defines. A name that is not registered is left as text; if it has attributes, or it
  is a closing without its opening, a warning is also given. The build is never
  broken. A `[algo]` without attributes that is not registered is normal text; a
  registered one is always a call, with or without attributes (in “Attach the signed
  `[archivo]`”, `[archivo]` is the shortcode and warns that `fichero` is missing; to write it
  as text, `\[archivo]`). A registered shortcode whose attributes cannot be read
  (unquoted, for example) is left as text and a warning is given (decision 147).
  `[imagen](…)`, `[imagen][ref]` and `[imagen]: …` remain Markdown links.
- Attributes are always named strings, in double or single quotes: `nombre="valor"` or
  `nombre='valor'`. There are no expressions, no variables, no conditionals and no
  access to collections: that is logic, and logic lives in the templates.
- A shortcode's name starts with a lowercase letter and contains lowercase letters,
  numbers and hyphens; an attribute's starts with a letter and contains letters and
  numbers, without hyphens or underscores (`pie`, “caption”, and `siFalta`, “if missing”).
  The value ends in the same quote it starts with and does not allow escaping: one that
  contains both double and single quotes cannot be written. Spaces around the `=` are
  allowed; if an attribute is repeated, the last one wins; and the opening of a
  shortcode that wraps may have up to three spaces of indentation.
- A simple shortcode can go in the middle of the text. If it is alone in its paragraph
  and what it produces is a block (a figure, a `div`, a video…), it replaces the whole
  paragraph, because a block does not fit inside a `<p>`. If it produces text, like
  `dato` (“data value”), it stays inside the paragraph. A block is whatever starts with one of
  these tags: `address`, `article`, `aside`, `audio`, `blockquote`, `details`, `div`,
  `dl`, `fieldset`, `figure`, `footer`, `form`, `h1` to `h6`, `header`, `hr`, `iframe`,
  `nav`, `ol`, `p`, `picture`, `pre`, `section`, `table`, `ul` and `video`. With any other
  (`main`, `dialog`…) the shortcode stays inside the `<p>`. If the paragraph has more
  text, or two shortcodes on consecutive lines, the block ends up inside the `<p>` and the
  HTML is not valid: it is better to put it in its own paragraph. A shortcode that
  inserts nothing (because it warns) leaves an empty `<p></p>`.
- A shortcode that wraps content has the opening and the closing each on its own line.
  What is between them is Markdown and arrives converted to HTML. A shortcode wraps if
  anywhere on the page there is a `[/nombre]` line; if there is none, `[nombre]` is a
  simple shortcode, without `contenido` (“content”). If there are closings but an opening lacks its
  own, a warning is given and the shortcode is closed at the end of the text. The first
  `[/nombre]` closes the outermost opening: two shortcodes with the same name do not
  nest (with different names, they do).
- Shortcodes are recognized when the Markdown is converted, so one written inside code,
  or started with `\[`, stays as text. Its HTML is inserted afterwards, without the
  converter touching it.
- Shortcodes are the business of whoever develops the site. The schema (§11) does not
  declare them: an editor does not know which shortcodes exist or which attributes
  they take.

Each shortcode is a Twig template. The site's are in `parciales/atajos/` (“partials/shortcodes”),
named after the shortcode: `parciales/atajos/aviso.twig`. The name contains only
lowercase letters without accents, numbers and hyphens. The template receives:

- its attributes, as variables: `{{ tipo }}`;
- `contenido`, the HTML of what it wraps, if it wraps anything;
- `sitio`, `datos` and `pagina` (site, data and page), like any template (§7.2).

That is why `sitio`, `datos`, `pagina` and `contenido` cannot be used as attribute
names: a warning is given and they are ignored. And an attribute with the name of a
variable that the engine calculates for that shortcode (§8.2: `src`, `alt`, `ancho`,
`href`, `peso`, `valor`…) does not reach the template: the engine's wins.

### 8.2 Shortcodes included in the engine

A site can replace any of them with its own template of the same name in
`parciales/atajos/`, which receives the same variables. A `fichero` (“file”) that
leaves `publico/` (with `..` or backslashes) gets a warning and inserts nothing.

- **`imagen`**: `[imagen fichero="img/escaparate.jpg" alt="…" pie="…"]`, with
  `fichero` inside `publico/`. It gives `<figure>` with the image and, if there is a
  caption, `<figcaption>`. Without `pie`, the caption is the `alt`; with `pie=""`, there
  is no caption. The shortcode's `pie` is text, which is escaped; that of a Markdown
  figure (§8) is converted as Markdown. `enlace` (“link”) makes the image a link. The image
  gets `width` and `height` when they can be read from the file (§7.3, `dimensiones()`),
  so that the browser reserves the space for it before loading it. The template
  receives `src`, `alt`, `pie` (already as HTML), `enlace`, `externo` (whether the
  `enlace` leads to another domain, like the Markdown links of §8; without `enlace`,
  false), `rel` (that link's, `noopener` and, if the site asks for it, `noreferrer`; only
  if `externo`), `ancho` and `alto` (width and height; `null` if they cannot be read). Ehundu's template
  puts `target="_blank"` and `rel` on an external link; a site's template that does not
  use `externo` or `rel` stays as it was written. A warning is given if `alt` is missing
  or the file does not exist; without `fichero` nothing is inserted.

  If the site declares `imagenes` (§2), the shortcode looks for the image's variants
  (`variantes()`, §7.3) and, if there are any, the template also receives `srcset`,
  `sizes` and `fuentes` (“sources”), and `src`, `ancho` and `alto` are those of the widest
  variant of the last format; the engine's template writes `<picture>` if there are
  `fuentes` and an `<img srcset>` if not. `sizes` is that of the shortcode's `sizes="…"`
  attribute or, if it does not carry one, that of the section. An image with no variants
  at all comes out as if there were no `imagenes` and without a warning: not all of them
  are processed (a logo, a small image). If it has some variants and others are missing,
  a warning is given for each missing file. An image with variants does not need the
  original file that its stem comes from: it may be that only the variants are in
  `publico/`, and then no warning is given that it does not exist. Images that are not
  from `publico/`, or that are SVG, are not touched.
- **`video`**: `[video url="https://www.youtube.com/watch?v=…" titulo="…"]` supports
  YouTube, which is inserted from `youtube-nocookie.com` so as not to set cookies until
  it is played, and Vimeo, with `dnt=1`. With `fichero="video/visita.mp4"` it inserts a
  video from `publico/`. The aspect ratio is 16:9 unless another is given with
  `proporcion="4:3"` (`proporcion` is “aspect ratio”), and it is applied with `aspect-ratio` (it reaches the
  template as `16 / 9`). For YouTube the forms `watch?v=`, `embed/`, `shorts/` and
  `youtu.be/` are valid; if there are both `url` and `fichero`, `url` wins. `titulo`
  (“title”) is the video's accessible name (`Vídeo` if missing). With any other address, a
  warning is given and nothing is inserted. The template receives `insercion` (the
  “embed” address for the `iframe`) or `src` (that of the file), `proporcion` and `titulo`.
- **`archivo`**: `[archivo fichero="docs/tarifas.pdf" texto="Tarifas 2025"]` gives
  `<a href="/docs/tarifas.pdf">Tarifas 2025</a> (PDF, 1,2 MB)`, with the type and the
  size read from the file in `publico/` when building (in KB below 1 MB; multiples are
  of 1024 and it is rounded: 1,048,000 bytes come out as “1023 KB”). `tipo` (“type”) is the
  extension in capitals. Without `texto` (“text”), the file's name. If the file does not
  exist, a warning is given and the link comes out without a size. The template receives
  `href`, `texto`, `tipo` and `peso` (“weight”, the size).
- **`dato`**: `[dato clave="cliente.nombre"]` writes a value from `datos/`, escaped.
  It is what legal texts need, which repeat the owner's name, company name or address.
  With `siFalta="…"` that text is written if the data value does not exist or is empty;
  without it, a warning is given and nothing is written. A list, a map or a date warn and
  are not written; `0` and `false` do not count as empty (`0` and `no` are written).
  The template receives `valor` (“value”). (`clave` is “key”.)

What Ehundu's templates write is in Spanish: the title `Vídeo` of `video`, the size of
`archivo` with a decimal comma (`1,2 MB`), and `sí` or `no` in `dato` if the value is a
boolean. `peso` reaches the template already as text, so a template of your own cannot
give it another format; a site in another language replaces the shortcode with its own
(decision 136).

---

## 9. Files, CSS and JavaScript

`publico/` (“public”) is copied as it is to the root of the output (`salida/`), including the
files that start with a dot, such as a `.htaccess`, except those left behind by the
system or by version control: `.DS_Store`, `.gitkeep`, `Thumbs.db`, `desktop.ini` and
any `.git` folder, which are not copied and give no warning (decision 138). The list
is short and closed. In `contenido/` (“content”) the same happens with `Thumbs.db` and
`desktop.ini`; whatever else starts with a dot is already ignored (§4). No pipeline:
the CSS and the JS arrive already written and, if needed, minified outside the engine.

**What is not copied.** Neither from `publico/` nor from `contenido/` is a PHP file
copied: one whose name has as its extension `.php`, from `.php3` to `.php8`, `.pht`,
`.phtml` or `.phar`, in capitals or in lowercase, and even if it is not the last one
(`foto.php.jpg`: a server with `AddHandler` runs it all the same). The build stops with
an error that names the file. An Ehundu site is static and the engine did not write
that file: it is normally a leftover from another content manager, or something that
someone left in an images folder, and publishing it would make it run on the server.
Today there is no way to allow it.

Images are not processed during the build. If several sizes are needed, another tool
generates them (`ehundu imagenes`, §9.2, or an editor when the image is uploaded,
§11.6) and leaves the files in `publico/`, with the name that the `imagenes` section
of `sitio.yml` says (§2). The engine only reads them: `variantes()` (§7.3), the
`imagen` shortcode and the figures in Markdown (§8) write the `srcset` with what they
find.

### 9.1 The CSS and JavaScript of each page

A page's CSS and JavaScript are embedded in it, gathered into one `<style>` and one
`<script>`. It is the equivalent of Eleventy's bundle plugin: each template declares
what it needs where it uses it, and everything is written in a single place.

- `{{ css('css/cabecera.css') }}`, in any template, partial or shortcode, declares one
  or several files from `publico/` that the page needs. It writes nothing where it
  stands.
- `{{ css() }}`, without arguments, marks where all of the page's CSS goes:
  `<style>{{ css() }}</style>` in the base layout. It is filled in when the page is
  finished, so the partials that come after, such as the footer, count too.
- The `css` field of the front matter adds the page's files. It is added up along the
  cascade (§3): a `_datos.yml` can add the CSS of a whole section.

Each file comes out only once per page, in the order in which it is declared while
building it, from top to bottom; those of the `css` field go last, so that they can
override the others, and one already declared does not change place (if the layout
declares `css/a.css` and the front matter repeats it, it stays where the layout put
it). They are inserted with their line breaks normalized (§1), joined by a line break.
A file that does not exist, or that is not a `.css` from inside `publico/`, gets a
warning and is skipped; one that is not UTF-8 stops the build. If a page declares CSS
and no template writes `{{ css() }}` (or `{{ css_fichero() }}`, below), a warning is
given.

JavaScript works the same way, with `js('…')`, `<script>{{ js() }}</script>` and the
`js` field.

    {# plantillas/base.twig #}
    <head>
      {{ css('css/reset.css', 'css/estilos.css') }}
      <style>{{ css() }}</style>
    </head>
    <body>
      {% include 'parciales/cabecera.twig' %}  {# declares css/cabecera.css #}
      {% block cuerpo %}{% endblock %}
      <script>{{ js() }}</script>
    </body>

**As a file, instead of embedded.** Embedding is best with little CSS: the page arrives
with everything and no other request is needed. With a lot, it repeats the same CSS in
every page and the browser cannot store it. `css_fichero()` and `js_fichero()` (“CSS as
a file”, “JS as a file”) do the same as `css()` and `js()` with what the page has declared (the same
files, in the same order, once each), but instead of their content they write the tag
that links to a file that contains that content, that page's bundle (the CSS or the
JavaScript it declares, gathered into one):

- `{{ css_fichero() }}` writes `<link rel="stylesheet" href="/css/3fa9c1d2ab.css">`.
- `{{ js_fichero() }}` writes `<script src="/js/7c01e4b9d3.js" defer></script>`.

Both functions only mark the place, like `css()` and `js()` without arguments: the
files are declared with `css('…')` and `js('…')`, and if you give them to
`css_fichero()` a warning is given and they are ignored.

The engine writes the file in `salida/css/` or `salida/js/`, and its name is the
fingerprint of the content: the first 10 hexadecimal characters of its SHA-256. Pages
that declare the same things share the same file, and if any of the files in `publico/`
that make it up changes, the name changes: neither the browser nor an intermediate
cache can serve an old one. Files that are no longer used disappear from `salida/` like
any other (§10). If a page declares nothing, or nothing of what it declares can be
read, no tag is written. If two things go to the same file, for example a
`publico/css/3fa9c1d2ab.css`, the build stops (§10).

Because the name changes with the content, the file can be served with an expiry of a
year. In Apache, with a `.htaccess` in `publico/`:

    <FilesMatch "^[0-9a-f]{10}\.(css|js)$">
      Header set Cache-Control "public, max-age=31536000, immutable"
    </FilesMatch>

A template can use whichever form suits it: `css()` for a short CSS that it wants in the
page itself, `css_fichero()` for a long one. What is declared is the same in both.
Inside a CSS that is linked, the addresses in `url(…)` have to start with `/`, as
already happens in an embedded one: relative ones would be resolved from wherever the
file or the page is, and a bundle gathers files from different folders. In a PDF's
template (§10.3) only `css()` is valid.

    {# plantillas/base.twig #}
    <head>
      {{ css('css/base.css') }}
      {{ css_fichero() }}
    </head>
    <body>
      {% block cuerpo %}{% endblock %}
      {{ js_fichero() }}
    </body>

### 9.2 Generating image variants

`ehundu imagenes [carpeta]` generates the width variants that the `imagenes` section of
`sitio.yml` declares (§2), with the name that `variantes()` looks for (§7.3). It is a
separate command: `compilar` does not run it and the build still processes no images
(§9). The result is files in `publico/`, which are versioned like the rest of the
folder.

It needs PHP's GD extension, which the rest of the engine does not require. If it is
missing, if the site does not declare `imagenes`, or if it asks for a format that that
GD cannot write, the command stops with an error that says so and writes nothing:
`variantes()` warns about each missing file, and generating halfway would be worse.

- **Which images.** Every JPEG, PNG or WebP in `publico/`, in any folder. It does not
  touch GIFs, SVGs, AVIFs or the files that are ignored (§9). A file whose name
  without the extension ends in `-<ancho>`, with one of the section's `anchos` (widths),
  and whose extension is one of its `formatos` (formats), is a variant and is not treated
  as an image: that way the command can be repeated without it generating variants of
  the variants.
- **What it produces from each one.** One file for each width and each format in the
  section: from `img/foto.jpg`, `img/foto-480.avif`, `img/foto-480.webp`,
  `img/foto-960.avif`… It never enlarges: if the original is narrower than a width,
  the file for that width comes out with the original's width (§2). It only scales
  down: it does not change the aspect ratio, except that of the images that match
  a rule of `recortes` (“crops”).
- **The crop.** If the stem of the image matches a rule of `recortes` (§2), before
  scaling it down it is cropped to the largest rectangle of that aspect ratio that
  fits in it, centred and as it is seen, once rotated according to the camera: the
  strips at the top and bottom, or at the sides, are left out. All the variants of
  that image come out with the same aspect ratio, to within one pixel because of
  rounding. The number in the name is still the width that was asked for, and not
  enlarging is counted on the already cropped image: if the crop is narrower than a
  width, the file comes out with the width of the crop. An image that already has
  that aspect ratio comes out as if there were no rule. There is no point of
  interest to choose: it is always cropped to the centre. With `--originales`, the
  pattern is compared with the path inside that folder, which repeats that of
  `publico/`.
- **What it does to the image.** It rotates it according to the orientation that the
  camera recorded and copies no data other than the pixels: neither the location of a
  phone photo nor the colour profile (almost always sRGB). Transparency is kept in AVIF,
  WebP and PNG; in JPEG, the image comes out on white.
- **Quality.** By default, WebP 80, AVIF 55 and JPEG 82 (progressive); PNG,
  lossless and with the greatest compression. The `calidad` key of `imagenes` (§2)
  gives each lossy format another one; changing it does not redo what already
  exists, and `--forzar` is needed.
- **What already exists is not redone.** A variant that is in `publico/` is left as it
  is, whatever its date; `--forzar` (“force”) redoes them all, for example after changing the
  original image or a rule of `recortes`. It is not decided by dates because in a Git clone all of them have the
  same one.
- **`--originales=carpeta`** reads the images from a folder of the project, outside
  `publico/` and `salida/`, that repeats the structure of `publico/`: from
  `originales/img/foto.png` come `publico/img/foto-480.webp`… It is for not versioning
  the large originals. There the ignored files (§9) are skipped, and a name that looks
  like a variant's is not discarded, because everything in that folder is an original.
- **An image that cannot be processed** (damaged, of more than 50 million pixels, or
  that does not fit in PHP's memory) gets a warning with its path and the command carries
  on with the others. As in `compilar`, warnings do not change the exit code; a project
  error does.

Once the command has finished, `compilar` finds all the variants without warning about
any of them.

A program that receives images and cannot run the command (a web editor on hosting
that does not execute programs) does the same for a single image from the library:
`GeneradorDeVariantes::generarDe` ([`biblioteca.md`](biblioteca.md), decision 155).

---

## 10. Output

`salida/` (the output folder) holds the pages, what is copied from `publico/`
(public) and from `contenido/` (content), the PDF of the pages that ask for one
(§10.3) and the files the engine generates: `sitemap.xml`; `feed.xml`, if the
site asks for it (one per language on a multilingual site, §15.10); and, if a
page declares them and uses `css_fichero()` or `js_fichero()`, the bundles
`css/<huella>.css` and `js/<huella>.js` (§9.1; `huella` is the fingerprint of the
content). Nothing else: additions go as ordinary files inside `contenido/` or
`publico/`. The deployment manifest (`.ehundu.json`) is written at the
destination, not in `salida/`: it carries its own version (`"ehundu": 1`), and an
Ehundu 1.x reads the one that any earlier version left, including that of a 0.x
deployment. What is in `.ehundu/` (`memoria.bin`, `lote.json` and their locks)
is not promised: it belongs to the engine and can be thrown away (§1). A page
with `url: /404.html` is written as `404.html`, like any other.

If two things go to the same output file (two pages, a page and a file, a file
from `publico/` and another from `contenido/`), the build stops with an error
that names both. The comparison ignores capital letters.

If the project has its own `/sitemap.xml` or `/feed.xml`, as a page or as a
file, the project's wins and the engine does not generate its own.

A full build leaves `salida/` equal to the built site: it deletes what is left
over from earlier builds, so that it is not deployed, and writes or copies only
what has changed, so that what does not change keeps its date. It only touches
what is inside `salida/`, and only after everything has been built without
errors: if a template fails, `salida/` stays as it was.

The preview builds incrementally: it rebuilds only the pages that each change
affects. The result is always the same as that of a full build; how this is
achieved is described in `docs/compilacion.md`.

`ehundu desplegar` (deploy) builds and publishes `salida/` to the destination in
`sitio.yml` (§2): it uploads what is new or changed and deletes only what Ehundu
uploaded and is no longer generated. The details are in `docs/despliegue.md`.

### 10.1 `sitemap.xml`

It carries the HTML pages of the `todo` collection (the published ones, with a
URL and without `listada: no`; §6), in the order of `coleccion('todo')` (§6.1;
on a multilingual site they are interleaved by date), except `/404.html`; on a
multilingual site, those of all the languages, without the `404.html` of any of
them (§15.10). A page is HTML if its URL ends in `/` or in `.html`: `robots.txt`
or an XML file do not go in. Each one carries its full address, the site's `url`
plus the page's, and `<lastmod>` with its date (`AAAA-MM-DD`, that is,
year-month-day) in the site's time zone, only if it has one.

### 10.2 `feed.xml`

It is generated in Atom format if `sitio.yml` has a `feed` section:

    feed:
      coleccion: blog     # where the entries come from; required
      limite: 20          # how many, the most recent; 20 if not given
      titulo: Novedades   # the site's name if not given

The `titulo` is the `<title>` of the feed. A site with several languages (§15.1)
can give one text per language, with its code as the key, because each feed is
that of one language:

      titulo:
        es: Novedades
        en: News

A single text applies to all the languages and no warning is given: it may be a
brand name, which is not translated. A language without a title carries the
site's name, like a feed without `titulo`, and a warning says so; a code that
the site does not declare and a value that is not a text are warned about and
ignored (decision 150).

Each entry carries the title, the full address, the date, the `descripcion` as a
summary if it has one, and the complete content (the body of the page,
`pagina.contenido`, not the page with its template), with the `href` and `src`
that start with `/` turned into full addresses (also those of each `srcset`,
§2), because a feed reader does not know which site they come from; only the
attributes in double quotes are rewritten. Entries go from the most recent to
the oldest and, with an equal date, by path. A page of the collection without a
date does not go in, and a warning is given: Atom requires a date on every
entry. Fragments (`url: false`) do not go in. If no page carries the tag of
`coleccion`, a warning is given, because it is surely misspelled, and the feed
comes out empty.

A feed reader identifies each entry by its `<id>`, which is the full address of
the entry, and the feed's is the address of the root of its language; neither
changes over time. The author, `<author><name>`, is the `nombre` of the site.
The feed also carries its own `<link rel="self">` and the `xml:lang` of its
language. There is no key for another author; adding one later is growing
(decision 138).

The date of the feed is that of its most recent entry. A feed without entries
always carries 1 January 1970, in the site's time zone: Atom requires a date
there too, and with a fixed one the feed does not change from one build to the
next, and is neither rewritten nor uploaded again while it stays empty.

On a multilingual site there is one feed per language (§15.10).

### 10.3 PDF

A page with `pdf: sí` also comes out as a PDF. It is one more output of that same
page, with its own template, and not a conversion of its HTML: a PDF is laid out
differently from a web page, and the two share the data, not the markup. It is
requested page by page, and not for the whole site, because each PDF costs a few
tenths of a second.

- **The page.** With `plantilla: false` there is no PDF template to look for, and
  `pdf: sí` stops the build.
- **The template** is the page's with `.pdf` before the extension: with
  `plantilla: menu`, `plantillas/menu.pdf.twig`. It receives the same variables
  as the page's (`sitio`, `datos` and `pagina`, §7.2) and writes a complete HTML
  document. If it does not exist, the build stops, as with the page's (§7.1).
- **The address** is the page's with the trailing slash replaced by `.pdf`:
  `/menu-del-dia/` gives `/menu-del-dia.pdf`, and the home page, `/index.pdf`. If
  the URL ends in `.html`, that extension becomes `.pdf`. A page whose URL does
  not end in `/` or in `.html`, or that is a fragment (`url: false`), cannot
  have a PDF: a warning is given and the field is ignored. If the file coincides
  with another one in the output, the build stops (§10). Templates link to it
  with `pagina.pdf`, which is its address or is empty; also
  `pagina.traducciones.eu.pdf`.
- **Each language** gives its PDF, in its language, with the template and the
  data of its page. On a multilingual site, `pdf: sí` is written once, in the
  page's common `.yml` (§15.7).
- **What it supports.** CSS 2.1 with some CSS3, and no `flex` or grid. The sheet
  is A4 unless the CSS says otherwise with `@page { size: … }`. The CSS is
  declared with `css('…')` and `{{ css() }}` in the PDF template and in its
  partials, as in a page (§9.1), but without `css_fichero()` (which in a PDF
  template is empty, without a warning); the `css` field of the front matter does
  not count, because it is the web's. Addresses that start with `/` are read from
  `publico/`; nothing remote is loaded, and what dompdf does not understand (a CSS
  property, an image it does not find) comes out as a warning, with the template
  as the file. Images can be SVG, JPEG or PNG: SVGs need no PHP extension, and
  PNGs with transparency need GD. The fonts are the three basic ones of a PDF,
  `sans-serif` (Helvetica), `serif` (Times) and `monospace` (Courier), which cover
  the Windows-1252 character set (Spanish, Basque, English and German); no others
  can be used.
- **Reproducible.** The PDF carries as its creation and modification date the
  page's `fecha`, at midnight in the site's time zone, or 1 January 1970 if it has
  none (like the empty feed, §10.2); its title is the page's `titulo`, and its
  identifier comes from its content. The same page, with the same version of the
  library, gives the same bytes: otherwise every build would change all the PDFs
  and the deployment would upload them again. What §7.3 says about `random()` and
  the current date applies.
- **If it fails.** If a PDF cannot be generated, the build stops with the error and
  the template, for the same reason as with a broken front matter (§4): carrying
  on without it would make the deployment delete the one that was published.
- **The library** is dompdf, which is pure PHP, with no binaries, and needs the
  `dom` and `mbstring` extensions. It is an optional dependency: a site without
  `pdf: sí` does not need it, and with `pdf: sí` and without it the build stops
  and says how to install it. `ehundu.phar` (the single-file executable that
  comes with each version) does not include it: to generate PDFs, the engine has
  to be used with Composer. Its font cache goes to the system's temporary folder,
  not next to its code: the engine does not write to `vendor/` or to the project
  outside `salida/` and `.ehundu/`.

In the preview, a PDF is rebuilt when anything that its template used or anything
that it reads from `publico/` changes, just like its page (`compilacion.md`). The
sitemap carries no PDF (§10.1).

### 10.4 Batch build (not promised)

The engine includes a batch build (`CompiladorPorLotes`), which splits a full
build into calls with a time budget and records where it has got to in
`.ehundu/lote.json` (§1). **It is not promised** (decision 128):
`CompiladorPorLotes` and `CompiladorPorLotesEnProceso` are `@internal` and may
change or disappear in any version. What is promised for splitting a build into
calls with a time budget is `avanzar` of the incremental build (§10.5). Of this
section, all that holds for the format is that `.ehundu/` belongs to the engine
(§1) and that `lote.json` is a name the engine may use in it. How it works is
described in `compilacion.md`.

Deployment (`despliegue.md`) is also split with a time budget, and that is
promised (`despliegue.md`).

### 10.5 Incremental build across processes

The incremental build (`compilacion.md`) remembers the last build and rebuilds
only what a change affects. The preview has it inside its process;
`CompiladorIncrementalEnProceso` ([`biblioteca.md`](biblioteca.md)) offers it to
whoever embeds the engine, saving what it remembers in `.ehundu/memoria.bin` (§1)
so that a build from another process can make use of it: saving a change on a
site of a thousand pages rebuilds a few. The console does not need it and does
not offer it.

- **The same result.** Like every incremental build: the same files and the same
  warnings as a full build of the same project. If that cannot be guaranteed,
  everything is rebuilt.
- **What is saved.** What the incremental build already remembers, as it is: what
  was read from the project, the fingerprints of `plantillas/`, `parciales/` and
  `publico/`, and, for each page, its HTML (and its PDF), what it used and the
  converted bodies. It weighs about the size of `salida/` plus what was read and
  loads in a fraction of a second (the measurements are in `compilacion.md`). It
  holds nothing that is not in the project.
- **When it is not valid.** If it is missing, damaged or half-written, if it
  belongs to another version of the memory or of the engine, or to another
  project (another path), it is ignored and a full build is done. It is never an
  error. Changing the version of the engine, of any of its dependencies or of
  PHP, or touching the engine's code, makes the first build a full one: what can
  change the HTML that comes out is not mixed with what was remembered with
  something else.
- **When it does not fit in PHP's memory.** Loading the saved memory and
  rebuilding what changes asks of PHP's memory about three times the size of the
  file plus 16 MB (the measurements are in `compilacion.md`; the figure is not
  promised). If that does not fit in PHP's `memory_limit`, it is not attempted:
  `compilar` does a full build without reading or touching the memory and says so
  in a warning, with how much the saved memory takes up, how much it asks for and
  what to raise the limit to; `avanzar`, which without the memory cannot split
  the work up, fails with an `ErrorDeProyecto` that says the same. It is the only
  time that a memory that exists and is valid prevents doing what is asked, and
  as soon as the limit allows for it, it is used again. Without `memory_limit`
  (`-1`) it is not checked.
- **When it is saved.** Only when a call succeeds. A project error leaves the
  memory and `salida/` as they were, and the next change makes use of it again.
- **By budget.** `avanzar` does the same with a budget of seconds: it rebuilds
  pages until it runs out, always at least one (the one that has started is
  finished, so a call may take longer than the budget), saves what has been done
  and returns a `Lote` that says whether it is complete with `completo()`. The
  next call carries on: what is already done is reused by the same rule as any
  other change, and a memory with half the pages only lacks pages, so no separate
  state is needed, and if the project changes between two calls only what the
  change affects is rebuilt, not everything. Each page is written as it is made,
  so until the `Lote` is complete `salida/` mixes new and old pages: it is the
  opposite of the guarantee of the full build, which on an error leaves `salida/`
  as it was, and for that reason nothing should be published while `completo()`
  is false. Once complete, `salida/` and the warnings are those of a full build,
  even if it has been cut off and resumed as many times as you like.
- **One call at a time.** A call to `avanzar` that arrives while another is
  advancing neither waits nor damages anything: it returns the state, with
  `ocupado()`. A call to `compilar` waits for the other to finish, for up to a
  minute, and then throws an `ErrorDeProyecto` instead of waiting indefinitely.
- **The first start** (without memory) is a full build: with `avanzar` it is
  split across as many calls as needed.

---

## 11. `esquema.json`

Editors use it; the engine ignores it. It declares the site's content types,
where their pages are, what fields they carry and who may edit them.

It is described in [`esquema.md`](../esquema.md) (in Spanish), which keeps the
numbering (§11 and §11.1 to §11.7) and is part of this contract, with the same
rule as the rest of the format (§12, rule 5): what the schema declares (its keys,
the field types, the values that are valid and what counts as a schema error) is
promised and only grows. What that document says about how the first editor uses
what the schema declares is marked as guidance for the editor and is not binding.
An editor keeps, and warns about, the keys and field types it does not know,
instead of having to understand all of 1.x (decision 139).

---

## 12. Rules that are never broken

1. An editor does not save anything that the engine cannot read from the folder.
2. The console command and any program that embeds the engine use the same API;
   the command is a thin wrapper.
3. A project exported as a zip builds on any machine with PHP and gives the same
   HTML with the same version of the engine and of its dependencies, except for
   what a template picks at random with `random()` or takes from the current date
   (§7.3), and except for which pages come out, which depends on the moment of
   the build (`publicar`, `publicarEnSuFecha` and `publicarHasta`, §4). Between
   versions of the engine the same HTML byte for byte is not promised: Twig 3,
   CommonMark 2, Symfony YAML 8 and dompdf 3, which Composer lets update within
   their major version, decide parts of the result (the escaping, the lists, the
   tables and the footnotes, how the front matter, the dates and the numbers are
   read, the bytes of a PDF), and whatever changes is recorded in the release
   notes.
4. The engine does not run the site's own code (PHP that comes from the project),
   and will not do so within a major version of the format (§2): it is a promise,
   like the one in rule 5.
5. Within a major version of the format (§2), the contract only grows: a new field,
   function, filter, schema field type or option does not change what an already
   written project meant. Removing something or changing its meaning is a major
   version. What is going to stop being valid is warned about for at least one
   minor version before it is removed. It has one exception, that of names: a new
   reserved field (§4), a new key in `sitio.yml` (§2), a new name that the engine
   writes in `pagina` (§7.2) or a new variable of a shortcode (§8.1) may shadow a
   field, a key or an attribute of the site's own that a site already had with
   that name. That is why it is announced in a minor version, and the engine that
   adds it warns the sites that already use it as their own.
6. The PHP library and the console command promise what
   [`biblioteca.md`](biblioteca.md) says, with the same rule: what is not there
   may change in any version.
7. Names follow a rule, and new ones comply with it. Fields, keys of `sitio.yml`
   and variables that a template sees are written in Spanish, in one word or in
   camelCase, without hyphens (`porPagina`, `imagenAlt`, `publicarEnSuFecha`);
   HTML attributes keep theirs (`sizes`, `srcset`, `alt`, `href`, `rel`). Twig
   functions and filters follow Twig's convention: one word or with an underscore
   (`css_fichero`, like `number_format` or `json_encode`). The names that already
   exist are not renamed (rule 5), but may receive an alias. The words that are
   repeated with another meaning depending on where they are (`orden`, `grupo`,
   `carpeta`, `fichero`, `excluir`) are in a table in
   [`esquema.md`](../esquema.md).

---

## 13. What Ehundu does not do (yet)

Component catalogue with parameters and queries, style tokens per site,
processors over the already generated HTML, steps after the build, and search.
Of the cropping of images, what remains is a point of interest other than the centre. The engine touches up the already laid-out HTML in two cases, and
only those: the `generator` tag (§2, decision 127) and the full addresses of the
feed entries (§10.2). The PDF of a page (§10.3) is not a processor over the
already generated HTML: it is one more output of the page, with its own template,
which touches nobody's HTML. The heading `id`s (§8) are not one either: they are
written when the Markdown is converted, and the already converted HTML is not
gone over again. And the width variants of an image are not a step of the build:
`variantes()` (§7.3) only looks for files, and `ehundu imagenes` (§9.2) is a
separate command, which is not run when building and does not touch the HTML.

Being listed here neither promises them nor rules them out: within a major
version they may arrive if they are additive (§12, rule 5), and only what rule 4
says is closed (decision 132).

None of these things should force a change to what is above when it arrives. If
adding them requires breaking the contract, the contract was wrong.

That is why the field `componentes` (components) is already reserved, which would
be the catalogue's if it arrives: a site must not use it as a field of its own,
and if it does the engine warns about it (decision 138).

---

## 14. Decisions

The register of decisions, each with its reason, is at the end of the Spanish
original of this document, in [appendix A](../formato.md#apéndice-a-registro-de-decisiones)
(the register is not translated): it is not the rule, which is in the sections
above and below, but where it came from. Decisions are numbered in order, are not
rewritten, and when one changes what another says, the later one records it.

---

## 15. Multilingual sites

A site can be in several languages. Each page in each language is its own file,
in the same tree as the others, and the language goes in the name:

    contenido/
      index.md                 home page in Spanish
      index.eu.md              home page in Basque
      instalaciones.md
      instalaciones.eu.md      with url: /instalazioak/
      blog/
        un-articulo.md         only in Spanish

A site in a single language writes none of this and changes in no way, except
that the dot in a file name is always reserved (§15.2): a `servicios.yml` next to
`servicios.md` is no longer copied to `salida/` (§15.7), whatever the number of
languages.

### 15.1 Languages in `sitio.yml`

    idiomas:
      - codigo: es
        nombre: Castellano
      - codigo: eu
        nombre: Euskara

The first is the default: its pages go without a prefix in the URL, and those of
the others, with theirs (`/eu/`). `codigo` is two or three lowercase letters, as
in ISO 639 (`es`, `eu`, `en`), and is what goes in the file names, in the prefix
and in the `hreflang`. `nombre` is the name of the language for the selector,
written in that language; if it is missing, the code is used. A code with a
region (`pt-br`, `es-mx`) is not accepted and stops the build: that form is
reserved for later (decision 138).

If `idiomas` is not a list, if it is empty, if an entry does not have a valid
code or if a code is repeated, the build stops: without the languages there is no
knowing which files are read or which URL each page carries. Any other field of
an entry is warned about and ignored.

With `idiomas`, `idioma` is redundant: if it is written and is not the first in
the list, a warning is given, and `sitio.idioma` is always that of the default.
A site in a single language says so with `idioma` (§2), and for the engine it is
a site with a single language in the list.

### 15.2 One file per language

The language of a page is the code that comes before the extension:
`contacto.eu.md` is in Basque. A file without a code (`contacto.md`) is in the
default language, so a site becomes bilingual without renaming anything: it is
enough to add the files of the other language. Writing the code of the default
(`contacto.es.md`) is the same; having both `contacto.md` and `contacto.es.md`,
or `contacto.md` and `contacto.twig`, stops the build, because they would be the
same page twice in the same language.

The translations of a page are the files in the same folder with the same name
without the code: `contacto.md` and `contacto.eu.md` are the same page. There is
no need to declare it anywhere, and an editor can show them as language tabs on
the same page.

A file with a code that the site does not declare (`contacto.fr.md` on a site
without French) is not read: it is skipped with a warning, because it may be a
translation prepared in advance. The dot in the name of a page, of a file in
`datos/` or of a `_datos.yml` is reserved for the language on all sites, also on
single-language ones: a dot that is not that of a code of two or three lowercase
letters (`guia.v2.md`, `2024.10.01-titulo.md`, `guia.antigua.es.md`) stops the
build with an error that names the file, because skipping it would make the
deployment delete the page from the published site (decision 135). A name with
the extension of a file that one wants to generate (`robots.txt.twig`,
`sitemap.xml.twig`, `llms.txt.md`) also stops it, and the error says how to do
it: a page `robots.twig` with `url: /robots.txt` (decision 143). The files that
are copied as they are (`jquery.min.js`) carry as many dots as they like.

The language comes from the file name, not from the front matter. `idioma` is a
reserved field: if it is written in a page, in a `_datos.yml` or in the common
fields of a page (§15.7), a warning is given and it is ignored.

### 15.3 URLs

The pages of the default language have the usual URL (§5). Those of the others
have the prefix of their language in front, and the engine always adds it, also
to the URL that is written in `url` and to the one that comes from a pattern:

    contenido/index.eu.md                                →  /eu/
    contenido/instalaciones.eu.md                        →  /eu/instalaciones/
    contenido/instalaciones.eu.md with url: /instalazioak/ →  /eu/instalazioak/
    contenido/404.eu.md with url: /404.html               →  /eu/404.html

So the pattern `url: "/blog/{{ titulo|slug }}/"` of a `_datos.yml` is valid for
all the languages, and in the URL of a translation only what is translated is
written. A page that is not of the default language cannot leave its prefix. If
its `url` already starts with it (`url: /eu/instalazioak/`), a warning is given:
it would come out as `/eu/eu/instalazioak/`.

If the root of a language (`/eu/`) is not the URL of any page, a warning is
given: the language selector would lead to an address that does not exist
(§15.8). Only on the sites that declare `idiomas`, even with just one: with
`idioma` no warning is given.

### 15.4 Partial translation

The normal case is not a duplicated site: it is a company that translates the
home page, about us and contact, and keeps the blog only in Spanish. With one
file per language, that comes out by itself: what exists, exists. If there are
`contacto.md` and `contacto.en.md`, the page is in two languages; if an article
only has `un-articulo.md`, it only exists in Spanish and nothing is generated in
English. No warning is given about missing translations.

Rules that follow from that:

- **No automatic fallback.** A page without a translation is not published in
  that language with the text of the other. Serving Spanish under an English URL
  is duplicate content and an `hreflang` that lies.
- **`hreflang` only between the translations that exist**, and each page also
  points to itself (§15.8).
- **The language selector, as written in §15.8, never links to a URL that does not
  exist.** The engine does not write selectors: it is a property of the template.
  If the current page is not translated, it leads to the home page of that
  language, and the template can tell the two cases apart to warn the visitor.

### 15.5 Collections

Collections are limited to the language of the page that queries them: an English
blog listing never brings out articles in Spanish. `todo` too. Another language
is requested with a second argument, which is a code or `todos`:

    {% for articulo in coleccion('blog') %}                  {# in the page's language #}
    {% for articulo in coleccion('blog', 'eu') %}            {# only those in Basque #}
    {% for articulo in coleccion('blog', idioma: 'todos') %} {# all of them #}

A code that the site does not declare gives a warning and an empty list. `orden`
and `donde` also see `idioma` (§6.2). A page with `agrupar` (§6.3) groups those
of the language of its file.

### 15.6 Data per language

Menus are not the one-to-one translation of the same tree: if the blog only
exists in Spanish, the English menu has one entry fewer. The same goes for the
footer and sometimes for whole sections. So data follow the same convention as
content:

    datos/menus.yml        common to all the languages
    datos/menus.es.yml     Spanish
    datos/menus.en.yml     English

Unlike with pages, a data file without a code is not the default's: it is common
to all. In a page, `datos.menus` is the common file with that of its language on
top, merged by their top-level keys, like a `_datos.yml` over that of its folder
(§3): the language's wins, and lists and maps are replaced whole. A
`cliente.en.yml` that only has `horario` translates the opening hours and leaves
the telephone numbers and the address of the common one. A `menus.en.yml` with
its `principal` list is another menu, with its own entries, not a translation
table. If one of the two is not a map, the language's replaces the common one
whole. A datum that only exists in one language (`textos.en.yml` without
`textos.yml`) is only in the pages of that language. The `dato` shortcode (§8.2)
reads the same as the page it is in.

Here there is a fallback to the common file, unlike with pages: a missing menu
leaves the site without navigation, whereas a missing page is simply not there.

The folder `_datos.yml` files accept the same: in each folder, `_datos.en.yml`
goes on top of `_datos.yml` for the English pages, before moving on to the
subfolder, where the `_datos.yml` wins again for being closer. It serves to change
by language the template or the URL pattern of a section.

### 15.7 What a page does not translate

Next to a page there can be a `.yml` with the same name and what does not change
from one language to another: the main image, the icon, the order, the
destinations of the links.

    contenido/servicios.yml       image, icon, order
    contenido/servicios.md        title and text in Spanish
    contenido/servicios.eu.md     title and text in Basque

Its fields go on top of the cascade and below the front matter of each language,
which wins if it repeats any; `etiquetas`, `css` and `js` are added together, as
in the whole cascade (§3). So the same image is not written once per language,
with nothing forcing them to match. It also applies on a single-language site.

That `.yml` is not copied to `salida/`: it is part of the page, not a published
file. A `.yml` without a page of its name in the same folder is copied like any
other file (§4). It is also where an editor keeps the fields of a page that are
not each translation's (§11.2).

### 15.8 Templates

All pages, also those that `coleccion()` gives, carry:

- `pagina.idioma`, the code of its language. On a single-language site it is
  that of `idioma`, so `<html lang="{{ pagina.idioma }}">` is valid for all of
  them.
- `pagina.traducciones`, its published versions, itself included, by code and in
  the order of `idiomas`: `pagina.traducciones.eu.url`. Each has the same shape
  as any other page. A draft or a translation with `publicar` in the future, or
  with its `publicarHasta` in the past, are not there. A page generated by
  `agrupar` or by `paginar`, except the first of the latter, only has itself as a
  translation (§6.3, §6.4).

`sitio.idiomas` is the list of `idiomas`, each with `codigo`, `nombre` and `url`,
the root of that language: `/` for the default and `/eu/` for the others. On a
single-language site it has a single entry.

With that, the template writes the `hreflang`s and the language selector; the
engine does not write them:

    {% for codigo, traduccion in pagina.traducciones %}
      <link rel="alternate" hreflang="{{ codigo }}" href="{{ sitio.url }}{{ traduccion.url }}">
    {% endfor %}

    {% for idioma in sitio.idiomas %}
      {% set traduccion = pagina.traducciones[idioma.codigo] %}
      <a href="{{ traduccion ? traduccion.url : idioma.url }}" hreflang="{{ idioma.codigo }}">{{ idioma.nombre }}</a>
    {% endfor %}

`activo('/eu/')` is only true on the Basque home page, just as `/` is only true
on the default's (§7.3).

### 15.9 Dates

`fecha()` (§7.3) writes the months and the days in the language of the page. The
engine provides Spanish, Basque, English and German, each with its default
format:

| Language | `fecha()`                | `fecha('l j F Y')`         |
|----------|--------------------------|----------------------------|
| `es`     | 18 de marzo de 2025      | martes 18 marzo 2025       |
| `eu`     | 2025eko martxoaren 18a   | asteartea 18 martxoa 2025  |
| `en`     | 18 March 2025            | Tuesday 18 March 2025      |
| `de`     | 18. März 2025            | Dienstag 18 März 2025      |

The default format for Basque cannot be written with letters: the suffix of the
year is `-ko` or `-eko` depending on how the number is read (`2026ko`, `2025eko`),
and the engine works it out. With the letters, the month comes out as it is named
on its own (`martxoa`); `fecha('F\\r\\e\\n j\\a')` gives `martxoaren 18a`.

For a language that the engine does not provide (`fr`), a warning is given once,
when reading `sitio.yml`, and the dates come out with the English names, which are
PHP's, and with the English default format, `j F Y` (`18 March 2025`). Only the
letters `l`, `D`, `F` and `M` are written in the language of the page; the others
come out as in PHP (`S`, `a` and `A`, in English).

### 15.10 Sitemap and feed

There is a single sitemap, with the pages of all the languages (§10.1) and
without the `404.html` of any of them. It carries no language alternatives: the
`hreflang`s go in the HTML of each page.

The feed (§10.2) comes from the same collection in each language, each one at the
root of its language and with its `xml:lang`: `/feed.xml` in the default and
`/eu/feed.xml` in Basque. The default's is always generated, as on a
single-language site; the others', only if they have some entry. Each one carries
the title of its language if `feed.titulo` gives one per language, and the same
in all of them if it is a single text (§10.2, decision 150). As in §10, a
`/eu/feed.xml` of the project wins over the engine's.

### 15.11 Why one file per language

The reason for choosing one file per language, and the other two forms that were
discarded, are in decision 4.

---
