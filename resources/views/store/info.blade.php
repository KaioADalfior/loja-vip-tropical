<x-layouts.store title="Informações" description="Como funciona a loja do TROPICAL ROLEPLAY, termos de compra e avisos.">
    <x-ui.page-hero eyebrow="Central de informações" title="Informações"
        subtitle="Como a loja funciona, termos de compra e avisos importantes." />

    <section class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 lg:grid-cols-[220px_1fr]">
        <nav class="hidden lg:block" aria-label="Nesta página">
            <ul class="sticky top-24 space-y-1 text-sm font-medium">
                <li><a href="#como-funciona" class="block rounded-lg px-3 py-2 text-ink-600 hover:bg-sand-100 hover:text-ink-900">Como funciona</a></li>
                <li><a href="#termos" class="block rounded-lg px-3 py-2 text-ink-600 hover:bg-sand-100 hover:text-ink-900">Termos de compra</a></li>
                <li><a href="#privacidade" class="block rounded-lg px-3 py-2 text-ink-600 hover:bg-sand-100 hover:text-ink-900">Privacidade</a></li>
                <li><a href="#avisos" class="block rounded-lg px-3 py-2 text-ink-600 hover:bg-sand-100 hover:text-ink-900">Avisos importantes</a></li>
            </ul>
        </nav>
        <div class="space-y-6">
            <article class="rich-text scroll-mt-24 rounded-3xl border border-sand-200 bg-white p-6 sm:p-10" id="como-funciona">
                <h2>Como funciona</h2>
                <p>
                    Entre com a sua <strong>conta do Discord</strong> (a loja não pede senha) e faça uma <strong>doação</strong>.
                    Cada R$ 1 doado vira <strong>1 Tropical Point (TPP)</strong> na sua conta.
                    @if ($store->paymentsEnabled())
                        A doação é paga com Pix ou cartão em até 12x, na página segura da InfinitePay, e os TPP caem na sua
                        conta assim que o pagamento é confirmado.
                    @else
                        As doações online ainda não estão disponíveis: nenhum valor é cobrado por esta página.
                    @endif
                </p>
                <p>
                    Com seus TPP, escolha os itens e finalize: os pontos saem da sua conta na hora, o pedido recebe um código
                    (ex.: DTR-7K3QX9) e já fica como <strong>“Pago”</strong>. A equipe é avisada e libera os itens no seu personagem.
                    Tropical Points, extrato, pedidos e doações ficam em <strong>Minha conta</strong>.
                </p>
            </article>

            <article class="rich-text scroll-mt-24 rounded-3xl border border-sand-200 bg-white p-6 sm:p-10" id="termos">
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

                <h3>Tropical Points (TPP)</h3>
                <p>
                    Cada R$ 1 doado vale 1 Tropical Point. Os TPP ficam vinculados à sua conta do Discord, são pessoais e
                    intransferíveis e só podem ser usados nesta loja, para resgatar itens dentro do servidor. Eles não têm validade
                    e não podem ser trocados por dinheiro. Bônus de doação são promocionais e podem mudar a qualquer momento;
                    o bônus vale como estava no momento da doação.
                </p>

                <h3>Cupons de desconto</h3>
                <p>
                    Cupons dão desconto em porcentagem nos pedidos pagos com Tropical Points e valem um por pedido. Cada cupom
                    pode ter prazo, limite de usos, limite por jogador e valor mínimo, conferidos no momento do pedido.
                    Cupons não valem para doações e não podem ser trocados por dinheiro ou por TPP.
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

                <p class="rounded-xl border-l-4 border-ocean-600 bg-ocean-50 px-5 py-4 font-bold uppercase tracking-wide text-ink-900">Ao efetuar uma doação, você está de acordo com os termos acima!</p>
            </article>

            <article class="rich-text scroll-mt-24 rounded-3xl border border-sand-200 bg-white p-6 sm:p-10" id="privacidade">
                <h2>Privacidade e dados pessoais</h2>
                <p>
                    Ao finalizar uma compra pedimos nome completo, CPF e e-mail (obrigatórios; o ID do Discord vem do login) e, se você quiser,
                    ID do personagem e WhatsApp. Esses dados servem apenas para identificar o comprador, entregar
                    os itens ao personagem correto e falar com você sobre o pedido. Não vendemos seus dados. Eles são
                    compartilhados apenas com o processador do pagamento das doações (InfinitePay: nome e e-mail). Dados do cartão
                    são digitados direto na página da InfinitePay e a loja não tem acesso a eles. Do Discord, a loja recebe apenas
                    seu ID, nome de usuário, avatar e e-mail verificado, para criar sua conta.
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

            <article class="rich-text scroll-mt-24 rounded-3xl border border-sand-200 bg-white p-6 sm:p-10" id="avisos">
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
