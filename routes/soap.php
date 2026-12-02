<?php

use App\Http\Controllers\SoapController;
use Illuminate\Support\Facades\Route;

/*
| SOAP web service (SPEC §7), loaded in bootstrap/app.php without the "web"
| middleware group: no session, no cookies and no CSRF check, like the REST
| API. There is no web login; the token travels in the SOAP AuthHeader.
| Accept-Language picks the language of faults and eligibility reasons.
*/

Route::get('/soap/bloodbank', [SoapController::class, 'wsdl'])->name('soap.wsdl');
Route::post('/soap/bloodbank', [SoapController::class, 'handle'])
    ->middleware('throttle:api')
    ->name('soap.handle');
