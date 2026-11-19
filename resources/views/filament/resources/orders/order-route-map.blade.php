<div>
@php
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

    $custLat = $order?->address_latitude ? (float)$order->address_latitude : ($order?->delivery_address_snapshot['latitude'] ?? 15.354890);
    $custLng = $order?->address_longitude ? (float)$order->address_longitude : ($order?->delivery_address_snapshot['longitude'] ?? 44.208120);

    $pickups = $task?->pickups ?? collect();

    $pharmacyPoints = [];
    if ($pickups->isNotEmpty()) {
        foreach ($pickups as $idx => $pickup) {
            $pharm = $pickup->pharmacy;
            $pLat = $pharm?->latitude ? (float)$pharm->latitude : (15.362000 + ($idx * 0.007));
            $pLng = $pharm?->longitude ? (float)$pharm->longitude : (44.198000 + ($idx * 0.005));
            $pharmacyPoints[] = [
                'name' => $pharm?->name ?? 'صيدلية معتمدة',
                'seq' => $pickup->stop_sequence ?? ($idx + 1),
                'lat' => (float) $pLat,
                'lng' => (float) $pLng,
                'phone' => $pharm?->phone ?? 'غير متوفر',
                'address' => $pharm?->address ?? 'صنعاء',
                'status' => $pickup->status ?? 'pending',
                'google_maps_pin_url' => "https://maps.google.com/?q={$pLat},{$pLng}",
            ];
        }
    } elseif ($order && $order->relationLoaded('orderItems')) {
        $uniquePharmacies = $order->orderItems->map(fn($item) => $item->pharmacy)->filter()->unique('id')->values();
        foreach ($uniquePharmacies as $idx => $pharm) {
            $pLat = $pharm->latitude ? (float)$pharm->latitude : (15.362000 + ($idx * 0.007));
            $pLng = $pharm->longitude ? (float)$pharm->longitude : (44.198000 + ($idx * 0.005));
            $pharmacyPoints[] = [
                'name' => $pharm->name ?? 'صيدلية معتمدة',
                'seq' => $idx + 1,
                'lat' => (float) $pLat,
                'lng' => (float) $pLng,
                'phone' => $pharm->phone ?? 'غير متوفر',
                'address' => $pharm->address ?? 'صنعاء',
                'status' => 'confirmed',
                'google_maps_pin_url' => "https://maps.google.com/?q={$pLat},{$pLng}",
            ];
        }
    }

    $driverLat = null;
    $driverLng = null;
    $driverName = $task?->deliveryEmployee?->name ?? 'كابتن التوصيل';
    if ($task) {
        $live = \Illuminate\Support\Facades\Cache::get("delivery_task:{$task->id}:driver_location");
        if ($live && isset($live['latitude'], $live['longitude'])) {
            $driverLat = (float) $live['latitude'];
            $driverLng = (float) $live['longitude'];
        } elseif (!empty($pharmacyPoints)) {
            $driverLat = $pharmacyPoints[0]['lat'] - 0.004;
            $driverLng = $pharmacyPoints[0]['lng'] - 0.003;
        } else {
            $driverLat = $custLat - 0.010;
            $driverLng = $custLng - 0.008;
        }
    }

    $driverLatJs = $driverLat !== null ? (float)$driverLat : 'null';
    $driverLngJs = $driverLng !== null ? (float)$driverLng : 'null';
    $custLatJs = (float)$custLat;
    $custLngJs = (float)$custLng;

    $googleMapsRouteUrl = null;
    if ($driverLat !== null && $driverLng !== null && $custLat && $custLng) {
        $origin = "{$driverLat},{$driverLng}";
        $dest = "{$custLat},{$custLng}";
        $waypoints = collect($pharmacyPoints)->map(fn($p) => "{$p['lat']},{$p['lng']}")->implode('|');
        $googleMapsRouteUrl = "https://www.google.com/maps/dir/?api=1&origin={$origin}&destination={$dest}";
        if (!empty($waypoints)) {
            $googleMapsRouteUrl .= "&waypoints={$waypoints}";
        }
    }

    $pharmaciesJson = json_encode($pharmacyPoints);
    $driverNameSafe = addslashes($driverName);
    $custNameSafe = addslashes($order?->customer?->name ?? 'منزل العميل');

    $srcdoc = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        body, html, #map { margin:0; padding:0; height:100%; width:100%; font-family:sans-serif; }
        .custom-popup { font-size: 13px; line-height: 1.5; direction: rtl; text-align: right; }
    </style>
