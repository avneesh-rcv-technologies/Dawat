<?php

namespace Modules\WebPushNotification\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NotificationTemplate extends Model
{
    protected $table = 'webpush_notification_templates';

    protected $fillable = [
        'name',
        'subject',
        'body',
        'variables',
        'is_active',
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
    ];

    public static function normalizeVariables($variables): array
    {
        for ($depth = 0; is_string($variables) && $depth < 2; $depth++) {
            $variables = json_decode($variables, true, 512, JSON_THROW_ON_ERROR);
        }
        if ($variables === null) {
            return [];
        }
        if (! is_array($variables)) {
            throw new \InvalidArgumentException('Variables must be a JSON object or array.');
        }
        $normalized = [];
        foreach ($variables as $key => $value) {
            $name = is_string($key) ? $key : (is_array($value) ? ($value['name'] ?? '') : $value);
            if (! is_string($name) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $name)) {
                throw new \InvalidArgumentException('Each variable must have a valid name.');
            }
            $description = is_array($value) ? ($value['description'] ?? $name) : $value;
            if (! is_scalar($description)) {
                throw new \InvalidArgumentException('Variable descriptions must be text.');
            }
            $normalized[$name] = (string) $description;
        }

        return $normalized;
    }

    public function setVariablesAttribute($variables): void
    {
        $this->attributes['variables'] = json_encode(self::normalizeVariables($variables), JSON_THROW_ON_ERROR);
    }

    public function getVariablesAttribute($variables): array
    {
        return self::normalizeVariables($variables);
    }

    /**
     * Compile the template with the given variables.
     */
    public function compile(array $data): array
    {
        // Merge default + custom data
        $allVariables = array_merge(
            $data
        );

        return [
            'subject' => $this->replaceVariables($this->subject, $allVariables),
            'content' => $this->replaceVariables($this->body ?? '', $allVariables),
        ];
    }

    protected function replaceVariables(string $text, array $data): string
    {
        // Handle array loops {{#items}}...{{/items}}
        foreach ($data as $key => $value) {
            if (is_array($value) && $this->isAssocArray($value) === false) {

                // Indexed array → loop
                $pattern = "/{{#{$key}}}(.*?){{\/{$key}}}/s";
                if (preg_match($pattern, $text, $matches)) {
                    $block = $matches[1];
                    $rendered = '';

                    foreach ($value as $row) {
                        $rowBlock = $block;
                        if (is_array($row)) {
                            // Recursively replace inside the row
                            $rowBlock = $this->replaceVariables($rowBlock, $row);
                        } else {
                            // Handle scalar row (string, int, etc.) with {{.}}
                            $rowBlock = Str::replace('{{.}}', (string) $row, $rowBlock);
                        }

                        $rendered .= $rowBlock;
                    }

                    $text = preg_replace($pattern, $rendered, $text);
                }
            }
        }

        // Flatten associative arrays (billing_address.name → "123 Main St")
        $flatData = $this->dotFlatten($data);

        // Replace safe scalars only
        foreach ($flatData as $key => $value) {
            if (is_scalar($value)) {
                $text = preg_replace_callback('/{{\s*'.preg_quote($key, '/').'\s*}}/', fn () => (string) $value, $text);
            }
        }

        return $text;
    }

    /**
     * Flatten nested arrays into dot notation
     */
    protected function dotFlatten($data, string $prefix = ''): array
    {
        $results = [];

        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $newKey = $prefix === '' ? $key : $prefix.'.'.$key;
                $results = array_merge($results, $this->dotFlatten($value, $newKey));
            }
        } elseif (is_object($data)) {
            // Convert object → array
            if (method_exists($data, 'toArray')) {
                $arrayData = $data->toArray(); // Eloquent model
            } elseif ($data instanceof \JsonSerializable) {
                $arrayData = (array) $data->jsonSerialize();
            } else {
                $arrayData = get_object_vars($data);
            }

            foreach ($arrayData as $key => $value) {
                $newKey = $prefix === '' ? $key : $prefix.'.'.$key;
                $results = array_merge($results, $this->dotFlatten($value, $newKey));
            }
        } else {
            // scalar
            $results[$prefix] = $data;
        }

        return $results;
    }

    /**
     * Check if array is associative
     */
    protected function isAssocArray(array $array): bool
    {
        if (empty($array)) {
            return false; // empty array is not associative
        }

        // If all keys are integers, treat as indexed
        return count(array_filter(array_keys($array), 'is_string')) > 0;
    }

    /**
     * Get all available variables with descriptions (custom + default)
     */
    public function getAvailableVariables(): array
    {
        return $this->variables;
    }
}
