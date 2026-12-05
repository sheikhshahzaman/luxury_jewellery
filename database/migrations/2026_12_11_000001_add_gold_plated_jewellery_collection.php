<?php

use App\Support\CategoryTree;
use Illuminate\Database\Migrations\Migration;

/**
 * Adds the Gold-Plated Jewellery collection to the shop menu: the group and its sub-categories (rings, bracelets,
 * bangles, necklaces, chains, earrings, pendants, sets, nose pins, anklets). Only that group is created, and only if
 * it is missing, so nothing the admin has changed or removed in the other groups comes back. No products are added:
 * the admin adds gold-plated pieces in Admin → Products. The collection has no live rate and no rate page.
 */
return new class extends Migration
{
    public function up(): void
    {
        CategoryTree::sync(['gold-plated-jewellery']);
    }

    public function down(): void
    {
        // Left in place: removing categories could orphan products the admin has added.
    }
};