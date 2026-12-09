<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Ends the current guest's turn. The CSRF token and any staff login stay.
unset($_SESSION['guest_id']);
redirect('/');
