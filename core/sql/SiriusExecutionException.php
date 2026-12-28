<?php

declare(strict_types=1);

/**
 * @package         Subway
 * @version         0.1.2
 * @authors         Kant (Aldus)
 * @license         CC BY-SA 4.0
 * @license_terms   https://creativecommons.org/licenses/by-sa/4.0/
 * @platform        WBCE 1.6.x
 * @requirements    PHP 8.4.x (8.3 recommented)
 */

namespace Subway\core\sql;

final class SiriusExecutionException extends \RuntimeException
{

    #[\Override]
    public function __toString()
    {
        echo "__call__";
        echo $this->getMessage();
    }
}
