<?php

namespace Tests\Feature\Soap;

use App\Soap\Wsdl;
use DOMDocument;
use DOMXPath;
use SoapClient;
use Tests\TestCase;

/**
 * The hand-written WSDL (SPEC §7): it parses, has the four operations and
 * the AuthHeader, and is served with the address from APP_URL.
 */
class SoapWsdlTest extends TestCase
{
    private const OPERATIONS = ['GetBloodStock', 'CheckDonorEligibility', 'GetRequestStatus', 'CreateBloodRequest'];

    public function test_the_wsdl_file_is_valid_xml(): void
    {
        $document = new DOMDocument;

        $this->assertTrue($document->load(resource_path('soap/bloodbank.wsdl')));
        $this->assertSame('definitions', $document->documentElement->localName);
        $this->assertSame('urn:bloodbank', $document->documentElement->getAttribute('targetNamespace'));
    }

    public function test_the_wsdl_is_served_with_the_address_from_app_url(): void
    {
        config(['app.url' => 'http://bloodbank.example']);

        $response = $this->get('/soap/bloodbank?wsdl');

        $response->assertOk();
        $this->assertStringStartsWith('text/xml', $response->headers->get('Content-Type'));

        $document = new DOMDocument;
        $this->assertTrue($document->loadXML($response->getContent()));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('wsdl', 'http://schemas.xmlsoap.org/wsdl/');
        $xpath->registerNamespace('soap', 'http://schemas.xmlsoap.org/wsdl/soap/');
        $xpath->registerNamespace('xsd', 'http://www.w3.org/2001/XMLSchema');

        $this->assertSame('http://bloodbank.example/soap/bloodbank', $xpath->evaluate('string(//soap:address/@location)'));

        $operations = [];
        foreach ($xpath->query('//wsdl:portType/wsdl:operation') as $operation) {
            $operations[] = $operation->getAttribute('name');
        }
        $this->assertSame(self::OPERATIONS, $operations);

        $this->assertSame(1, $xpath->query('//xsd:element[@name="AuthHeader"]')->length);
        $this->assertSame(4, $xpath->query('//wsdl:binding//soap:header[@part="AuthHeader"]')->length);
    }

    public function test_php_soap_client_understands_the_wsdl(): void
    {
        $client = new SoapClient(app(Wsdl::class)->path(), ['cache_wsdl' => WSDL_CACHE_NONE]);

        $functions = implode("\n", $client->__getFunctions());
        foreach (self::OPERATIONS as $operation) {
            $this->assertStringContainsString($operation.'Response '.$operation.'(', $functions);
        }
    }
}
