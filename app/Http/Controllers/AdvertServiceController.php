<?php

namespace App\Http\Controllers;

use App\Http\Requests\Advert\ConnectServiceRequest;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Services\PaidServiceManager;
use App\Support\LocalDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Платные услуги объявления: подключение и ручное отключение.
 */
class AdvertServiceController extends Controller
{
    public function __construct(private readonly PaidServiceManager $services) {}

    public function store(ConnectServiceRequest $request, Advert $advert): RedirectResponse
    {
        $service = $this->services->connect($advert, $request->serviceType(), $request->user());

        return redirect()->route('adverts.show', $advert)->with('success', sprintf(
            'Услуга «%s» подключена: %s — %s',
            $service->type->label(),
            LocalDate::format($service->starts_at),
            LocalDate::format($service->ends_at),
        ));
    }

    /** {service} привязан к {advert} через scopeBindings: чужую услугу так не отключить. */
    public function cancel(Request $request, Advert $advert, AdvertService $service): RedirectResponse
    {
        Gate::authorize('manageServices', $advert);

        $this->services->cancel($service, $request->user());

        return redirect()->route('adverts.show', $advert)
            ->with('success', "Услуга «{$service->type->label()}» отключена");
    }
}
