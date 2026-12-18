<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Problem;

/**
 * The state of the resource does not permit the call (status 409).
 *
 * @api The caller is the merchant application.
 */
final class Conflict extends ApiProblem
{
}
