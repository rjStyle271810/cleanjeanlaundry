<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach ([
            'order_items', 'product_reviews', 'product_category_product',
            'product_variations', 'customer_addresses', 'orders',
            'product_addons', 'coupons', 'products', 'product_categories',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        DB::table('acf_post_types')->where('post_type_key', 'products')->where('is_builtin', true)->delete();
        DB::table('acf_taxonomies')->where('taxonomy_key', 'product_category')->delete();
        DB::table('terms')->where('taxonomy', 'product_category')->delete();
        DB::table('settings')->whereIn('key', [
            'woocommerce_enabled', 'woocommerce_enquiry_mode', 'products_category_enabled',
            'products_url_base', 'products_url_mode', 'products_use_category',
            'module_enabled_products', 'module_enabled_orders', 'module_duplicate_products',
            'module_reorder_products', 'default_category_product_category',
        ])->orWhere('key', 'like', 'woo\_%')
            ->orWhere('key', 'like', 'auth\_customer\_%')->delete();

        foreach (DB::table('users')->whereNotNull('module_permissions')->cursor() as $user) {
            $permissions = json_decode($user->module_permissions, true);
            if (!is_array($permissions)) {
                continue;
            }
            $isStoreModule = static fn ($module) => is_string($module)
                && preg_match('/^(products|orders|woocommerce)(\.|$)/', $module);
            $filtered = array_is_list($permissions)
                ? array_values(array_filter($permissions, fn ($module) => !$isStoreModule($module)))
                : array_filter($permissions, fn ($module) => !$isStoreModule($module), ARRAY_FILTER_USE_KEY);
            if ($filtered !== $permissions) {
                DB::table('users')->where('id', $user->id)->update([
                    'module_permissions' => json_encode($filtered, JSON_THROW_ON_ERROR),
                ]);
            }
        }
    }

    public function down(): void
    {
        throw new LogicException('Restore the pre-removal backup to recover retired store tables.');
    }
};
