<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class NewsletterSubscriptionData
{
    /**
     * @param  list<array{blog: string, frequency: string}>  $subscriptions
     */
    public function __construct(
        public string $email,
        public array $subscriptions,
    ) {}
}