</head>
<body>
    <div id="map"></div>
    <script>
        var map = L.map('map').setView([{$custLatJs}, {$custLngJs}], 14);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { 
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        }).addTo(map);

        var routeCoords = [];
        var bounds = [];

        var driverLat = {$driverLatJs};
        var driverLng = {$driverLngJs};
        if (driverLat !== null && driverLng !== null) {
            var dIcon = L.divIcon({
                html: '<div style="background-color:#F59E0B;color:white;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 10px rgba(0,0,0,0.35);font-size:20px;border:2px solid white;">🛵</div>',
                iconSize: [36, 36], iconAnchor: [18, 18]
            });
            L.marker([driverLat, driverLng], { icon: dIcon }).addTo(map).bindPopup('<div class="custom-popup"><b>🛵 كابتن التوصيل:</b><br>{$driverNameSafe}<br><a href="https://maps.google.com/?q=' + driverLat + ',' + driverLng + '" target="_blank" style="color:#0284C7;font-weight:bold;">📍 فتح في Google Maps</a></div>');
            routeCoords.push([driverLat, driverLng]);
            bounds.push([driverLat, driverLng]);
        }

        var pharmacies = {$pharmaciesJson};
        pharmacies.forEach(function(p) {
            var pIcon = L.divIcon({
                html: '<div style="background-color:#10B981;color:white;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 10px rgba(0,0,0,0.35);font-size:18px;border:2px solid white;">🏥</div>',
                iconSize: [34, 34], iconAnchor: [17, 17]
            });
            L.marker([p.lat, p.lng], { icon: pIcon }).addTo(map).bindPopup('<div class="custom-popup"><b>🏥 محطة صيدلية #' + p.seq + ':</b><br>' + p.name + '<br>العنوان: ' + p.address + '<br>هاتف: ' + p.phone + '<br><a href="https://maps.google.com/?q=' + p.lat + ',' + p.lng + '" target="_blank" style="color:#0284C7;font-weight:bold;">📍 فتح في Google Maps</a></div>');
            routeCoords.push([p.lat, p.lng]);
            bounds.push([p.lat, p.lng]);
        });

        var cIcon = L.divIcon({
            html: '<div style="background-color:#2563EB;color:white;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 10px rgba(0,0,0,0.35);font-size:20px;border:2px solid white;">🏠</div>',
            iconSize: [36, 36], iconAnchor: [18, 18]
        });
        L.marker([{$custLatJs}, {$custLngJs}], { icon: cIcon }).addTo(map).bindPopup('<div class="custom-popup"><b>🏠 موقع التسليم (العميل):</b><br>{$custNameSafe}<br><a href="https://maps.google.com/?q={$custLatJs},{$custLngJs}" target="_blank" style="color:#0284C7;font-weight:bold;">📍 فتح في Google Maps</a></div>');
        routeCoords.push([{$custLatJs}, {$custLngJs}]);
        bounds.push([{$custLatJs}, {$custLngJs}]);

        if (routeCoords.length >= 2) {
            L.polyline(routeCoords, { color: '#0D9488', weight: 5, opacity: 0.9, dashArray: '8, 8' }).addTo(map);
        }

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [45, 45] });
        }
    </script>
</body>
</html>
HTML;
@endphp

    <div class="space-y-4">
        <!-- أزرار الإجراءات السريعة لخرائط Google -->
        <div class="flex flex-wrap items-center justify-between gap-3 p-3 bg-gray-50 dark:bg-gray-800/60 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-2">
                <span class="inline-flex p-2 bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                </span>
                <div>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white">رسم المسار الميداني الحي (غرفة العمليات)</h4>
                    <p class="text-xs text-gray-500">مسار السائق ➔ الصيدليات ➔ موقع العميل</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($googleMapsRouteUrl)
                    <a href="{{ $googleMapsRouteUrl }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                        فتح كامل المسار في خرائط Google
                    </a>
                @endif

                <a href="https://maps.google.com/?q={{ $custLatJs }},{{ $custLngJs }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                    </svg>
                    موقع العميل كنقطة (Pin)
                </a>
            </div>
        </div>

        <!-- خريطة تفاعلية حية داخل إطار معزول بالكامل -->
        <div class="w-full h-80 rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 shadow-inner">
            <iframe class="w-full h-full border-0" srcdoc="{!! htmlspecialchars($srcdoc, ENT_QUOTES, 'UTF-8') !!}"></iframe>
        </div>

        <!-- مفتاح رموز الخريطة التوضيحي -->
        <div class="grid grid-cols-3 gap-2 text-center text-xs text-gray-600 dark:text-gray-300">
            <div class="p-2 bg-blue-50 dark:bg-blue-950/40 rounded-lg flex items-center justify-center gap-1.5">
                <span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span>
                <span>🏠 منزل العميل للتسليم</span>
            </div>
            <div class="p-2 bg-emerald-50 dark:bg-emerald-950/40 rounded-lg flex items-center justify-center gap-1.5">
                <span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span>
                <span>🏥 محطات الصيدليات ({{ count($pharmacyPoints) }})</span>
            </div>
            <div class="p-2 bg-amber-50 dark:bg-amber-950/40 rounded-lg flex items-center justify-center gap-1.5">
                <span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span>
                <span>🛵 موقع كابتن التوصيل</span>
            </div>
        </div>
    </div>
</div>
