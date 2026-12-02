<?php

namespace App\Services;

use App\Enums\BloodComponent;
use App\Enums\RequestUrgency;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\User;
use App\Soap\BloodBankSoapClient;
use App\Soap\Wsdl;
use Closure;
use DOMDocument;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use SoapFault;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends one real call to our own REST API or SOAP service, over HTTP to
 * APP_URL, and records what went over the wire (SPEC §7 Web Services Demo,
 * also used by `php artisan soap:demo`).
 *
 * Each call uses a temporary Sanctum token of the user, valid for one minute
 * and deleted right after the call, so no demo tokens pile up (token ids still
 * go up: MySQL never reuses an auto-increment id). The token is masked in
 * everything that is shown.
 *
 * @phpstan-type DemoCall array{
 *     panel: string,
 *     operation: string,
 *     without_token: bool,
 *     request: array{line: string, headers: string, body: string|null, format: string},
 *     response: array{status: int, reason: string, headers: string, body: string, format: string}|null,
 *     error: string|null,
 *     duration_ms: int,
 * }
 */
class WebServicesDemoService
{
    /** The same four questions asked in REST style (method + URL) and in SOAP style (operation). */
    public const OPERATIONS = [
        'stock' => ['rest' => ['GET', '/api/v1/inventory/summary'], 'soap' => 'GetBloodStock'],
        'eligibility' => ['rest' => ['GET', '/api/v1/donors/{donor_id}'], 'soap' => 'CheckDonorEligibility'],
        'request' => ['rest' => ['GET', '/api/v1/blood-requests/{request_id}'], 'soap' => 'GetRequestStatus'],
        'create' => ['rest' => ['POST', '/api/v1/blood-requests'], 'soap' => 'CreateBloodRequest'],
    ];

    /** The form fields of each operation: REST uses database ids, SOAP uses codes. */
    public const FIELDS = [
        'rest' => [
            'stock' => [],
            'eligibility' => ['donor_id'],
            'request' => ['request_id'],
            'create' => ['hospital_id', 'blood_type_id', 'component', 'units_requested', 'urgency', 'needed_by'],
        ],
        'soap' => [
            'stock' => ['bloodType', 'component'],
            'eligibility' => ['donorCode'],
            'request' => ['requestCode'],
            'create' => ['hospitalCode', 'bloodType', 'component', 'units', 'urgency', 'neededBy'],
        ],
    ];

    private const TOKEN_NAME = 'web-services-demo';

    /** A demo token is deleted after its call; the expiry is a safety net if the delete never runs. */
    private const TOKEN_MINUTES = 1;

    public function __construct(private ApiTokenService $tokens, private Wsdl $wsdl) {}

    /**
     * Ready-to-send values for every form, taken from real records.
     *
     * @return array{rest: array<string, array<string, mixed>>, soap: array<string, array<string, mixed>>}
     */
    public function sampleValues(): array
    {
        $donor = Donor::orderBy('id')->first(['id', 'donor_code']);
        $request = BloodRequest::orderByDesc('id')->first(['id', 'request_code']);
        $hospital = Hospital::where('is_active', true)->orderBy('id')->first(['id', 'code']);
        $bloodTypeId = BloodType::where('code', 'O-')->value('id');
        $neededBy = today()->addDay()->toDateString();

        return [
            'rest' => [
                'stock' => [],
                'eligibility' => ['donor_id' => $donor?->id],
                'request' => ['request_id' => $request?->id],
                'create' => [
                    'hospital_id' => $hospital?->id, 'blood_type_id' => $bloodTypeId, 'component' => BloodComponent::RedCells->value,
                    'units_requested' => 2, 'urgency' => RequestUrgency::Normal->value, 'needed_by' => $neededBy,
                ],
            ],
            'soap' => [
                'stock' => ['bloodType' => null, 'component' => BloodComponent::RedCells->value],
                'eligibility' => ['donorCode' => $donor?->donor_code],
                'request' => ['requestCode' => $request?->request_code],
                'create' => [
                    'hospitalCode' => $hospital?->code, 'bloodType' => 'O-', 'component' => BloodComponent::RedCells->value,
                    'units' => 2, 'urgency' => RequestUrgency::Normal->value, 'neededBy' => $neededBy,
                ],
            ],
        ];
    }

    /**
     * Call the REST API with Laravel's HTTP client.
     *
     * @param  array<string, string|null>  $params
     * @return DemoCall
     */
    public function callRest(User $user, string $operation, array $params, bool $withToken): array
    {
        [$method, $path] = self::OPERATIONS[$operation]['rest'];

        // Values named in the path go into the URL; the rest is the JSON body (POST only).
        $body = [];
        foreach ($params as $name => $value) {
            if (str_contains($path, '{'.$name.'}')) {
                $path = str_replace('{'.$name.'}', rawurlencode((string) $value), $path);
            } else {
                $body[$name] = is_string($value) && ctype_digit($value) ? (int) $value : $value;
            }
        }
        $url = $this->baseUrl().$path;
        $body = $method === 'POST' ? $body : null;

        return $this->withTemporaryToken($user, $withToken, function (?string $token) use ($operation, $method, $url, $body): array {
            $headers = ['Accept' => 'application/json', 'Accept-Language' => app()->getLocale()];
            if ($token !== null) {
                $headers['Authorization'] = 'Bearer '.$token;
            }

            $started = hrtime(true);
            try {
                $pending = Http::withHeaders($headers)->timeout(15);
                $response = $method === 'POST' ? $pending->asJson()->post($url, $body) : $pending->get($url);
                $error = null;
            } catch (ConnectionException $exception) {
                $response = null;
                $error = $exception->getMessage();
            }
            $duration = $this->millisecondsSince($started);

            if ($body !== null) {
                $headers['Content-Type'] = 'application/json';
            }

            return $this->mask($token, [
                'panel' => 'rest',
                'operation' => $operation,
                'without_token' => $token === null,
                'request' => [
                    'line' => $method.' '.$url,
                    'headers' => $this->headerLines($headers),
                    'body' => $body === null ? null : $this->prettyJson(json_encode($body)),
                    'format' => 'json',
                ],
                'response' => $response === null ? null : [
                    'status' => $response->status(),
                    'reason' => $response->reason(),
                    'headers' => $this->headerLines($response->headers()),
                    'body' => $this->prettyJson($response->body()),
                    'format' => 'json',
                ],
                'error' => $error,
                'duration_ms' => $duration,
            ]);
        });
    }

