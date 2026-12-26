# Identidade visual — TROPICAL ROLEPLAY

Tema **claro, areia e oceano**, com a paleta tirada da logo. Visual limpo e profissional: fundo cor de
areia, cartões brancos, azul-oceano nas ações e azul-petróleo nos textos. Loja e painel seguem a mesma
identidade.

## Tecnologias

| Parte | Como é feito |
|---|---|
| Loja | Blade + **Livewire 4** + **Tailwind CSS 4** (`resources/css/app.css`, `resources/js/app.js`) |
| Painel | Blade + CSS próprio com as mesmas cores (`resources/css/admin.css`, `resources/js/admin.js`) |
| Fonte | Plus Jakarta Sans (pacote `@fontsource-variable/plus-jakarta-sans`, sem serviços externos) |
| Ícones | Lucide (`resources/icons`), via `<x-icon name="..." />` |

### Componentes Livewire (`app/Livewire`)

| Componente | O que faz |
|---|---|
| `CartCounter` | Botão do carrinho no topo; a quantidade atualiza sozinha |
| `AddToCart` | Quantidade, "Comprar agora" e "Adicionar ao carrinho" na página do produto |
| `CartPage` | Alterar quantidade e remover itens do carrinho |
| `ProductCatalog` | Busca, categoria, ordenação e paginação em `/produtos` (filtros ficam na URL) |
| `OrderPayment` | Botão "Pagar agora" (InfinitePay) e confirmação automática na página do pedido |

Todos funcionam com a política de segurança da loja (CSP): o Livewire está no modo `csp_safe`
(`config/livewire.php`) e os scripts usam o *nonce* da página. Sem JavaScript, os formulários continuam
funcionando pelas rotas normais.

## Paleta

| Nome no Tailwind | Uso | Cor |
|---|---|---|
| `sand-50` / `sand-200` | Fundo / bordas | `#FDFBF7` / `#EFE5D5` |
| `ocean-600` | Botões, links, destaques | `#1383B9` |
| `ocean-50` | Fundos de ícones e selos | `#EEF7FC` |
| `ink-900` / `ink-600` | Textos | `#18323A` / `#4A6A71` |
| `ink-950` | Rodapé | `#0F2328` |
| `palm-600` | "À vista no Pix", confirmações | `#23875A` |
| `bark-600` | Avisos | `#665147` |

As cores ficam no bloco `@theme` de `resources/css/app.css` (loja) e em `resources/css/base/tokens.css` (painel).

## Imagens

| Arquivo | Uso |
|---|---|
| `public/images/brand/logo-tropical.png` / `.webp` | Logo (sobre um quadrado escuro no topo, para as letras brancas aparecerem) |
| `public/images/banners/hero-praia-*.webp/.jpg` | Banner padrão e arte dos produtos sem foto (ilustração original) |

O banner da página inicial continua editável em **Painel → Banners**. Produtos sem imagem mostram a
ilustração de praia com o ícone da categoria. Para fotos de produto, use imagens **quadradas**
(ex.: 1408×1408): elas aparecem inteiras no card e na página do produto.
