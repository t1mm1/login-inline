<?php

namespace Drupal\login_inline\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\user\EntityOwnerInterface;
use Drupal\user\EntityOwnerTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\user\UserInterface;

/**
 * The property entity.
 *
 * @ContentEntityType(
 *   id = "login_inline",
 *   label = @Translation("Login inline"),
 *   label_collection = @Translation("Login inline"),
 *   base_table = "login_inline",
 *   data_table = "login_inline_field_data",
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid",
 *   },
 *   handlers = {
 *     "view_builder" = "Drupal\Core\Entity\EntityViewBuilder",
 *     "list_builder" = "Drupal\login_inline\ListBuilder\LoginInlineListBuilder",
 *     "form" = {
 *       "delete" = "Drupal\Core\Entity\ContentEntityDeleteForm",
 *     },
 *     "access" = "Drupal\Core\Entity\EntityAccessControlHandler",
 *     "route_provider" = {
 *        "html" = "Drupal\Core\Entity\Routing\AdminHtmlRouteProvider",
 *      },
 *   },
 *   links = {
 *     "delete-form" = "/admin/people/login-inline/{login_inline}/delete",
 *     "collection" = "/admin/people/login-inline",
 *   },
 *   admin_permission = "administer users",
 *   translatable = FALSE,
 * )
 */
class LoginInlineEntity extends ContentEntityBase implements EntityOwnerInterface {

  use EntityOwnerTrait;

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields[$entity_type->getKey('id')] = BaseFieldDefinition::create('integer')
      ->setLabel(t('ID'))
      ->setDescription(t('Entity ID.'));

    $fields['uuid'] = BaseFieldDefinition::create('uuid')
      ->setLabel(t('UUID'))
      ->setDescription(t('The UUID.'))
      ->setReadOnly(TRUE);

    $fields['uid'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Author'))
      ->setDescription(t('The author of the entity.'))
      ->setSetting('target_type', 'user')
      ->setDefaultValueCallback(static::class . '::getCurrentUserId');

    $fields['parent'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Parent'))
      ->setDescription(t('The user entity.'))
      ->setSetting('target_type', 'user')
      ->setSetting('handler', 'default')
      ->setRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'hidden',
        'weight' => -5,
      ]);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Created'))
      ->setDescription(t('The created datetime.'));

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(t('Changed'))
      ->setDescription(t('The changed datetime.'));

    return $fields;
  }

  /**
   * Returns the current user id for default value callbacks.
   */
  public static function getCurrentUserId(): array {
    return [\Drupal::currentUser()->id()];
  }

  /**
   * Return user entity.
   *
   * @return UserInterface|null
   *   User entity.
   */
  public function getUser(): ?UserInterface {
    $user = $this->get('uid')->entity;
    return ($user instanceof UserInterface) ? $user : NULL;
  }

  /**
   * Return parent entity.
   *
   * @return UserInterface|null
   *   User entity.
   */
  public function getParent(): ?UserInterface {
    $user = $this->get('parent')->entity;
    return ($user instanceof UserInterface) ? $user : NULL;
  }

}
