<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('email', '0227786060@gmail.com')->update(['is_admin' => true]);
    }

    public function down(): void
    {
        // Preserve explicitly assigned admin access when rolling back schema changes.
    }
};
