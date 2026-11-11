<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telephone', 30)->nullable();
            $table->string('address_city', 20)->nullable();
            $table->string('address_district', 20)->nullable();
            $table->string('address_line', 200)->nullable();
            $table->string('nationality', 40)->nullable();
            $table->string('document_type', 30)->nullable();
            $table->text('identity_number')->nullable();
            $table->date('birth_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'telephone', 'address_city', 'address_district', 'address_line',
            'nationality', 'document_type', 'identity_number', 'birth_date',
        ]));
    }
};
