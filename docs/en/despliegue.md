# Deployment

> This is a translation of [`despliegue.md`](../despliegue.md), which is in Spanish and is the one that prevails if the two differ. Names that belong to the format (folders, fields, commands, classes) are kept in Spanish, as in the code.

    ehundu desplegar [carpeta] [--simular] [--todo]

`desplegar` is “deploy”, `simular` “simulate” and `todo` “all”.

It builds the whole project, like `ehundu compilar`, and if there are no errors it publishes it to the destination in the `despliegue` section of `sitio.yml`: a folder, an FTP or SFTP server, or an S3 bucket or one from a compatible service. The fields of each destination and the secrets are in §2 of the format ([`formato.md`](../formato.md), in Spanish).

With `--simular` it says what it would upload and what it would delete, without touching the destination; it does connect, to find out what is there. A `carpeta` destination that does not exist yet is not created. With `--todo` it uploads everything even if it has not changed, which is what is needed if someone has touched the files on the server by hand or if the site has changed address.

## What is uploaded and what is deleted

Ehundu leaves one file at the destination, `.ehundu.json`, with what it has uploaded: the manifest version, the site's `url` and the path, the MD5 and the size of each file, and nothing else. It is a JSON like this (`ficheros` is “files” and `tamano` is “size”):

    {
      "ehundu": 1,
      "url": "https://ejemplo.com",
      "ficheros": {
        "css/estilo.css": { "md5": "…", "tamano": 1234 },
        "index.html": { "md5": "…", "tamano": 5678 }
      }
    }

`ehundu` is the manifest version (an Ehundu 1.x reads the manifest of any earlier version, and does not read one that says anything else), `url` may be missing (a deployment made with 0.1) and paths have no leading slash, no `..`, and are sorted. When deploying, Ehundu reads it, compares it with what it has just built and uploads only what is new or has changed. The manifest lives at the destination itself so that any machine that deploys the site sees the same thing, and so that the engine does not have to write anything in the project outside `salida/`. It can be read from the web, like any file of the site: it says which files there are, including those that no page links to.

Only what Ehundu uploaded and is no longer generated is deleted. Whatever is at the destination and is not in the manifest is never touched: the file used to verify a domain, a certificate's `.well-known`, a PHP form. The flip side is that, the first time you deploy onto a site that already existed, whatever the previous site left stays there until someone removes it. Folders left with nothing from Ehundu in them are removed if possible; if they hold anything else, they stay.

If the destination has no manifest, everything is uploaded and nothing is deleted. If it has one but it is damaged, the deployment stops: without it there is no way to know what can be deleted. `--todo` rebuilds it.

## A destination that belongs to another site

The manifest's `url` says which site the destination belongs to. If it is not the one in `sitio.yml`, the deployment stops before touching anything, also when simulating. The usual cause is a wrong `ruta`, for example in a `sitio.yml` copied from another site that shares the server, and deploying there would delete everything the other site uploaded.

If it is the same site at another address (another domain, with or without `www`, from `http` to `https`), `--todo` confirms it: everything is uploaded, whatever Ehundu uploaded and is no longer generated is deleted, as always, and the manifest moves to the new address. A warning records it. The comparison is exact, except for the trailing slash: any change in `url` has to be confirmed.

A manifest without `url`, from a deployment made with Ehundu 0.1, is accepted and gains one on the next deployment.

## In what order

