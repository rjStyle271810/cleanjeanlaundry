<?php

namespace App\Traits;

use App\Models\AcfField;
use App\Models\AcfFieldGroup;
use App\Models\AcfFieldValue;
use App\Services\AcfFieldManager;

trait HasCustomFields
{
    public function customFieldValues()
    {
        return $this->morphMany(AcfFieldValue::class, 'entity', 'entity_type', 'entity_id');
    }

    protected function acfEntityType(): string
    {
        return method_exists($this, 'getAcfEntityType') ? $this->getAcfEntityType() : get_class($this);
    }

    /**
     * Retrieve a custom field value for this entity (rjStyle ACF syntax).
     */
    public function get_field(string $name, $default = null)
    {
        $record = AcfFieldValue::where('entity_type', $this->acfEntityType())
            ->where('entity_id', $this->id)
            ->where('field_name', $name)
            ->first();

        if (!$record) {
            return $default;
        }

        $formatted = $record->formatted_value;
        if ($formatted === null) {
            return $default;
        }
        if ($record->field?->type === 'textarea' && is_string($formatted)) {
            return \App\Models\AcfField::formatTextarea($formatted, $record->field->options['new_lines'] ?? '');
        }
        return $formatted;
    }

    /**
     * Copy all saved ACF custom field values from another entity onto this entity.
     */
    public function copyCustomFieldsFrom($source): void
    {
        if (!$this->exists || !$source || !$source->exists) {
            return;
        }
        $sourceType = method_exists($source, 'getAcfEntityType') ? $source->getAcfEntityType() : get_class($source);
        $rows = AcfFieldValue::where('entity_type', $sourceType)
            ->where('entity_id', $source->id)
            ->get();
        foreach ($rows as $row) {
            $clone = $row->replicate();
            $clone->entity_type = $this->acfEntityType();
            $clone->entity_id = $this->id;
            $clone->save();
        }
    }

    /**
     * Update or set a custom field value.
     */
    public function update_field(string $name, $value, $fieldId = null)
    {
        // Auto-resolve field_id if not explicitly passed
        if ($fieldId === null) {
            $field = AcfField::where('name', $name)->first();
            if ($field) {
                $fieldId = $field->id;
            }
        }

        // Normalize boolean values to integer / string representation
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        } elseif (is_array($value) || is_object($value)) {
            // Re-index purely numeric-keyed lists to ensure clean JSON arrays [ ... ]
            if (is_array($value) && !empty($value)) {
                $allKeysNumeric = true;
                foreach (array_keys($value) as $k) {
                    if (!is_int($k) && !ctype_digit((string) $k)) {
                        $allKeysNumeric = false;
                        break;
                    }
                }
                if ($allKeysNumeric) {
                    $value = array_values($value);
                }
            }
            $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $record = AcfFieldValue::where('entity_type', $this->acfEntityType())
            ->where('entity_id', $this->id)
            ->where('field_name', $name)
            ->first();

        if ($record) {
            $record->update([
                'field_id' => $fieldId ?? $record->field_id,
                'value' => $value,
            ]);
            return $record;
        }

        return AcfFieldValue::create([
            'entity_type' => $this->acfEntityType(),
            'entity_id' => $this->id,
            'field_name' => $name,
            'field_id' => $fieldId,
            'value' => $value,
        ]);
    }

    /**
     * Sync an array of custom field inputs submitted from admin edit forms.
     */
    public function sync_custom_fields(array $acfInputs, array $presentFields = [], ?string $postType = null): void
    {
        // 1. Resolve matching field groups for this entity
        $matchingGroups = AcfFieldGroup::with(['fields.subFields'])
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->get()
            ->filter(fn ($group) => $group->matchesEntity($this, $postType ?? 'pages'));

        $groupIds = $matchingGroups->pluck('id');
        $knownFields = AcfField::whereIn('field_group_id', $groupIds)->get()->keyBy('name');

        // 2. Process submitted values
        foreach ($acfInputs as $fieldName => $value) {
            $field = $knownFields->get($fieldName) ?? AcfField::where('name', $fieldName)->first();
            $fieldType = $field?->type;

            $sanitized = AcfFieldManager::sanitizeFieldValue($value, $fieldType);
            $this->update_field($fieldName, $sanitized, $field?->id);
        }

        // 3. Clear any fields that were rendered on screen but not submitted (e.g. emptied repeaters/galleries)
        if (!empty($presentFields)) {
            foreach ($presentFields as $presentFieldName) {
                if (!array_key_exists($presentFieldName, $acfInputs)) {
                    $field = $knownFields->get($presentFieldName) ?? AcfField::where('name', $presentFieldName)->first();
                    $fieldType = $field?->type;
                    $emptyVal = in_array($fieldType, ['repeater', 'gallery', 'checkbox', 'flexible_content'], true) ? [] : null;
                    $this->update_field($presentFieldName, $emptyVal, $field?->id);
                }
            }
        }
    }

    /**
     * Delete a custom field value for this entity.
     */
    public function delete_field(string $name): bool
    {
        return (bool) AcfFieldValue::where('entity_type', $this->acfEntityType())
            ->where('entity_id', $this->id)
            ->where('field_name', $name)
            ->delete();
    }

    /**
     * Retrieve all custom field values for this entity keyed by field_name.
     */
    public function getAllCustomFields(): array
    {
        return AcfFieldValue::where('entity_type', $this->acfEntityType())
            ->where('entity_id', $this->id)
            ->with('field')
            ->get()
            ->mapWithKeys(fn ($record) => [$record->field_name => $record->formatted_value])
            ->all();
    }

    /**
     * Check if a custom field exists and is not empty.
     */
    public function has_field(string $name): bool
    {
        $val = $this->get_field($name);
        return !empty($val);
    }
}
