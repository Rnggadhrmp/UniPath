<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;

#[Bind(AnthropicCampusIntentParser::class)]
interface CampusIntentParser
{
    public function available(): bool;

    /** @return array{tool: string, arguments: array}|null Null indicates that the request needs clarification. */
    public function interpret(string $question, CarbonImmutable $wibNow, bool $canSearchRooms): ?array;
}
