<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('user'); // admin | user
        });

        Schema::create('password_policies', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('min_length')->default(8);
            $t->boolean('require_upper')->default(true);
            $t->boolean('require_lower')->default(true);
            $t->boolean('require_number')->default(true);
            $t->boolean('require_special')->default(true);
            $t->timestamps();
        });

        // Only results are stored, never the password itself.
        Schema::create('password_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('score');
            $t->string('strength');
            $t->boolean('compliant');
            $t->boolean('common');
            $t->json('violations');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_checks');
        Schema::dropIfExists('password_policies');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
