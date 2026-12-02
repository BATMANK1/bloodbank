<?php

namespace App\Console\Commands;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\WebServicesDemoService;
use Illuminate\Console\Command;

/**
 * SOAP client demo (SPEC §7): calls every operation of our SOAP service with
 * PHP's SoapClient against APP_URL, as tech@bloodbank.test, and prints the
 * request and response envelopes. Ends with a call without a token, to show
 * a SoapFault. Note: CreateBloodRequest really creates a pending request.
 */
class SoapDemo extends Command
{
    protected $signature = 'soap:demo';

    protected $description = 'Call every SOAP operation with SoapClient and print the request and response XML';

    public function handle(WebServicesDemoService $demo): int
    {
        $technician = User::where('email', 'tech@bloodbank.test')->first();
        if ($technician === null) {
            $this->error('User tech@bloodbank.test not found. Run: php artisan migrate:fresh --seed');

            return self::FAILURE;
        }

        $this->line('WSDL: '.rtrim((string) config('app.url'), '/').'/soap/bloodbank?wsdl');

        $calls = [
            ['stock', ['component' => 'red_cells'], true],
            ['eligibility', ['donorCode' => Donor::orderBy('id')->value('donor_code')], true],
            ['request', ['requestCode' => BloodRequest::orderByDesc('id')->value('request_code')], true],
            ['create', [
                'hospitalCode' => Hospital::where('is_active', true)->orderBy('id')->value('code'),
                'bloodType' => 'O-', 'component' => 'red_cells', 'units' => '2',
                'urgency' => 'normal', 'neededBy' => today()->addDay()->toDateString(),
            ], true],
            ['stock', [], false],
        ];

        $failed = false;
        foreach ($calls as [$operation, $params, $withToken]) {
            $call = $demo->callSoap($technician, $operation, $params, $withToken);

            $this->newLine();
            $this->info(str_repeat('=', 70));
            $this->info(WebServicesDemoService::OPERATIONS[$operation]['soap'].($withToken ? '' : ' (no AuthHeader: expect a SoapFault)'));
            $this->info(str_repeat('=', 70));

            $this->comment('--> Request: '.$call['request']['line']);
            $this->line($call['request']['headers']);
            $this->newLine();
            $this->line((string) $call['request']['body']);

            if ($call['response'] === null) {
                $this->error('No response: '.$call['error']);
                $failed = true;

                continue;
            }

            $this->comment("<-- Response: {$call['response']['status']} {$call['response']['reason']} ({$call['duration_ms']} ms)");
            $this->line($call['response']['body']);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
