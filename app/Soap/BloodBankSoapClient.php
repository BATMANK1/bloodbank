<?php

namespace App\Soap;

use SoapClient;
use SoapHeader;

/**
 * A PHP SoapClient for our own SOAP service, used by `php artisan soap:demo`
 * and the Web Services Demo page.
 *
 * It reads the same WSDL file the server uses and posts to APP_URL/soap/bloodbank.
 * With trace on, __getLastRequest() and __getLastResponse() return the raw XML.
 * Every call carries the token in the AuthHeader SOAP header.
 */
class BloodBankSoapClient extends SoapClient
{
    /**
     * @param  string|null  $token  Sanctum token for the AuthHeader; null sends no header.
     * @param  string|null  $locale  Sent as Accept-Language, e.g. "ar".
     */
    public function __construct(Wsdl $wsdl, ?string $token, ?string $locale = null)
    {
        parent::__construct($wsdl->path(), [
            'location' => $wsdl->address(),
            'trace' => true,
            'exceptions' => true,
            'cache_wsdl' => WSDL_CACHE_NONE,
            'connection_timeout' => 10,
            // A list with one element still comes back as an array.
            'features' => SOAP_SINGLE_ELEMENT_ARRAYS,
            'stream_context' => stream_context_create([
                'http' => ['header' => 'Accept-Language: '.($locale ?? app()->getLocale())],
            ]),
        ]);

        if ($token !== null) {
            $this->__setSoapHeaders(new SoapHeader(Wsdl::NAMESPACE, 'AuthHeader', ['token' => $token]));
        }
    }
}
