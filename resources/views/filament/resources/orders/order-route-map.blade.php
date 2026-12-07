<div>
@php
    use App\Support\GoogleMapsRouteHelper;

    $record = $getRecord();
    if ($record instanceof \App\Models\DeliveryTask) {
        $task = $record;
        $order = $record->order;
    } else {
        $order = $record;
        $task = $order?->deliveryTask ?? $order?->deliveryTasks?->last();
    }

    $order?->loadMissing(['deliveryTasks.deliveryEmployee', 'deliveryTasks.pickups.pharmacy', 'orderItems.pharmacy', 'customer']);
    $task?->loadMissing(['deliveryEmployee', 'pickups.pharmacy', 'order.customer']);

    $custLat = GoogleMapsRouteHelper::parseCoordinate($order?->address_latitude ?? ($order?->delivery_address_snapshot['latitude'] ?? null));
    $custLng = GoogleMapsRouteHelper::parseCoordinate($order?->address_longitude ?? ($order?->delivery_address_snapshot['longitude'] ?? null));
    $customerPinUrl = GoogleMapsRouteHelper::buildPinUrl($custLat, $custLng);

    $pickups = $task?->pickups ?? collect();
    $pharmacyPoints = [];

    if ($pickups->isNotEmpty()) {
        foreach ($pickups as $idx => $pickup) {
            $pharm = $pickup->pharmacy;
            $pLat = GoogleMapsRouteHelper::parseCoordinate($pharm?->latitude);
            $pLng = GoogleMapsRouteHelper::parseCoordinate($pharm?->longitude);
            $pharmacyPoints[] = [
                'name' => $pharm?->name ?? 'صيدلية معتمدة',
                'seq' => $pickup->stop_sequence ?? ($idx + 1),
                'lat' => $pLat,
                'lng' => $pLng,
                'phone' => $pharm?->phone,
                'address' => $pharm?->address,
                'status' => $pickup->status ?? 'pending',
                'google_maps_pin_url' => GoogleMapsRouteHelper::buildPinUrl($pLat, $pLng),
            ];
        }
    } elseif ($order && $order->relationLoaded('orderItems')) {
        $uniquePharmacies = $order->orderItems->map(fn ($item) => $item->pharmacy)->filter()->unique('id')->values();
        foreach ($uniquePharmacies as $idx => $pharm) {
            $pLat = GoogleMapsRouteHelper::parseCoordinate($pharm->latitude);
            $pLng = GoogleMapsRouteHelper::parseCoordinate($pharm->longitude);
            $pharmacyPoints[] = [
                'name' => $pharm->name ?? 'صيدلية معتمدة',
                'seq' => $idx + 1,
                'lat' => $pLat,
                'lng' => $pLng,
                'phone' => $pharm->phone,
                'address' => $pharm->address,
                'status' => 'confirmed',
                'google_maps_pin_url' => GoogleMapsRouteHelper::buildPinUrl($pLat, $pLng),
            ];
        }
    }

    $driverLat = null;
    $driverLng = null;
    $driverUpdatedAt = null;
    $driverName = $task?->deliveryEmployee?->name ?? null;
    $driverPhone = $task?->deliveryEmployee?->phone ?? null;

    if ($task) {
        $live = \Illuminate\Support\Facades\Cache::get("delivery_task:{$task->id}:driver_location");
        if (! $live && isset($task->delivery_location['driver_live_location'])) {
            $live = $task->delivery_location['driver_live_location'];
        }
        if (is_array($live)) {
            $driverLat = GoogleMapsRouteHelper::parseCoordinate($live['latitude'] ?? null);
            $driverLng = GoogleMapsRouteHelper::parseCoordinate($live['longitude'] ?? null);
            $driverUpdatedAt = $live['updated_at'] ?? null;
        }
    }

    $driverPinUrl = GoogleMapsRouteHelper::buildPinUrl($driverLat, $driverLng);
    $googleMapsRouteUrl = GoogleMapsRouteHelper::buildRouteUrl($driverLat, $driverLng, $pharmacyPoints, $custLat, $custLng);

    $verifiedPharmaciesCount = collect($pharmacyPoints)->filter(fn (array $p) => $p['lat'] !== null && $p['lng'] !== null)->count();
    $custAddressText = trim(implode(' — ', array_filter([
        $order?->address_governorate ?? ($order?->delivery_address_snapshot['governorate'] ?? null),
        $order?->address_district ?? ($order?->delivery_address_snapshot['district'] ?? null),
        $order?->address_description ?? ($order?->delivery_address_snapshot['description'] ?? ($order?->delivery_address_snapshot['street'] ?? null)),
    ])));
