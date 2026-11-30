<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unique(['document_id', 'product_id']);
        });
        $rows = DB::table('documents')
            ->whereNotNull('product_id')
            ->select(['id', 'product_id'])
            ->get();
        foreach ($rows as $row) {
            DB::table('document_product')->insertOrIgnore([
                'document_id' => $row->id,
                'product_id' => $row->product_id,
            ]);
        }
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
        });
    }
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('document_section_id')->constrained()->nullOnDelete();
        });
        $rows = DB::table('document_product')
            ->orderBy('id')
            ->get(['document_id', 'product_id']);
        $seen = [];
        foreach ($rows as $row) {
            if (isset($seen[$row->document_id])) {
                continue;
            }
            DB::table('documents')
                ->where('id', $row->document_id)
                ->update(['product_id' => $row->product_id]);
            $seen[$row->document_id] = true;
        }
        Schema::dropIfExists('document_product');
    }
};
