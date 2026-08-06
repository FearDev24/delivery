---
name: Velocity Delivery
colors:
  surface: '#fbf9f8'
  surface-dim: '#dcd9d9'
  surface-bright: '#fbf9f8'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f6f3f2'
  surface-container: '#f0eded'
  surface-container-high: '#eae8e7'
  surface-container-highest: '#e4e2e1'
  on-surface: '#1b1c1c'
  on-surface-variant: '#5d3f3d'
  inverse-surface: '#303030'
  inverse-on-surface: '#f3f0f0'
  outline: '#926e6b'
  outline-variant: '#e7bcb9'
  surface-tint: '#c0001c'
  primary: '#bb001b'
  on-primary: '#ffffff'
  primary-container: '#e6182a'
  on-primary-container: '#fffbff'
  inverse-primary: '#ffb3ad'
  secondary: '#5d5f5f'
  on-secondary: '#ffffff'
  secondary-container: '#dcdddd'
  on-secondary-container: '#5f6161'
  tertiary: '#8d4b00'
  on-tertiary: '#ffffff'
  tertiary-container: '#b15f00'
  on-tertiary-container: '#fffbff'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#ffdad7'
  primary-fixed-dim: '#ffb3ad'
  on-primary-fixed: '#410004'
  on-primary-fixed-variant: '#930013'
  secondary-fixed: '#e2e2e2'
  secondary-fixed-dim: '#c6c6c7'
  on-secondary-fixed: '#1a1c1c'
  on-secondary-fixed-variant: '#454747'
  tertiary-fixed: '#ffdcc3'
  tertiary-fixed-dim: '#ffb77d'
  on-tertiary-fixed: '#2f1500'
  on-tertiary-fixed-variant: '#6e3900'
  background: '#fbf9f8'
  on-background: '#1b1c1c'
  surface-variant: '#e4e2e1'
status:
  recebido-container: '#dbe6f5'
  on-recebido-container: '#123a6b'
  em-preparo-container: '#ffdcc3'
  on-em-preparo-container: '#6e3900'
  saiu-entrega-container: '#e3dcf5'
  on-saiu-entrega-container: '#3d2a70'
  entregue-container: '#c9ecd2'
  on-entregue-container: '#0f5127'
  retirado-container: '#c9ecd2'
  on-retirado-container: '#0f5127'
  cancelado-container: '#ffdad6'
  on-cancelado-container: '#93000a'
typography:
  display-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 48px
    fontWeight: '800'
    lineHeight: 56px
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '700'
    lineHeight: 40px
    letterSpacing: -0.01em
  headline-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 32px
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
  body-lg:
    fontFamily: Work Sans
    fontSize: 18px
    fontWeight: '400'
    lineHeight: 28px
  body-md:
    fontFamily: Work Sans
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-sm:
    fontFamily: Work Sans
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  label-md:
    fontFamily: Work Sans
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.05em
  label-sm:
    fontFamily: Work Sans
    fontSize: 12px
    fontWeight: '500'
    lineHeight: 14px
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  base: 8px
  xs: 4px
  sm: 12px
  md: 16px
  lg: 24px
  xl: 32px
  gutter: 16px
  margin-mobile: 16px
  margin-desktop: 64px
---

## Brand & Style
The design system is engineered for a high-velocity, professional delivery ecosystem. It targets a broad demographic ranging from casual consumers to enterprise logistics partners, demanding a UI that feels reliable, energetic, and extremely efficient.

The visual style is **Modern Corporate**, blending high-utility layouts with soft, approachable geometry. It prioritizes clarity and speed of thought, utilizing generous whitespace to reduce cognitive load during the ordering or tracking process. The aesthetic is defined by high-contrast interactions and a "content-first" hierarchy where food and product photography are the heroes, supported by a clean, systematic interface.

## Colors
This design system utilizes a high-impact palette to drive conversion and clarity. 