@endphp

    <div class="space-y-4">
        <!-- ترويسة غرفة العمليات وفتح المسار الكامل في Google Maps -->
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 bg-gray-50 dark:bg-gray-800/60 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <span class="inline-flex p-2.5 bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                </span>
                <div>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white">مسار التوصيل الميداني الحقيقي (خرائط Google)</h4>
                    <p class="text-xs text-gray-500">
                        تغطية الإحداثيات الحقيقية: الصيدليات ({{ $verifiedPharmaciesCount }}/{{ count($pharmacyPoints) }})
                        • العميل ({{ $customerPinUrl ? 'مؤكد' : 'غير محدد' }})
                        • الكابتن ({{ $driverPinUrl ? 'بث GPS مباشر' : 'بانتظار البث' }})
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($googleMapsRouteUrl)
                    <a href="{{ $googleMapsRouteUrl }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                        فتح المسار الكامل في خرائط Google
                    </a>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-amber-700 bg-amber-50 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800 rounded-lg">
                        لا تتوفر إحداثيات GPS حقيقية كافية لبناء المسار التلقائي
                    </span>
                @endif

                @if($customerPinUrl)
                    <a href="{{ $customerPinUrl }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 rounded-lg shadow-sm transition">
                        موقع العميل (Pin)
                    </a>
                @endif
            </div>
        </div>

        <!-- خط سير الرحلة الحقيقي خطوة بخطوة -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <!-- بطاقة السائق -->
            <div class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/20 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-amber-800 dark:text-amber-300">1. كابتن التوصيل</span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full {{ $driverPinUrl ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                        {{ $driverPinUrl ? 'GPS متصل' : 'بانتظار الإشارة' }}
                    </span>
                </div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $driverName ?? 'لم يُسند كابتن بعد' }}</p>
                @if($driverPhone)
                    <p class="text-xs text-gray-500" dir="ltr">{{ $driverPhone }}</p>
                @endif
                @if($driverPinUrl)
                    <p class="text-[11px] font-mono text-gray-600 dark:text-gray-300">{{ number_format($driverLat, 6) }}, {{ number_format($driverLng, 6) }}</p>
                    @if($driverUpdatedAt)
                        <p class="text-[11px] text-gray-400">آخر تحديث: {{ $driverUpdatedAt }}</p>
                    @endif
                    <a href="{{ $driverPinUrl }}" target="_blank" rel="noopener noreferrer" class="inline-block text-xs font-bold text-blue-600 hover:underline">
                        عرض موقع الكابتن في خرائط Google
                    </a>
                @else
                    <p class="text-xs text-gray-500">لم يرسل الكابتن إحداثيات GPS حية لهذه المهمة حتى الآن.</p>
                @endif
            </div>

            <!-- بطاقة محطات الصيدليات -->
            <div class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/50 dark:bg-emerald-950/20 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">2. محطات الصيدليات ({{ count($pharmacyPoints) }})</span>
                </div>
                @forelse($pharmacyPoints as $stop)
                    <div class="p-2 bg-white dark:bg-gray-900/50 rounded-lg border border-emerald-100 dark:border-emerald-900/40 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-gray-900 dark:text-white">محطة {{ $stop['seq'] }}: {{ $stop['name'] }}</span>
                            <span class="text-[11px] text-gray-500">{{ $stop['status'] }}</span>
                        </div>
                        @if(!empty($stop['address']))
                            <p class="text-gray-500">{{ $stop['address'] }}</p>
                        @endif
                        @if($stop['google_maps_pin_url'])
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] text-gray-500">{{ number_format($stop['lat'], 6) }}, {{ number_format($stop['lng'], 6) }}</span>
                                <a href="{{ $stop['google_maps_pin_url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-blue-600 hover:underline">
                                    فتح الخريطة
                                </a>
                            </div>
                        @else
                            <span class="text-amber-600 font-medium">لم تُسجل إحداثيات الصيدلية بعد</span>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-gray-500">لا توجد محطات صيدليات مرتبطة بعد.</p>
                @endforelse
            </div>

            <!-- بطاقة موقع العميل -->
            <div class="p-3.5 rounded-xl border border-blue-200 dark:border-blue-800/60 bg-blue-50/50 dark:bg-blue-950/20 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-blue-800 dark:text-blue-300">3. وجهة التسليم (العميل)</span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full {{ $customerPinUrl ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' }}">
                        {{ $customerPinUrl ? 'إحداثيات مؤكدة' : 'عنوان نصي فقط' }}
                    </span>
                </div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $order?->customer?->name ?? 'العميل' }}</p>
                @if($custAddressText !== '')
                    <p class="text-xs text-gray-600 dark:text-gray-300">{{ $custAddressText }}</p>
                @endif
                @if($customerPinUrl)
                    <p class="text-[11px] font-mono text-gray-600 dark:text-gray-300">{{ number_format($custLat, 6) }}, {{ number_format($custLng, 6) }}</p>
                    <a href="{{ $customerPinUrl }}" target="_blank" rel="noopener noreferrer" class="inline-block text-xs font-bold text-blue-600 hover:underline">
                        عرض موقع العميل في خرائط Google
                    </a>
                @else
                    <p class="text-xs text-amber-600">لم يحدد العميل إحداثيات GPS في هذا العنوان.</p>
                @endif
            </div>
        </div>
    </div>
</div>
