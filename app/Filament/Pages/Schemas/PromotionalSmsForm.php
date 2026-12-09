<?php

namespace App\Filament\Pages\Schemas;

use App\Models\Customer;
use App\Models\Setting;
use App\Services\SmsPartCounter;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PromotionalSmsForm
{
    public static function availableSmsBalance(): string
    {
        return (string) Setting::current()->sms_count;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        TextEntry::make('available_sms')
                            ->label(__('Available SMS'))
                            ->state(fn (): string => self::availableSmsBalance()),
                        Select::make('customer_ids')
                            ->label(__('Customers'))
                            ->multiple()
                            ->live()
                            ->searchable()
                            ->preload()
                            ->options(fn (): array => self::customerOptions())
                            ->getSearchResultsUsing(fn (?string $search): array => self::customerOptions($search))
                            ->getOptionLabelsUsing(fn (array $values): array => self::customerLabels($values))
                            ->placeholder(__('Search customers…'))
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label(__('SMS body'))
                            ->placeholder(__('Your message…'))
                            ->rows(4)
                            ->maxLength(500)
                            ->live(debounce: 300)
                            ->required()
                            ->rules([
                                fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (! is_string($value) || ! SmsPartCounter::containsEmoji($value)) {
                                        return;
                                    }

                                    $fail('Emojis are not allowed in the SMS body.');
                                },
                            ])
                            ->columnSpanFull(),
                        TextEntry::make('sms_usage_hint')
                            ->label(__('SMS needed'))
                            ->state(function (Get $get): string {
                                $body = (string) ($get('body') ?? '');
                                $customerIds = $get('customer_ids');
                                $recipientCount = is_array($customerIds) ? count($customerIds) : 0;

                                return SmsPartCounter::hint($body, $recipientCount);
                            })
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->compact(),
            ]);
    }

    /**
     * @return Builder<Customer>
     */
    public static function eligibleCustomersQuery(): Builder
    {
        return Customer::query()
            ->excludingDefault()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->orderBy('name');
    }

    /**
     * @return list<string>
     */
    public static function eligibleCustomerUuids(): array
    {
        return self::eligibleCustomersQuery()
            ->pluck('uuid')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public static function customerOptions(?string $search = null): array
    {
        return self::eligibleCustomersQuery()
            ->when(
                filled($search),
                fn (Builder $query): Builder => $query->where('name', 'like', '%'.$search.'%'),
            )
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Customer $customer): array => [
                $customer->uuid => self::customerOptionLabel($customer),
            ])
            ->all();
    }

    /**
     * @param  list<string>  $uuids
     * @return array<string, string>
     */
    public static function customerLabels(array $uuids): array
    {
        if ($uuids === []) {
            return [];
        }

        return Customer::query()
            ->whereIn('uuid', $uuids)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Customer $customer): array => [
                $customer->uuid => self::customerOptionLabel($customer),
            ])
            ->all();
    }

    public static function customerOptionLabel(Customer $customer): string
    {
        $phone = trim((string) $customer->phone);

        return filled($phone)
            ? "{$customer->name} ({$phone})"
            : $customer->name;
    }
}
