<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Validation\Rules\Password;

/**
 * Usuário do painel.
 *
 * - Dono: acessa tudo, inclusive a aba Equipe (criar usuários e escolher o que cada um vê).
 * - Administrador: acessa só as áreas marcadas pelo Dono (coluna "permissions").
 */
class Admin extends Authenticatable
{
    public const ROLES = ['owner' => 'Dono', 'admin' => 'Administrador'];

    /**
     * Áreas do painel que o Dono pode liberar, na ordem do formulário.
     * "parent": sub-permissão, só vale junto com a área principal.
     */
    public const AREAS = [
        'orders' => ['label' => 'Pedidos', 'hint' => 'Ver pedidos, cancelar os pendentes e reenviar avisos ao Discord.', 'group' => 'Atendimento'],
        'orders.refund' => ['label' => 'Estornar pedidos', 'hint' => 'Devolve os TPP ao jogador e cancela o pedido.', 'group' => 'Atendimento', 'parent' => 'orders'],
        'orders.deliveries' => ['label' => 'Entregas na cidade', 'hint' => 'Entregar de novo um item com problema ou cancelar uma entrega pendente.', 'group' => 'Atendimento', 'parent' => 'orders'],
        'orders.cpf' => ['label' => 'Ver CPF completo', 'hint' => 'Cada vez que alguém vê, fica registrado nos Logs.', 'group' => 'Atendimento', 'parent' => 'orders'],
        'customers' => ['label' => 'Jogadores', 'hint' => 'Ver contas, saldo e extrato.', 'group' => 'Atendimento'],
        'customers.balance' => ['label' => 'Ajustar saldo', 'hint' => 'Adicionar ou remover TPP de um jogador.', 'group' => 'Atendimento', 'parent' => 'customers'],
        'customers.block' => ['label' => 'Bloquear jogadores', 'hint' => 'Bloqueado, o jogador não entra nem compra.', 'group' => 'Atendimento', 'parent' => 'customers'],
        'topups' => ['label' => 'Doações', 'hint' => 'Ver as doações e conferir o pagamento na InfinitePay.', 'group' => 'Atendimento'],
        'products' => ['label' => 'Produtos', 'hint' => 'Criar, editar e excluir produtos.', 'group' => 'Catálogo'],
        'categories' => ['label' => 'Categorias', 'hint' => 'Organizar as categorias da loja.', 'group' => 'Catálogo'],
        'plans' => ['label' => 'Planos VIP', 'hint' => 'Criar e editar os planos VIP.', 'group' => 'Catálogo'],
        'banners' => ['label' => 'Banners', 'hint' => 'Banners da página inicial.', 'group' => 'Catálogo'],
        'coupons' => ['label' => 'Cupons', 'hint' => 'Criar e editar cupons de desconto.', 'group' => 'Loja e integrações'],
        'credits' => ['label' => 'Doações e bônus', 'hint' => 'Pacotes, limites e faixas de bônus das doações.', 'group' => 'Loja e integrações'],
        'webhooks' => ['label' => 'Webhooks do Discord', 'hint' => 'Canais que recebem os avisos da loja.', 'group' => 'Loja e integrações'],
        'settings' => ['label' => 'Configurações da loja', 'hint' => 'Nome, logo, links, desconto VIP e textos.', 'group' => 'Loja e integrações'],
        'logs' => ['label' => 'Logs', 'hint' => 'Histórico de tudo o que foi feito no painel.', 'group' => 'Segurança'],
    ];

    /** Acesso dos administradores criados antes da aba Equipe (permissions = null). */
    public const DEFAULT_PERMISSIONS = ['orders', 'orders.deliveries', 'customers', 'topups', 'products', 'categories', 'plans', 'banners', 'logs'];

    protected $fillable = ['name', 'email', 'password', 'role', 'permissions', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /** Pode abrir esta área do painel? (o Dono pode tudo) */
    public function canAccess(string $area): bool
    {
        if (! isset(self::AREAS[$area])) {
            return false;
        }

        return $this->isOwner() || in_array($area, $this->permissionList(), true);
    }

    /** Áreas liberadas (sem contar o Dono, que acessa tudo). */
    public function permissionList(): array
    {
        return self::normalizePermissions(is_array($this->permissions) ? $this->permissions : self::DEFAULT_PERMISSIONS);
    }

    /** "Acesso total" para o Dono; "3 áreas" para os demais. */
    public function accessSummary(): string
    {
        if ($this->isOwner()) {
            return 'Acesso total';
        }

        $count = count(array_filter($this->permissionList(), fn ($area) => ! isset(self::AREAS[$area]['parent'])));

        return $count === 1 ? '1 área' : "{$count} áreas";
    }

    /** Nomes das áreas liberadas, para a lista da Equipe e os Logs. */
    public function permissionLabels(): array
    {
        return array_map(fn ($area) => self::AREAS[$area]['label'], $this->isOwner() ? array_keys(self::AREAS) : $this->permissionList());
    }

    /**
     * Remove chaves desconhecidas e sub-permissões sem a área principal; mantém a ordem do formulário.
     *
     * @param  array<mixed>  $keys
     * @return list<string>
     */
    public static function normalizePermissions(array $keys): array
    {
        $keys = array_filter($keys, 'is_string');

        return array_values(array_filter(array_keys(self::AREAS), function (string $area) use ($keys) {
            $parent = self::AREAS[$area]['parent'] ?? null;

            return in_array($area, $keys, true) && ($parent === null || in_array($parent, $keys, true));
        }));
    }

    /** Regra de senha do painel (terminal, Equipe e Minha senha). */
    public static function passwordRule(): Password
    {
        return Password::min(10)->mixedCase()->numbers();
    }
}
