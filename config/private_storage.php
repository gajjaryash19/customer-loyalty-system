
<?php

// Project is inside htdocs.
// Move three directory levels up to the XAMPP folder.

define(
    "PRIVATE_EXPORT_DIR",
    dirname(__DIR__, 3)
        . DIRECTORY_SEPARATOR
        . "private_exports"
        . DIRECTORY_SEPARATOR
        . "customer-loyalty-system"
);

?>
