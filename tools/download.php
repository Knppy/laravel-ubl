<?php

declare(strict_types=1);

/**
 * Downloads a file, leaving nothing behind when that fails halfway.
 */
function download(string $url, string $target): string
{
    if (! is_dir(dirname($target)) && ! mkdir(dirname($target), recursive: true)) {
        throw new RuntimeException('Could not create '.dirname($target).'.');
    }

    if (! copy($url, "{$target}.part") || ! rename("{$target}.part", $target)) {
        throw new RuntimeException("Could not download {$url}.");
    }

    return $target;
}

/**
 * Unpacks an archive, or only the entries below a prefix.
 */
function unzip(string $archive, string $directory, string $prefix = ''): void
{
    $zip = new ZipArchive;

    if ($zip->open($archive) !== true) {
        throw new RuntimeException("Could not open {$archive}.");
    }

    $entries = [];

    for ($index = 0; $index < $zip->numFiles; $index++) {
        $name = (string) $zip->getNameIndex($index);

        if (str_starts_with($name, $prefix)) {
            $entries[] = $name;
        }
    }

    if (! $zip->extractTo($directory, $entries) || ! $zip->close()) {
        throw new RuntimeException("Could not unpack {$archive}.");
    }
}
