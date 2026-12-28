# API pública v1 — somente leitura

Base: `/api/v1` · Formato: JSON · Limite: **60 requisições/minuto por IP** (HTTP 429 ao exceder).
Nenhum dado sensível (webhooks, administradores, logs) é exposto. Todos os preços são **demonstrativos** (`"demo": true`).

| Método | Rota | Descrição |
|---|---|---|
| GET | `/api/v1/categories` | Categorias principais ativas, com `children` (subcategorias) e contagem total de produtos |
| GET | `/api/v1/products` | Produtos. Filtros: `categoria` (uma principal inclui as subcategorias), `busca`, `ordem` (`relevancia`, `menor-preco`, `maior-preco`, `nome`), `pagina` (24 por página) |
| GET | `/api/v1/products/{slug}` | Detalhes de um produto (404 em JSON se não existir) |
| GET | `/api/v1/vip/plans` | Planos VIP ativos e desconto trimestral |

Exemplo:

```bash
curl "http://localhost:8000/api/v1/products?categoria=helicopteros&ordem=menor-preco"
```

```json
{
  "data": [
    {
      "slug": "kestrel-turismo",
      "name": "Kestrel Turismo",
      "category": { "slug": "helicopteros", "name": "Helicópteros", "parent": null },
      "price": { "points": 150, "cents": 15000, "formatted": "150 TPP", "currency": "TPP", "demo": true, "compare_cents": null, "discount_percent": null },
      "url": "http://localhost:8000/produtos/kestrel-turismo"
    }
  ],
  "meta": { "demo": true, "total": 2, "page": 1, "per_page": 24, "last_page": 1 }
}
```

Preços em Tropical Points: `points` é o valor exibido na loja (`150`, ou `69.9` quando tem centavos) e
`cents` é o mesmo valor × 100 (`6990`), sempre inteiro.
