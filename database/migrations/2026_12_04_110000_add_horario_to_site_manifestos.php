<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_manifestos')) {
            return;
        }

        DB::statement('ALTER TABLE site_manifestos MODIFY data_manifesto DATETIME NOT NULL');
        DB::statement('ALTER TABLE site_manifestos MODIFY data_conclusao DATETIME NULL');
    }

    public function down(): void
    {
        if (! Schema::hasTable('site_manifestos')) {
            return;
        }

        DB::statement('ALTER TABLE site_manifestos MODIFY data_manifesto DATE NOT NULL');
        DB::statement('ALTER TABLE site_manifestos MODIFY data_conclusao DATE NULL');
    }
};
