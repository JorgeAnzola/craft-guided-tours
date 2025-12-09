<?php
/**
 * Tours Controller
 *
 * Handles tour-related actions in the control panel
 */

namespace jorgeanzola\guidedtours\controllers;

use Craft;
use craft\web\Controller;
use jorgeanzola\guidedtours\GuidedTours;
use yii\web\Response;

class ToursController extends Controller
{
    /**
     * @inheritdoc
     */
    protected array|int|bool $allowAnonymous = false;

    /**
     * Tours index page
     */
    public function actionIndex(): Response
    {
        $currentUser = Craft::$app->getUser()->getIdentity();
        $toursService = GuidedTours::$plugin->tours;

        $groupedTours = $toursService->getToursGrouped($currentUser->id);

        return $this->renderTemplate('guided-tours/_index', [
            'groupedTours' => $groupedTours,
        ]);
    }

    /**
     * Start a specific tour
     */
    public function actionStart(string $tourId): Response
    {
        $toursService = GuidedTours::$plugin->tours;
        $tour = $toursService->getTranslatedTour($tourId);

        if (!$tour) {
            Craft::$app->getSession()->setError(
                Craft::t('guided-tours', 'Tour not found.')
            );
            return $this->redirect('guided-tours');
        }

        // Return JSON for JavaScript to handle
        return $this->asJson([
            'success' => true,
            'tour' => $tour,
        ]);
    }

    /**
     * Mark tour as completed
     */
    public function actionComplete(): Response
    {
        $this->requirePostRequest();

        $tourId = Craft::$app->getRequest()->getRequiredBodyParam('tourId');
        $currentUser = Craft::$app->getUser()->getIdentity();
        $toursService = GuidedTours::$plugin->tours;

        $success = $toursService->markTourCompleted($currentUser->id, $tourId);

        return $this->asJson([
            'success' => $success,
        ]);
    }

    /**
     * Reset a tour (allow user to see it again)
     */
    public function actionReset(string $tourId): Response
    {
        $currentUser = Craft::$app->getUser()->getIdentity();
        $toursService = GuidedTours::$plugin->tours;

        $success = $toursService->resetTourCompletion($currentUser->id, $tourId);

        if ($success) {
            Craft::$app->getSession()->setNotice(
                Craft::t('guided-tours', 'Tour has been reset. It will show again.')
            );
        } else {
            Craft::$app->getSession()->setError(
                Craft::t('guided-tours', 'Failed to reset tour.')
            );
        }

        return $this->redirect('guided-tours');
    }

    /**
     * API: Get list of all tours
     */
    public function actionApiList(): Response
    {
        $currentUser = Craft::$app->getUser()->getIdentity();
        $toursService = GuidedTours::$plugin->tours;

        $tours = $toursService->getAllTours();
        $completedTours = $toursService->getCompletedTours($currentUser->id);

        $result = [];
        foreach ($tours as $tourId => $tour) {
            $result[] = [
                'id' => $tourId,
                'title' => Craft::t('guided-tours', $tour['title']),
                'description' => Craft::t('guided-tours', $tour['description']),
                'page' => $tour['page'] ?? null,
                'completed' => in_array($tourId, $completedTours),
            ];
        }

        return $this->asJson([
            'tours' => $result,
        ]);
    }

    /**
     * API: Get a specific tour
     */
    public function actionApiGet(string $tourId): Response
    {
        $toursService = GuidedTours::$plugin->tours;
        $tour = $toursService->getTranslatedTour($tourId);

        if (!$tour) {
            return $this->asJson([
                'success' => false,
                'error' => 'Tour not found',
            ]);
        }

        return $this->asJson([
            'success' => true,
            'tour' => $tour,
        ]);
    }
}
