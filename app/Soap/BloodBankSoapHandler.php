<?php

namespace App\Soap;

use App\Enums\BloodComponent;
use App\Http\Requests\Staff\BloodRequestRequest;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\ApiTokenService;
use App\Services\BloodRequestService;
use App\Services\EligibilityService;
use App\Services\InventoryService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SoapFault;
use stdClass;
use Throwable;

/**
 * The object PHP's SoapServer calls (SPEC §7).
 *
 * SoapServer reads the envelope and calls a method with the same name as
 * the SOAP element: AuthHeader() for the header, then the operation, e.g.
 * GetBloodStock(). That is why these methods use the WSDL's PascalCase names.
 * In document/literal style each operation gets one object holding the
 * request element's children, and returns an array shaped like the response
 * element in the WSDL.
 *
 * Every operation checks the token and the permission, then calls the same
 * services as the web, REST and MCP. Any problem becomes a SoapFault.
 */
class BloodBankSoapHandler
{
    /** The SOAP 1.1 envelope namespace (the "SOAP-ENV" prefix). */
    public const ENVELOPE_NAMESPACE = 'http://schemas.xmlsoap.org/soap/envelope/';

    /** The user of the AuthHeader token, set before the operation runs. */
    private ?User $user = null;

    public function __construct(
        private ApiTokenService $tokens,
        private InventoryService $inventory,
        private EligibilityService $eligibility,
        private BloodRequestService $requests,
    ) {}

    /**
     * SOAP header <AuthHeader><token>…</token></AuthHeader>: a Sanctum token.
     */
    public function AuthHeader(stdClass $header): void
    {
        $this->user = $this->tokens->userForToken(isset($header->token) ? (string) $header->token : null);
    }

    /**
     * Available units per blood type × component, with the number expiring within 7 days.
     *
     * @return array{item: list<array{bloodType: string, component: string, availableUnits: int, expiringIn7Days: int}>}
     *
     * @throws SoapFault
     */
    public function GetBloodStock(stdClass $parameters): array
    {
        return $this->run(function (User $user) use ($parameters): array {
            $this->authorize($user, 'viewAny', BloodUnit::class);

            $input = Validator::make((array) $parameters, [
                'bloodType' => ['nullable', Rule::in(BloodType::CODES)],
                'component' => ['nullable', Rule::enum(BloodComponent::class)],
            ])->validate();

            $rows = $this->inventory->stockWithExpiry(
                $input['bloodType'] ?? null,
                isset($input['component']) ? BloodComponent::from($input['component']) : null,
            );

            return ['item' => array_map(fn (array $row): array => [
                'bloodType' => $row['blood_type'],
                'component' => $row['component']->value,
                'availableUnits' => $row['available'],
                'expiringIn7Days' => $row['expiring'],
            ], $rows)];
        });
    }

    /**
     * Can the donor give blood today? Reasons are translated (Accept-Language).
     *
     * @return array{eligible: bool, reasons: array{reason: list<string>}, nextEligibleDate: string|null}
     *
     * @throws SoapFault
     */
    public function CheckDonorEligibility(stdClass $parameters): array
    {
        return $this->run(function (User $user) use ($parameters): array {
            $this->authorize($user, 'viewAny', Donor::class);

            $input = Validator::make((array) $parameters, [
                'donorCode' => ['required', 'string', 'max:20'],
            ])->validate();

            $donor = Donor::where('donor_code', $input['donorCode'])->first()
                ?? throw $this->fault('Client.NotFound', __('webservices.faults.donor_not_found', ['code' => $input['donorCode']]));

            $result = $this->eligibility->check($donor);

            return [
                'eligible' => $result->eligible,
                'reasons' => ['reason' => $result->reasons],
                'nextEligibleDate' => $result->nextEligibleDate?->toDateString(),
            ];
        });
    }

