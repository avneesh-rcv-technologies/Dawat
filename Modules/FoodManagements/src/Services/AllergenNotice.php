<?php

namespace Modules\FoodManagements\Services;

use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Modules\FoodManagements\Models\FoodFeature;
use Modules\FoodManagements\Models\FoodItem;
use Modules\Orders\Models\OrderItem;

class AllergenNotice
{
    public const RELATIONS = [
        ...FoodItemFeatureData::RELATIONS,
        'featureValues.feature.parent.description',
    ];

    public function forItem(?FoodItem $item): array
    {
        if (! $item) {
            return $this->information([]);
        }
        $item->loadMissing(self::RELATIONS);
        $names = [];
        foreach ($item->featureValues as $value) {
            $feature = $value->feature;
            if (! $feature || $feature->status !== 'A' || $feature->feature_type === 'G'
                || (int) $feature->restaurant_id !== (int) $item->restaurant_id
                || ($feature->display_on_product !== 'Y' && $feature->display_on_catalog !== 'Y')
                || ! $this->isAllergenFeature($feature)) {
                continue;
            }

            if ($value->variant_id) {
                $variant = $value->variant;
                if (! $variant || $variant->status !== 'A' || (int) $variant->feature_id !== (int) $feature->feature_id) {
                    continue;
                }
                // Only readable labels are used; a missing label never exposes a variant ID.
                $name = $variant->description?->getRawOriginal('description');
            } elseif ($feature->feature_type === 'C') {
                if (! in_array(strtolower(trim((string) $value->getRawOriginal('value'))), ['y', 'yes', '1', 'true'], true)) {
                    continue;
                }
                // A named checkbox under an Allergens group, e.g. Milk = Yes.
                $name = $feature->description?->getRawOriginal('name');
            } else {
                $name = $value->getRawOriginal('value');
            }
            $name = $this->text($name);
            if ($name !== '' && ! is_numeric($name) && ! in_array(strtolower($name), ['none', 'n/a', 'no', 'yes', 'true', 'false', '-', 'allergen', 'allergens', 'allergy', 'allergies', 'allergen information', 'allergy information'], true)) {
                $names[] = $name;
            }
        }

        return $this->information($names);
    }

    public function forOrderItem(OrderItem $item): array
    {
        // Do not substitute today's menu data for information absent from an older order.
        $snapshot = $item->allergen_snapshot;
        if (! is_array($snapshot) || ! is_array($snapshot['allergens'] ?? null)) {
            return ['allergens' => [], 'allergen_notice' => 'Allergen information was not recorded for this order item.',
                'allergen_information_status' => 'not_recorded'];
        }

        $information = $this->information($snapshot['allergens']);
        $savedNotice = $this->text($snapshot['allergen_notice'] ?? '');
        if ($savedNotice !== '') {
            $information['allergen_notice'] = $savedNotice;
        }

        return $information;
    }

    public function cartSummary(iterable $lines): array
    {
        $lines = collect($lines);
        $items = $lines->map(fn ($line) => $line->item)->filter(fn ($item) => $item instanceof FoodItem)->unique('id');
        (new ModelCollection($items->values()->all()))->loadMissing(self::RELATIONS);

        return $this->summary($lines->map(fn ($line) => $this->forItem($line->item instanceof FoodItem ? $line->item : null)));
    }

    public function summary(iterable $information): array
    {
        $information = collect($information);
        if ($information->isEmpty()) {
            return ['allergens' => [], 'allergen_notice' => null, 'allergen_information_status' => 'empty'];
        }
        if ($information->every(fn ($item) => ($item['allergen_information_status'] ?? null) === 'not_recorded')) {
            return ['allergens' => [], 'allergen_notice' => 'Allergen information was not recorded for this order.',
                'allergen_information_status' => 'not_recorded'];
        }
        $result = $this->information($information->flatMap(fn ($item) => $item['allergens'] ?? [])->all());
        if ($information->contains(fn ($item) => ($item['allergen_information_status'] ?? null) !== 'provided')) {
            $result['allergen_information_status'] = $result['allergens'] ? 'partial' : 'not_provided';
            if ($result['allergens']) {
                $result['allergen_notice'] .= ' Allergen information is unavailable for some items. Please check with the restaurant.';
            }
        }

        return $result;
    }

    private function information(array $names): array
    {
        $unique = [];
        foreach ($names as $name) {
            $name = $this->text($name);
            if ($name !== '') {
                $unique[mb_strtolower($name)] ??= $name;
            }
        }
        $names = array_values($unique);
        $readable = implode(', ', $names);

        return ['allergens' => $names,
            'allergen_notice' => $names ? 'Allergen information: '.$readable.(preg_match('/[.!?]$/u', $readable) ? '' : '.')
                : 'Allergen information has not been provided. Please check with the restaurant.',
            'allergen_information_status' => $names ? 'provided' : 'not_provided'];
    }

    private function isAllergenFeature(FoodFeature $feature): bool
    {
        if ($this->hasAllergenLabel($feature)) {
            return true;
        }
        $parent = $feature->parent;

        return $parent && $parent->status === 'A'
            && (int) $parent->restaurant_id === (int) $feature->restaurant_id && $this->hasAllergenLabel($parent);
    }

    private function hasAllergenLabel(FoodFeature $feature): bool
    {
        $code = preg_replace('/[^a-z0-9]+/', '_', strtolower((string) $feature->feature_code));
        $name = strtolower($this->text($feature->description?->getRawOriginal('name')));

        return (bool) preg_match('/(^|_)(allergens?|allergies|allergy)(_|$)/', $code)
            || in_array($name, ['allergen', 'allergens', 'allergy', 'allergies', 'allergen information', 'allergy information', 'allergen notice'], true);
    }

    private function text(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }
        $text = (string) $value;
        for ($i = 0; $i < 3; $i++) {
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $text = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $text);
        $text = preg_replace('/<[^>]+>/', ' ', $text);

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? '');
    }
}
