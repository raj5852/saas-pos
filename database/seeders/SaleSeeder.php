<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

class SaleSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(int $tenantId): void
    {
        $user = User::query()->where('tenant_id', $tenantId)->first();

        if ($user === null) {
            return;
        }

        Auth::login($user);

        $customer = Customer::query()
            ->where('tenant_id', $tenantId)
            ->where('is_default', true)
            ->first();

        $account = Account::query()
            ->where('tenant_id', $tenantId)
            ->where('is_enabled', true)
            ->orderBy('id')
            ->first();

        $products = Product::query()
            ->where('tenant_id', $tenantId)
            ->whereHas('inventory', fn ($query) => $query->where('available_stock', '>', 0))
            ->orderBy('id')
            ->get();

        if ($customer === null || $account === null || $products->isEmpty()) {
            return;
        }

        $saleDays = collect(range(1, 40))
            ->filter(fn (int $daysAgo): bool => $daysAgo % 2 === 1)
            ->map(fn (int $daysAgo): string => now()->subDays($daysAgo)->toDateString())
            ->sort()
            ->values();

        $productIndex = 0;

        Model::setEventDispatcher(app('events'));

        try {
            foreach ($saleDays as $date) {
                $product = $products[$productIndex % $products->count()];
                $productIndex++;

                $inventory = $product->inventory()->first();

                if ($inventory === null || $inventory->available_stock < 1) {
                    continue;
                }

                $mainSubQty = min(2, (int) $inventory->available_stock);
                $netAmount = $this->lineNetAmount($product, $mainSubQty);

                if ($netAmount <= 0) {
                    continue;
                }

                Order::record(
                    customer: $customer,
                    date: $date,
                    lines: [[
                        'product_id' => $product->id,
                        'main_sub_qty' => $mainSubQty,
                        'qty_in_text' => $mainSubQty.' '.$product->main_unit_name,
                        'price' => (float) $product->sale_price,
                        'net_amount' => $netAmount,
                    ]],
                    payments: [['account_id' => $account->id, 'amount' => $netAmount]],
                    walletPaid: 0,
                    discount: null,
                    isFlatDiscount: null,
                    discountAmount: 0,
                    note: null,
                );
            }
        } finally {
            Model::unsetEventDispatcher();
        }
    }

    private function lineNetAmount(Product $product, int $mainSubQty): float
    {
        $factor = (int) ($product->related_by_value ?? 1);

        if ($factor < 1) {
            $factor = 1;
        }

        return round((float) $product->sale_price * ($mainSubQty / $factor), 2);
    }
}
