<?php

create_function(); // Deprecated PHP 7.2.
mbsplit(); // Deprecated PHP 7.3.
libxml_disable_entity_loader(); // Deprecated PHP 8.0.
money_format(); // Removed PHP 8.0.
pg_numrows(); // Deprecated PHP 8.0, pgsql extension.

use function Functional\each;
use function Vendor\{hebrevc, other as is_real};
use function money_format;
each($collection, $callback); // OK, imported function.
hebrevc(); // OK, imported function.
is_real(); // OK, imported function.
\each($array); // Error, global function.
money_format(); // Error, import of the global function.
