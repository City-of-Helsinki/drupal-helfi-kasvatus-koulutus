<?php

declare(strict_types=1);

namespace Drupal\helfi_kasko_content;

use Drupal\Core\Cache\Cache;

/**
 * Contains helper functions for school addons.
 */
class SchoolUtility {

  /**
   * School year key used with State API and additional schools.
   */
  public const HIGH_SCHOOL_YEAR_KEY = 'helfi_kasko_content.high_school_year';
  public const COMPREHENSIVE_SCHOOL_YEAR_KEY = 'helfi_kasko_content.comprehensive_school_year';
  public const ADDITIONAL_SCHOOLS = 'helfi_kasko_content.additional_schools_to_school_index';

  /**
   * Cache tag invalidated when school settings (e.g. school years) change.
   */
  public const SCHOOL_SETTINGS_CACHE_TAG = 'helfi_kasko_content:school_settings';

  /**
   * Helper function to get the current high school year.
   *
   * @return string|null
   *   The current school year, e.g. "2022-2023".
   */
  public static function getCurrentHighSchoolYear(): ?string {
    return \Drupal::state()->get(self::HIGH_SCHOOL_YEAR_KEY);
  }

  /**
   * Helper function to get the current comprehensive school year.
   *
   * @return string|null
   *   The current school year, e.g. "2022-2023".
   */
  public static function getCurrentComprehensiveSchoolYear(): ?string {
    return \Drupal::state()->get(self::COMPREHENSIVE_SCHOOL_YEAR_KEY);
  }

  /**
   * Helper function to get the additional schools.
   *
   * @return array
   *   The school IDs as an array.
   */
  public static function getAdditionalSchools(): array {
    $schools = \Drupal::state()->get(self::ADDITIONAL_SCHOOLS);

    if (empty($schools)) {
      return [];
    }

    // Explode the string into an array and trim each element.
    return array_map('trim', explode(',', $schools));
  }

  /**
   * Helper function to set the current high school year.
   *
   * @param string $schoolYear
   *   The current school year, e.g. "2022-2023".
   */
  public static function setCurrentHighSchoolYear(string $schoolYear) {
    self::setSetting(self::HIGH_SCHOOL_YEAR_KEY, $schoolYear);
  }

  /**
   * Helper function to set the comprehensive current school year.
   *
   * @param string $schoolYear
   *   The current school year, e.g. "2022-2023".
   */
  public static function setCurrentComprehensiveSchoolYear(string $schoolYear) {
    self::setSetting(self::COMPREHENSIVE_SCHOOL_YEAR_KEY, $schoolYear);
  }

  /**
   * Helper function to set the additional schools to school index.
   *
   * @param string $additionalSchools
   *   A comma separated list of additional schools, e.g. "1234,2345,3456".
   */
  public static function setAdditionalSchools(string $additionalSchools) {
    self::setSetting(self::ADDITIONAL_SCHOOLS, $additionalSchools);
  }

  /**
   * Stores a school setting and invalidates dependent caches if it changed.
   *
   * State API values carry no cacheability metadata, so rendered output
   * depending on these settings uses SCHOOL_SETTINGS_CACHE_TAG instead.
   * Note that setting the values directly with "drush state:set" bypasses
   * this, and requires clearing caches manually.
   *
   * @param string $key
   *   The state key.
   * @param string $value
   *   The value.
   */
  private static function setSetting(string $key, string $value): void {
    $state = \Drupal::state();
    if ($state->get($key) === $value) {
      return;
    }
    $state->set($key, $value);
    Cache::invalidateTags([self::SCHOOL_SETTINGS_CACHE_TAG]);
  }

  /**
   * Gets the school year from a starting year.
   *
   * @param int $firstYear
   *   The year.
   *
   * @return string
   *   The school year, e.g. '2022-2023'.
   */
  public static function composeSchoolYear(int $firstYear): string {
    return $firstYear . '-' . strval($firstYear + 1);
  }

  /**
   * Gets the start year from a school year period.
   *
   * @param string $schoolYear
   *   The school year, e.g. '2022-2023'.
   *
   * @return string
   *   The year.
   */
  public static function splitStartYear(string $schoolYear): string {
    return strtok($schoolYear, '-');
  }

}
