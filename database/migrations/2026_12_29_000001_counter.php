<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $t) {
            $t->id();
            $t->string('medicine');
            $t->string('batch');
            $t->date('expiry');
            $t->integer('stock');
            $t->integer('minimum');
            $t->integer('price_paise');
            $t->unique(['medicine','batch']);
        });
        Schema::table('sales', function (Blueprint $t) {
            $t->integer('batch_id')->nullable();
            $t->integer('discount_paise')->default(0);
            $t->integer('cash_paise')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales', fn(Blueprint $t) => $t->dropColumn(['batch_id','discount_paise','cash_paise']));
        Schema::dropIfExists('batches');
    }
};
