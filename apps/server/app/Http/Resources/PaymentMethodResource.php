<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\PaymentMethod
 */
class PaymentMethodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $rawAccount = (string) $this->account_number;
        $maskedAccount = strlen($rawAccount) >= 4 ? '****' . substr($rawAccount, -4) : '****';

        return [
            'id' => (int) $this->id,
            'account_holder_name' => $this->account_holder_name,
            'bank_name' => $this->bank_name,
            'masked_account_number' => $maskedAccount,
            'sort_code' => $this->sort_code,
            'is_default' => (bool) $this->is_default,
            'created_at' => $this->created_at ? Carbon::parse($this->created_at)->toIso8601String() : null,
        ];
    }
}
