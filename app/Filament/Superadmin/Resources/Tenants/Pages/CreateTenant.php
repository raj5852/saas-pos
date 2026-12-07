<?php

namespace App\Filament\Superadmin\Resources\Tenants\Pages;

use App\Filament\Superadmin\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return Tenant::provision($data);
    }
}
