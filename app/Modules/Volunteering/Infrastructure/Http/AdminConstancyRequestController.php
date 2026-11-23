<?php

namespace App\Modules\Volunteering\Infrastructure\Http;

use App\Http\Controllers\Controller;
use App\Modules\Volunteering\Application\ApproveConstancyRequest;
use App\Modules\Volunteering\Application\GetConstancyRequestDetail;
use App\Modules\Volunteering\Application\ListConstancyRequests;
use App\Modules\Volunteering\Application\RejectConstancyRequest;
use App\Modules\Volunteering\Infrastructure\Http\Requests\RejectConstancyRequestFormRequest;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class AdminConstancyRequestController extends Controller
{
    public function index(Request $request, ListConstancyRequests $listRequests): Response
    {
        $search = $request->string('q')->toString();
        $status = $request->string('status')->toString();
        $page = max(1, (int) $request->integer('page', 1));

        $result = $listRequests(
            search: $search !== '' ? $search : null,
            status: $status !== '' ? $status : null,
            page: $page,
        );

        return Inertia::render('Admin/Volunteering/ConstancyRequests', [
            'requests' => $result['data'],
            'meta' => $result['meta'],
            'filters' => [
                'q' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function show(int $constancyRequest, GetConstancyRequestDetail $getDetail): Response
    {
        $detail = $getDetail($constancyRequest);
        abort_if($detail === null, 404);

        return Inertia::render('Admin/Volunteering/ConstancyRequestDetail', [
            'requestDetail' => $detail,
        ]);
    }

    public function approve(int $constancyRequest, Request $request, ApproveConstancyRequest $approve): RedirectResponse
    {
        try {
            $constancy = $approve($constancyRequest, (int) $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Solicitud aprobada. Constancia {$constancy->code} emitida correctamente.");
    }

    public function reject(
        int $constancyRequest,
        RejectConstancyRequestFormRequest $request,
        RejectConstancyRequest $reject,
    ): RedirectResponse {
        try {
            $reject($constancyRequest, (int) $request->user()->id, (string) $request->validated('rejection_reason'));
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Solicitud rechazada y notificada al docente.');
    }
}
