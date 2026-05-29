<?php
use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema; use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('cargo') && !Schema::hasColumn('cargo','peso_acceso')) Schema::table('cargo', fn(Blueprint $t)=>$t->unsignedTinyInteger('peso_acceso')->default(1)->after('descripcion'));
        if (Schema::hasTable('bitacora')) Schema::table('bitacora', function(Blueprint $t){ if(!Schema::hasColumn('bitacora','ip')) $t->string('ip',64)->nullable(); if(!Schema::hasColumn('bitacora','user_agent')) $t->string('user_agent',500)->nullable(); });
        if (Schema::hasTable('asignacion_equipos_especializados')) Schema::table('asignacion_equipos_especializados', function(Blueprint $t){ if(!Schema::hasColumn('asignacion_equipos_especializados','ino_path')) $t->string('ino_path',500)->nullable(); if(!Schema::hasColumn('asignacion_equipos_especializados','pdf_path')) $t->string('pdf_path',500)->nullable(); });
        if (Schema::hasTable('notification')) Schema::table('notification', function(Blueprint $t){ if(!Schema::hasColumn('notification','titulo')) $t->string('titulo',120)->nullable(); if(!Schema::hasColumn('notification','tipo')) $t->string('tipo',30)->nullable()->default('general'); });
        if (Schema::hasTable('mision')) { DB::statement("ALTER TABLE mision MODIFY des_mis TEXT NOT NULL"); }
    }
    public function down(): void {}
};
