<?php

namespace App\Ai\Agents;

use App\Ai\Concerns\UsesSiteModel;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * The smallest possible request, sent from the panel's AI settings so an
 * admin can see the chosen provider, model and key actually answer before
 * a visitor finds out they do not.
 */
#[MaxTokens(200)]
#[Timeout(30)]
class ConnectionCheck implements Agent
{
    use Promptable, UsesSiteModel;

    public function instructions(): Stringable|string
    {
        return 'أجب بكلمة واحدة فقط.';
    }
}
