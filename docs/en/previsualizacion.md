# Preview

> This is a translation of [`previsualizacion.md`](../previsualizacion.md), which is in Spanish and is the one that prevails if the two differ. Names that belong to the format (folders, fields, commands, classes) are kept in Spanish, as in the code.

    ehundu servir [carpeta] [--puerto=8000] [--borradores] [--completo]

`servir` is “serve”; `carpeta`, `puerto`, `borradores` and `completo` are folder, port, drafts and full.

It serves the project at `http://127.0.0.1:8000/` and rebuilds it every time something changes. The browser reloads by itself. It is the day-to-day way to work on templates.

## How it behaves

- **It does not write to `salida/`** (the output folder). The site is built in memory and served from there, so a half-finished working session never leaves something in `salida/` that is later deployed. To publish, use `ehundu compilar` (“compile”).
- **It watches the project.** Every half second it checks whether any file has changed, except `salida/` and anything that starts with a dot. It compares size, date and, for files under one megabyte, content, so it also notices two consecutive changes of the same size.
- **It rebuilds only what changes.** When something changes, it builds again only the pages it affects, with the same result as a full build; the terminal says how many it has rebuilt. If `sitio.yml` or `datos/` change, it rebuilds everything. With `--completo` it rebuilds everything on every change. The details are in [`compilacion.md`](compilacion.md).
- **It reloads the browser.** Into every HTML page it serves it adds a script that asks `/__ehundu/estado` every second whether there is a new build and, if there is, reloads. The script is only in what the preview serves, never in `salida/`.
- **It shows errors in the browser.** If the build fails, any page shows the error with its file and line, and reloads by itself when it is fixed. The files in `publico/` keep being served. Warnings go to the terminal.
- **With `--borradores`** it also shows drafts and pages with `publicar` in the future, or with `publicarEnSuFecha` and their `fecha` in the future. Without the option, it shows the same as what would be published.
- **It serves like an ordinary host.** `/blog` redirects to `/blog/`, an address that does not exist returns the site's `404.html` with status 404, and each file carries its type.

## Why it works this way

The server is written in PHP, with the network functions PHP ships with: it needs no extensions, no PHP built-in server and no other processes, and it works the same on Windows, macOS and Linux. It only listens on `127.0.0.1`, so that nobody on the network sees a half-finished site, and it only answers `GET` and `HEAD`.

Before listening it checks whether the port is already taken: on Windows, PHP lets two processes listen on the same port, and the second one would end up with some of the requests without anyone noticing.

The reload polls at intervals instead of keeping a connection open, because the server handles requests one at a time and a connection that never closes would block it.
