<?php

namespace App\Support;

use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\CustomPostEntry;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Page;
use App\Models\SectionPost;
use App\Models\Service;
use App\Models\Term;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModuleOrdering
{
    public static function applyFrontendOrder(Builder $query, string $module): Builder
    {
        $model = $query->getModel();
        $table = $model->getTable();
        $hasPublishedAt = in_array($table, ['pages', 'services', 'section_posts', 'faqs', 'custom_post_entries'], true);
        $dateExpr = $hasPublishedAt ? "COALESCE({$table}.published_at, {$table}.created_at)" : "{$table}.created_at";

        if (self::isReorderEnabledForTarget($module)) {
            return $query->orderBy("{$table}.sort_order", 'asc')
                ->orderByRaw("{$dateExpr} DESC")
                ->orderByDesc("{$table}.id");
        }

        return $query->orderByRaw("{$dateExpr} DESC")->orderByDesc("{$table}.id");
    }

    public static function applyAdminListSort(Builder $query, Request $request, string $module, array $sortableColumns): Builder
    {
        $sort = trim((string) $request->query('sort', ''));
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sort !== '' && isset($sortableColumns[$sort])) {
            return $query->orderBy($sortableColumns[$sort], $dir)->orderByDesc('id');
        }

        return self::applyFrontendOrder($query, $module);
    }

    public static function reorder(string $module, array $orderedIds): void
    {
        $baseQuery = self::moduleQuery($module);
        if (!$baseQuery) {
            return;
        }

        $orderedIds = array_values(array_unique(array_map('intval', $orderedIds)));
        if (empty($orderedIds)) {
            return;
        }

        DB::transaction(function () use ($baseQuery, $orderedIds) {
            $model = (clone $baseQuery)->getModel();
            $table = $model->getTable();
            $hasPublishedAt = in_array($table, ['pages', 'services', 'section_posts', 'faqs', 'custom_post_entries'], true);
            $dateExpr = $hasPublishedAt ? "COALESCE({$table}.published_at, {$table}.created_at)" : "{$table}.created_at";
            $allIds = (clone $baseQuery)->orderBy("{$table}.sort_order", 'asc')->orderByRaw("{$dateExpr} DESC")->orderByDesc("{$table}.id")->pluck('id')->all();
            $validSet = array_flip($allIds);
            $submitted = array_values(array_filter($orderedIds, fn ($id) => isset($validSet[$id])));
            if (empty($submitted)) {
                return;
            }

            $submittedSet = array_flip($submitted);
            $slotIndices = [];
            foreach ($allIds as $idx => $id) {
                if (isset($submittedSet[$id])) {
                    $slotIndices[] = $idx;
                }
            }

            foreach ($slotIndices as $pos => $slotIdx) {
                if (isset($submitted[$pos])) {
                    $allIds[$slotIdx] = $submitted[$pos];
                }
            }

            foreach ($allIds as $index => $id) {
                (clone $baseQuery)->where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });
    }

    public static function sortUrl(Request $request, string $column): string
    {
        $currentSort = (string) $request->query('sort', '');
        $currentDir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $nextDir = ($currentSort === $column && $currentDir === 'asc') ? 'desc' : 'asc';

        return $request->fullUrlWithQuery([
            'sort' => $column,
            'dir' => $nextDir,
            'page' => 1,
        ]);
    }

    public static function sortIconClass(Request $request, string $column): string
    {
        $currentSort = (string) $request->query('sort', '');
        if ($currentSort !== $column) {
            return 'fa-solid fa-sort opacity-50';
        }

        $currentDir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        return $currentDir === 'asc' ? 'fa-solid fa-sort-up' : 'fa-solid fa-sort-down';
    }

    public static function isReorderEnabledForTarget(string $target): bool
    {
        $module = match ($target) {
            'blog_categories', 'blog_tags' => 'blog',
            'service_categories' => 'services',
            'faq_categories' => 'faqs',
            default => $target,
        };

        return ContentPermalink::isReorderEnabled($module);
    }

    protected static function moduleQuery(string $module): ?Builder
    {
        return match (true) {
            $module === 'pages' => Page::withoutTrashed(),
            $module === 'services' => Service::withoutTrashed(),
            $module === 'faqs' => Faq::withoutTrashed(),
            $module === 'blog_categories' => BlogCategory::withoutTrashed(),
            $module === 'blog_tags' => BlogTag::withoutTrashed(),
            $module === 'service_categories' => Term::withoutTrashed()->where('taxonomy', 'service_category'),
            $module === 'faq_categories' => FaqCategory::withoutTrashed(),
            in_array($module, ['banners', 'blog', 'testimonials'], true) => SectionPost::withoutTrashed()->where('kind', $module),
            str_starts_with($module, 'cpt_') => CustomPostEntry::withoutTrashed()->where('post_type_key', substr($module, 4)),
            default => null,
        };
    }
}

