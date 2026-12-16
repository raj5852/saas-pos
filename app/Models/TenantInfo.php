<?php

namespace App\Models;

use Database\Factories\TenantInfoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['whatsapp_number', 'note'])]
class TenantInfo extends Model
{
    /** @use HasFactory<TenantInfoFactory> */
    use HasFactory;

    /**
     * @param  array{whatsapp_number?: string|null, note?: string|null}  $data
     * @return array{whatsapp_number: ?string, note: ?string}
     */
    public static function attributesFrom(array $data): array
    {
        $number = trim((string) ($data['whatsapp_number'] ?? ''));
        $note = trim((string) ($data['note'] ?? ''));

        return [
            'whatsapp_number' => $number === '' ? null : $number,
            'note' => $note === '' ? null : $note,
        ];
    }

    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp_number);

        if ($digits === null || $digits === '') {
            return null;
        }

        return 'https://wa.me/'.$digits;
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
