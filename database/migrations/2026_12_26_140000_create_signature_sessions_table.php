<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signature_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('dossier_type', 10);
            $table->unsignedBigInteger('dossier_id');
            $table->string('jeton_hash', 64)->nullable()->unique();
            $table->string('mode', 10);
            $table->string('statut', 12);
            $table->dateTime('expire_le')->nullable();
            $table->dateTime('ouvert_le')->nullable();
            $table->dateTime('signe_le')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('navigateur')->nullable();
            $table->string('empreinte', 64)->nullable();
            $table->string('agent_id', 50)->nullable();
            $table->timestamps();

            $table->index(['dossier_type', 'dossier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signature_sessions');
    }
};