- **Primary (#EA1D2C):** A vibrant red used exclusively for primary actions, critical brand touchpoints, and active states. It signals urgency and appetite.
- **Secondary / Surface (#F5F5F5):** A cool light gray used for non-editable backgrounds, subtle borders, and grouping elements without adding visual weight.
- **Accent / Alert (#FF8C00 & #FFF0F0):** Soft oranges for warnings or promotional highlights, and pale pinks for error backgrounds or "Hot Deals" categories.
- **Typography (#333333):** An off-black neutral that provides superior legibility against white backgrounds while feeling softer and more modern than pure black.
- **Background (#FFFFFF):** The canvas is pure white to ensure the primary red and product imagery pop with maximum intensity.

## Typography
The typography strategy pairs the friendly, rounded terminals of **Plus Jakarta Sans** for headings with the functional, grounded clarity of **Work Sans** for body text. 

Headlines use tight letter spacing and heavy weights to create a sense of urgency and brand presence. Body text is optimized for rapid scanning, with comfortable line heights to ensure readability of menu items and delivery instructions. Labels and small metadata use medium weights to maintain hierarchy even at reduced scales.

## Layout & Spacing
The design system employs an **8px linear scale** to ensure mathematical harmony across all components. 

- **Grid:** A 12-column fluid grid for desktop and a 4-column grid for mobile.
- **Margins:** Standard mobile views use a 16px side margin. Desktop layouts utilize a "Center Container" model with a max-width of 1280px and 64px margins.
- **Rhythm:** Use `lg (24px)` spacing between major sections and `sm (12px)` or `md (16px)` for internal component padding. Vertical rhythm should be generous to maintain the "clean" delivery app aesthetic.

## Elevation & Depth
The design system uses a combination of **Tonal Layers** and **Ambient Shadows** to define hierarchy:

1.  **Level 0 (Surface):** The main background (#FFFFFF).
2.  **Level 1 (Subtle):** Secondary backgrounds (#F5F5F5) used for search bars or inactive input fields.
3.  **Level 2 (Raised):** Cards and floating elements use a soft, highly diffused shadow: `box-shadow: 0px 4px 20px rgba(0, 0, 0, 0.05)`.
4.  **Level 3 (Overlay):** Modals and bottom sheets use a deeper shadow to pull focus: `box-shadow: 0px 12px 40px rgba(0, 0, 0, 0.12)`.

Avoid heavy borders; instead, use Level 1 surfaces or Level 2 shadows to separate content blocks.

## Shapes
In line with industry-leading delivery platforms, this system uses a highly **Rounded** shape language to evoke friendliness and safety.

- **Standard Components:** Buttons, input fields, and small cards use a 12px radius (`rounded-lg` equivalent).
- **Large Components:** Featured banners, restaurant cards, and modals use a 24px radius (`rounded-xl` equivalent).
- **Pills:** Search bars and category chips should be fully rounded (999px) to distinguish them from actionable buttons.

## Components

- **Buttons:** 
  - *Primary:* Solid #EA1D2C with white text. High-padding (16px 24px), bold typography.
  - *Secondary:* #F5F5F5 background with #333333 text.
- **Input Fields:** 12px rounded corners, 1px border (#F5F5F5). On focus, the border transitions to #EA1D2C or a subtle shadow.
- **Cards:** White background with a Level 2 shadow. Content should have 16px internal padding. Image-to-content ratio should favor the image (e.g., 60/40 split).
- **Chips:** Used for categories (e.g., "Pizza", "Burgers"). 40px height, pill-shaped, #F5F5F5 background, transitioning to Primary Red when selected.
- **Lists:** Clean dividers using 1px #F5F5F5. Use chevron-right icons for navigation-heavy lists.
- **Status Indicators:** Use soft-tinted backgrounds with darker text of the same hue for maximum accessibility. Os valores são os do bloco `status` do cabeçalho YAML — ver "Status do pedido" abaixo.
- **Bottom Sheets:** Essential for mobile delivery flows. Use 24px top-rounded corners and a subtle "handle" indicator at the top.

---

## Notas de aplicação no projeto

> Esta seção foi adicionada na revisão que acompanha o `FSD.md` v1.2. Ela resolve pontos que ficaram em aberto no design original e é de aplicação obrigatória.

### Fonte oficial dos tokens

O **cabeçalho YAML é a fonte oficial** de todos os tokens de cor, tipografia, espaçamento e raio. O texto descritivo acima vale como intenção de design (hierarquia, densidade, comportamento dos componentes), **não como valor**. Onde o texto cita `#EA1D2C` como cor primária e branco puro como fundo, prevalecem `primary: #bb001b` e `surface: #fbf9f8` do YAML.

### Raios de borda

Os apelidos usados na seção "Shapes" (`rounded-lg`, `rounded-xl`) **não correspondem** aos tokens do YAML. Prevalecem os valores em pixels, mapeados assim:

| Uso | Valor | Token do YAML |
|---|---|---|
| Botões, campos de formulário, cards pequenos | 12px | `rounded.md` |
| Banners em destaque, cards grandes, modais, bottom sheets | 24px | `rounded.xl` |
| Chips de categoria e barras de busca | 999px | `rounded.full` |

### Status do pedido

O sistema tem seis status (`recebido`, `em_preparo`, `saiu_entrega`, `entregue`, `retirado`, `cancelado`) e o design original não definia cores para eles — havia apenas a orientação genérica de "fundo suave com texto escuro do mesmo tom". O bloco `status` do YAML preenche essa lacuna:

| Status | Fundo | Texto | Leitura |
|---|---|---|---|
| Recebido | `#dbe6f5` | `#123a6b` | Azul suave — pedido novo, aguardando ação |
| Em preparo | `#ffdcc3` | `#6e3900` | Laranja — reaproveita `tertiary-fixed` do design original |
| Saiu para entrega | `#e3dcf5` | `#3d2a70` | Roxo suave — em trânsito |
| Entregue | `#c9ecd2` | `#0f5127` | Verde — concluído |
| Retirado | `#c9ecd2` | `#0f5127` | Verde — concluído, mesmo peso visual de "Entregue" |
| Cancelado | `#ffdad6` | `#93000a` | Reaproveita `error-container` do design original |

Regras de aplicação:

- O indicador de status é um chip em formato de pílula (`rounded.full`), com tipografia `label-md` e padding interno de 4px 12px.
- **A cor nunca é a única informação.** O texto do status acompanha sempre o chip, para acessibilidade e para impressão em preto e branco.
- Todos os pares fundo/texto acima atendem contraste mínimo AA para texto pequeno.
- A comanda impressa (tela A05) **não usa cor alguma** — apenas texto, por ser impressão térmica monocromática.

### Ícones

O design original não definia biblioteca de ícones, e os mockups de referência usam Material Symbols carregado por CDN. O projeto proíbe CDN. A biblioteca adotada é **Bootstrap Icons em cópia local**, conforme a seção 3.1 do FSD.

### Escopo visual não implementado

O mockup "perfil e fidelidade" e as imagens de insígnia (bronze, prata, ouro, diamante) pertencem a um **programa de fidelidade que está fora do escopo da primeira versão**. Nenhum elemento visual de pontuação, nível ou progressão deve ser construído.