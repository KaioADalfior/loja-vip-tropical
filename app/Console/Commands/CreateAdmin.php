<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Services\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Cria um administrador do painel pelo terminal (sem senha fixa no código).
 * O primeiro administrador criado recebe o papel de Dono.
 */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create
        {--name= : Nome do administrador}
        {--email= : E-mail de acesso}
        {--owner : Cria como Dono (acesso às configurações)}';

    protected $description = 'Cria um administrador do painel da loja';

    public function handle(AuditLogger $audit): int
    {
        $name = $this->option('name') ?: text('Nome', required: true, validate: fn ($v) => mb_strlen($v) > 80 ? 'Máximo de 80 caracteres.' : null);
        $email = $this->option('email') ?: text('E-mail', required: true);

        $validator = Validator::make(['name' => $name, 'email' => $email], [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:admins,email'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $password = password('Senha (mínimo 10 caracteres, com letras maiúsculas, minúsculas e números)', required: true);
        $confirmation = password('Confirme a senha', required: true);

        $passwordCheck = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'confirmed', self::passwordRule()]],
        );

        if ($passwordCheck->fails()) {
            foreach ($passwordCheck->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $isFirst = Admin::count() === 0;

        $admin = Admin::create([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $password,
            'role' => ($isFirst || $this->option('owner')) ? 'owner' : 'admin',
            'is_active' => true,
        ]);

        $audit->record('admin.created', "Administrador {$admin->name} criado pelo terminal", $admin, ['papel' => $admin->role], $admin);

        $this->components->info("Administrador {$admin->email} criado como ".Admin::ROLES[$admin->role].'.');
        $this->components->twoColumnDetail('Acesse', route('admin.login'));

        return self::SUCCESS;
    }

    public static function passwordRule(): Password
    {
        return Password::min(10)->mixedCase()->numbers();
    }
}
