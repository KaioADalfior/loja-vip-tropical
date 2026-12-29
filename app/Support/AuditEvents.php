<?php

namespace App\Support;

/**
 * Nomes legíveis dos eventos de auditoria (painel e Discord).
 */
final class AuditEvents
{
    public const LABELS = [
        'admin.login' => 'Login administrativo',
        'admin.login_failed' => 'Login recusado',
        'admin.logout' => 'Logout administrativo',
        'admin.created' => 'Usuário do painel criado',
        'admin.updated' => 'Usuário do painel editado',
        'admin.password_reset' => 'Senha redefinida',
        'admin.password_changed' => 'Senha alterada pelo próprio usuário',
        'product.created' => 'Produto cadastrado',
        'product.updated' => 'Produto editado',
        'product.price_changed' => 'Preço alterado',
        'product.deleted' => 'Produto excluído',
        'category.created' => 'Categoria criada',
        'category.updated' => 'Categoria editada',
        'webhook.changed' => 'Webhooks do Discord alterados',
        'category.deleted' => 'Categoria excluída',
        'plan.created' => 'Plano VIP criado',
        'plan.updated' => 'Plano VIP editado',
        'plan.price_changed' => 'Preço do plano alterado',
        'plan.deleted' => 'Plano VIP excluído',
        'banner.created' => 'Banner criado',
        'banner.updated' => 'Banner alterado',
        'banner.deleted' => 'Banner excluído',
        'settings.updated' => 'Configurações alteradas',
        'webhook.tested' => 'Teste de webhook',
        'order.canceled' => 'Pedido cancelado',
        'order.cpf_viewed' => 'CPF de pedido visualizado',
        'order.discord_resent' => 'Aviso de pedido reenviado ao Discord',
    ];

    public static function label(string $event): string
    {
        return self::LABELS[$event] ?? $event;
    }

    /** Cor/ton do evento: success, danger, warning, info. */
    public static function tone(string $event): string
    {
        return match (true) {
            str_ends_with($event, '.deleted'), $event === 'admin.login_failed', $event === 'order.canceled' => 'danger',
            str_ends_with($event, '.created') => 'success',
            str_contains($event, 'price') || str_contains($event, 'webhook') || $event === 'settings.updated' || $event === 'admin.password_reset' || $event === 'order.cpf_viewed' => 'warning',
            default => 'info',
        };
    }
}
