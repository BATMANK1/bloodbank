<?php

namespace App\Soap;

use Illuminate\Support\Facades\File;

/**
 * The hand-written WSDL in resources/soap/bloodbank.wsdl (SPEC §7).
 *
 * The file has a placeholder instead of the service address, so the same
 * file works on any machine: render() fills in APP_URL/soap/bloodbank.
 */
class Wsdl
{
    /** Target namespace of the WSDL and of every SOAP element (also used for the AuthHeader). */
    public const NAMESPACE = 'urn:bloodbank';

    private const PLACEHOLDER = '__SOAP_ADDRESS__';

    /**
     * The endpoint SOAP calls are posted to, built from APP_URL.
     */
    public function address(): string
    {
        return rtrim((string) config('app.url'), '/').'/soap/bloodbank';
    }

    /**
     * The WSDL with the real address, as served at GET /soap/bloodbank?wsdl.
     */
    public function render(): string
    {
        return str_replace(
            self::PLACEHOLDER,
            htmlspecialchars($this->address(), ENT_XML1),
            File::get(resource_path('soap/bloodbank.wsdl')),
        );
    }

    /**
     * Path of a rendered copy on disk. PHP's SoapServer and SoapClient read
     * the WSDL from a file or URL, not from a string. The copy is rewritten
     * whenever the template or APP_URL changes.
     */
    public function path(): string
    {
        $path = storage_path('framework/cache/soap/bloodbank.wsdl');
        $xml = $this->render();

        if (! File::exists($path) || File::get($path) !== $xml) {
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $xml, true);
        }

        return $path;
    }
}
