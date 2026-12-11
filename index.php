<?php namespace x\visit;

if (\in_array(\ip(), ['127.0.0.1', '::1'])) {
    return; // Offline, ignore!
}

if (isset($state->x->user, $user) && $user->exist) {
    return; // Logged-in, ignore!
}

function route__page($content, $path) {
    if (null !== $content) {
        return $content;
    }
    // Do not count page visit(s) if page is requested with something else other than normal web browser(s)
    if (
        // <https://http.dev/sec-purpose>
        \ask('sec-purpose') ||
        // <https://http.dev/purpose>
        'prefetch' === \ask('purpose') ||
        'prefetch' === \ask('x-moz') ||
        'prefetch' === \ask('x-purpose') ||
        'preview' === \ask('x-purpose')
    ) {
        return;
    }
    \extract(\lot(), \EXTR_SKIP);
    $path = \trim($path ?? $state->home ?? 'index', '/');
    if (!$file = \exist(\LOT . \D . 'page' . \D . $path . '.{' . \x\page\x() . '}', 1)) {
        return;
    }
    $folder = \dirname($file) . \D . \pathinfo($file, \PATHINFO_FILENAME) . \D . '+';
    if (!\is_dir($folder) && !\mkdir($folder, 0775, true) && !\is_dir($folder)) {
        return;
    }
    if (!$lock = \fopen($folder . \D . 'visit.lock', 'c')) {
        return;
    }
    try {
        if (!\flock($lock, \LOCK_EX)) {
            return;
        }
        \clearstatcache();
        $past = 0;
        if ($visit = \exist($folder . \D . 'visit.{json,yaml,yml}', 1)) {
            if (!\is_readable($visit)) {
                return;
            }
            $s = \trim((string) \file_get_contents($visit));
            // Better to lose one page visit than to write away the wrong data
            if ("" === $s || \strspn($s, '0123456789') !== \strlen($s) || ($past = (int) $s) < 1) {
                return;
            }
        } else {
            $visit = $folder . \D . 'visit.json';
        }
        if (!$f = \fopen($ff = $visit . '~', 'w')) {
            return;
        }
        \chmod($ff, 0600);
        $now = (string) ($past + 1);
        if ($valid = \strlen($now) === \fwrite($f, $now) && \fflush($f)) {
            $valid = \fsync($f);
        }
        $valid = \fclose($f) && $valid;
        if (!$valid || !\rename($ff, $visit)) {
            \is_file($ff) && \unlink($ff);
        }
    } finally {
        \fclose($lock);
    }
}

\Hook::set('route.page', __NAMESPACE__ . "\\route__page", 0);