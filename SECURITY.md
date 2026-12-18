# Política de Segurança

## Versões Suportadas

| Versão | Suporte de Segurança |
| :--- | :---: |
| `main` / último release | ✅ Suportado |
| Versões anteriores | ❌ Atualize para a versão mais recente |

## Reportando uma Vulnerabilidade

**Não abra issues públicas** para reportar falhas de segurança (ex.: exposição de CPF/dados pessoais LGPD, *CSV Formula Injection*, bypass de autenticação REST, XSS/SQLi).

Use o recurso **Private Vulnerability Reporting** na aba **Security → Advisories** deste repositório no GitHub.

- **Prazo inicial de resposta:** até 72 horas úteis.
- **Informações úteis no reporte:** versão do plugin/PHP/WordPress, passos para reprodução e impacto estimado.

## Boas Práticas Recomendadas em Produção

- Mantenha WordPress, PHP (8.1+), ACF/SCF e os plugins PNTP sempre atualizados.
- Utilize exclusivamente HTTPS e autenticação via header `X-PNTP-Importer-Key` (rotacionando a chave periodicamente).
- Nunca commite chaves de API, senhas de aplicação ou arquivos `.env` em repositórios.
