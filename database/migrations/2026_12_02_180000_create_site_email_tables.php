<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_email_conta', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120)->nullable();
            $table->string('email', 190);
            $table->string('usuario', 190)->nullable();
            $table->text('senha')->nullable();
            $table->string('imap_servidor', 190);
            $table->unsignedSmallInteger('imap_porta')->default(993);
            $table->string('imap_seguranca', 12)->default('ssl');
            $table->string('smtp_servidor', 190);
            $table->unsignedSmallInteger('smtp_porta')->default(587);
            $table->string('smtp_seguranca', 12)->default('tls');
            $table->timestamps();
        });

        Schema::create('site_email_mensagem', function (Blueprint $table) {
            $table->id();
            $table->string('pasta', 12);
            $table->string('de', 190)->nullable();
            $table->string('para', 190)->nullable();
            $table->string('assunto', 180)->nullable();
            $table->longText('corpo')->nullable();
            $table->timestamp('data_mensagem')->nullable();
            $table->timestamps();
            $table->index('pasta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_email_mensagem');
        Schema::dropIfExists('site_email_conta');
    }
};
