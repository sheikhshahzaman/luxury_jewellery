<?php

use App\Support\CategoryTree;
use Illuminate\Database\Migrations\Migration;

/**
 * Nose Pins and Anklets are part of the jewellery menu again (/gold-jewellery/nose-pins,
 * /silver-jewellery/anklets …). Creates whichever of the sub-categories are missing, so it is
 * safe whether or not an earlier clean-up had removed them.
 */
return new class extends Migration
{
    public function up(): void
    {
        CategoryTree::sync();
    }

    public function down(): void
    {
        // Left in place: they may hold products by now.
    }
};
