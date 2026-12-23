<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl\Tests\Support;

use DOMDocument;
use DOMElement;
use RuntimeException;

require_once __DIR__.'/../../tools/download.php';

/**
 * Runs the official Schematron rules with Saxon, on the local Java or in Docker.
 *
 * PHP cannot do this itself: the rules need XSLT 2.0.
 */
final class Schematron
{
    private const string ROOT = __DIR__.'/../..';

    private const string IMAGE = 'eclipse-temurin:21-jre';

    private const string MAVEN = 'https://repo1.maven.org/maven2';

    private const array JARS = [
        'net/sf/saxon/Saxon-HE/12.9/Saxon-HE-12.9.jar',
        'org/xmlresolver/xmlresolver/5.3.3/xmlresolver-5.3.3.jar',
        'org/xmlresolver/xmlresolver/5.3.3/xmlresolver-5.3.3-data.jar',
    ];

    private const string COMPILER = 'name/dmaus/schxslt/schxslt/1.10.1/schxslt-1.10.1.jar';

    private const array RULES = ['CEN-EN16931-UBL', 'PEPPOL-EN16931-UBL'];

    /**
     * @param  string  $documents  A directory of XML files, relative to the package root.
     * @return array<string, list<string>> the fatal rules each file breaks
     */
    public static function validate(string $documents): array
    {
        self::install();

        $files = array_map(basename(...), glob(self::ROOT."/{$documents}/*.xml") ?: []);
        $failures = array_fill_keys($files, []);

        foreach (self::RULES as $rules) {
            $compiled = "build/schematron/{$rules}.xsl";

            if (! is_file(self::ROOT.'/'.$compiled)) {
                self::transform(
                    'build/peppol/3.1.0/rules/sch/'.$rules.'.sch',
                    'build/schematron/schxslt/xslt/2.0/pipeline-for-svrl.xsl',
                    $compiled,
                );
            }

            $reports = "build/schematron/reports/{$rules}";

            if (! is_dir(self::ROOT."/{$reports}")) {
                mkdir(self::ROOT."/{$reports}", recursive: true);
            }

            array_map(unlink(...), glob(self::ROOT."/{$reports}/*") ?: []);
            self::transform($documents, $compiled, $reports);

            foreach ($files as $file) {
                $failures[$file] = [...$failures[$file], ...self::fatal(self::ROOT."/{$reports}/{$file}")];
            }
        }

        return $failures;
    }

    private static function install(): void
    {
        foreach ([...self::JARS, self::COMPILER] as $jar) {
            $target = self::ROOT.'/build/schematron/'.basename($jar);

            if (! is_file($target)) {
                download(self::MAVEN.'/'.$jar, $target);
            }
        }

        if (! is_dir(self::ROOT.'/build/schematron/schxslt')) {
            unzip(self::ROOT.'/build/schematron/'.basename(self::COMPILER), self::ROOT.'/build/schematron/schxslt', 'xslt/');
        }
    }

    private static function transform(string $source, string $stylesheet, string $output): void
    {
        $local = self::succeeds(['java', '-version']);
        $jars = array_map(fn (string $jar): string => 'build/schematron/'.basename($jar), self::JARS);
        $command = ['java', '-cp', implode($local ? PATH_SEPARATOR : ':', $jars), 'net.sf.saxon.Transform', "-s:{$source}", "-xsl:{$stylesheet}", "-o:{$output}"];

        if (! $local) {
            $command = ['docker', 'run', '--rm', '-v', realpath(self::ROOT).':/work', '-w', '/work', self::IMAGE, ...$command];
        }

        if (! self::succeeds($command, $log)) {
            throw new RuntimeException("Saxon failed:\n{$log}");
        }
    }

    /**
     * @param  list<string>  $command
     */
    private static function succeeds(array $command, ?string &$log = null): bool
    {
        $file = tempnam(sys_get_temp_dir(), 'ubl');
        $process = proc_open($command, [1 => ['file', (string) $file, 'w'], 2 => ['file', (string) $file, 'a']], $pipes, self::ROOT);
        $status = $process === false ? 1 : proc_close($process);
        $log = (string) file_get_contents((string) $file);
        unlink((string) $file);

        return $status === 0;
    }

    /**
     * @return list<string>
     */
    private static function fatal(string $report): array
    {
        $document = new DOMDocument;

        if (! is_file($report) || ! $document->load($report)) {
            throw new RuntimeException("There is no report at {$report}.");
        }

        $failures = [];

        foreach (['failed-assert', 'successful-report'] as $element) {
            foreach ($document->getElementsByTagNameNS('http://purl.oclc.org/dsdl/svrl', $element) as $failure) {
                /** @var DOMElement $failure */
                if ($failure->getAttribute('flag') !== 'warning') {
                    $failures[] = trim($failure->textContent).' @ '.$failure->getAttribute('location');
                }
            }
        }

        return $failures;
    }
}
