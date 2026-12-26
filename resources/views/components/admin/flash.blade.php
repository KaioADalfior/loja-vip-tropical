@if (session('success'))
    <div class="admin-alert admin-alert--success" role="status" data-flash>
        <x-icon name="circle-check" /> <span>{{ session('success') }}</span>
    </div>
@endif
@if (session('error'))
    <div class="admin-alert admin-alert--danger" role="alert">
        <x-icon name="circle-alert" /> <span>{{ session('error') }}</span>
    </div>
@endif
@if ($errors->any())
    <div class="admin-alert admin-alert--danger" role="alert">
        <x-icon name="circle-alert" />
        <span>Não foi possível salvar. Corrija os campos destacados abaixo.</span>
    </div>
@endif
