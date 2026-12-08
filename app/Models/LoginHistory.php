<?php

namespace App\Models;

use App\Enums\LoginHistoryStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\LoginHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'browser',
    'device',
    'status',
])]
class LoginHistory extends Model
{
    /** @use HasFactory<LoginHistoryFactory> */
    use BelongsToTenant, HasFactory;

    public static function record(User $user, LoginHistoryStatus $status): void
    {
        if ($user->tenant_id === null || $user->is_superadmin || User::isImpersonating()) {
            return;
        }

        $dedupeKey = 'login_history.'.$user->id.'.'.$status->value;

        if (request()->attributes->get($dedupeKey) === true) {
            return;
        }

        request()->attributes->set($dedupeKey, true);

        $summary = user_agent_summary(request()->userAgent());

        $entry = new static([
            'user_id' => $user->id,
            'browser' => $summary['browser'],
            'device' => $summary['device'],
            'status' => $status,
        ]);
        $entry->tenant_id = $user->tenant_id;
        $entry->save();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LoginHistoryStatus::class,
        ];
    }
}
