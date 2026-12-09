<?php

namespace Pterodactyl\XDPanel\Http\Requests;

use Carbon\CarbonImmutable;
use Pterodactyl\Http\Requests\Admin\AdminFormRequest;

class SubscriptionFormRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'plan_id' => 'required|integer|exists:platform_plans,id',
            'starts_at' => 'required|date',
            'no_expiry' => 'sometimes|boolean',
            'expires_at' => 'exclude_if:no_expiry,1|required|date|after:starts_at',
        ];
    }

    public function messages(): array
    {
        return [
            'plan_id.required' => 'Please choose a plan.',
            'plan_id.exists' => 'The selected plan does not exist.',
            'starts_at.required' => 'Enter a start date.',
            'expires_at.required' => 'Enter an expiry date, or tick "No expiry".',
            'expires_at.after' => 'The expiry date must be after the start date.',
        ];
    }

    public function attributes(): array
    {
        return [
            'plan_id' => 'plan',
            'starts_at' => 'start date',
            'expires_at' => 'expiry date',
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->input('starts_at'))->startOfDay();
    }

    /** Berlaku sampai akhir hari yang dipilih; null = tanpa batas waktu. */
    public function expiresAt(): ?CarbonImmutable
    {
        return $this->boolean('no_expiry') ? null : CarbonImmutable::parse($this->input('expires_at'))->endOfDay();
    }
}
