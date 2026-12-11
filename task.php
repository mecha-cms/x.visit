<?php

if (version_compare(VERSION, '4.0.0', '<')) {
    return;
}

// Rename `**/+/view.{json,yaml,yml}` to `**/+/visit.{json,yaml,yml}`
foreach (g(LOT . D . 'page', 'json,yaml,yml', true) as $k => $v) {
    if ('view' === pathinfo($k, PATHINFO_FILENAME) && '+' === basename(dirname($k))) {
        rename($k, dirname($k) . D . 'visit.' . pathinfo($k, PATHINFO_EXTENSION));
    }
}

unlink(__FILE__);