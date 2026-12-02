<?php

namespace App\Http\Controllers;

use App\Soap\BloodBankSoapHandler;
use App\Soap\Wsdl;
use DOMDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use SoapServer;

/**
 * The SOAP web service (SPEC §7).
 *
 * GET  /soap/bloodbank?wsdl  the WSDL contract.
 * POST /soap/bloodbank       a SOAP envelope. PHP's SoapServer reads it,
 *                            calls BloodBankSoapHandler and writes the answer.
 *
 * Not behind the web login: the caller sends a Sanctum token in the
 * AuthHeader instead. The routes (routes/soap.php) run without the "web"
 * middleware group, so there is no session, cookie or CSRF check.
 */
class SoapController extends Controller
{
    public function wsdl(Wsdl $wsdl): Response
    {
        return response($wsdl->render(), 200, ['Content-Type' => 'text/xml; charset=utf-8']);
    }

    public function handle(Request $request, Wsdl $wsdl, BloodBankSoapHandler $handler): Response
    {
        $server = new SoapServer($wsdl->path(), ['cache_wsdl' => WSDL_CACHE_NONE]);
        $server->setObject($handler);

        // SoapServer echoes the response envelope; capture it to return a Laravel response.
        ob_start();
        $server->handle($request->getContent());
        $xml = (string) ob_get_clean();

        // SOAP 1.1: a fault is sent with HTTP status 500, a normal answer with 200.
        return response($xml, $this->isFault($xml) ? 500 : 200, ['Content-Type' => 'text/xml; charset=utf-8']);
    }

    private function isFault(string $xml): bool
    {
        $document = new DOMDocument;

        return $xml !== ''
            && $document->loadXML($xml, LIBXML_NOERROR | LIBXML_NOWARNING)
            && $document->getElementsByTagNameNS(BloodBankSoapHandler::ENVELOPE_NAMESPACE, 'Fault')->length > 0;
    }
}
