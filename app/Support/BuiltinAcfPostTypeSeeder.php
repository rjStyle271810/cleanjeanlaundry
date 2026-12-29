<?php

namespace App\Support;

use App\Models\AcfPostType;
use App\Models\AcfTaxonomy;
use Illuminate\Support\Facades\Schema;

class BuiltinAcfPostTypeSeeder
{
    public static function ensureSeeded(): void
    {
        if (!Schema::hasTable('acf_post_types') || !Schema::hasTable('acf_taxonomies')) {
            return;
        }

        $taxonomies = [
            [
                'taxonomy_key' => 'blog_category',
                'plural_label' => 'Blog Categories',
                'singular_label' => 'Blog Category',
                'post_types' => ['blog'],
                'hierarchical' => true,
                'is_public' => true,
                'publicly_queryable' => true,
                'base_slug' => 'blog-category',
                'is_active' => ContentPermalink::isBlogCategoryEnabled(),
            ],
            [
                'taxonomy_key' => 'blog_tag',
                'plural_label' => 'Blog Tags',
                'singular_label' => 'Blog Tag',
                'post_types' => ['blog'],
                'hierarchical' => false,
                'is_public' => true,
                'publicly_queryable' => true,
                'base_slug' => 'tag',
                'is_active' => ContentPermalink::isBlogTagEnabled(),
            ],
            [
                'taxonomy_key' => 'service_category',
                'plural_label' => 'Service Categories',
                'singular_label' => 'Service Category',
                'post_types' => ['services'],
                'hierarchical' => true,
                'is_public' => true,
                'publicly_queryable' => true,
                'base_slug' => 'service-category',
                'is_active' => ContentPermalink::isServicesCategoryEnabled(),
            ],
            [
                'taxonomy_key' => 'faq_category',
                'plural_label' => 'FAQ Categories',
                'singular_label' => 'FAQ Category',
                'post_types' => ['faqs'],
                'hierarchical' => true,
                'is_public' => true,
                'publicly_queryable' => false,
                'base_slug' => 'faq-category',
                'is_active' => ContentPermalink::isFaqCategoryEnabled(),
            ],
        ];

        foreach ($taxonomies as $tax) {
            AcfTaxonomy::withTrashed()->firstOrCreate(
                ['taxonomy_key' => $tax['taxonomy_key']],
                $tax
            );
        }

        $postTypes = [
            [
                'post_type_key' => 'banners',
                'plural_label' => 'Banners',
                'singular_label' => 'Banner',
                'description' => 'Homepage and inner hero banners.',
                'taxonomies' => [],
                'is_public' => true,
                'hierarchical' => false,
                'publicly_queryable' => false,
                'supports' => ['title', 'editor', 'featured_image'],
                'base_slug' => 'banners',
                'url_mode' => 'post_only',
                'is_active' => ContentPermalink::isModuleEnabled('banners'),
                'is_builtin' => true,
                'sort_order' => 1,
            ],
            [
                'post_type_key' => 'blog',
                'plural_label' => 'Blog',
                'singular_label' => 'Blog',
                'description' => 'Blog articles, categories, and tags.',
                'taxonomies' => ['blog_category', 'blog_tag'],
                'is_public' => true,
                'hierarchical' => false,
                'publicly_queryable' => true,
                'supports' => ['title', 'editor', 'featured_image', 'banner_image', 'excerpt', 'author'],
                'base_slug' => ContentPermalink::baseSlug('blog'),
                'url_mode' => ContentPermalink::urlMode('blog'),
                'is_active' => ContentPermalink::isModuleEnabled('blog'),
                'is_builtin' => true,
                'sort_order' => 2,
            ],
            [
                'post_type_key' => 'services',
                'plural_label' => 'Services',
                'singular_label' => 'Service',
                'description' => 'Service pages and service categories.',
                'taxonomies' => ['service_category'],
                'is_public' => true,
                'hierarchical' => false,
                'publicly_queryable' => true,
                'supports' => ['title', 'editor', 'featured_image', 'banner_image', 'excerpt'],
                'base_slug' => ContentPermalink::baseSlug('services'),
                'url_mode' => ContentPermalink::urlMode('services'),
                'is_active' => ContentPermalink::isModuleEnabled('services'),
                'is_builtin' => true,
                'sort_order' => 3,
            ],
            [
                'post_type_key' => 'faqs',
                'plural_label' => 'FAQs',
                'singular_label' => 'FAQ',
                'description' => 'Frequently asked questions & answers.',
                'taxonomies' => ContentPermalink::isFaqCategoryEnabled() ? ['faq_category'] : [],
                'is_public' => false,
                'hierarchical' => false,
                'publicly_queryable' => false,
                'supports' => ['title', 'editor'],
                'base_slug' => 'faqs',
                'url_mode' => 'post_only',
                'is_active' => ContentPermalink::isModuleEnabled('faqs'),
                'is_builtin' => true,
                'sort_order' => 4,
            ],
            [
                'post_type_key' => 'testimonials',
                'plural_label' => 'Testimonials',
                'singular_label' => 'Testimonial',
                'description' => 'Client testimonials & reviews.',
                'taxonomies' => [],
                'is_public' => true,
                'hierarchical' => false,
                'publicly_queryable' => false,
                'supports' => ['title', 'editor', 'featured_image'],
                'base_slug' => 'testimonials',
                'url_mode' => 'post_only',
                'is_active' => ContentPermalink::isModuleEnabled('testimonials'),
                'is_builtin' => true,
                'sort_order' => 5,
            ],
        ];

        foreach ($postTypes as $pt) {
            AcfPostType::withTrashed()->firstOrCreate(
                ['post_type_key' => $pt['post_type_key']],
                $pt
            );
        }
    }
}


