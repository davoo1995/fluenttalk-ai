<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('email', 'admin@gof.com.mx')
            ->update([
                'email' => Config::get('app.fluenttalk_admin_email'),
                'name' => Config::get('app.fluenttalk_admin_name'),
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('email', Config::get('app.fluenttalk_admin_email'))
            ->update([
                'email' => 'admin@gof.com.mx',
                'name' => 'Admin GOF',
                'updated_at' => now(),
            ]);
    }
};