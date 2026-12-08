<?php
namespace Jonnysp\Pannorama\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FilesModel;
use Contao\File;
use Contao\Image\ImportantPart;
use Contao\Image\ResizeConfiguration;
use Contao\Image\ResizeOptions;
use Contao\System;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use Jonnysp\Pannorama\Model\PannoramaModel;
use Jonnysp\Pannorama\Model\PannoramaSceneModel;
use Jonnysp\Pannorama\Model\PannoramaHotspotModel;

#[AsContentElement(
    category: 'pannorama',
    template: 'ce_pannorama'
)]
class PannoramaViewerController extends AbstractContentElementController
{
    protected function getResponse(
        FragmentTemplate $template, 
        ContentModel $model, 
        Request $request
    ): Response
    {
        $container = System::getContainer();

        $rootDir = $container->getParameter('kernel.project_dir');
        $objPannorama = PannoramaModel::findByPK($model->pannoramaviewer);

        $GLOBALS['TL_CSS'][] = 'bundles/jonnysppannorama/pannellum.css|static';
        $GLOBALS['TL_CSS'][] = 'bundles/jonnysppannorama/hotspots.css|static';
        $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/jonnysppannorama/pannellum.js|static';

        $config = [];

        if ($objPannorama !== null) {
            // Translation laden
            $locale = $request ? strtoupper($request->getLocale()) : 'EN';
            $translationFile = $rootDir . '/public/bundles/jonnysppannorama/' . $locale . '.json';
            if (!file_exists($translationFile)) {
                $translationFile = $rootDir . '/web/bundles/jonnysppannorama/' . $locale . '.json';
            }

            if (file_exists($translationFile)) {
                $config['default']['strings'] = json_decode(file_get_contents($translationFile), true);
            }

            $config['default']['firstScene'] = $objPannorama->firstScene;
            $config['default']['sceneFadeDuration'] = (int) $objPannorama->sceneFadeDuration;
            $config['default']['autoLoad'] = (bool) $objPannorama->autoLoad;

            if (!(bool) $objPannorama->autoLoad && isset($objPannorama->preview)) {
                $fileModel = FilesModel::findByPk($objPannorama->preview);
                if ($fileModel) {
                    $config['default']['preview'] = $fileModel->path;
                }
                $config['default']['loadButtonLabel'] = $objPannorama->loadButtonLabel;
            }

            $config['default']['hotSpotDebug'] = (bool) $objPannorama->hotSpotDebug;

            // Szenen
            if (PannoramaSceneModel::countBy('pid', $objPannorama->id) > 0) {
                foreach (PannoramaSceneModel::findByPid($objPannorama->id) as $value) {
                    if ((bool) $value->showTitle) {
                        if ($value->title !== '') {
                            $config['scenes'][$value->id]['title'] = $value->title;
                        }
                        if ($value->author !== '') {
                            $config['scenes'][$value->id]['author'] = $value->author;
                        }
                    }

                    $tempposition = unserialize((string) $value->position, ['allowed_classes' => false]);
                    if (is_array($tempposition)) {
                        $config['scenes'][$value->id]['pitch'] = (float) ($tempposition[0] ?? 0);
                        $config['scenes'][$value->id]['yaw'] = (float) ($tempposition[1] ?? 0);
                        $config['scenes'][$value->id]['hfov'] = (int) ($tempposition[2] ?? 100);
                    }

                    // Szenentyp
                    switch ($value->type) {
                        case 'equirectangular':
                            $config['scenes'][$value->id]['type'] = 'equirectangular';
                            $fileModel = FilesModel::findByPk($value->panorama);
                            if ($fileModel) {
                                $config['scenes'][$value->id]['panorama'] = $fileModel->path;
                            }
                            break;

                        case 'cubemap_single':
                            $config['scenes'][$value->id]['type'] = 'cubemap';
                            $filemodel = FilesModel::findByPk($value->panorama);
                            if ($filemodel) {
                                $file = new File($filemodel->path);
                                $panelsizeheight = $file->imageSize[1] / 3;
                                $panelsizewidth = $file->imageSize[0] / 4;

                                if ($panelsizeheight == $panelsizewidth) {
                                    $cubemap = [];
                                    $resizeconfig = (new ResizeConfiguration())
                                        ->setWidth($panelsizewidth)
                                        ->setHeight($panelsizeheight)
                                        ->setMode(ResizeConfiguration::MODE_CROP)
                                        ->setZoomLevel(100);

                                    $imageFactory = System::getContainer()->get('contao.image.factory');
                                    $imageResizer = System::getContainer()->get('contao.image.resizer');

                                    $image = $imageFactory->create($rootDir . '/' . $filemodel->cloneOriginal()->path);

                                    // Front, Right, Back, Left, Top, Bottom
                                    $parts = [
                                        [0.25, 0.333333333333333, 0.25, 0.333333333333333],
                                        [0.5, 0.333333333333333, 0.25, 0.333333333333333],
                                        [0.75, 0.333333333333333, 0.25, 0.333333333333333],
                                        [0, 0.333333333333333, 0.25, 0.333333333333333],
                                        [0.25, 0, 0.25, 0.333333333333333],
                                        [0.25, 0.666666666666666, 0.25, 0.333333333333333],
                                    ];

                                    foreach ($parts as $part) {
                                        $image->setImportantPart(new ImportantPart($part[0], $part[1], $part[2], $part[3]));
                                        $cubemap[] = $imageResizer->resize($image, $resizeconfig, new ResizeOptions())->getUrl($rootDir);
                                    }

                                    $config['scenes'][$value->id]['cubeMap'] = $cubemap;
                                }
                            }
                            break;

                        case 'cubemap_multi':
                            $config['scenes'][$value->id]['type'] = 'cubemap';
                            if ($value->panoramafront && $value->panoramaright && $value->panoramaback && $value->panoramaleft && $value->panoramaup && $value->panoramadown) {
                                $cubemap = [];
                                foreach (['panoramafront', 'panoramaright', 'panoramaback', 'panoramaleft', 'panoramaup', 'panoramadown'] as $field) {
                                    $fm = FilesModel::findByPk($value->$field);
                                    if ($fm) {
                                        $cubemap[] = $fm->path;
                                    }
                                }
                                $config['scenes'][$value->id]['cubeMap'] = $cubemap;
                            }
                            break;
                    }

                    if ((bool) $value->autoRotateOn) {
                        $config['scenes'][$value->id]['autoRotate'] = (int) $value->autoRotate;
                        $config['scenes'][$value->id]['autoRotateInactivityDelay'] = (int) $value->autoRotateInactivityDelay;
                    }

                    if ((bool) $value->showZoomCtrl || (bool) $value->showFullscreenCtrl) {
                        $config['scenes'][$value->id]['showControls'] = true;
                        $config['scenes'][$value->id]['showZoomCtrl'] = (bool) $value->showZoomCtrl;
                        $config['scenes'][$value->id]['showFullscreenCtrl'] = (bool) $value->showFullscreenCtrl;
                    } else {
                        $config['scenes'][$value->id]['showControls'] = false;
                    }

                    $config['scenes'][$value->id]['compass'] = (bool) $value->compass;
                    $config['scenes'][$value->id]['northOffset'] = (int) $value->northOffset;
                    $config['scenes'][$value->id]['keyboardZoom'] = (bool) $value->keyboardZoom;
                    $config['scenes'][$value->id]['mouseZoom'] = $value->mouseZoom;
                    $config['scenes'][$value->id]['minHfov'] = (int) $value->minHfov;
                    $config['scenes'][$value->id]['maxHfov'] = (int) $value->maxHfov;
                    $config['scenes'][$value->id]['doubleClickZoom'] = (bool) $value->doubleClickZoom;
                    $config['scenes'][$value->id]['draggable'] = (bool) $value->draggable;

                    if ((bool) $value->useminmaxhfov) {
                        $config['scenes'][$value->id]['minHfov'] = (int) $value->minHfov;
                        $config['scenes'][$value->id]['maxHfov'] = (int) $value->maxHfov;
                    }

                    if ((bool) $value->useminmaxyaw) {
                        $config['scenes'][$value->id]['minYaw'] = (int) $value->minYaw;
                        $config['scenes'][$value->id]['maxYaw'] = (int) $value->maxYaw;
                    }

                    if ((bool) $value->useminmaxpitch) {
                        $config['scenes'][$value->id]['minPitch'] = (int) $value->minPitch;
                        $config['scenes'][$value->id]['maxPitch'] = (int) $value->maxPitch;
                    }

                    // Hotspots
                    if (PannoramaHotspotModel::countBy('pid', $value->id) > 0) {
                        foreach (PannoramaHotspotModel::findByPid($value->id) as $hotvalue) {
                            $tempposition = unserialize((string) $hotvalue->position, ['allowed_classes' => false]);
                            $temptargetposition = unserialize((string) $hotvalue->targetposition, ['allowed_classes' => false]);

                            $hotspot = [
                                'pitch' => is_array($tempposition) ? (float) ($tempposition[0] ?? 0) : 0,
                                'yaw' => is_array($tempposition) ? (float) ($tempposition[1] ?? 0) : 0,
                                'type' => $hotvalue->type,
                                'text' => $hotvalue->title,
                            ];

                            if ($hotvalue->cssClass !== '') {
                                $hotspot['cssClass'] = $hotvalue->cssClass;
                            } else {
                                $hotspot['cssClass'] = $hotvalue->type . '_spot';
                            }

                            if ($hotvalue->type === 'scene') {
                                $hotspot['sceneId'] = $hotvalue->sceneId;
                                if (is_array($temptargetposition)) {
                                    $hotspot['targetPitch'] = (float) ($temptargetposition[0] ?? 0);
                                    $hotspot['targetYaw'] = (float) ($temptargetposition[1] ?? 0);
                                    $hotspot['targetHfov'] = (int) ($temptargetposition[2] ?? 100);
                                }
                            } elseif ($hotvalue->type === 'info' && $hotvalue->url !== '') {
                                $hotspot['URL'] = $hotvalue->url;
                            }

                            $config['scenes'][$value->id]['hotSpots'][] = $hotspot;
                        }
                    }
                }
            }
        }

        // JSON an das Template übergeben
        $template->set('pannorama', json_encode($config));

        return $template->getResponse();
    }
}
