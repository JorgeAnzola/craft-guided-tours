<?php
/**
 * Tours Service
 *
 * Handles tour definitions and user completion tracking
 */

namespace jorgeanzola\guidedtours\services;

use Craft;
use craft\base\Component;
use craft\db\Query;

class ToursService extends Component
{
    /**
     * @var string Table name for tour completions
     */
    private string $completionTable = '{{%guidedtours_completions}}';

    /**
     * @var array|null Cached tour definitions
     */
    private ?array $tourDefinitions = null;

    /**
     * Get all available tours
     */
    public function getAllTours(): array
    {
        if ($this->tourDefinitions === null) {
            $this->tourDefinitions = $this->loadTourDefinitions();
        }

        return $this->tourDefinitions;
    }

    /**
     * Get a specific tour by ID
     */
    public function getTour(string $tourId): ?array
    {
        $tours = $this->getAllTours();
        return $tours[$tourId] ?? null;
    }

    /**
     * Get tour with translated strings
     */
    public function getTranslatedTour(string $tourId): ?array
    {
        $tour = $this->getTour($tourId);
        if (!$tour) {
            return null;
        }

        // Translate tour metadata
        $translated = [
            'id' => $tourId,
            'title' => Craft::t('guided-tours', $tour['title']),
            'description' => Craft::t('guided-tours', $tour['description']),
            'icon' => $tour['icon'] ?? 'info',
            'page' => $tour['page'] ?? null,
            'autoStart' => $tour['autoStart'] ?? false,
            'priority' => $tour['priority'] ?? 100,
            'steps' => [],
        ];

        // Translate each step
        foreach ($tour['steps'] as $step) {
            $translatedStep = [
                'element' => $step['element'],
                'popover' => [
                    'title' => Craft::t('guided-tours', $step['popover']['title']),
                    'description' => Craft::t('guided-tours', $step['popover']['description']),
                ],
            ];

            // Copy optional properties
            if (isset($step['popover']['side'])) {
                $translatedStep['popover']['side'] = $step['popover']['side'];
            }
            if (isset($step['popover']['align'])) {
                $translatedStep['popover']['align'] = $step['popover']['align'];
            }

            $translated['steps'][] = $translatedStep;
        }

        return $translated;
    }

    /**
     * Load tour definitions from JSON files
     */
    private function loadTourDefinitions(): array
    {
        $tours = [];
        $toursPath = Craft::getAlias('@jorgeanzola/guidedtours/tours');

        if (!is_dir($toursPath)) {
            return $tours;
        }

        $files = glob($toursPath . '/*.json');

        foreach ($files as $file) {
            $tourId = pathinfo($file, PATHINFO_FILENAME);
            $content = file_get_contents($file);
            $tour = json_decode($content, true);

            if ($tour && json_last_error() === JSON_ERROR_NONE) {
                $tours[$tourId] = $tour;
            } else {
                Craft::warning("Failed to parse tour file: {$file}", __METHOD__);
            }
        }

        // Sort by priority
        uasort($tours, function ($a, $b) {
            return ($a['priority'] ?? 100) <=> ($b['priority'] ?? 100);
        });

        return $tours;
    }

    /**
     * Get list of completed tour IDs for a user
     */
    public function getCompletedTours(int $userId): array
    {
        $results = (new Query())
            ->select(['tourId'])
            ->from($this->completionTable)
            ->where(['userId' => $userId])
            ->column();

        return $results;
    }

    /**
     * Check if a tour has been completed by a user
     */
    public function isTourCompleted(int $userId, string $tourId): bool
    {
        return (new Query())
            ->from($this->completionTable)
            ->where([
                'userId' => $userId,
                'tourId' => $tourId,
            ])
            ->exists();
    }

