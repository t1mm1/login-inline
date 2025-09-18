<?php

namespace Drupal\login_inline\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\login_inline\LoginInlineHelper;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Generic form alter hook implementation for the Login Inline module.
 */
class FormAlter {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    private ConfigFactoryInterface $configFactory,
    private RequestStack $requestStack,
    private AccountInterface $currentUser,
    private LoginInlineHelper $loginInlineHelper,
  ) {
  }

  /**
   * Implements hook_form_FORM_ID_alter().
   */
  #[Hook('form_user_form_alter')]
  public function formUserFormAlter(array &$form, FormStateInterface $form_state, $form_id): void {
    if (!$form_state->getFormObject() instanceof EntityFormInterface) {
      return;
    }

    // Check user access to the service.
    if (!$this->currentUser->hasPermission('administer login inline configuration')) {
      return;
    }

    $user = $form_state->getFormObject()->getEntity();
    $inline = $this->loginInlineHelper->getLoginInlineEntity($user);

    $this->loginInlineHelper->setMessage($user, $form_state->isProcessingInput());

    $form['user_inline_login'] = [
      '#type' => 'details',
      '#title' => $this->t('Login Inline settings'),
      '#weight' => 20,
      '#open' => TRUE,
    ];

    $form['user_inline_login']['inline'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use this account for inline login'),
      '#description' => $this->t('Enable this option to allow this user account to be available for inline login signing in without entering a username or password.'),
      '#default_value' => $inline ? 1 : 0,
    ];

    $form['user_inline_login']['description'] = [
      '#type' => 'html_tag',
      '#tag' => 'div',
      '#value' => $this->configFactory->get('login_inline.settings')->get('user_edit_form_description.value'),
      '#attributes' => [
        'class' => ['form-item__description'],
      ]
    ];

    foreach (array_keys($form['actions']) as $action) {
      if ($action !== 'preview' && isset($form['actions'][$action]['#type']) && $form['actions'][$action]['#type'] === 'submit') {
        $form['actions'][$action]['#submit'][] = [self::class, 'loginInlineFormSubmit'];
      }
    }
  }

  /**
   * Help function for submit user form.
   */
  public static function loginInlineFormSubmit(array $form, FormStateInterface $form_state): void {
    \Drupal::service('login_inline.helper')->handleLoginInlineEntity(
      $form_state->getFormObject()->getEntity(),
      $form_state->getValue('inline'),
    );
  }

}
