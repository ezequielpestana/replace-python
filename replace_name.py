"""
replace_name.py
---------------
Substitui um nome de jogador em todos os arquivos .txt de uma pasta.
Também renomeia a pasta se o nome aparecer nela.

Uso via terminal:
    python replace_name.py <pasta> <nome_antigo> <nome_novo>

Exemplo:
    python replace_name.py AlfredoNeto99 AlfredoNeto99 JosedaSilva44

Uso via API (FastAPI) -- chamar com `python replace_name.py --serve`:
    POST http://localhost:8000/replace
    Body JSON: { "folder": "AlfredoNeto99", "old_name": "AlfredoNeto99", "new_name": "JosedaSilva44" }
"""

import sys
import os
import argparse


# ── Lógica principal ────────────────────────────────────────────────────────

def replace_in_files(folder: str, old_name: str, new_name: str) -> dict:
    """
    Percorre todos os arquivos .txt dentro de `folder` e substitui
    `old_name` por `new_name` no conteúdo de cada arquivo.
    Retorna um resumo com arquivos alterados e erros.
    """
    if not os.path.isdir(folder):
        raise ValueError(f"Pasta não encontrada: {folder}")

    altered = []
    errors = []

    for root, _dirs, files in os.walk(folder):
        for filename in files:
            if not filename.endswith(".txt"):
                continue

            filepath = os.path.join(root, filename)
            try:
                with open(filepath, "r", encoding="utf-8") as f:
                    content = f.read()

                if old_name in content:
                    new_content = content.replace(old_name, new_name)
                    with open(filepath, "w", encoding="utf-8") as f:
                        f.write(new_content)
                    altered.append(filepath)

            except Exception as e:
                errors.append({"file": filepath, "error": str(e)})

    # Renomeia a pasta se o nome antigo aparecer nela
    folder_renamed = None
    folder_basename = os.path.basename(os.path.normpath(folder))
    if old_name in folder_basename:
        new_folder_basename = folder_basename.replace(old_name, new_name)
        new_folder_path = os.path.join(os.path.dirname(os.path.abspath(folder)), new_folder_basename)
        if os.path.exists(new_folder_path):
            errors.append({
                "file": folder,
                "error": f"Pasta destino já existe, renomeação ignorada: '{new_folder_path}'"
            })
        else:
            os.rename(os.path.abspath(folder), new_folder_path)
            folder_renamed = {"old": folder, "new": new_folder_path}

    return {
        "files_altered": len(altered),
        "altered": altered,
        "folder_renamed": folder_renamed,
        "errors": errors,
    }


# ── CLI ─────────────────────────────────────────────────────────────────────

def cli():
    parser = argparse.ArgumentParser(description="Substitui nome de jogador em arquivos de hand history.")
    parser.add_argument("folder",   help="Caminho da pasta a processar")
    parser.add_argument("old_name", help="Nome a ser substituído")
    parser.add_argument("new_name", help="Novo nome")
    parser.add_argument("--serve",  action="store_true", help="Inicia servidor FastAPI na porta 8000")
    args = parser.parse_args()

    if args.serve:
        start_api()
        return

    result = replace_in_files(args.folder, args.old_name, args.new_name)

    print(f"\n✔  Arquivos alterados : {result['files_altered']}")
    for f in result["altered"]:
        print(f"   • {f}")

    if result["folder_renamed"]:
        print(f"\n✔  Pasta renomeada    : {result['folder_renamed']['old']}  →  {result['folder_renamed']['new']}")

    if result["errors"]:
        print(f"\n✘  Erros ({len(result['errors'])}):")
        for e in result["errors"]:
            print(f"   • {e['file']}: {e['error']}")


# ── API (FastAPI) ────────────────────────────────────────────────────────────

def start_api():
    try:
        from fastapi import FastAPI, HTTPException
        from pydantic import BaseModel
        import uvicorn
    except ImportError:
        print("Instale as dependências: pip install fastapi uvicorn")
        sys.exit(1)

    app = FastAPI(title="Replace Name API")

    class ReplaceRequest(BaseModel):
        folder: str
        old_name: str
        new_name: str

    @app.post("/replace")
    def replace_endpoint(req: ReplaceRequest):
        """
        Substitui old_name por new_name em todos os .txt dentro de folder.
        Pode ser chamado pelo PHP via curl/file_get_contents.
        """
        try:
            result = replace_in_files(req.folder, req.old_name, req.new_name)
            return result
        except ValueError as e:
            raise HTTPException(status_code=400, detail=str(e))
        except Exception as e:
            raise HTTPException(status_code=500, detail=str(e))

    @app.get("/health")
    def health():
        return {"status": "ok"}

    uvicorn.run(app, host="0.0.0.0", port=8000)


# ── Entry point ──────────────────────────────────────────────────────────────

if __name__ == "__main__":
    # Se chamado sem argumentos, mostra ajuda
    if len(sys.argv) == 1:
        sys.argv.append("--help")
    cli()
