# replace_name — Substituidor de Nome em Hand Histories

Ferramenta para substituir o nome de um jogador em todos os arquivos `.txt` de uma pasta de hand history do PokerStars.

---

## Estrutura dos arquivos

```
Alterar-Arquivos/
├── replace_name.py     ← Worker Python (lógica principal)
├── replace_name.php    ← Interface web PHP (opcional)
├── README.md           ← Esta documentação
├── AlfredoNeto99/      ← Exemplo de pasta de um jogador
└── Eze008711/          ← Exemplo de pasta de outro jogador
```

---

## Pré-requisitos

- Python 3.8 ou superior instalado
- Para o modo API (opcional): `pip install fastapi uvicorn`
- Para o modo web PHP (opcional): PHP 8+ com extensão `curl` ativada

Verificar se o Python está instalado:
```bash
python --version
```

---

## Uso via Terminal (recomendado)

### Sintaxe
python replace_name.py Eze008711 Eze008711 AlfredoNeto99
```bash
python replace_name.py <pasta> <nome_antigo> <novo_nome>
```

### Exemplos

**Substituir `AlfredoNeto99` por `JosedaSilva44`:**
```bash
python replace_name.py AlfredoNeto99 AlfredoNeto99 JosedaSilva44
```

**Substituir `Eze008711` por `AlfredoNeto99`:**
```bash
python replace_name.py Eze008711 Eze008711 AlfredoNeto99
```

**Usar caminho absoluto:**
```bash
python replace_name.py "C:\Users\ezequiel\Desktop\Aplicações\Alterar-Arquivos\Eze008711" Eze008711 AlfredoNeto99
```

**Desfazer (undo) — rodar o inverso:**
```bash
python replace_name.py Eze008711 AlfredoNeto99 Eze008711
```

### Saída esperada

```
✔  Arquivos alterados : 528
   • Eze008711\HH20250705 T3905053389 No Limit Hold_em $2.94 + $0.36.txt
   • Eze008711\HH20250705 T3905053408 No Limit Hold_em $1.96 + $0.24.txt
   ...

✔  Pasta renomeada    : Eze008711  →  AlfredoNeto99
```

> **Nota:** a pasta só é renomeada se não existir outra pasta com o novo nome no mesmo diretório.

---

## Uso via Web (PHP + Python)

### Modo `exec` — PHP na mesma máquina que o Python

1. Abra `replace_name.php` no seu servidor PHP (ex: XAMPP, Laragon, etc.)
2. Certifique-se que `MODE` está como `'exec'` no início do arquivo
3. Preencha os campos e clique em **Substituir**

O PHP chama o Python internamente via `exec()`.

### Modo `api` — Python como serviço separado

1. Inicie o servidor Python:
   ```bash
   pip install fastapi uvicorn
   python replace_name.py . placeholder placeholder --serve
   ```

2. No `replace_name.php`, mude:
   ```php
   define('MODE', 'api');
   ```

3. Chame via HTTP diretamente (curl, Postman, etc.):
   ```bash
   curl -X POST http://localhost:8000/replace \
     -H "Content-Type: application/json" \
     -d '{"folder": "Eze008711", "old_name": "Eze008711", "new_name": "AlfredoNeto99"}'
   ```

   Resposta:
   ```json
   {
     "files_altered": 528,
     "altered": ["Eze008711\\HH20250705...txt", "..."],
     "folder_renamed": null,
     "errors": []
   }
   ```

---

## Como funciona

1. O script percorre **recursivamente** todos os arquivos `.txt` dentro da pasta informada
2. Para cada arquivo: lê o conteúdo como UTF-8, faz o `replace` e salva de volta
3. Só modifica arquivos que **contêm** o nome antigo (evita reescritas desnecessárias)
4. Ao final, renomeia a pasta se o nome antigo aparecer no nome dela (e se a pasta destino não existir)

---

## Resultados do teste realizado

| Operação | Pasta | Nome antigo | Nome novo | Arquivos alterados |
|---|---|---|---|---|
| Replace | `Eze008711` | `Eze008711` | `AlfredoNeto99` | **528** |
| Undo    | `Eze008711` | `AlfredoNeto99` | `Eze008711` | **528** |

Verificação pós-undo:
- Ocorrências de `AlfredoNeto99` nos arquivos: **0**
- Ocorrências de `Eze008711` restauradas: **528**

---

## Adicionando uma nova pasta de jogador

Basta colocar a pasta com os arquivos `.txt` dentro de `Alterar-Arquivos/` e rodar:

```bash
cd "C:\Users\ezequiel\Desktop\Aplicações\Alterar-Arquivos"
python replace_name.py <NomeDaNovaPasta> <NomeAtualDoJogador> <NovoNome>
```

Não é necessária nenhuma configuração prévia.
