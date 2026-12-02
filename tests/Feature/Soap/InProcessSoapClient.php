<?php

namespace Tests\Feature\Soap;

use App\Soap\BloodBankSoapClient;
use App\Soap\BloodBankSoapHandler;
use App\Soap\Wsdl;
use SoapServer;

/**
 * Test double for BloodBankSoapClient: builds the same envelopes, but
 * hands them straight to a SoapServer with our handler instead of sending
 * them over HTTP, so tests don't need Apache. Everything else (WSDL, XML,
 * AuthHeader, faults, services) is the real code.
 */
class InProcessSoapClient extends BloodBankSoapClient
{
    public function __doRequest(string $request, string $location, string $action, int $version, bool $oneWay = false): ?string
    {
        $server = new SoapServer(app(Wsdl::class)->path(), ['cache_wsdl' => WSDL_CACHE_NONE]);
        $server->setObject(app(BloodBankSoapHandler::class));

        ob_start();
        $server->handle($request);

        return (string) ob_get_clean();
    }
}
