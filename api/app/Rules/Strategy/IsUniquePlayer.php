<?php

namespace App\Rules\Strategy;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IsUniquePlayer implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $asset_id = collect(request()->all()['assets'])->pluck('id')->toArray();
        $player_id = collect($value)->pluck('id')->toArray();

        $arr = array_merge($asset_id, $player_id);

        $output = array_diff_assoc(
            $arr,
            array_unique($arr)
        );

        if (count($output) > 0) {
            $commonTicker = implode(', ', $output);
            $fail("The tickers {$commonTicker} exists in both assets and players");
        }
    }
}
