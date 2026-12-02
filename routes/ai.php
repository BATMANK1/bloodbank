<?php

use App\Mcp\Servers\BloodBankServer;
use App\Mcp\Servers\LocalBloodBankServer;
use Laravel\Mcp\Facades\Mcp;

/*
| MCP servers (SPEC §11, docs/MCP.md).
| - Web: POST http://bloodbank.test/mcp/bloodbank with "Authorization: Bearer <token>".
| - Local (Claude Desktop): php artisan mcp:start bloodbank, user from BLOODBANK_MCP_TOKEN.
*/

Mcp::web('/mcp/bloodbank', BloodBankServer::class)
    ->middleware(['auth:sanctum', 'throttle:api']);

Mcp::local('bloodbank', LocalBloodBankServer::class);
