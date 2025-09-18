<?php

namespace Drupal\login_inline\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Login Inline settings form.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * The entity type.
   *
   * @var string
   */
  protected string $type = 'node';

  /**
   * The entity type manager.
   *
   * @var EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config_manager,
    protected EntityTypeManagerInterface $entity_type_manager,
  ) {
    parent::__construct($config_factory, $typed_config_manager);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['login_inline.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'login_inline_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('login_inline.settings');

    $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('General'),
      '#open' => TRUE,
      '#weight' => -1,
    ];

    $form['general']['user_edit_form_description'] = [
      '#type' => 'text_format',
      '#title' => $this->t('User edit form description'),
      '#format' => $config->get('user_edit_form_description.format'),
      '#default_value' => $config->get('user_edit_form_description.value') ?: '',
      '#allowed_formats' => ['basic_html'],
    ];

    $form['general']['login_inline_form_description'] = [
      '#type' => 'text_format',
      '#title' => $this->t('Login inline form description'),
      '#format' => $config->get('login_inline_form_description.format'),
      '#default_value' => $config->get('login_inline_form_description.value') ?: '',
      '#allowed_formats' => ['basic_html'],
    ];

    return parent::buildForm($form, $form_state) + $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('login_inline.settings')
      ->set('user_edit_form_description', $form_state->getValue('user_edit_form_description'))
      ->set('login_inline_form_description', $form_state->getValue('login_inline_form_description'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
