<?php

namespace Pterodactyl\XDPanel\Http\Requests;

use Illuminate\Validation\Rule;
use Pterodactyl\XDPanel\Models\Plan;
use Pterodactyl\Http\Requests\Admin\AdminFormRequest;

class PlanFormRequest extends AdminFormRequest
{
    public function rules(): array
    {
        /** @var Plan|null $plan */
        $plan = $this->route('plan');

        return [
            'name' => 'required|string|min:2|max:64',
            'slug' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('platform_plans', 'slug')->ignore($plan?->id)],
            'tagline' => 'nullable|string|max:120',
            'price' => 'required|integer|min:0|max:100000000',
            'billing_period' => 'required|in:monthly,quarterly,yearly',
            'memory' => 'required|integer|min:128|max:1048576',
            'cpu' => 'required|integer|min:10|max:10000',
            'disk' => 'required|integer|min:256|max:10485760',
            'swap' => 'required|integer|min:-1|max:1048576',
            'io' => 'required|integer|between:10,1000',
            'databases' => 'required|integer|min:0|max:100',
            'backups' => 'required|integer|min:0|max:100',
            'allocations' => 'required|integer|min:0|max:100',
            'domains' => 'required|integer|min:0|max:100',
            'features' => 'nullable|string|max:2000',
            'sort' => 'nullable|integer|min:0|max:65535',
            'featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'egg_id' => 'nullable|integer|exists:eggs,id',
            'location_id' => 'nullable|integer|exists:locations,id',
            'node_id' => 'nullable|integer|exists:nodes,id',
            'server_name_template' => 'nullable|string|max:64',
        ];
    }

    public function attributes(): array
    {
        return [
            'price' => 'Price',
            'memory' => 'RAM',
            'cpu' => 'CPU',
            'disk' => 'Disk',
            'io' => 'Block IO weight',
            'allocations' => 'Ports',
            'domains' => 'Custom domains',
            'billing_period' => 'Billing period',
        ];
    }

    /**
     * Data siap simpan ke tabel platform_plans.
     */
    public function planData(): array
    {
        $data = $this->safe()->except(['features', 'featured', 'is_active', 'sort']);

        $features = collect(preg_split('/\r\n|\r|\n/', (string) $this->input('features', '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        return array_merge($data, [
            'features' => $features ?: null,
            'featured' => $this->boolean('featured'),
            'is_active' => $this->boolean('is_active'),
            'sort' => (int) $this->input('sort', 0),
        ]);
    }
}
