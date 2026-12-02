<?php

namespace App\Http\Controllers\Staff;

use App\Enums\BloodComponent;
use App\Enums\RequestUrgency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\SendWebServiceRequest;
use App\Models\BloodType;
use App\Services\WebServicesDemoService;
use App\Soap\Wsdl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Web Services Demo page (webservices.demo, SPEC §7): the same operation
 * sent to the REST API and to the SOAP service, side by side.
 *
 * Each "Send" is a normal form post; the call result is kept in the session
 * under webservices.{panel}.{operation} and shown after the redirect, so the
 * other panel keeps its last result. The page works without JavaScript.
 */
class WebServicesDemoController extends Controller
{
    public function index(Request $request, WebServicesDemoService $demo, Wsdl $wsdl): View
    {
        $operation = (string) $request->query('operation', 'stock');
        if (! array_key_exists($operation, WebServicesDemoService::OPERATIONS)) {
            $operation = 'stock';
        }

        $samples = $demo->sampleValues();
        $results = [];
        $values = [];
        foreach (['rest', 'soap'] as $panel) {
            $results[$panel] = $request->session()->get("webservices.$panel.$operation");
            // The form shows what was sent last, or real sample values.
            $values[$panel] = $results[$panel]['input'] ?? $samples[$panel][$operation];
        }

        return view('staff.webservices.index', [
            'operation' => $operation,
            'operations' => WebServicesDemoService::OPERATIONS,
            'results' => $results,
            'values' => $values,
            'bloodTypeIds' => BloodType::orderBy('id')->pluck('code', 'id')->all(),
            'bloodTypeCodes' => array_combine(BloodType::CODES, BloodType::CODES),
            'components' => BloodComponent::options(),
            'urgencies' => RequestUrgency::options(),
            'endpoints' => [
                'rest' => WebServicesDemoService::OPERATIONS[$operation]['rest'][0].' '
                    .rtrim((string) config('app.url'), '/').WebServicesDemoService::OPERATIONS[$operation]['rest'][1],
                'soap' => 'POST '.$wsdl->address().' → '.WebServicesDemoService::OPERATIONS[$operation]['soap'],
            ],
            'wsdlUrl' => $wsdl->address().'?wsdl',
        ]);
    }

    public function send(SendWebServiceRequest $request, WebServicesDemoService $demo): RedirectResponse
    {
        $panel = $request->panel();
        $operation = $request->operation();
        $withToken = ! $request->boolean('without_token');

        $result = $panel === 'rest'
            ? $demo->callRest($request->user(), $operation, $request->parameters(), $withToken)
            : $demo->callSoap($request->user(), $operation, $request->parameters(), $withToken);

        $request->session()->put("webservices.$panel.$operation", [...$result, 'input' => $request->parameters()]);

        return redirect()
            ->route('webservices.demo', ['operation' => $operation])
            ->withFragment($panel.'-result');
    }
}
