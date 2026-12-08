<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('password_checks', function (Blueprint $t) {
            $t->foreignId('user_id')->nullable()->change();
            $t->string('source')->nullable()->index();   // e.g. "Booking System"
            $t->string('user_ref')->nullable()->index(); // user identifier from the other system
        });
    }

    public function down(): void
    {
        Schema::table('password_checks', function (Blueprint $t) {
            $t->dropColumn(['source', 'user_ref']);
        });
    }
};
