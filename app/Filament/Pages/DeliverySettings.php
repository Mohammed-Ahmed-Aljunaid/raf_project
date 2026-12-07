<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\Pharmacy\SubmitPharmacyOfferAction;
use App\Enums\UserRole;
use App\Models\SystemSetting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * DeliverySettings
 *
 * شاشة ضبط معادلات رسوم التوصيل والسياسات والمهل الزمنية ديناميكياً.
 * مخصصة حصرياً لمدير النظام (Admin).
 */
class DeliverySettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'إعدادات التوصيل والسياسات';

    protected static ?string $title = 'محرك رسوم التوصيل والسياسات التشغيلية';

    protected static ?string $navigationGroup = 'الإعدادات العامة والكتالوج المركزي';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.delivery-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(UserRole::Admin->value) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'base_delivery_fee' => SystemSetting::get('base_delivery_fee', 800.0),
            'extra_pickup_stop_fee' => SystemSetting::get('extra_pickup_stop_fee', 400.0),
            'km_rate' => SystemSetting::get('km_rate', 100.0),
            'included_km' => SystemSetting::get('included_km', 3.0),
            'urgent_priority_fee' => SystemSetting::get('urgent_priority_fee', 500.0),
            'near_expiry_threshold_days' => SystemSetting::get('near_expiry_threshold_days', 180),
            'cancellation_fee_percentage' => SystemSetting::get('cancellation_fee_percentage', 100.0),
            'pharmacy_offer_timeout_minutes' => SystemSetting::get('pharmacy_offer_timeout_minutes', SubmitPharmacyOfferAction::OFFER_VALIDITY_MINUTES),
            'reservation_timeout_minutes' => SystemSetting::get('reservation_timeout_minutes', 20),
            'customer_response_timeout_minutes' => SystemSetting::get('customer_response_timeout_minutes', 15),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معادلة تسعير التوصيل (Delivery Fee Engine - البند 80)')
                    ->description('تحديد القيم المالية المعتمدة لاحتساب تكلفة التوصيل اللحظي للعملاء بالريال اليمني.')
                    ->schema([
                        Forms\Components\TextInput::make('base_delivery_fee')
                            ->label('الرسوم الأساسية للتوصيل (Base Fee)')
                            ->numeric()
                            ->prefix('ر.ي')
                            ->required(),

                        Forms\Components\TextInput::make('extra_pickup_stop_fee')
                            ->label('رسوم كل صيدلية إضافية (Per Extra Pharmacy Stop)')
                            ->numeric()
                            ->prefix('ر.ي')
                            ->required(),

                        Forms\Components\TextInput::make('km_rate')
                            ->label('تسعيرة الكيلومتر الإضافي (Per KM Rate)')
                            ->numeric()
                            ->prefix('ر.ي')
                            ->required(),

                        Forms\Components\TextInput::make('included_km')
                            ->label('المسافة المجانية المشمولة في الرسوم الأساسية (كم)')
                            ->numeric()
                            ->suffix('كم')
                            ->required(),

                        Forms\Components\TextInput::make('urgent_priority_fee')
                            ->label('علاوة الطلب المستعجل الفوري')
                            ->numeric()
                            ->prefix('ر.ي')
                            ->required(),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('السياسات التشغيلية والرقابة الدوائية (البنود 51-52 و 60)')
                    ->schema([
                        Forms\Components\TextInput::make('near_expiry_threshold_days')
                            ->label('الحد الأدنى المقبول لصلاحية الدواء (بالأيام)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->suffix('يوم')
                            ->helperText('أي دواء تنتهي صلاحيته في فترة أقل من هذا الحد (افتراضياً 180 يوماً = 6 أشهر) يُعد Near-Expiry ويتطلب مراجعة.')
                            ->required(),

                        Forms\Components\TextInput::make('cancellation_fee_percentage')
                            ->label('نسبة الاستقطاع من رسوم التوصيل عند الإلغاء المتأخر (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->helperText('النسبة المستقطعة من رسوم التوصيل عند إلغاء الطلب بعد تأكيده أو بدء التجهيز (100% = احتجاز كامل رسوم التوصيل).')
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('المهل الزمنية للاستجابة السريعة (Timeouts - البنود 70-72)')
                    ->schema([
                        Forms\Components\TextInput::make('pharmacy_offer_timeout_minutes')
                            ->label('مهلة سريان عرض سعر الصيدلية (بالدقائق)')
                            ->numeric()
                            ->integer()
                            ->minValue(5)
                            ->maxValue(10080)
                            ->suffix('دقيقة')
                            ->helperText('الافتراضي 1440 دقيقة (24 ساعة) ويُطبَّق فورياً على العروض الواردة والمقدمة.')
                            ->required(),

                        Forms\Components\TextInput::make('reservation_timeout_minutes')
                            ->label('مهلة حجز الصيدلية للأدوية بعد التأكيد (بالدقائق)')
                            ->numeric()
                            ->integer()
                            ->minValue(5)
                            ->suffix('دقيقة')
                            ->required(),

                        Forms\Components\TextInput::make('customer_response_timeout_minutes')
                            ->label('مهلة رد العميل على مقترحات البدائل أو التعديل (بالدقائق)')
                            ->numeric()
                            ->integer()
                            ->minValue(5)
                            ->suffix('دقيقة')
                            ->required(),
                    ])
                    ->columns(3),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            $group = match (true) {
                str_contains($key, 'fee') || str_contains($key, 'km') => 'delivery',
                str_contains($key, 'timeout') => 'deadlines',
                default => 'policies',
            };

            SystemSetting::set($key, $value, $group, is_numeric($value) ? 'numeric' : 'string');
        }

        Notification::make()
            ->title('تم حفظ وتطبيق الإعدادات بنجاح')
            ->body('تم تحديث معادلات تسعير التوصيل والسياسات التشغيلية فورياً على كامل المنصة.')
            ->success()
            ->send();
    }
}
