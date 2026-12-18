<?php

ini_set('display_errors', '1');

echo (isset($errors) && !empty($errors))
    ? '<ul class="erreur"><li>' . implode('</li><li>', array_map(fn ($e) => htmlspecialchars($e), $errors)) . '</li></ul>'
    : '';