<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('users')->where('email', '0227786060@gmail.com')->update(['is_admin' => false]);
            DB::table('users')->where('email', 'o227786060@gmail.com')->update(['is_admin' => true]);
        });
    }

    public function down(): void
    {
        // Do not restore access for the mistyped email during a rollback.
    }
};
