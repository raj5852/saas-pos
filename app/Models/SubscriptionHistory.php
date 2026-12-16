<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Database\Factories\SubscriptionHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['months', 'monthly_cost', 'total', 'previous_end_date', 'end_date'])]
class SubscriptionHistory extends Model
{
    /** @use HasFactory<SubscriptionHistoryFactory> */
    use BelongsToTenant;

    use HasFactory;

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public static function revenue(?Carbon $start = null, ?Carbon $end = null): float
    {
        $query = static::query();

        if ($start !== null) {
            $query->where('created_at', '>=', $start);
        }

        if ($end !== null) {
            $query->where('created_at', '<=', $end);
        }

        return round((float) $query->sum('total'), 2);
    }

    /**
     * @return list<float>
     */
    public static function monthlyRevenue(int $year): array
    {
        $driver = static::query()->getConnection()->getDriverName();

        $monthExpression = match ($driver) {
            'sqlite' => "CAST(strftime('%m', created_at) AS INTEGER)",
            'pgsql' => 'EXTRACT(MONTH FROM created_at)::integer',
            default => 'MONTH(created_at)',
        };

        $byMonth = static::query()
            ->whereYear('created_at', $year)
            ->selectRaw("{$monthExpression} as month, SUM(total) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $months[] = round((float) ($byMonth[$month] ?? 0), 2);
        }

        return $months;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'monthly_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'previous_end_date' => 'date',
            'end_date' => 'date',
        ];
    }
}
