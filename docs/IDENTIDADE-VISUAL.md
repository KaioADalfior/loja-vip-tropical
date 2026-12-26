# Identidade visual — TROPICAL ROLEPLAY

A loja pública usa o tema **"pôr do sol em Los Santos"**: céu violeta, sol laranja/rosa, mar
turquesa e folhas de palmeira, com títulos condensados e letreiros pincelados (estilo GTA V).
O **painel administrativo continua com o visual original** e só recebeu a logo nova.

## Onde fica cada coisa

| Arquivo | O que é |
|---|---|
| `resources/css/store/theme.css` | Cores e fontes da loja (redefine os tokens só na loja) |
| `resources/css/store/tropical.css` | Visual tropical: cabeçalho, banner, categorias, cards, VIP, rodapé |
| `resources/css/base/tokens.css` | Cores originais (usadas pelo painel) — **não altere** para mudar a loja |
| `resources/images/tropical/fronds.svg` | Folhas de palmeira (decoração) |
| `public/images/brand/logo-tropical.png` / `.webp` | Logo oficial |
| `public/images/brand/favicon-48.png`, `apple-touch-icon.png`, `icon-512.png` | Ícones do site |
| `public/images/banners/hero-tropical-*.webp/.jpg` | Banner padrão (arte original, sem imagens do jogo) |

## Paleta

| Uso | Cor |
|---|---|
| Fundo | `#0D0A16` |
| Destaque (botões, links ativos) | degradê `#FFB347 → #FF6A2B → #FF3D7F` |
| Turquesa (selos, links) | `#2EE6D0` |
| Verde palmeira (preços, confirmações) | `#3DDC84` |
| Texto | `#FBF7FF` / `#BCB1CF` |

Fontes: **Anton** (títulos), **Poppins** (textos) e **Permanent Marker** (letreiros pincelados).
Todas são auto-hospedadas (pacotes `@fontsource`).

## Logo

A logo enviada tem 200×200 px. Ela fica nítida no cabeçalho e no rodapé, mas para telas de alta
resolução e para o ícone de compartilhamento (`icon-512.png`) o ideal é uma versão maior
(PNG transparente com 1000 px ou mais). Para trocar, substitua `public/images/brand/logo-tropical.png`
e `.webp`, ou envie pelo painel em **Configurações → Logo**.

## Banner

O banner da página inicial continua editável em **Painel → Banners**. Sem banner cadastrado,
a loja usa a arte padrão `hero-tropical-*`.
