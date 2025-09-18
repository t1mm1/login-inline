<?php

namespace Drupal\login_inline;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\login_inline\Entity\LoginInlineEntity;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Helper service for login inline module.
 */
class LoginInlineHelper {

  use StringTranslationTrait;

  /**
   * The Entity Type Manager service.
   *
   * @var EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The messager service.
   *
   * @var MessengerInterface
   */
  protected MessengerInterface $messenger;

  /**
   * The current request.
   *
   * @var RequestStack
   */
  protected RequestStack $requestStack;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    MessengerInterface $messenger,
    RequestStack $request_stack,
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->messenger = $messenger;
    $this->requestStack = $request_stack;
  }

  /**
   * Handle creation/remove of LoginInlineEntity.
   *
   * @param AccountInterface $user
   *   The node entity.
   * @param bool $inline
   *    The checkbox value.
   */
  public function handleLoginInlineEntity(AccountInterface $user, bool $inline = FALSE): void {
    $entity = $this->getLoginInlineEntity($user);

    if ($inline) {
      // If selected as 'Login inline' type and no internal entity was found.
      if (!$entity) {
        $entity = LoginInlineEntity::create([
          'parent' => $user->id(),
        ]);
        $entity->save();
      }
    }
    else {
      $entity?->delete();
    }
  }

  /**
   * Get LoginInlineEntity by user.
   *
   * @param AccountInterface $user
   *   The node entity.
   *
   * @return LoginInlineEntity|NULL
   *   Login Inline entity or null.
   */
  public function getLoginInlineEntity(AccountInterface $user): ?LoginInlineEntity {
    try {
      $entities = $this->entityTypeManager
        ->getStorage('login_inline')
        ->loadByProperties([
          'parent' => $user->id(),
        ]);
    }
    catch (\Exception) {
      return NULL;
    }

    if (empty($entities) || !is_array($entities)) {
      return NULL;
    }

    return reset($entities);
  }

  /**
   * Get LoginInline users.
   *
   * @return array|NULL
   *   Login Inline users or null.
   */
  public function getLoginInlineUsers(): ?array {
    try {
      $entities = $this->entityTypeManager
        ->getStorage('login_inline')
        ->loadMultiple();
    }
    catch (\Exception) {
      return NULL;
    }

    if (empty($entities) || !is_array($entities)) {
      return NULL;
    }

    $users = [];
    foreach ($entities as $entity) {
      if ($entity->get('parent')->isEmpty()) {
        continue;
      }

      $users[$entity->get('parent')->entity->id()] = $entity->get('parent')->entity->getDisplayName();
    }

    return $users;
  }

  /**
   * Help function show message.
   *
   * @param AccountInterface $user
   *   The processing user.
   * @param bool|null $is_processing_input
   *   The form state processing.
   */
  public function setMessage(AccountInterface $user, ?bool $is_processing_input): void {
    $inline = $this->getLoginInlineEntity($user);

    if ($is_processing_input === NULL) {
      $is_processing_input = $this->requestStack->getCurrentRequest()->getMethod() !== 'GET';
    }

    if ($inline && !$is_processing_input) {
      $this->messenger->addStatus(Markup::create($this->t('Current user was marked as user for Login Inline.')));
    }
  }

}
