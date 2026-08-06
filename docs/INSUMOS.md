# Inventário de insumos do projeto

**Sistema:** Devorandos
**Versão do inventário:** 1.1 — atualizado após a resolução das 13 pendências (FSD v1.2)
**Data:** 06/08/2026
**Local varrido:** `C:\xampp\htdocs\SistemaDelivery\`

> **Consolidação concluída.** Todos os documentos e materiais de apoio foram reunidos em `docs/`, conforme o FSD sempre assumiu. Os mockups e as insígnias ficam em `docs/referencias/`.

> **A pasta `docs/` não é a pasta pública do sistema.** Nenhum arquivo dela é servido ao navegador — ela é bloqueada por `.htaccess` e pela verificação de `APP_INICIADA` (FSD 5.3). Arquivos que o sistema precise exibir em execução deverão ser **copiados** para `assets/` ou `uploads/` durante a construção. Nenhuma cópia foi feita nesta etapa.

---

## Inventário

| Arquivo | O que é | Usado pelo sistema em execução? | Onde será usado | Observações |
|---|---|---|---|---|
| `docs/FSD.md` | Especificação funcional e técnica completa (v1.2). Fonte principal de escopo, regras, entidades, modelo de dados, telas, fluxos, segurança e critérios de aceitação. | Não | Documentação / referência de implementação | Documento de referência obrigatório. Nas divergências com PRD ou DECISOES, **prevalece o FSD**. |
| `docs/DESIGN.md` | Design system "Velocity Delivery": tokens de cor, **tokens de status do pedido**, tipografia, espaçamento, raios, elevação e componentes. | Não | Documentação / origem de `assets/css/tokens.css` | Fonte visual obrigatória. O **cabeçalho YAML** é a fonte oficial dos valores. Ganhou na v1.2 a seção "Notas de aplicação no projeto" (raios, status, ícones). |
| `docs/INSUMOS.md` | Este inventário. | Não | Documentação | — |
| `docs/PRD-Sistema-Delivery.md` | Documento de requisitos de produto (etapa anterior ao FSD). | Não | Histórico | Preparatório. Contém 7 pendências, todas já resolvidas no FSD. **Não usar para codificar.** |
| `docs/DECISOES_TECNICAS.md` | Registro das decisões técnicas entre o PRD e o FSD. | Não | Histórico | Preparatório. Tem inconsistências já registradas e superadas pelo FSD. **Não usar para codificar.** |
| `docs/referencias/insignias/insignia bronze.png` | Emblema circular dourado com hambúrguer e batatas, texto "BRONZE" e a marca "Devorandos". 1024×1024, ~2 MB, fundo não transparente. | **Não — fora de escopo na v1** | Nenhum lugar na v1. Reservado para um futuro programa de fidelidade | Fidelidade está fora de escopo no PRD, no DECISOES e no FSD seção 7. Se for aprovada no futuro, as imagens precisam de recorte, fundo transparente e otimização (2 MB é inviável em tela). |
| `docs/referencias/insignias/insignia prata.png` | Mesma família visual, nível "Prata". ~2,2 MB. | **Não — fora de escopo na v1** | Idem | Idem. |
| `docs/referencias/insignias/insignia ouro.png` | Mesma família visual, nível "Ouro". ~1,9 MB. | **Não — fora de escopo na v1** | Idem | Idem. |
| `docs/referencias/insignias/insignia diamante.png` | Mesma família visual, nível "Diamante". ~2,1 MB. | **Não — fora de escopo na v1** | Idem | Os níveis das insígnias (Bronze/Prata/Ouro/Diamante) não coincidem com os do mockup (Iron/Bronze/Silver/Gold). Divergência registrada no FSD seção 27, item 9. |
| `docs/referencias/mockups/card_pio_do_cliente/code.html` | Mockup HTML gerado pelo Stitch — cardápio do cliente. | Não | Referência visual (telas T02 e T03) | **Não é código reaproveitável:** usa Tailwind, Google Fonts e Material Symbols **por CDN** — todos proibidos pela stack (FSD 3.2). Vale só como referência de layout. |
| `docs/referencias/mockups/card_pio_do_cliente/screen.png` | Captura de tela do mockup do cardápio. | Não | Referência visual | — |
| `docs/referencias/mockups/checkout_e_carrinho/code.html` | Mockup HTML — carrinho e checkout. | Não | Referência visual (telas T04 e T12) | Mesmas restrições técnicas. |
| `docs/referencias/mockups/checkout_e_carrinho/screen.png` | Captura de tela do carrinho/checkout. | Não | Referência visual | — |
| `docs/referencias/mockups/gest_o_de_card_pio/code.html` | Mockup HTML — gestão de cardápio (administrativo). | Não | Referência visual (telas A06, A07 e A08) | Mesmas restrições técnicas. |
| `docs/referencias/mockups/gest_o_de_card_pio/screen.png` | Captura de tela da gestão de cardápio. | Não | Referência visual | — |
| `docs/referencias/mockups/painel_administrativo_vendas/code.html` | Mockup HTML — painel administrativo de vendas/pedidos. | Não | Referência visual (telas A02 e A03) | Mesmas restrições técnicas. |
| `docs/referencias/mockups/painel_administrativo_vendas/screen.png` | Captura de tela do painel administrativo. | Não | Referência visual | — |
| `docs/referencias/mockups/controle_financeiro/code.html` | Mockup HTML — controle financeiro. | Não | Referência visual (telas A12 e A13) | Mesmas restrições técnicas. |
| `docs/referencias/mockups/controle_financeiro/screen.png` | Captura de tela do controle financeiro. | Não | Referência visual | — |
| `docs/referencias/mockups/perfil_e_fidelidade/code.html` | Mockup HTML — perfil do cliente **e programa de fidelidade** (saldo de pontos, progressão de níveis, benefícios). | Não | Referência visual **parcial**: só a parte de perfil (tela T09) | **Toda a parte de fidelidade está fora de escopo.** Não construir pontos, níveis, progressão nem benefícios. |
| `docs/referencias/mockups/perfil_e_fidelidade/screen.png` | Captura de tela do perfil/fidelidade. | Não | Referência visual parcial | Idem. |

---

## Insumos ausentes — obter antes de codificar (Etapa 0 do FSD)

Nenhum destes arquivos existe no projeto, e todos são exigidos pelo FSD. A Etapa 0 da seção 25 do FSD existe justamente para obtê-los.

| Insumo | Destino | Exigido por | Situação |
|---|---|---|---|
| **Plus Jakarta Sans** (.woff2, pesos 600/700/800) | `assets/fonts/` | FSD 3.1 e 3.4 — hospedagem local obrigatória | Ausente |
| **Work Sans** (.woff2, pesos 400/500/600) | `assets/fonts/` | FSD 3.1 e 3.4 | Ausente |
| **Bootstrap** (CSS + JS minificados) | `assets/vendor/bootstrap/` | FSD 3.1 e 3.4 | Ausente |
| **Bootstrap Icons** (CSS + fontes .woff2/.woff) | `assets/vendor/bootstrap-icons/` | FSD 3.1 — biblioteca de ícones adotada na v1.2 | Ausente. Ajustar os caminhos do CSS para não apontar para host externo. |
| **Imagem placeholder** de produto/banner sem foto | `assets/img/` | FSD 21.4 | Ausente. Precisa ser criada, seguindo os tokens do design. |
| **Logo da loja** | Upload em `uploads/loja/` | FSD 20.1 (`loja.logo`) | Ausente. É upload do administrador na tela A19; sem ele, o sistema exibe placeholder. |
| **QR Code do Pix** | Upload em `uploads/loja/` | FSD 20.1 (`pagamento.qrcode_pix`) | Ausente. Upload do administrador; não é necessário agora. |

**Verificação da Etapa 0:** com a internet desligada, o sistema deve carregar fontes e ícones normalmente. Nenhum arquivo do projeto pode conter referência a `cdn.tailwindcss.com`, `fonts.googleapis.com`, `fonts.gstatic.com`, `lh3.googleusercontent.com` ou qualquer outro host externo.

---

## Regras de uso deste inventário

1. **Nada foi copiado para assets.** A cópia dos insumos para `assets/` ou `uploads/` acontece durante a construção, conforme a estrutura da seção 5.2 do FSD.
2. **Os mockups do Stitch são referência visual, não base de código.** O sistema é PHP puro + Bootstrap local + CSS/JS próprios, sem CDN e sem build step.
3. **A fonte oficial dos tokens visuais é o cabeçalho YAML** do `DESIGN.md` (FSD 1.6, item 2). O texto descritivo do design vale como intenção, não como valor — inclusive nos raios de borda, onde os apelidos `rounded-lg`/`rounded-xl` estão errados e prevalecem os valores 12px, 24px e 999px.
4. **Programa de fidelidade não entra na v1.** As insígnias e o mockup correspondente ficam preservados apenas como insumo futuro.
5. **PRD e DECISOES_TECNICAS são histórico.** Onde divergirem do FSD, prevalece o FSD.
