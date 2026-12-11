# 📡 Radar de Vagas

Monitora páginas de vagas e avisa quando surge uma vaga **nova**.

Criei este projeto enquanto procurava meu primeiro estágio: em vez de abrir
os mesmos sites todo dia, o Radar visita as páginas sozinho, guarda o que
já viu e me mostra só o que é novidade.

> 🚧 **Em desenvolvimento.** Veja o [roteiro](#roteiro) abaixo.

## Como funciona

```
 Fontes (sites)          Coletor               Repositório            Saída
┌──────────────┐   ┌─────────────────┐   ┌──────────────────┐   ┌──────────────┐
│ FakeJobs     │──▶│ baixa o HTML     │──▶│ compara com o que │──▶│ vagas novas  │
│ (outras...)  │   │ (Guzzle)         │   │ já está no banco  │   │ no terminal  │
└──────────────┘   │ extrai as vagas  │   │ salva só as novas │   │ (Telegram em │
                   │ (DomCrawler)     │   │ (PDO + SQLite)    │   │  breve)      │
                   └─────────────────┘   └──────────────────┘   └──────────────┘
```

| Arquivo | Responsabilidade |
|---|---|
| `src/Vaga.php` | Representa uma vaga e gera um identificador único para ela |
| `src/Fontes/Fonte.php` | Contrato (interface) que todo site monitorado segue |
| `src/Fontes/FakeJobs.php` | Fonte de treino: extrai as vagas usando seletores CSS |
| `src/Coletor.php` | Baixa as páginas e junta as vagas de todas as fontes |
| `src/Repositorio.php` | Salva no banco, descobre as vagas novas e faz as buscas do painel |
| `src/Radar.php` | Executa uma rodada completa (coletar → salvar → registrar) |
| `bin/coletar.php` | Roda o Radar pelo terminal |
| `public/index.php` | Painel web: lista, busca, filtros e paginação |
| `public/coletar.php` | Botão "Coletar agora" do painel |
| `bootstrap.php` | Prepara configuração, banco e serviços (usado pelo terminal e pelo painel) |
| `config.php` | Banco de dados, fontes monitoradas e pausa entre sites |

## Decisões técnicas

- **Uma classe por site (interface `Fonte`)**: cada site tem um HTML diferente.
  Para monitorar um site novo, basta criar uma classe; o resto não muda.
- **Identificador único por vaga** (`sha1` da fonte + link): é assim que o
  Radar sabe se já viu uma vaga, mesmo entre execuções diferentes.
- **Conjunto em memória para comparar**: os identificadores já salvos viram as
  chaves de um array, e a checagem com `isset` é instantânea, sem uma consulta
  ao banco para cada vaga.
- **Prepared statements**: protegem contra SQL Injection, já que o texto vem de
  sites de terceiros.
- **Transação**: as vagas de uma rodada são salvas todas juntas ou nenhuma.
- **Falha isolada**: se um site sair do ar, os outros continuam sendo coletados
  e o erro é registrado.
- **PDO**: hoje usa SQLite (um arquivo, sem instalar nada); trocar para MySQL é
  só mudar a conexão em `config.php`.
- **Uma classe `Radar` para as duas portas de entrada**: o terminal e o painel
  executam a coleta pelo mesmo código, sem duplicação.

### Segurança no painel

- **Escape de HTML (anti-XSS)**: todo texto vindo dos sites passa por
  `htmlspecialchars` antes de aparecer na tela. Um título com `<script>` é
  exibido como texto, nunca executado (testado).
- **Token CSRF**: o botão "Coletar agora" só funciona a partir do próprio painel.
- **POST → Redirect → GET**: depois da coleta, o painel redireciona; apertar F5
  não dispara outra coleta.
- **Intervalo mínimo de 5 minutos** entre coletas manuais, para não
  sobrecarregar os sites monitorados.

## Scraping responsável

- Confiro o `robots.txt` e os termos de uso antes de adicionar um site
- O Radar se identifica com um **User-Agent** próprio
- **Pausa** entre um site e outro, e coleta pouco frequente (1x por dia basta)
- Coleta apenas informações **públicas** das vagas, nenhum dado pessoal

## Como rodar

Requisitos: PHP 8.2+ com as extensões `curl`, `dom`, `mbstring` e `pdo_sqlite`, e o Composer.

```bash
composer install
php bin/coletar.php
```

Rode duas vezes: na segunda, nenhuma vaga é "nova", porque o Radar lembra do que já viu.

### Painel web

```bash
php -S localhost:8000 -t public
```

Abra `http://localhost:8000` no navegador. O painel tem busca por cargo,
empresa ou cidade, filtro por site e por vagas novas (últimas 24h), paginação,
tema claro/escuro automático e layout para celular.

## Roteiro

- [x] Scraper da fonte de treino ([Fake Jobs](https://realpython.github.io/fake-jobs/), site feito para praticar scraping)
- [x] Banco de dados e detecção de vagas novas
- [ ] Fontes reais: páginas de carreira de empresas de BH
- [ ] Filtro por palavras-chave (estágio, PHP, back-end...)
- [ ] Aviso no Telegram quando surgir vaga nova
- [ ] Execução automática diária (cron)
- [x] Painel web com as vagas e filtros
- [ ] Suporte a MySQL

## Tecnologias

PHP 8 · Composer · Guzzle · Symfony DomCrawler · PDO · SQLite

---

Desenvolvido por **Guilherme Vieira**, com apoio de IA (Claude) para planejar,
revisar e explicar o código.
