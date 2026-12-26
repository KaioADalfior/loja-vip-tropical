<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Services\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;

/**
 * Redefine a senha de um administrador e encerra as sessões abertas dele.
 */
class ResetAdminPassword extends Command
{
    protected $signature = 'admin:password {email : E-mail do administrador}';

    protected $description = 'Redefine a senha de um administrador do painel';

    public function handle(AuditLogger $audit): int
    {
        $admin = Admin::where('email', strtolower($this->argument('email')))->first();

        if (! $admin) {
            $this->components->error('Administrador não encontrado.');

            return self::FAILURE;
        }

        $password = password('Nova senha', required: true);
        $confirmation = password('Confirme a nova senha', required: true);

        $check = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'confirmed', CreateAdmin::passwordRule()]],
        );

        if ($check->fails()) {
            foreach ($check->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $admin->forceFill(['password' => $password, 'remember_token' => null])->save();

        // Encerra TODAS as sessões abertas (driver "database"): todos precisarão entrar novamente.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->delete();
        }

        $audit->record('admin.password_reset', "Senha de {$admin->name} redefinida pelo terminal", $admin, admin: $admin);
        $this->components->info('Senha redefinida. Todas as sessões abertas foram encerradas.');

        return self::SUCCESS;
    }
}
