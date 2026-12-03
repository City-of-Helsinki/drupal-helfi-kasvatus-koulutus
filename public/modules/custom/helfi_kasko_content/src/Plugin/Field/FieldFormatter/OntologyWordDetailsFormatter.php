<?php

declare(strict_types=1);

namespace Drupal\helfi_kasko_content\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\helfi_kasko_content\SchoolUtility;
use Drupal\helfi_kasko_content\UnitCategoryUtility;
use Drupal\helfi_kasko_content\UnitOntologyWordDetailsUtility;
use Drupal\helfi_tpr\Entity\Unit;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Field formatter to render TPR unit's Ontologyword details.
 */
#[FieldFormatter(
  id: 'tpr_ontologyword_details_formatter',
  label: new TranslatableMarkup('TPR - Ontologyword details formatter'),
  field_types: [
    'entity_reference',
  ]
)]
final class OntologyWordDetailsFormatter extends FormatterBase {

  /**
   * The UnitOntologyWordDetailsUtility.
   */
  protected UnitOntologyWordDetailsUtility $unitOntologyWordDetailsUtility;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->unitOntologyWordDetailsUtility = $container->get('helfi_kasko_content.unit_ontologyword_details_utility');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $entity = $items->getEntity();
    if (!$entity instanceof Unit) {
      throw new \InvalidArgumentException('The "tpr_ontologyword_details_formatter" can only be used with tpr_unit entities.');
    }

    // The output depends on the unit, the referenced ontologyword details and
    // the current school year setting. Cacheability metadata must be applied
    // to every return value, including empty ones, so cached pages get
    // invalidated when any of these change.
    $cacheability = CacheableMetadata::createFromObject($entity)
      ->addCacheTags([SchoolUtility::SCHOOL_SETTINGS_CACHE_TAG]);

    // Show only for comprehensive schools.
    if (!UnitCategoryUtility::entityHasCategory($entity, UnitCategoryUtility::COMPREHENSIVE_SCHOOL)) {
      $elements = [];
      $cacheability->applyTo($elements);
      return $elements;
    }

    $elements = [];
    $emphasizedEducationItems = [];
    $schoolYear = SchoolUtility::getCurrentComprehensiveSchoolYear();
    $ontologywordDetails = $items->referencedEntities();

    foreach ($ontologywordDetails as $ontologywordDetail) {
      $cacheability->addCacheableDependency($ontologywordDetail);
    }

    // Determine if the school is Swedish-speaking school.
    $isSwedishSpeakingSchool = FALSE;

    if (
      $entity->hasField('field_categories') &&
      !$entity->field_categories->isEmpty()
    ) {
      $values = $entity->field_categories->getValue();
      foreach ($values as $value) {
        if ($value['value'] === 'basic education in Swedish') {
          $isSwedishSpeakingSchool = TRUE;
        }
      }
    }

    foreach ($ontologywordDetails as $ontologywordDetail) {
      /** @var \Drupal\helfi_tpr\Entity\OntologyWordDetails $ontologywordDetail */
      $ontologywordDetail = $ontologywordDetail->hasTranslation($langcode) ? $ontologywordDetail->getTranslation($langcode) : $ontologywordDetail;
      $ontologywordId = $ontologywordDetail->get('ontologyword_id')->getString();
      $detailItems = $ontologywordDetail->get('detail_items');
      $ontologywordIds = [];
      $elementKeyLabel = $this->unitOntologyWordDetailsUtility->findOntologyWordKeysLabelsbyId($ontologywordId);

      foreach ($detailItems as $detailItem) {
        // Show only current schoolyear items.
        if ($detailItem->get('schoolyear')->getValue() === $schoolYear) {
          if (($ontologywordId >= 1 && $ontologywordId <= 3)) {
            $ontologywordIds[] = $detailItem->get('clarification')->getString();
          }
          elseif ($elementKeyLabel) {
            $emphasizedEducationItems[$elementKeyLabel['key']][] = $this->unitOntologyWordDetailsUtility->findLanguageEducationbyId($ontologywordId);
          }
        }
      }

      if (!empty($ontologywordIds)) {
        $emphasizedEducationItems[$elementKeyLabel['key']] = $ontologywordIds;
      }

      if (!empty($emphasizedEducationItems) && !empty($elementKeyLabel)) {
        $elements[$elementKeyLabel['key']] = [
          '#label' => $elementKeyLabel['label'],
          '#items' => $emphasizedEducationItems[$elementKeyLabel['key']],
        ];
      }

      // For Swedish schools the B2 language starts from the 7th grade so the
      // label of the ontology element needs to be altered.
      if ($isSwedishSpeakingSchool && $elementKeyLabel['key'] === '#b2') {
        $elements[$elementKeyLabel['key']]['#label'] = new TranslatableMarkup(
          'Language starting in Grade 7 (B2)',
          [],
          ['context' => 'TPR Ontologyword details schools']
        );
      }
    }

    if (!empty($elements)) {
      $elements['#theme'] = 'tpr_ontologyword_details_formatter';
      $elements['#schoolyear'] = $schoolYear;
    }

    $cacheability->applyTo($elements);

    return $elements;
  }

}
