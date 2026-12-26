<x-layouts.store title="Informações" description="Como funciona a loja do TROPICAL ROLEPLAY, termos de compra e avisos.">
    <x-ui.page-hero eyebrow="Central de informações" title="Informações"
        subtitle="Como a loja funciona, termos de compra e avisos importantes." />

    <section class="section section--tight">
        <div class="container prose-grid">
            <article class="info-block" id="como-funciona" data-reveal>
                <h2>Como funciona</h2>
                <p>
                    Escolha os produtos, adicione ao carrinho e finalize informando seus dados. O pedido fica registrado
                    com um código (ex.: DTR-7K3QX9) como <strong>“Aguardando pagamento”</strong>.
                    @if ($store->paymentsEnabled())
                        Em seguida, pague com Pix pelo QR Code ou pelo “copia e cola”. O Pix vale por tempo limitado;
                        se vencer sem pagamento, o pedido é cancelado automaticamente.
                    @else
                        O pagamento online ainda não está disponível: nenhum valor é cobrado por esta página.
                    @endif
                    Quando o pagamento for confirmado, a equipe é avisada e libera os itens no seu personagem.
                </p>
            </article>

            <article class="info-block info-block--terms" id="termos" data-reveal>
                <h2>Termos de Compra · TROPICAL RP</h2>
                <p>
                    Agradecemos por escolher apoiar o projeto TROPICAL RP! Sua contribuição é essencial para manter nosso
                    servidor funcionando e possibilitar o constante desenvolvimento de novos recursos, scripts, mapas,
                    carros e muito mais. A seguir, apresentamos os termos de compra que você precisa conhecer:
                </p>

                <h3>Doações e ausência de reembolso</h3>
                <p>
                    Gostaríamos de ressaltar que todas as contribuições feitas ao TROPICAL RP são consideradas doações
                    voluntárias e não estão sujeitas a reembolso. Por favor, tenha ciência disso antes de efetuar qualquer doação.
                </p>
                <p>
                    Não oferecemos reembolso devido à natureza das doações. Elas são destinadas a apoiar o projeto e não
                    têm caráter comercial.
                </p>

                <h3>Necessidade de doações</h3>
                <p>Depender das doações dos jogadores é crucial para manter a evolução contínua do TROPICAL RP.</p>
                <p>
                    Com as doações recebidas, conseguimos cobrir os custos envolvidos na hospedagem do servidor, remunerar
                    nossos programadores talentosos e financiar o desenvolvimento de novos recursos, scripts, mapas, carros
                    e outros elementos que aprimoram a experiência de jogo.
                </p>

                <h3>Custos envolvidos</h3>
                <p>Para oferecer uma experiência de roleplay de alta qualidade, enfrentamos custos consideráveis.</p>
                <p>
                    Além da hospedagem do servidor, temos despesas relacionadas aos investimentos em infraestrutura,
                    aquisição de licenças e softwares necessários, e o desenvolvimento constante de novos recursos,
                    scripts, mapas e carros, entre outros.
                </p>

                <p>
                    Agradecemos imensamente pelo seu apoio contínuo ao TROPICAL RP. Com sua doação, conseguimos manter o
                    servidor ativo e progredir na criação de uma experiência de roleplay incrível para todos os jogadores.
                </p>
                <p>
                    Caso tenha alguma dúvida ou sugestão, não hesite em entrar em contato conosco. Divirta-se explorando a
                    cidade e aproveite ao máximo a sua jornada no TROPICAL RP!
                </p>

                <p class="info-block__agree">Ao efetuar uma doação, você está de acordo com os termos acima!</p>
            </article>

            <article class="info-block" id="privacidade" data-reveal>
                <h2>Privacidade e dados pessoais</h2>
                <p>
                    Ao finalizar um pedido pedimos nome completo, CPF, e-mail e ID do Discord (obrigatórios) e, se você quiser,
                    ID do personagem e WhatsApp. Esses dados servem apenas para identificar o comprador, entregar
                    os itens ao personagem correto e falar com você sobre o pedido. Não vendemos seus dados. Eles são
                    compartilhados apenas com o processador do pagamento (Mercado Pago: nome, e-mail e CPF, para gerar o Pix).
                </p>
                <p>
                    CPF, e-mail e WhatsApp são guardados <strong>criptografados</strong>. No canal interno da equipe no
                    Discord eles aparecem mascarados. Você pode pedir a correção ou a exclusão dos seus dados a qualquer
                    momento pelo Discord
                    @if ($store->contactEmail())
                        ou pelo e-mail <a href="mailto:{{ $store->contactEmail() }}">{{ $store->contactEmail() }}</a>
                    @endif
                    — conforme a Lei Geral de Proteção de Dados (LGPD).
                </p>
            </article>

            <article class="info-block" id="avisos" data-reveal>
                <h2>Avisos importantes</h2>
                <p>
                    {{ $store->name() }} é um servidor independente e não é afiliado, aprovado ou patrocinado
                    pela Rockstar Games ou pela Take-Two Interactive.
                    Em caso de dúvidas, fale com a equipe pelo Discord oficial.
                </p>
            </article>
        </div>
    </section>
</x-layouts.store>