    /**
     * Status of a hospital blood request, by its code (e.g. RQ-2026-00001).
     *
     * @return array{status: string, unitsRequested: int, unitsIssued: int, urgency: string, neededBy: string}
     *
     * @throws SoapFault
     */
    public function GetRequestStatus(stdClass $parameters): array
    {
        return $this->run(function (User $user) use ($parameters): array {
            $this->authorize($user, 'viewAny', BloodRequest::class);

            $input = Validator::make((array) $parameters, [
                'requestCode' => ['required', 'string', 'max:20'],
            ])->validate();

            $request = BloodRequest::withCount('bloodUnits')->where('request_code', $input['requestCode'])->first()
                ?? throw $this->fault('Client.NotFound', __('webservices.faults.request_not_found', ['code' => $input['requestCode']]));

            return [
                'status' => $request->status->value,
                'unitsRequested' => $request->units_requested,
                'unitsIssued' => (int) $request->blood_units_count,
                'urgency' => $request->urgency->value,
                'neededBy' => $request->needed_by->toDateString(),
            ];
        });
    }

    /**
     * Create a pending blood request. Codes are turned into ids, then the
     * web form's rules (BloodRequestRequest) check everything else.
     *
     * @return array{requestCode: string, status: string}
     *
     * @throws SoapFault
     */
    public function CreateBloodRequest(stdClass $parameters): array
    {
        return $this->run(function (User $user) use ($parameters): array {
            $this->authorize($user, 'create', BloodRequest::class);

            $input = Validator::make((array) $parameters, [
                'hospitalCode' => ['required', 'string', 'max:20'],
                'bloodType' => ['required', Rule::in(BloodType::CODES)],
            ])->validate();

            $hospitalId = Hospital::where('code', $input['hospitalCode'])->value('id')
                ?? throw $this->fault('Client.NotFound', __('webservices.faults.hospital_not_found', ['code' => $input['hospitalCode']]));

            $form = new BloodRequestRequest;
            $data = Validator::make([
                'hospital_id' => $hospitalId,
                'blood_type_id' => BloodType::where('code', $input['bloodType'])->value('id'),
                'component' => $parameters->component ?? null,
                'units_requested' => $parameters->units ?? null,
                'urgency' => $parameters->urgency ?? null,
                'needed_by' => $parameters->neededBy ?? null,
            ], $form->rules(), [], $form->attributes())->validate();

            $request = $this->requests->create($data, $user);

            return [
                'requestCode' => $request->request_code,
                'status' => $request->status->value,
            ];
        });
    }

    /**
     * Run an operation for the token's user and turn every error into a
     * SoapFault with a clear fault code (SPEC §7). Exceptions that are not
     * SoapFaults would otherwise escape SoapServer as a PHP error.
     *
     * @param  Closure(User): array<string, mixed>  $operation
     * @return array<string, mixed>
     *
     * @throws SoapFault
     */
    private function run(Closure $operation): array
    {
        if ($this->user === null) {
            throw $this->fault('Client.Authentication', __('webservices.faults.authentication'));
        }

        try {
            return $operation($this->user);
        } catch (SoapFault $fault) {
            throw $fault;
        } catch (AuthorizationException) {
            throw $this->fault('Client.Forbidden', __('webservices.faults.forbidden'));
        } catch (ValidationException $exception) {
            throw $this->fault('Client.Validation', implode(' ', $exception->validator->errors()->all()));
        } catch (Throwable $exception) {
            report($exception);

            throw $this->fault('Server', __('webservices.faults.server'));
        }
    }

    /**
     * Same policies as the web and the REST API.
     *
     * @throws AuthorizationException
     */
    private function authorize(User $user, string $ability, string $modelClass): void
    {
        Gate::forUser($user)->authorize($ability, $modelClass);
    }

    /**
     * A fault code in the SOAP envelope namespace, so it is sent as
     * "SOAP-ENV:Client.NotFound" as SOAP 1.1 expects.
     */
    private function fault(string $code, string $message): SoapFault
    {
        return new SoapFault([self::ENVELOPE_NAMESPACE, $code], $message);
    }
}
