<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CrudFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $resourceKey = (string) $this->route('resource');
        $config = config("erp_resources.{$resourceKey}");

        if (! $config) {
            return [];
        }

        $recordId = $this->route('id') ?? 'NULL';
        $rules = [];

        foreach ($config['fields'] as $field) {
            if (! empty($field['rules'])) {
                $rules[$field['name']] = str_replace('{id}', (string) $recordId, $field['rules']);
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        $resourceKey = (string) $this->route('resource');
        $config = config("erp_resources.{$resourceKey}", []);
        $attrs = [];

        foreach ($config['fields'] ?? [] as $field) {
            $attrs[$field['name']] = $field['label'];
        }

        return $attrs;
    }

    protected function prepareForValidation(): void
    {
        $resourceKey = (string) $this->route('resource');
        $config = config("erp_resources.{$resourceKey}", []);
        $checkboxDefaults = [];

        foreach ($config['fields'] ?? [] as $field) {
            if (($field['type'] ?? '') === 'checkbox') {
                $checkboxDefaults[$field['name']] = $this->boolean($field['name']);
            }
        }

        if (! empty($checkboxDefaults)) {
            $this->merge($checkboxDefaults);
        }
    }
}
