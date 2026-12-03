<?php

declare(strict_types=1);

namespace Drupal\Tests\helfi_kasko_content\Kernel;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\State\StateInterface;
use Drupal\helfi_kasko_content\SchoolUtility;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests SchoolUtility setters.
 */
#[Group('helfi_kasko_content')]
#[RunTestsInSeparateProcesses]
#[CoversClass(SchoolUtility::class)]
class SchoolUtilityTest extends KernelTestBase {

  private const string CACHE_ID = 'helfi_kasko_content_test';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
  ];

  /**
   * Data provider for setter tests.
   *
   * @return array<string, array{string, string}>
   *   The setter method and the state key.
   */
  public static function setterProvider(): array {
    return [
      'high school year' => ['setCurrentHighSchoolYear', SchoolUtility::HIGH_SCHOOL_YEAR_KEY],
      'comprehensive school year' => ['setCurrentComprehensiveSchoolYear', SchoolUtility::COMPREHENSIVE_SCHOOL_YEAR_KEY],
      'additional schools' => ['setAdditionalSchools', SchoolUtility::ADDITIONAL_SCHOOLS],
    ];
  }

  /**
   * Tests that setters store the value and invalidate the cache tag.
   */
  #[DataProvider('setterProvider')]
  public function testSetterInvalidatesCacheTag(string $method, string $key): void {
    $this->primeCache();
    SchoolUtility::{$method}('2025-2026');

    $this->assertSame('2025-2026', $this->container->get(StateInterface::class)->get($key));
    $this->assertFalse($this->cache()->get(self::CACHE_ID), 'Cache item tagged with the school settings tag is invalidated.');

    // Setting the same value again must not invalidate caches.
    $this->primeCache();
    SchoolUtility::{$method}('2025-2026');

    $this->assertNotFalse($this->cache()->get(self::CACHE_ID), 'Cache item is kept when the value does not change.');
  }

  /**
   * Gets the cache backend used in tests.
   */
  private function cache(): CacheBackendInterface {
    return $this->container->get('cache.default');
  }

  /**
   * Stores a cache item tagged with the school settings tag.
   */
  private function primeCache(): void {
    $this->cache()->set(
      self::CACHE_ID,
      'data',
      CacheBackendInterface::CACHE_PERMANENT,
      [SchoolUtility::SCHOOL_SETTINGS_CACHE_TAG],
    );
  }

}
