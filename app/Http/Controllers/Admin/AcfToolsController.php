<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcfField;
use App\Models\AcfFieldGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcfToolsController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $fieldGroups = AcfFieldGroup::orderBy('title')->get();

        return view('admin.acf.tools', compact('fieldGroups'));
    }

    public function exportJson(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'group_ids' => 'required|array|min:1',
            'group_ids.*' => 'integer|exists:acf_field_groups,id',
        ]);

        $groups = AcfFieldGroup::with('allFields')
            ->whereIn('id', $validated['group_ids'])
            ->orderBy('sort_order')
            ->get();

        $payload = [
            'format' => 'sayo-acf-json',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'field_groups' => $groups->map(function (AcfFieldGroup $group) {
                $fieldsByParent = $group->allFields->groupBy(fn ($f) => $f->parent_id ?? 0);

                $serializeFields = function (int $parentId) use (&$serializeFields, $fieldsByParent): array {
                    return ($fieldsByParent->get($parentId) ?? collect())
                        ->sortBy('sort_order')
                        ->values()
                        ->map(function (AcfField $field) use (&$serializeFields) {
                            return [
                                'label' => $field->label,
                                'name' => $field->name,
                                'key' => $field->key,
                                'type' => $field->type,
                                'instructions' => $field->instructions,
                                'required' => (bool) $field->required,
                                'default_value' => $field->default_value,
                                'options' => $field->options,
                                'sort_order' => (int) $field->sort_order,
                                'sub_fields' => $serializeFields($field->id),
                            ];
                        })
                        ->all();
                };

                return [
                    'key' => $group->key,
                    'title' => $group->title,
                    'description' => $group->description,
                    'location_rules' => $group->location_rules,
                    'position' => $group->position,
                    'style' => $group->style,
                    'is_active' => (bool) $group->is_active,
                    'sort_order' => (int) $group->sort_order,
                    'fields' => $serializeFields(0),
                ];
            })->all(),
        ];

        $filename = 'acf-export-' . now()->format('Y-m-d-His') . '.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function importJson(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $request->validate([
            'import_file' => 'required|file|mimes:json,txt|max:5120',
        ]);

        $raw = file_get_contents($request->file('import_file')->getRealPath());
        $decoded = json_decode((string) $raw, true);

        if (!is_array($decoded)) {
            return back()->withErrors(['import_file' => 'Invalid JSON file.']);
        }

        // Support both wrapped {"field_groups": [...]} and raw array of groups
        $groupsData = isset($decoded['field_groups']) && is_array($decoded['field_groups'])
            ? $decoded['field_groups']
            : (array_is_list($decoded) ? $decoded : []);

        if (empty($groupsData)) {
            return back()->withErrors(['import_file' => 'No field groups found in JSON file.']);
        }

        $imported = 0;

        DB::transaction(function () use ($groupsData, &$imported) {
            foreach ($groupsData as $gData) {
                if (!is_array($gData) || empty($gData['title'])) {
                    continue;
                }

                $key = !empty($gData['key']) ? (string) $gData['key'] : 'group_' . Str::slug($gData['title'], '_');
                $group = AcfFieldGroup::withTrashed()->where('key', $key)->first();
                if ($group && $group->trashed()) {
                    $group->restore();
                }

                $attrs = [
                    'title' => (string) $gData['title'],
                    'key' => $key,
                    'description' => $gData['description'] ?? null,
                    'location_rules' => $gData['location_rules'] ?? [],
                    'position' => $gData['position'] ?? 'normal',
                    'style' => $gData['style'] ?? 'default',
                    'is_active' => array_key_exists('is_active', $gData) ? (bool) $gData['is_active'] : true,
                    'sort_order' => (int) ($gData['sort_order'] ?? 0),
                ];

                if ($group) {
                    $group->update($attrs);
                    $group->allFields()->delete();
                } else {
                    $group = AcfFieldGroup::create($attrs);
                }

                $insertFields = function (array $fields, ?int $parentId = null) use (&$insertFields, $group) {
                    foreach ($fields as $idx => $fData) {
                        if (!is_array($fData) || empty($fData['label'])) {
                            continue;
                        }
                        $field = AcfField::create([
                            'field_group_id' => $group->id,
                            'parent_id' => $parentId,
                            'label' => (string) $fData['label'],
                            'name' => !empty($fData['name']) ? (string) $fData['name'] : Str::slug($fData['label'], '_'),
                            'key' => !empty($fData['key']) ? (string) $fData['key'] : 'field_' . uniqid(),
                            'type' => (string) ($fData['type'] ?? 'text'),
                            'instructions' => $fData['instructions'] ?? null,
                            'required' => (bool) ($fData['required'] ?? false),
                            'default_value' => $fData['default_value'] ?? null,
                            'options' => $fData['options'] ?? null,
                            'sort_order' => (int) ($fData['sort_order'] ?? $idx),
                        ]);

                        if (!empty($fData['sub_fields']) && is_array($fData['sub_fields'])) {
                            $insertFields($fData['sub_fields'], $field->id);
                        }
                    }
                };

                $insertFields((array) ($gData['fields'] ?? []));
                $imported++;
            }
        });

        return redirect()
            ->route('admin.acf.tools.index')
            ->with('success', "Imported {$imported} ACF field group(s) successfully.");
    }
}
