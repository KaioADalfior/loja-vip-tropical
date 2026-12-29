<x-layouts.admin title="Minha senha">
    <x-admin.page-header title="Minha senha" subtitle="Troque a senha que você usa para entrar no painel. Os outros aparelhos em que você estiver logado saem automaticamente." />

    <form method="POST" action="{{ route('admin.password.update') }}" class="admin-form admin-form--narrow">
        @csrf
        @method('PUT')
        <section class="admin-card">
            <h2 class="admin-card__title"><x-icon name="key-round" /> Trocar senha</h2>
            <x-admin.field name="current_password" label="Senha atual" required>
                <input type="password" id="current_password" name="current_password" required maxlength="200" autocomplete="current-password">
            </x-admin.field>
            <x-admin.field name="password" label="Nova senha" required hint="Mínimo 10 caracteres, com maiúsculas, minúsculas e números.">
                <input type="password" id="password" name="password" required maxlength="200" autocomplete="new-password" aria-describedby="password-hint">
            </x-admin.field>
            <x-admin.field name="password_confirmation" label="Confirmar nova senha" required>
                <input type="password" id="password_confirmation" name="password_confirmation" required maxlength="200" autocomplete="new-password">
            </x-admin.field>
            <x-ui.button type="submit" icon="check">Trocar senha</x-ui.button>
        </section>
    </form>
</x-layouts.admin>
