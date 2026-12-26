<?php

declare(strict_types=1);

namespace App\Core;

/** A problem whose message is safe, and meant, to be shown to the visitor. */
final class UserError extends \RuntimeException
{
}
