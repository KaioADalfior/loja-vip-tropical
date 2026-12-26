<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSettingsRequest;
use App\Services\Audit\AuditLogger;
use App\Services\Settings\StoreSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Configurações públicas da loja. Acesso restrito ao papel "Dono".
 */
class SettingsController extends Controller
{
    use ManagesUploads;

    private const FIELDS = [
        'name', 'short_description', 'discord_url', 'instagram_url', 'contact_email', 'vip_quarterly_discount',
    ];

    public function edit(StoreSettings $settings): View
    {
        Gate::authorize('manage-settings');

        return view('admin.settings.edit', ['settings' => $settings]);
    }

    public function update(StoreSettingsRequest $request, StoreSettings $settings, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $changed = [];

        foreach (self::FIELDS as $field) {
            $new = $request->validated($field);
            $new = $new === null ? null : (string) $new;

            if ($new !== (($old = $settings->get($field)) === null ? null : (string) $old)) {
                $settings->set($field, $new);
                $changed[] = $field;
            }
        }

        if ($request->hasFile('logo')) {
            $this->deleteUpload($settings->get('logo'));
            $settings->set('logo', $this->storeUpload($request->file('logo'), 'brand'));
            $changed[] = 'logo';
        }

        if ($changed) {
            $audit->record('settings.updated', 'Configurações da loja alteradas', properties: ['campos' => $changed]);
        }

        return redirect()->route('admin.settings.edit')->with('success', $changed ? 'Configurações salvas.' : 'Nenhuma alteração para salvar.');
    }
}
