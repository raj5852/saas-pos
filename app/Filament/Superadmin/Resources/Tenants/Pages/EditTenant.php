<?php

namespace App\Filament\Superadmin\Resources\Tenants\Pages;

use App\Filament\Superadmin\Resources\Tenants\Actions\ImpersonateTenantAction;
use App\Filament\Superadmin\Resources\Tenants\TenantResource;
use App\Models\Setting;
use App\Models\Tenant;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Tenant $tenant */
        $tenant = $this->getRecord();

        $setting = Setting::query()
            ->withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->first();

        $user = $tenant->shopUser;

        return [
            ...$data,
            'admin_email' => $user?->email,
            'address' => $setting?->address,
            'phone' => $setting?->phone,
            'sms_count' => (int) ($setting?->sms_count ?? 0),
            'ai_credit' => (int) ($setting?->ai_credit ?? 0),
            'whatsapp_number' => $tenant->tenantInfo?->whatsapp_number,
            'note' => $tenant->tenantInfo?->note,
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Tenant $record */
        $record->syncShopDetails($data);

        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            ImpersonateTenantAction::make(),
            DeleteAction::make(),
        ];
    }
}
