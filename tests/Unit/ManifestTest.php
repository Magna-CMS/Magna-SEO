<?php

declare(strict_types=1);

namespace Magna\Seo\Tests\Unit;

use Magna\Plugins\Manifest;
use PHPUnit\Framework\TestCase;

/**
 * A manifest may only claim what the plugin ships. SEO has web routes and
 * admin navigation but no API routes, so it must not advertise any.
 */
final class ManifestTest extends TestCase
{
    public function test_manifest_is_valid(): void
    {
        $manifest = Manifest::loadFromFile(__DIR__.'/../../magna.json');

        $this->assertNotSame('', $manifest->name);
        $this->assertNotSame('', $manifest->entryClass);
    }

    public function test_manifest_does_not_claim_api_routes_the_plugin_lacks(): void
    {
        $path = dirname(__DIR__, 2);
        $json = json_decode((string) file_get_contents($path.'/magna.json'), true, flags: JSON_THROW_ON_ERROR);
        $provides = is_array($json) && is_array($json['provides'] ?? null) ? $json['provides'] : [];

        $this->assertFileDoesNotExist($path.'/routes/api.php');
        $this->assertArrayNotHasKey('apiRoutes', $provides);
    }
}
