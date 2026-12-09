<?php

namespace App\Filament\Pages\Schemas;

use App\Services\OrderSmsTemplate;
use App\Services\SmsPartCounter;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontFamily;

class OrderSmsSettingSchema
{
    /**
     * @return list<Section>
     */
    public static function sections(): array
    {
        return [
            Section::make(__('Available placeholders'))
                ->description(__('Click a variable to copy it, then paste into the template below. Values are filled from each sale automatically.'))
                ->schema([
                    Grid::make([
                        'default' => 1,
                        'sm' => 2,
                        'xl' => 3,
                    ])->schema(self::placeholderEntries()),
                ])
                ->compact(),
            Section::make(__('Message template'))
                ->description(__('Sent to the customer after a successful sale. Bangla and English are supported; emojis are not allowed.'))
                ->schema([
                    Textarea::make('order_sms_template')
                        ->label(__('Order SMS'))
                        ->rows(7)
                        ->maxLength(1000)
                        ->live(debounce: 300)
                        ->required()
                        ->helperText(__('Long messages use multiple SMS credits per customer.'))
                        ->rules([
                            fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (! is_string($value) || ! SmsPartCounter::containsEmoji($value)) {
                                    return;
                                }

                                $fail(__('Emojis are not allowed in the SMS template.'));
                            },
                        ])
                        ->columnSpanFull(),
                    TextEntry::make('order_sms_live_preview')
                        ->label(__('Preview with sample data'))
                        ->state(function (Get $get): string {
                            $template = trim((string) ($get('order_sms_template') ?? ''));

                            if ($template === '') {
                                return __('Your message preview will appear here.');
                            }

                            return OrderSmsTemplate::renderSample($template);
                        })
                        ->fontFamily(FontFamily::Mono)
                        ->columnSpanFull(),
                    Grid::make(2)
                        ->schema([
                            TextEntry::make('order_sms_estimated_count')
                                ->label(__('Estimated SMS per order'))
                                ->badge()
                                ->state(function (Get $get): string {
                                    $template = (string) ($get('order_sms_template') ?? '');
                                    $parts = OrderSmsTemplate::estimatedParts($template);

                                    return $parts === 0 ? '—' : (string) $parts;
                                }),
                            TextEntry::make('order_sms_encoding_hint')
                                ->label(__('Encoding (preview)'))
                                ->state(function (Get $get): string {
                                    $template = trim((string) ($get('order_sms_template') ?? ''));

                                    if ($template === '') {
                                        return '—';
                                    }

                                    $sample = OrderSmsTemplate::renderSample($template);

                                    return SmsPartCounter::requiresUnicodeEncoding($sample)
                                        ? __('Unicode — up to 70 chars per part')
                                        : __('GSM — up to 160 chars per part');
                                }),
                        ]),
                ]),
        ];
    }

    /**
     * @return list<TextEntry>
     */
    private static function placeholderEntries(): array
    {
        $entries = [];

        foreach (OrderSmsTemplate::placeholders() as $index => $placeholder) {
            $entries[] = TextEntry::make("order_sms_placeholder_{$index}")
                ->label(__($placeholder['label']))
                ->state($placeholder['token'])
                ->fontFamily(FontFamily::Mono)
                ->copyable()
                ->copyMessage(__('Copied'))
                ->copyMessageDuration(1500);
        }

        return $entries;
    }
}
