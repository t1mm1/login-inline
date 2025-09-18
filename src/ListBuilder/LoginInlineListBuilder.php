<?php

namespace Drupal\login_inline\ListBuilder;

use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Link;

/**
 * Class to build a listing of inline logins list.
 */
class LoginInlineListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['uid'] = $this->t('UID');
    $header['parent'] = $this->t('User login');
    $header['user'] = $this->t('Added by');

    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    $row['uid'] = $this->getUserUid($entity);
    $row['parent'] = $this->getUserLink($entity, TRUE);
    $row['user'] = $this->getUserLink($entity);

    return $row + parent::buildRow($entity);
  }

  /**
   * Help function for getting user uid (owner).
   *
   * @param EntityInterface $entity
   *   The item list entity.
   *
   * @return string
   *   User uid.
   */
  public function getUserUid(EntityInterface $entity): string {
    $parent = $entity->getParent();
    if ($parent) {
      $uid = $parent->id();
    }
    else {
      $uid = $this->t('[-]');
    }

    return $uid;
  }

  /**
   * Help function for getting user (owner) profile link.
   *
   * @param EntityInterface $entity
   *   The item list entity.
   * @param bool $parent
   *   The user entity type.
   *
   * @return Link|null
   *   Link to profile.
   */
  public function getUserLink(EntityInterface $entity, $parent = FALSE): Link|null {
    if ($parent) {
      $user = $entity->getParent();
    }
    else {
      $user = $entity->getUser();
    }

    if ($user) {
      $link = $user->toLink($user->getDisplayName());
    }
    else {
      $link = $this->t('[User was removed]');
    }

    return $link;
  }

}
