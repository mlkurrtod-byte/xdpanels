<?php

namespace Pterodactyl\XDPanel\Http\Requests\Domains;

use Pterodactyl\Models\Permission;
use Pterodactyl\Contracts\Http\ClientPermissionsRequest;
use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

// XD Panel: izin endpoint custom domain. Owner & admin selalu lolos; subuser butuh izin domain.*.

class UpdateDomainRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permission::ACTION_DOMAIN_UPDATE;
    }

    public function rules(): array
    {
        return [
            'allocation_id' => 'sometimes|nullable|integer',
            'force_https' => 'sometimes|boolean',
            'hsts' => 'sometimes|boolean',
        ];
    }
}