First the files are uploaded (CSS, images, documents), then the pages, and last the sitemap and the feed (also each language's, `eu/feed.xml`), so that a new page does not link to something that is not there yet. Deletions go at the end. FTP and SFTP do not allow changing everything at once, so for a few seconds the new and the old coexist; this order makes what is seen in that time work.

The manifest is saved every 50 files or every 15 seconds, and at the end. If a deployment is cut short, the next one carries on where it left off: what was already uploaded is on record. If a particular file fails, what was done up to that point is saved before stopping.

## Uploading in batches

From a web process with a time limit, `Desplegador::desplegar()` accepts a budget of `$segundos` (seconds): when it runs out, it saves the manifest and stops, always after at least one file, and the `InformeDeDespliegue` says that it is not complete (`$completo`) and how many files remain (`$pendientes`). The next call traces the plan again, sees in the manifest what is already uploaded and carries on with the rest. With `$todo` it is not split up, because it uploads everything without looking at the manifest. That is why, with `$todo`, the budget is ignored and everything is uploaded in a single call.

Together with a build that has already finished and was spread across calls (`CompiladorIncrementalEnProceso::avanzar`), its `Informe` is passed as `$compilado` and the deployment does not build again on every call.

## Each destination

**Folder** (`carpeta`). A path on this machine: the root of a local web server, a synced folder, a network drive. If it is relative, it is counted from the project, and it cannot be inside it. If it does not exist, it is created when the first file is uploaded, not before.

**FTP.** With PHP's `ftp` extension, which comes with PHP but may be disabled (on Windows it is enabled in `php.ini` with `extension=ftp`). It uses a single connection and passive mode. If something fails, it retries, up to twice, and records it in a warning: if the connection has dropped, it reconnects; if it is still open, the server has answered no, and that may be temporary (vsftpd answers “Failure reading network stream” when an upload reaches it damaged, and leaves the file half-written), so it retries once. Some FTPS servers, moreover, always cut off the upload of certain exact file sizes, whatever their content, and retrying does not help there. That is why, as a last resort, a file that has not uploaded whole is uploaded in two parts: the first one normally and the rest appended at the end (APPE), splitting at another point if even that fails, and checking with SIZE that in the end it measures what it should (if the server does not answer SIZE, both of its answers are accepted). A warning records it. Files of 7,000 bytes or less are not split. The second part comes from a temporary system file, outside the project, which is deleted when done, because the extension can only send APPE from a file. If it does not upload in two parts either, it is an error. A file that is left half-written does not enter the manifest, so the next deployment uploads it again. By default the connection is encrypted (explicit FTPS); `cifrado: no` turns that off (`cifrado` is “encryption”), but then the password travels in the clear. Encryption also needs the `openssl` extension, which almost all PHP installations include. The extension encrypts but does not check the server's certificate: it protects against whoever is listening, not against whoever impersonates the server. That is what SFTP is for.

**SFTP.** With phpseclib, which is pure PHP. You sign in with a password (`clave`) or with a private key (`clavePrivada`, and `frase` if it has one). Before sending anything, it checks that the server is who it says it is, using the fingerprint of its key: `huella` in `sitio.yml`, as `ssh-keygen -l` writes it. If it is missing, the first deployment stops and says what it is, so that you can check it with whoever administers the server and write it down; if it does not match, it stops.

**S3.** Any compatible service: AWS, Scaleway, Cloudflare R2, Backblaze, Hetzner. Requests are signed in the engine itself, without Amazon's SDK, and go over HTTPS with what PHP ships with (the `openssl` extension). The bucket goes in the server name (`cubo.s3.fr-par.scw.cloud`, where `cubo` is the bucket), unless its name contains dots or capital letters, or the server has a port, is `localhost` or is an IP address: then it goes in the path. `servidor` may carry `http://` or a port, for a local service; without a scheme, it is HTTPS. Each file is uploaded with its MIME type and its MD5, so that the service checks that it arrived whole. Whether the bucket serves a website is configured in the service; the engine does not touch that.

## What it does not do

Nothing after deploying: it neither notifies other services nor empties a CDN's cache. There are no environment variables for the secrets: they go in `.secretos.yml` (“secrets”) or are supplied by the program that embeds the engine. And there is no locking: if two machines deploy the same site at the same time, the manifest may end up wrong; `--todo` fixes it.

## For whoever embeds the engine

`Desplegador::desplegar()` receives the secrets directly, without a file, and reports each file uploaded or deleted as it goes. Deciding what to do (`PlanDeDespliegue`) is separate from doing it (`Desplegador::ejecutar()`), so a plan can be carried out in parts, over several requests (see “Uploading in batches”).