    /**
     * Call the SOAP service with PHP's SoapClient (trace on). A SoapFault
     * from our service is a normal answer here: its XML is shown like any other.
     *
     * @param  array<string, string|null>  $params
     * @return DemoCall
     */
    public function callSoap(User $user, string $operation, array $params, bool $withToken): array
    {
        $soapOperation = self::OPERATIONS[$operation]['soap'];
        $arguments = array_filter($params, fn ($value): bool => $value !== null && $value !== '');

        return $this->withTemporaryToken($user, $withToken, function (?string $token) use ($operation, $soapOperation, $arguments): array {
            $client = app(BloodBankSoapClient::class, ['token' => $token, 'locale' => app()->getLocale()]);
            $fault = null;

            $started = hrtime(true);
            try {
                $client->__soapCall($soapOperation, [$arguments]);
            } catch (SoapFault $exception) {
                $fault = $exception;
            }
            $duration = $this->millisecondsSince($started);

            $responseXml = $client->__getLastResponse();
            $responseHeaders = (string) $client->__getLastResponseHeaders();
            [$status, $reason] = $this->statusFromHeaders($responseHeaders, $fault !== null);

            return $this->mask($token, [
                'panel' => 'soap',
                'operation' => $operation,
                'without_token' => $token === null,
                'request' => [
                    'line' => 'POST '.$this->wsdl->address().' ('.$soapOperation.')',
                    'headers' => trim((string) $client->__getLastRequestHeaders()),
                    'body' => $this->prettyXml((string) $client->__getLastRequest()),
                    'format' => 'xml',
                ],
                // No response XML at all means the server could not be reached.
                'response' => $responseXml === null || $responseXml === '' ? null : [
                    'status' => $status,
                    'reason' => $reason,
                    'headers' => trim($responseHeaders),
                    'body' => $this->prettyXml($responseXml),
                    'format' => 'xml',
                ],
                'error' => $responseXml ? null : $fault?->getMessage(),
                'duration_ms' => $duration,
            ]);
        });
    }

    /**
     * Run the call with a fresh token (or none) and always delete the token afterwards.
     *
     * @template T
     *
     * @param  Closure(string|null): T  $call
     * @return T
     */
    private function withTemporaryToken(User $user, bool $withToken, Closure $call): mixed
    {
        $token = $withToken ? $this->tokens->create($user, self::TOKEN_NAME, now()->addMinutes(self::TOKEN_MINUTES)) : null;

        try {
            return $call($token?->plainTextToken);
        } finally {
            $token?->accessToken->delete();
        }
    }

    /**
     * Replace the token in every shown string with its first characters and dots.
     *
     * @param  DemoCall  $call
     * @return DemoCall
     */
    private function mask(?string $token, array $call): array
    {
        if ($token === null) {
            return $call;
        }

        $masked = substr($token, 0, 6).str_repeat('•', 10);
        array_walk_recursive($call, function (mixed &$value) use ($token, $masked): void {
            if (is_string($value)) {
                $value = str_replace($token, $masked, $value);
            }
        });

        return $call;
    }

    /**
     * SoapClient keeps the raw response headers ("HTTP/1.1 500 Internal Server Error", ...).
     * When they are missing, a fault means 500 and an answer means 200 (SOAP 1.1).
     *
     * @return array{0: int, 1: string}
     */
    private function statusFromHeaders(string $headers, bool $isFault): array
    {
        if (preg_match('#^HTTP/\S+\s+(\d{3})\s*(.*)$#m', $headers, $matches)) {
            return [(int) $matches[1], trim($matches[2])];
        }

        $status = $isFault ? 500 : 200;

        return [$status, Response::$statusTexts[$status]];
    }

    /**
     * @param  array<string, string|list<string>>  $headers
     */
    private function headerLines(array $headers): string
    {
        $lines = [];
        foreach ($headers as $name => $values) {
            foreach ((array) $values as $value) {
                $lines[] = $name.': '.$value;
            }
        }

        return implode("\n", $lines);
    }

    private function prettyJson(string $json): string
    {
        $data = json_decode($json);

        return json_last_error() === JSON_ERROR_NONE
            ? (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : $json;
    }

    private function prettyXml(string $xml): string
    {
        $document = new DOMDocument;
        $document->preserveWhiteSpace = false;
        $document->formatOutput = true;

        return $xml !== '' && $document->loadXML($xml, LIBXML_NOERROR | LIBXML_NOWARNING)
            ? (string) $document->saveXML()
            : $xml;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    private function millisecondsSince(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
