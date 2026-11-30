<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('toko') && ! Schema::hasColumn('toko', 'user_id')) {
            Schema::table('toko', function (Blueprint $t) {
                $t->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('status', 20)->default('aktif')->after('role');
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'unit')) {
            Schema::table('products', function (Blueprint $t) {
                $t->string('unit', 20)->default('Pcs')->after('stock');
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $t) {
                if (! Schema::hasColumn('orders', 'shipping_cost')) {
                    $t->decimal('shipping_cost', 12, 2)->default(0)->after('grand_total');
                }
                if (! Schema::hasColumn('orders', 'shipping_address')) {
                    $t->text('shipping_address')->nullable()->after('grand_total');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('toko') && Schema::hasColumn('toko', 'user_id')) {
            Schema::table('toko', fn (Blueprint $t) => $t->dropConstrainedForeignId('user_id'));
        }
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'status')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('status'));
        }
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'unit')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropColumn('unit'));
        }
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $t) {
                foreach (['shipping_cost', 'shipping_address'] as $kolom) {
                    if (Schema::hasColumn('orders', $kolom)) {
                        $t->dropColumn($kolom);
                    }
                }
            });
        }
    }
};