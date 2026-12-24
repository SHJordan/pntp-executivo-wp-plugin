# PNTP Executivo (Dimensões 16, 18 e 19 — Poder Executivo)

[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D%208.1-blue.svg)](https://www.php.net/)
[![WordPress Version](https://img.shields.io/badge/WordPress-%3E%3D%206.4-21759B.svg)](https://wordpress.org/)
[![License](https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg)](LICENSE)
[![PNTP Executivo](https://img.shields.io/badge/PNTP%202026-Dim.%2016%2C%2018%20e%2019-0c326f.svg)](https://transparencia.atricon.org.br/)

Plugin WordPress dedicado ao atendimento integral das **Dimensões exclusivas do Poder Executivo (Prefeituras)** da **Cartilha PNTP 2026 (ATRICON)**: **Renúncia de Receita (Dim. 16)**, **Saúde (Dim. 18)** e **Educação e Assistência Social (Dim. 19)** — 14 critérios completos baseados em Prefeituras Selo Diamante.

---

## Ecossistema PNTP 2026

| Repositório | Papel |
| :--- | :--- |
| **[pntp-wp-plugin](https://github.com/SHJordan/pntp-wp-plugin)** | Núcleo comum de Transparência (Dimensões 1–15 e 17) e Design System compartilhado |
| **[pntp-executivo-wp-plugin](https://github.com/SHJordan/pntp-executivo-wp-plugin)** *(este repo)* | Dimensões 16, 18 e 19 — Poder Executivo (Prefeituras) |
| **[pntp-legislativo-wp-plugin](https://github.com/SHJordan/pntp-legislativo-wp-plugin)** | Dimensão 20 — Poder Legislativo (Câmaras Municipais) |
| **[pntp-consorcios-wp-plugin](https://github.com/SHJordan/pntp-consorcios-wp-plugin)** | Dimensão 25 e Critério 11.11 — Consórcios Públicos |
| **[pntp-importer-wp-plugin](https://github.com/SHJordan/pntp-importer-wp-plugin)** | Importador idempotente (28 CPTs), Mapa da Transparência, Conformidade PNTP, Dados Abertos e Ponte SIGA/TCM-BA |
| **[procede-pntp-extractor](https://github.com/SHJordan/procede-pntp-extractor)** | Extrator CLI em Python (Procede API, Fator Sistemas e SIGA/TCM-BA) |

---

## Cobertura das 3 Dimensões do Poder Executivo (14 critérios)

| Dimensão | CPT / Rota (`/transparencia/...`) | Submódulos (`?visao=`) |
| :---: | :--- | :--- |
| **Dim. 16** | `pntpe_renuncia` — `/transparencia/renuncia-de-receita/` | `desoneracoes` (**16.1**), `valores` (**16.2**), `beneficiarios` (**16.3**), `cultura-esporte` (**16.4**) |
| **Dim. 18** | `pntpe_saude` — `/transparencia/saude/` | `planos` (**18.1**), `servicos` (**18.2**), `regulacao` (**18.3**), `medicamentos` (**18.4**), `estoques` (**18.5**), `conselho` (**18.6**) |
| **Dim. 19** | `pntpe_educacao` — `/transparencia/educacao-assistencia-social/` | `plano-educacao` (**19.1**), `creches` (**19.2**), `conselho-fundeb` (**19.3**), `conselho-assistencia` (**19.4**) |

---

## Destaques Técnicos

- **UX Smooth PJAX:** Troca de abas (`?visao=`), filtros (`?busca=`, `?exercicio=`) e paginação (`?pagina=`) sem recarregar a página, com barra de progresso, *debounce* (300 ms) e 100% SSR.
- **Design System Compartilhado:** Herda `--pntp-primary`, `--pntp-border` e `--pntp-radius` do `pntp-wp-plugin`, com KPIs dinâmicos e Alto Contraste.
- **Dados Abertos & Segurança:** Exportação CSV (com proteção contra *CSV Formula Injection*) e JSON respeitando filtros ativos + mascaramento LGPD de CPF (`***.123.456-**`).
- **Prefixo `/transparencia/` & 301 Legado:** Herda `wk_pntp_url_prefix` e redireciona rotas legadas sem prefixo via HTTP 301.

---

## Shortcodes Disponíveis

- `[pntp_renuncia_receita]`
- `[pntp_saude]`
- `[pntp_educacao_assistencia]`

---

## Licença

Distribuído sob a licença [GPL-2.0-or-later](LICENSE).
