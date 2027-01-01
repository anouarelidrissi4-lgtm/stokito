<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Série (gamme) and couleur of a product, 2027-01-01. Companies that already saved their
     * list of hidden fields do not get the two new ones shown: they tick them when they need them.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('serie', 100)->nullable()->after('brand_id');
            $table->string('couleur', 60)->nullable()->after('serie');
        });

        $table = (new \App\Models\Societe)->getTable();
        foreach (DB::table($table)->whereNotNull('produit_form_hidden')->get(['id', 'produit_form_hidden']) as $s) {
            $hidden = json_decode($s->produit_form_hidden, true);
            if (is_array($hidden)) {
                DB::table($table)->where('id', $s->id)->update([
                    'produit_form_hidden' => json_encode(array_values(array_unique(array_merge($hidden, ['serie', 'couleur'])))),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['serie', 'couleur']);
        });
    }
};