    /**
     * Mark a tour as completed
     */
    public function markTourCompleted(int $userId, string $tourId): bool
    {
        // Check if already completed
        if ($this->isTourCompleted($userId, $tourId)) {
            return true;
        }

        try {
            $now = (new \DateTime())->format('Y-m-d H:i:s');
            
            Craft::$app->getDb()->createCommand()
                ->insert($this->completionTable, [
                    'userId' => $userId,
                    'tourId' => $tourId,
                    'dateCompleted' => $now,
                    'dateCreated' => $now,
                    'dateUpdated' => $now,
                ])
                ->execute();

            return true;
        } catch (\Exception $e) {
            Craft::error("Failed to mark tour as completed: " . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Reset a tour completion (allow user to see it again)
     */
    public function resetTourCompletion(int $userId, string $tourId): bool
    {
        try {
            Craft::$app->getDb()->createCommand()
                ->delete($this->completionTable, [
                    'userId' => $userId,
                    'tourId' => $tourId,
                ])
                ->execute();

            return true;
        } catch (\Exception $e) {
            Craft::error("Failed to reset tour: " . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Reset all tours for a user
     */
    public function resetAllTours(int $userId): bool
    {
        try {
            Craft::$app->getDb()->createCommand()
                ->delete($this->completionTable, ['userId' => $userId])
                ->execute();

            return true;
        } catch (\Exception $e) {
            Craft::error("Failed to reset all tours: " . $e->getMessage(), __METHOD__);
            return false;
        }
    }

    /**
     * Get the next tour to auto-start based on current page and completion status
     */
    public function getAutoStartTour(int $userId): ?string
    {
        $completedTours = $this->getCompletedTours($userId);
        $tours = $this->getAllTours();

        foreach ($tours as $tourId => $tour) {
            // Skip if already completed
            if (in_array($tourId, $completedTours)) {
                continue;
            }

            // Check if this tour should auto-start
            if (isset($tour['autoStart']) && $tour['autoStart']) {
                return $tourId;
            }
        }

        return null;
    }

    /**
     * Get tour for specific page (for context-aware tours)
     */
    public function getTourForPage(string $page, int $userId): ?string
    {
        $completedTours = $this->getCompletedTours($userId);
        $tours = $this->getAllTours();

        foreach ($tours as $tourId => $tour) {
            // Skip if already completed
            if (in_array($tourId, $completedTours)) {
                continue;
            }

            // Check if this tour matches the current page
            if (isset($tour['page']) && $this->pageMatches($tour['page'], $page)) {
                return $tourId;
            }
        }

        return null;
    }

    /**
     * Check if a page pattern matches the current page
     */
    private function pageMatches(string $pattern, string $page): bool
    {
        // Simple wildcard matching
        $pattern = str_replace('*', '.*', $pattern);
        return preg_match('#^' . $pattern . '$#', $page) === 1;
    }

    /**
     * Get tours grouped by category for the index page
     */
    public function getToursGrouped(int $userId): array
    {
        $tours = $this->getAllTours();
        $completedTours = $this->getCompletedTours($userId);

        $grouped = [
            'getting-started' => [
                'label' => Craft::t('guided-tours', 'Getting Started'),
                'tours' => [],
            ],
            'content' => [
                'label' => Craft::t('guided-tours', 'Content Management'),
                'tours' => [],
            ],
            'assets' => [
                'label' => Craft::t('guided-tours', 'Assets & Media'),
                'tours' => [],
            ],
            'advanced' => [
                'label' => Craft::t('guided-tours', 'Advanced Features'),
                'tours' => [],
            ],
        ];

        foreach ($tours as $tourId => $tour) {
            $category = $tour['category'] ?? 'getting-started';
            
            if (!isset($grouped[$category])) {
                $category = 'getting-started';
            }

            $grouped[$category]['tours'][] = [
                'id' => $tourId,
                'title' => Craft::t('guided-tours', $tour['title']),
                'description' => Craft::t('guided-tours', $tour['description']),
                'icon' => $tour['icon'] ?? 'info',
                'page' => $tour['page'] ?? null,
                'stepCount' => count($tour['steps']),
                'completed' => in_array($tourId, $completedTours),
            ];
        }

        // Remove empty categories
        return array_filter($grouped, fn($cat) => !empty($cat['tours']));
    }
}
