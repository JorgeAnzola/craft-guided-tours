<?php

namespace jorgeanzola\guidedtours\models;

use craft\base\Model;

/**
 * Guided Tours Settings Model
 */
class Settings extends Model
{
    /**
     * @var bool Whether the plugin is enabled
     */
    public bool $enabled = true;

    /**
     * @var bool Whether to show the welcome tour to new users
     */
    public bool $showWelcomeTour = true;

    /**
     * @var bool Whether to show the floating help button
     */
    public bool $showFloatingButton = true;

    /**
     * @var array Custom tour paths (for extending with custom tours)
     */
    public array $customTourPaths = [];

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['enabled', 'showWelcomeTour', 'showFloatingButton'], 'boolean'],
            ['customTourPaths', 'safe'],
        ];
    }
}
