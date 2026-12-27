<?php
// SourceBans++ (c) 2014-2026 SourceBans++ Dev Team
// Licensed under the Elastic License 2.0.
// See LICENSE.txt for the full license text and THIRD-PARTY-NOTICES.txt for attributions.

declare(strict_types=1);

namespace Sbpp\Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The panel talks to Steam only over https.
 *
 * Steam's WebAPI takes the key as a query parameter, so a plain http
 * request sends it in clear text. Steam Community redirects http to
 * https, and a profile with a custom URL redirects once more. PHP's
 * `get_headers()` then returns `Location` as an array, which broke the
 * group lookup of `bans.get_groups` ("Array?xml=1").
 *
 * Static guard: it reads the string literals of the panel's own PHP
 * files, so comments may still mention the old addresses.
 */
final class SteamRequestsUseHttpsTest extends TestCase
{
    private const string PLAIN_HTTP_STEAM = '~http://(?:[a-z0-9-]+\.)*(?:steampowered|steamcommunity)\.com~i';

    private const array SKIPPED_DIRECTORIES = ['vendor', 'node_modules', 'tests', 'cache', 'templates_c'];

    public function testNoPhpFileRequestsSteamOverPlainHttp(): void
    {
        $scanned  = 0;
        $findings = [];
        foreach (self::panelPhpFiles() as $path) {
            $scanned++;
            foreach (self::plainHttpSteamLines((string) file_get_contents($path)) as $line) {
                $findings[] = substr($path, strlen(ROOT)) . ':' . $line;
            }
        }

        $this->assertGreaterThan(0, $scanned, 'no PHP file found below ' . ROOT);
        $this->assertSame([], $findings, 'Steam has to be requested over https');
    }

    /** @param list<int> $expected */
    #[DataProvider('sources')]
    public function testScannerReadsStringsOnly(string $source, array $expected): void
    {
        $this->assertSame($expected, self::plainHttpSteamLines($source));
    }

    /** @return array<string, array{string, list<int>}> */
    public static function sources(): array
    {
        return [
            'single quotes'  => ["<?php\n\$u = 'http://api.steampowered.com/x?key=' . \$k;", [2]],
            'interpolated'   => ["<?php\n\$u = \"http://steamcommunity.com/gid/{\$g}/\";", [2]],
            'https'          => ["<?php\n\$u = 'https://api.steampowered.com/x';", []],
            'comment'        => ["<?php\n// http://api.steampowered.com/x", []],
            'another domain' => ["<?php\n\$u = 'http://example.com/steampowered.com';", []],
        ];
    }

    /** @return list<int> line numbers of the string literals with a plain http Steam address */
    private static function plainHttpSteamLines(string $source): array
    {
        $lines = [];
        foreach (\PhpToken::tokenize($source) as $token) {
            if ($token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE])
                && preg_match(self::PLAIN_HTTP_STEAM, $token->text) === 1) {
                $lines[] = $token->line;
            }
        }
        return $lines;
    }

    /** @return iterable<string> */
    private static function panelPhpFiles(): iterable
    {
        $directories = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator(ROOT, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $file): bool => !$file->isDir()
                || !in_array($file->getFilename(), self::SKIPPED_DIRECTORIES, true),
        );
        foreach (new RecursiveIteratorIterator($directories) as $file) {
            if ($file->getExtension() === 'php') {
                yield $file->getPathname();
            }
        }
    }
}
