"""Genera los archivos para una instalación nueva en InfinityFree."""
import argparse
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]


def esquema_demo():
    schema = (ROOT / "database/schema.sql").read_text(encoding="utf8")
    seed = (ROOT / "database/seed.sql").read_text(encoding="utf8")
    tables = schema[schema.index("CREATE TABLE organizacion"):schema.index("DELIMITER")]
    settings = schema[schema.index("SET SESSION sql_mode"):schema.index("CREATE DATABASE")]
    return settings + tables + seed.replace("USE preverix;", "")


def adaptar_php(path, data):
    data = data.replace(b"utf8mb4_0900_ai_ci", b"utf8mb4_unicode_ci")
    data = data.replace(
        b"FROM v_afirmacion_vigente a",
        b"FROM (SELECT * FROM afirmacion WHERE es_historico = 0) a",
    )
    if path == "index.php":
        return data.replace(b"dirname(__DIR__)", b"__DIR__.'/privado/app'", 1)
    if path.startswith("api/"):
        return data.replace(b"dirname(__DIR__, 2)", b"dirname(__DIR__).'/privado/app'", 1)
    return data


def empaquetar(destino):
    destino.mkdir(parents=True, exist_ok=False)
    (destino / "demo.sql").write_text(esquema_demo(), encoding="utf8")
    with ZipFile(destino / "sitio.zip", "x", ZIP_DEFLATED) as sitio:
        sitio.writestr(".htaccess", "DirectoryIndex index.php\nRewriteEngine On\nRewriteRule ^privado(?:/|$) - [F,L,NC]\n")
        sitio.writestr("privado/.htaccess", "Deny from all\n")
        for folder in ("controllers", "models", "services", "views", "public"):
            base = ROOT / "app" / folder
            for source in base.rglob("*"):
                if not source.is_file() or source.suffix not in {".php", ".css", ".js", ".png", ".jpg", ".svg", ".ico", ".woff2"}:
                    continue
                path = source.relative_to(base) if folder == "public" else Path("privado") / source.relative_to(ROOT)
                data = source.read_bytes()
                if source.suffix == ".php":
                    data = adaptar_php(path.as_posix(), data)
                sitio.writestr(path.as_posix(), data)
        for prompt in (ROOT / "prompts").glob("extractor_v*.md"):
            sitio.write(prompt, "privado/prompts/" + prompt.name)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("destino", type=Path, help="Carpeta nueva fuera de la raíz web")
    empaquetar(parser.parse_args().destino)
