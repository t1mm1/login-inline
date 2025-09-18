<?php

namespace Drupal\login_inline\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\login_inline\LoginInlineHelper;
use Drupal\user\Entity\User;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Login inline form.
 */
class LoginInlineForm extends FormBase {

  /**
   * The Login Inline helper.
   *
   * @var LoginInlineHelper
   */
  protected LoginInlineHelper $loginInlineHelper;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    protected LoginInlineHelper $login_inline_helper,
  ) {
    $this->loginInlineHelper = $login_inline_helper;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('login_inline.helper'),
    );
  }

  /**
   * @inheritDoc
   */
  public function getFormId(): string {
    return 'login_inline_form';
  }

  /**
   * @inheritDoc
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['description'] = [
      '#type' => 'html_tag',
      '#tag' => 'div',
      '#value' => $this->configFactory()->get('login_inline.settings')->get('login_inline_form_description.value'),
      '#attributes' => [
        'class' => ['form-item__description'],
      ],
    ];

    $form['account'] = [
      '#type' => 'select',
      '#title' => $this->t('Select user account'),
      '#options' => $this->loginInlineHelper->getLoginInlineUsers() ?? [],
      '#empty_option' => $this->t('- Account -'),
      '#cache' => [
        'contexts' => [
          'user.roles:anonymous',
        ],
        'tags' => [
          'login_inline_list',
          'user_list',
        ],
      ],
    ];

    $form['actions']['#type'] = 'actions';
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Login'),
      '#states' => [
        'disabled' => [
          ':input[name="account"]' => ['value' => ''],
        ],
      ],
    ];

    return $form;
  }

  /**
   * @inheritDoc
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $uid = $form_state->getValue('account');
    $account = User::load($uid);

    if ($account && $account->isActive()) {
      user_login_finalize($account);

      $this->messenger()->addStatus($this->t('You are now logged in as %name.', [
        '%name' => $account->getDisplayName(),
      ]));

      $this->logger('login_inline')->notice('User %name (uid: %uid) logged in via inline login form.', [
        '%name' => $account->getDisplayName(),
        '%uid' => $account->id(),
      ]);

      $form_state->setRedirect('<front>');
    }
    else {
      $this->messenger()->addError($this->t('Unable to login. Please select a valid active user.'));
    }
  }

}
