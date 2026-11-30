<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration
{
    public function up(): void
    {
        DB::table('categories')
            ->where('slug', 'sredstva-zashiti-rasteniy')
            ->update(['slug' => 'sredstva-zashchity-rasteniy']);
        DB::table('categories')
            ->where('slug', 'zashita-ot-bitovyh-vrediteley')
            ->update(['slug' => 'zashchita-ot-bytovyh-vrediteley']);
    }
    public function down(): void
    {
        DB::table('categories')
            ->where('slug', 'sredstva-zashchity-rasteniy')
            ->update(['slug' => 'sredstva-zashiti-rasteniy']);
        DB::table('categories')
            ->where('slug', 'zashchita-ot-bytovyh-vrediteley')
            ->update(['slug' => 'zashita-ot-bitovyh-vrediteley']);
    }
};
