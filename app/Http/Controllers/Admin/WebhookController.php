<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WebhooksRequest;
use App\Models\DiscordWebhook;
use App\Services\Audit\AuditLogger;
use App\Services\Discord\DiscordWebhookClient;
use App\Services\Discord\OrderEmbed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Os três webhooks de pedidos. Somente o Dono acessa.
 * As URLs nunca voltam ao navegador: o painel mostra apenas uma versão mascarada.
 */
class WebhookController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage-settings');

        return view('admin.webhooks.edit', ['masked' => DiscordWebhook::maskedAll()]);
    }

    public function update(WebhooksRequest $request, AuditLogger $audit): RedirectResponse
    {
        $changes = [];

        foreach (array_keys(DiscordWebhook::EVENTS) as $event) {
            $existing = DiscordWebhook::where('event', $event)->first();
            $label = DiscordWebhook::label($event);

            if ($request->validated("remove_{$event}")) {
                if ($existing) {
                    $existing->delete();
                    $changes[$label] = 'removido';
                }

                continue;
            }

            // Campo vazio mantém o atual; novo valor substitui.
            if ($url = $request->validated("url_{$event}")) {
                if ($existing?->url === $url) {
                    continue;
                }

                DiscordWebhook::updateOrCreate(['event' => $event], ['url' => $url]);
                $changes[$label] = $existing ? 'substituído' : 'configurado';
            }
        }

        if ($changes) {
            // Nunca registrar a URL do webhook.
            $audit->record('webhook.changed', 'Webhooks do Discord alterados', properties: $changes);
        }

        return redirect()->route('admin.webhooks.edit')->with('success', $changes ? 'Webhooks salvos.' : 'Nenhuma alteração para salvar.');
    }

    public function test(Request $request, string $event, DiscordWebhookClient $client, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $url = DiscordWebhook::urlFor($event);
        $label = DiscordWebhook::label($event);

        if (! $url) {
            return back()->with('error', "O webhook “{$label}” ainda não foi configurado.");
        }

        $result = $client->send($url, OrderEmbed::test($event, $request->user('admin')?->name));
        $audit->record('webhook.tested', "Teste do webhook \"{$label}\"", properties: ['resultado' => $result->status === 'sent' ? 'enviado' : $result->reason]);

        return $result->status === 'sent'
            ? back()->with('success', "Mensagem de teste enviada para “{$label}”. Confira o canal no Discord.")
            : back()->with('error', "Não foi possível enviar para “{$label}”: {$result->reason}.");
    }
}
